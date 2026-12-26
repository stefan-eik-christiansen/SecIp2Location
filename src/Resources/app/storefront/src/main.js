import { COOKIE_CONFIGURATION_UPDATE } from 'src/plugin/cookie/cookie-configuration.plugin';

const COOKIE_NAME = 'sec-ip2location-consent';
const SELECTOR = '[data-sec-ip2location="true"]';
let previousConsent = null;
const shownWarnings = new Set();

const warnOnce = (key, message) => {
    if (!shownWarnings.has(key)) {
        shownWarnings.add(key);
        console.warn(message);
    }
};

const hasConsentCookie = () => document.cookie.split(';').some((part) => {
    const cookie = part.trim();
    return cookie === `${COOKIE_NAME}=1`;
});

const printDebug = (debug, blockId) => {
    console.groupCollapsed('[SecIp2Location] Geolocation', blockId);
    console.log('API Response:', debug.apiResponse);
    // On cache hits the raw provider reply is intentionally not retained.
    // Only the geographic result, error state and expiry remain available.
    if (Array.isArray(debug.locations)) {
        console.table(debug.locations);
        console.log('Trefferauswahl:', {
            matchMode: debug.matchMode,
            outside: debug.outside,
            outsideMode: debug.outsideMode,
            selectedLocations: debug.selectedLocations,
        });
    } else {
        console.log('Abstand (km):', debug.distanceKm);
    }
    console.log('Auswertung:', {
        center: debug.center,
        radiusKm: debug.radiusKm,
        inside: debug.inside,
        mode: debug.mode,
        provider: debug.provider,
        endpoint: debug.endpoint,
        ipSource: debug.ipSource,
        cached: debug.cached,
        httpStatus: debug.httpStatus,
        error: debug.error,
        errorCode: debug.errorCode,
        lockReason: debug.lockReason,
        lockUntil: debug.lockUntil,
        cacheExpiresAt: debug.cacheExpiresAt,
        cacheRemainingSeconds: debug.cacheRemainingSeconds,
        lockRemainingSeconds: debug.lockRemainingSeconds,
        consentRequired: debug.consentRequired,
        consentPresent: debug.consentPresent,
    });
    console.groupEnd();
};

const loadBlock = async (container) => {
    // Debugging begins before fetch, so a failed endpoint still leaves a trace.
    // If even this entry is missing, verify the compiled storefront bundle.
    const debugEnabled = container.dataset.secIp2locationDebug === 'true';
    if (debugEnabled) {
        console.info('[SecIp2Location] CMS-Block wird geladen.', container.dataset.secIp2locationBlock);
    }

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
    const placeholderHeight = Number(container.dataset.secIp2locationPlaceholderHeight || 0);
    if (Number.isFinite(placeholderHeight) && placeholderHeight > 0 && placeholderHeight <= 1000) {
        container.hidden = false;
        container.style.minHeight = `${placeholderHeight}px`;
        block.style.removeProperty('display');
    } else {
        container.style.removeProperty('min-height');
        block.style.display = 'none';
    }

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

        if (sequence !== container.secIp2LocationSequence) {
            return;
        }

        if (!response.ok) {
            if (debugEnabled) {
                console.warn('[SecIp2Location] Geolocation-Endpunkt nicht erreichbar.', response.status);
            }
            throw new Error('location_lookup_failed');
        }

        const lookupStatus = response.headers.get('X-Sec-Ip2Location-Status');
        if (lookupStatus === 'request_limit_reached') {
            warnOnce('limit', 'Geolocation request limit reached.');
        } else if (lookupStatus && !['consent_missing', 'api_disabled'].includes(lookupStatus)) {
            warnOnce('failed', 'Geolocation request failed.');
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

        if (sequence !== container.secIp2LocationSequence) {
            return;
        }

        if (!html.trim()) {
            container.hidden = true;
            container.style.removeProperty('min-height');
            block.style.display = 'none';
            return;
        }

        // Only selected CMS slots are received. Hidden and inactive slots are never sent.
        const fragment = document.createRange().createContextualFragment(html);
        container.replaceChildren(fragment);
        container.hidden = false;
        container.style.removeProperty('min-height');
        block.style.removeProperty('display');

        if (window.PluginManager) {
            window.PluginManager.initializePlugins();
        }
    } catch (error) {
        // Transport errors and cancelled requests both leave the block empty and hidden.
        if (error.name !== 'AbortError' && sequence === container.secIp2LocationSequence) {
            container.hidden = true;
            container.style.removeProperty('min-height');
            block.style.display = 'none';
            console.warn('Geolocation request failed.');
            if (debugEnabled) {
                console.warn('[SecIp2Location] CMS-Block konnte nicht geladen werden.', error.name);
            }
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
