const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');

const pluginRoot = path.resolve(__dirname, '..');
const adminRoot = path.join(pluginRoot, 'src/Resources/app/administration/src/sec-ip2location');

function read(relativePath) {
    return fs.readFileSync(path.join(pluginRoot, relativePath), 'utf8');
}

function listFiles(directory) {
    return fs.readdirSync(directory, { withFileTypes: true }).flatMap((entry) => {
        const filename = path.join(directory, entry.name);

        return entry.isDirectory() ? listFiles(filename) : [filename];
    });
}

test('both location blocks register in the shared native CMS category', () => {
    const single = read('src/Resources/app/administration/src/sec-ip2location/block.js');
    const multiple = read('src/Resources/app/administration/src/sec-ip2location/multiple.js');

    assert.match(single, /registerCmsBlock\(\{\s*name: 'sec-ip2location',[\s\S]*?category: 'sec-elements'/);
    assert.match(multiple, /registerCmsBlock\(\{\s*name: 'sec-ip2location-multiple',[\s\S]*?category: 'sec-elements'/);
});

test('CMS sidebar templates and component are not overridden by this plugin', () => {
    const imports = read('src/Resources/app/administration/src/sec-ip2location/index.js');
    const files = listFiles(adminRoot);

    assert.doesNotMatch(imports, /import\s+['"]\.\/sidebar['"]/);
    assert.equal(fs.existsSync(path.join(adminRoot, 'sidebar.js')), false);
    assert.equal(fs.existsSync(path.join(adminRoot, 'templates/sw-cms-sidebar-sec-elements.html.twig')), false);

    for (const filename of files.filter((name) => /\.(js|twig|scss)$/.test(name))) {
        const content = fs.readFileSync(filename, 'utf8');
        assert.doesNotMatch(content, /Shopware\.Component\.override\(['"]sw-cms-sidebar['"]/, filename);
        assert.doesNotMatch(content, /sw_cms_sidebar_block_overview_(category|preview)/, filename);
    }
});

test('German and English labels use the Shopware 6.6 dynamic category translation key', () => {
    for (const locale of ['de-DE', 'en-GB']) {
        const snippets = JSON.parse(read(`src/Resources/app/administration/src/sec-ip2location/snippet/${locale}.json`));
        assert.equal(snippets.apps['sw-cms'].detail.label.blockCategory['sec-elements'], 'SEC Elements');
    }
});
