const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');

const pluginRoot = path.resolve(__dirname, '..');
const adminRoot = path.join(pluginRoot, 'src/Resources/app/administration/src/sec-ip2location');

function load(relativePath) {
    return fs.readFileSync(path.join(pluginRoot, relativePath), 'utf8');
}

function generatedHtml() {
    const source = load('src/Resources/app/administration/src/sec-ip2location/manual-content.generated.js');
    const match = source.match(/^\/\/ Generated from docs\/de-DE\/manual\.md\. Do not edit manually\.\nexport default (.+);\n$/s);

    assert.ok(match, 'The generated JavaScript exports the manual HTML');

    return JSON.parse(match[1]);
}

test('manual exists only in the requested German location', () => {
    assert.ok(fs.existsSync(path.join(pluginRoot, 'docs/de-DE/manual.md')));
    assert.equal(fs.existsSync(path.join(pluginRoot, 'docs/en-GB/manual.md')), false);
});

test('administration routes and actions navigate both ways', () => {
    const module = load('src/Resources/app/administration/src/sec-ip2location/module/index.js');
    const settings = load('src/Resources/app/administration/src/sec-ip2location/templates/sw-sec-ip2location-settings.html.twig');
    const manual = load('src/Resources/app/administration/src/sec-ip2location/templates/sw-sec-ip2location-manual.html.twig');

    assert.match(module, /manual:\s*\{\s*component: 'sw-sec-ip2location-manual',\s*path: 'manual'/);
    assert.match(module, /parentPath: 'sec\.ip2location\.index'/);
    assert.match(module, /this\.\$router\.push\(\{ name: 'sec\.ip2location\.manual' \}\)/);
    assert.match(module, /this\.\$router\.push\(\{ name: 'sec\.ip2location\.index' \}\)/);
    assert.match(settings, /@click="openManual"/);
    assert.match(manual, /@click="openSettings"/);
    assert.match(manual, /v-html="manualHtml"/);
});

test('generated content includes headings, numbered instructions, tables and safe external links', () => {
    const html = generatedHtml();

    assert.match(html, /<h1>SecIp2Location/);
    assert.match(html, /Google Maps/);
    assert.match(html, /OpenStreetMap/);
    assert.match(html, /<ol>/);
    assert.match(html, /<table>/);
    assert.match(html, /target="_blank" rel="noopener noreferrer"/);
    assert.doesNotMatch(html, /<script\b/i);
});

test('the manual explains API access, limits and local lock reset', () => {
    const markdown = load('docs/de-DE/manual.md');
    const html = generatedHtml();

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

test('the manual uses the plugin version and the admin UI labels are localized', () => {
    const composer = JSON.parse(load('composer.json'));
    const german = JSON.parse(load('src/Resources/app/administration/src/sec-ip2location/snippet/de-DE.json'));
    const english = JSON.parse(load('src/Resources/app/administration/src/sec-ip2location/snippet/en-GB.json'));
    const html = generatedHtml();

    assert.equal(composer.version, '1.1.0');
    assert.match(html, /Version 1\.1\.0/);

    for (const key of ['manualButton', 'manualTitle', 'backToSettings']) {
        assert.ok(german['sec-ip2location'].module[key]);
        assert.ok(english['sec-ip2location'].module[key]);
    }
});

test('documentation build is offline for the installed shop', () => {
    const build = load('scripts/build-manual.mjs');
    const config = JSON.parse(load('package.json'));

    assert.match(build, /new MarkdownIt/);
    assert.match(build, /html: false/);
    assert.match(build, /docs\/de-DE\/manual\.md/);
    assert.match(build, /manual-content\.generated\.js/);
    assert.equal(config.devDependencies['markdown-it'], '15.1.0');
});

// The .mjs build script is ESM without forcing Shopware Administration .js files
// into Webpack's fully specified module resolution mode.
test('documentation build does not force strict ESM resolution in Shopware', () => {
    const config = JSON.parse(load('package.json'));
    const main = load('src/Resources/app/administration/src/main.js');

    assert.equal(config.type, undefined);
    assert.ok(fs.existsSync(path.join(pluginRoot, 'scripts/build-manual.mjs')));
    assert.match(main, /import '\./);
    assert.ok(fs.existsSync(path.join(pluginRoot, 'src/Resources/app/administration/src/sec-ip2location/index.js')));
});
