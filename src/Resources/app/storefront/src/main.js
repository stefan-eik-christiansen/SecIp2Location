import { COOKIE_CONFIGURATION_UPDATE } from 'src/plugin/cookie/cookie-configuration.plugin';

const COOKIE_NAME = 'sec-ip2location-consent';
const SELECTOR = '[data-sec-ip2location="true"]';
let previousConsent = null;

const hasConsentCookie = () => document.cookie.split(';').some((part) => {
    const cookie = part.trim();
    return cookie === `${COOKIE_NAME}=1`;
});

const printDebug = (debug, blockId) => {
    console.groupCollapsed('[SecIp2Location] Geolocation', blockId);
    console.log('API Response:', debug.apiResponse);
    console.log('Abstand (km):', debug.distanceKm);
    console.log('Auswertung:', {
        center: debug.center,
        radiusKm: debug.radiusKm,
        inside: debug.inside,
        mode: debug.mode,
        provider: debug.provider,
        ipSource: debug.ipSource,
        cached: debug.cached,
        httpStatus: debug.httpStatus,
        error: debug.error,
        consentRequired: debug.consentRequired,
        consentPresent: debug.consentPresent,
    });
    console.groupEnd();
};

const loadBlock = async (container) => {
    const block = container.closest('.cms-block') || container;
    const sequence = (container.secIp2LocationSequence || 0) + 1;
    container.secIp2LocationSequence = sequence;

    if (container.secIp2LocationController) {
        container.secIp2LocationController.abort();
    }

    const controller = new AbortController();
    container.secIp2LocationController = controller;
    container.replaceChildren();
    container.hidden = true;
    block.style.display = 'none';

    const form = new FormData();
    form.append('pageId', container.dataset.secIp2locationPage || '');
    form.append('blockId', container.dataset.secIp2locationBlock || '');

    try {
        const response = await fetch(container.dataset.secIp2locationUrl, {
            method: 'POST',
            credentials: 'same-origin',
            body: form,
            cache: 'no-store',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            signal: controller.signal,
        });

        if (!response.ok || sequence !== container.secIp2LocationSequence) {
            return;
        }

        const contentType = response.headers.get('Content-Type') || '';
        let html = '';
        if (contentType.includes('application/json')) {
            const payload = await response.json();
            html = typeof payload.html === 'string' ? payload.html : '';

            if (payload.debug && typeof payload.debug === 'object') {
                printDebug(payload.debug, container.dataset.secIp2locationBlock);
            }
        } else {
            html = await response.text();
        }

        if (sequence !== container.secIp2LocationSequence || !html.trim()) {
            return;
        }

        // Only the selected CMS slot is received. No HTML from the other branch is downloaded.
        const fragment = document.createRange().createContextualFragment(html);
        container.replaceChildren(fragment);
        container.hidden = false;
        block.style.removeProperty('display');

        if (window.PluginManager) {
            window.PluginManager.initializePlugins();
        }
    } catch (error) {
        // Transport errors and cancelled requests both leave the block empty and hidden.
        if (error.name !== 'AbortError' && sequence === container.secIp2LocationSequence) {
            console.warn('[SecIp2Location] CMS-Block konnte nicht geladen werden.');
        }
    }
};

const loadLocationBlocks = () => {
    document.querySelectorAll(SELECTOR).forEach((container) => {
        loadBlock(container);
    });
};

const refreshOnConsentChange = () => {
    const consent = hasConsentCookie();
    if (consent !== previousConsent) {
        previousConsent = consent;
        loadLocationBlocks();
    }
};

const init = () => {
    previousConsent = hasConsentCookie();
    loadLocationBlocks();

    // Shopware 6.6 emits this event after it writes/removes the chosen cookie.
    if (document.$emitter) {
        document.$emitter.subscribe(COOKIE_CONFIGURATION_UPDATE, (event) => {
            if (Object.prototype.hasOwnProperty.call(event.detail || {}, COOKIE_NAME)) {
                previousConsent = hasConsentCookie();
                loadLocationBlocks();
            }
        });
    }

    // Also handle consent changed in another tab or by a different consent interface.
    window.addEventListener('focus', refreshOnConsentChange);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            refreshOnConsentChange();
        }
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init, { once: true });
} else {
    init();
}
