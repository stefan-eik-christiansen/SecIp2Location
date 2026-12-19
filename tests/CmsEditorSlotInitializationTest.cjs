const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

const sourceDirectory = path.resolve(__dirname, '../src/Resources/app/administration/src/sec-ip2location');

function readSource(filename) {
    return fs.readFileSync(path.join(sourceDirectory, filename), 'utf8');
}

function compileRegistrations() {
    const registeredElements = new Map([
        ['text', { defaultConfig: { content: { source: 'static', value: '<p>Text</p>' } } }],
    ]);
    const registeredBlocks = new Map();
    const Shopware = {
        compatConfig: {},
        Component: { register() {} },
        Mixin: { getByName() { return {}; } },
        Utils: { object: { cloneDeep(value) { return structuredClone(value); } } },
        Service() {
            return {
                getCmsElementConfigByName(name) { return registeredElements.get(name); },
                registerCmsElement(config) { registeredElements.set(config.name, config); },
                registerCmsBlock(config) { registeredBlocks.set(config.name, config); },
            };
        },
    };
    const context = vm.createContext({ Shopware });
    const helper = readSource('cms-slot-defaults.js')
        .replace('export function createConfiguredSlot', 'function createConfiguredSlot');
    vm.runInContext(helper, context);

    for (const filename of ['settings.js', 'block.js', 'multiple.js']) {
        const source = readSource(filename)
            .replace(/^import .*;\s*$/gm, '')
            .replace(/template:\s*(?:settingsTemplate|configTemplate|previewTemplate|blockTemplate|multipleSettingsTemplate|multipleConfigTemplate|locationSettingsTemplate|locationConfigTemplate),/g, 'template: "",');
        vm.runInContext(`(function () {\n${source}\n})()`, context, { filename });
    }

    return registeredBlocks;
}

test('all 32 multi-location slots have a config object immediately after insertion', () => {
    const block = compileRegistrations().get('sec-ip2location-multiple');
    assert.ok(block);
    const entries = Object.entries(block.slots);
    assert.equal(entries.length, 32);

    for (const [name, slot] of entries) {
        assert.ok(slot.default.config, name);
        assert.doesNotThrow(() => Object.keys(slot.default.config), name);
    }
    assert.equal(block.slots.settings.default.config.locationCount.value, 1);
    assert.equal(block.slots['location-settings-15'].default.config.radius.value, 25);
});

test('single-location block also initializes every slot', () => {
    const block = compileRegistrations().get('sec-ip2location');
    assert.deepEqual(Object.keys(block.slots), ['settings', 'inside', 'outside']);
    for (const slot of Object.values(block.slots)) {
        assert.ok(slot.default.config);
    }
});

test('slot defaults are independent copies', () => {
    const block = compileRegistrations().get('sec-ip2location-multiple');
    block.slots['location-settings-1'].default.config.latitude.value = 52.3;
    assert.equal(block.slots['location-settings-2'].default.config.latitude.value, 0);
});

test('every registered slot remains mounted regardless of location count or visibility', () => {
    const blocks = compileRegistrations();
    const templates = [
        ['sw-cms-block-sec-ip2location-multiple.html.twig', blocks.get('sec-ip2location-multiple')],
        ['sw-cms-block-sec-ip2location.html.twig', blocks.get('sec-ip2location')],
    ];

    for (const [filename, block] of templates) {
        const template = readSource(`templates/${filename}`);
        const slotNames = [...template.matchAll(/<slot\s+name="([^"]+)"/g)].map((match) => match[1]);
        assert.deepEqual(new Set(slotNames), new Set(Object.keys(block.slots)), filename);
        assert.equal(slotNames.length, Object.keys(block.slots).length, filename);
        assert.doesNotMatch(template, /\bv-if=/, filename);
        assert.match(template, /\bv-show=/, filename);
    }
});
