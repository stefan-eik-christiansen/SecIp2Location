const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');

const root = path.resolve(__dirname, '..');
const read = (filename) => fs.readFileSync(path.join(root, filename), 'utf8');

test('status view distinguishes unknown database state and open API access', () => {
    const view = read('src/Resources/app/administration/src/sec-ip2location/templates/sw-sec-ip2location-settings.html.twig');
    const component = read('src/Resources/app/administration/src/sec-ip2location/module/index.js');
    assert.match(view, /v-if="isApiStatusAvailable"/);
    assert.match(view, /module\.statusUnrestricted/);
    assert.match(view, /module\.statusUnavailable/);
    assert.match(component, /this\.apiStatus\.available !== false/);
});

test('debug initialization and failed fetch are observable', () => {
    const js = read('src/Resources/app/storefront/src/main.js');
    for (const block of ['cms-block-sec-ip2location.html.twig', 'cms-block-sec-ip2location-multiple.html.twig']) {
        assert.match(read(`src/Resources/views/storefront/block/${block}`), /data-sec-ip2location-debug/);
    }
    assert.match(js, /CMS-Block wird geladen/);
    assert.match(js, /Geolocation-Endpunkt nicht erreichbar/);
    assert.match(js, /Geolocation request failed\./);
});
