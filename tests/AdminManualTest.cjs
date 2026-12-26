const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const read = file => fs.readFileSync(path.join(__dirname, '..', file), 'utf8');
const admin = 'src/Resources/app/administration/src/';
const host = admin + 'sec-ip2location/';
const manual = admin + 'plugin-manual/';
const manifest = JSON.parse(read('docs/manual.json'));

test('administration and manifest use the same direct route and host', async () => {
    const { createPluginManual } = await import('../' + manual + 'integration.mjs');
    const config = createPluginManual({
        module: 'sec-ip2location',
        hostComponent: 'sw-sec-ip2location-settings',
    }, () => {});
    assert.equal(config.name, manifest.administration.route);
    assert.equal(config.initialTab({ name: 'sec.ip2location.manual' }), 'manual');
    assert.equal(config.initialTab({ name: 'sec.ip2location.index' }), 'settings');
    assert.equal(config.route.component, 'sw-sec-ip2location-settings');
    assert.match(read(host + 'module/index.js'), /manual: manual.route/);
});

test('native tabs keep settings mounted and defer the manual', () => {
    const template = read(host + 'templates/sw-sec-ip2location-settings.html.twig');
    const tabs = read(manual + 'tabs.html.twig');
    assert.match(template, /<sec-ip2location-manual-tabs @tab-change="activeTab = \$event"/);
    assert.match(template, /<template #settings>[\s\S]*<sw-system-config/);
    assert.match(tabs, /<mt-tabs/);
    assert.match(tabs, /v-show="activeTab === 'settings'"[\s\S]*<slot name="settings"/);
    assert.match(tabs, /v-if="manualLoaded && canReadManual"/);
    assert.match(read(manual + 'index.js'), /import\('\.\/page\/index.js'\)/);
    assert.match(read(host + 'module/index.js'), /systemConfig.saveAll\(\)/);
});

test('shared chapter IDs across locales', () => {
    const ids = rows => rows.flatMap(row => [row.id, ...ids(row.children || [])]);
    assert.equal(manifest.defaultLocale, 'de-DE');
    assert.deepEqual(ids(manifest.manuals['de-DE'].chapters), ids(manifest.manuals['en-GB'].chapters));
});

for (const locale of ['de-DE', 'en-GB']) {
    test(locale + ' renders local, versioned instructions and safe links', async () => {
        const { loaders } = await import('../' + manual + 'generated/index.generated.js');
        const { default: html } = await loaders[locale]();
        const labels = JSON.parse(read(manual + 'snippets/' + locale + '.json'));
        assert.ok(labels.settings && labels.action);
        assert.ok(html.includes('Version ' + JSON.parse(read('composer.json')).version));
        for (const text of ['<h1 ', '<ol>', '<table>', 'Google Maps', 'OpenStreetMap', 'target="_blank" rel="noopener noreferrer"']) {
            assert.ok(html.includes(text), text);
        }
        assert.doesNotMatch(html, /<script\b/i);
    });
}

test('build tools stay outside the Shopware runtime', () => {
    const config = JSON.parse(read('package.json'));
    assert.notEqual(config.type, 'module');
    assert.ok(config.devDependencies['markdown-it']);
    assert.match(read('scripts/documents.mjs'), /html: false/);
    assert.doesNotMatch(read(manual + 'page/index.js'), /fetch\(|markdown-it/);
});

test('the manual explains API access, limits and local lock reset', async () => {
    const markdown = read('docs/de-DE/manual.md');
    const { loaders } = await import('../' + manual + 'generated/index.generated.js');
    const { default: html } = await loaders['de-DE']();
    const { default: english } = await loaders['en-GB']();
    assert.match(english, /Reset lock/);
    for (const body of [html, english]) {
        assert.match(body, /de\.ipapi\.is/);
        assert.match(body, /ipapi\.is\/dpa\.html/);
        assert.doesNotMatch(body, /ipwho\.is|ipwhois\.pro/);
    }

    for (const content of [markdown, html]) {
        assert.match(content, /API-Zugang und Sperre/);
        assert.match(content, /Zur Zeit unlimitiert\./);
        assert.match(content, /Status aktualisieren/);
        assert.match(content, /Sperre zurücksetzen/);
        assert.match(content, /Eine Sperre des API-Anbieters bleibt bestehen\./);
        assert.match(content, /Geolocation request limit reached\./);
        assert.match(content, /Geolocation request failed\./);
    }
});

test('documentation build does not force strict ESM resolution in Shopware', () => {
    const config = JSON.parse(read('package.json'));
    const main = read('src/Resources/app/administration/src/main.js');

    assert.equal(config.type, undefined);
    assert.ok(fs.existsSync(path.join(__dirname, '..', 'scripts/build-manual.mjs')));
    assert.match(main, /import '\./);
    assert.ok(fs.existsSync(path.join(__dirname, '..', 'src/Resources/app/administration/src/sec-ip2location/index.js')));
});
