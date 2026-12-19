const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

const base = path.resolve(__dirname, '../src/Resources/app/administration/src/sec-ip2location');
const elements = new Map([
    ['text', { defaultConfig: { content: { source: 'static', value: '<p>Default</p>' } } }],
    ['sec-ip2location-location-settings', { defaultConfig: {
        latitude: { source: 'static', value: 0 },
        longitude: { source: 'static', value: 0 },
        radius: { source: 'static', value: 25 },
        insideMode: { source: 'static', value: 'show' },
    } }],
]);
const registered = new Map();
const overrides = new Map();
const Shopware = {
    compatConfig: {},
    Mixin: { getByName() { return {}; } },
    Component: {
        register(name, config) { registered.set(name, config); },
        override(name, config) { overrides.set(name, config); },
    },
    Utils: { object: { cloneDeep(value) { return structuredClone(value); } } },
    Store: { get() { return { currentLocale: 'de-DE' }; } },
    Service() {
        return {
            getCmsElementConfigByName(name) { return elements.get(name); },
            registerCmsElement(config) { elements.set(config.name, config); },
            registerCmsBlock() {},
        };
    },
};
const context = vm.createContext({ Shopware });
vm.runInContext(fs.readFileSync(path.join(base, 'cms-slot-defaults.js'), 'utf8').replace('export function createConfiguredSlot', 'function createConfiguredSlot'), context);
const script = fs.readFileSync(path.join(base, 'multiple.js'), 'utf8')
    .replace(/^import .*;\s*$/gm, '')
    .replace(/template:\s*(?:settingsTemplate|configTemplate|previewTemplate|blockTemplate|multipleSettingsTemplate|multipleConfigTemplate|locationSettingsTemplate|locationConfigTemplate),/g, 'template: "",');
vm.runInContext(`(function () { ${script} })()`, context);
const component = registered.get('sw-cms-block-sec-ip2location-multiple');

function editor(count) {
    const slots = [{ slot: 'settings', config: { locationCount: { source: 'static', value: count } } }];
    for (let index = 1; index <= 15; index += 1) {
        slots.push({
            id: `settings-${index}`,
            slot: `location-settings-${index}`,
            type: 'sec-ip2location-location-settings',
            config: { latitude: { source: 'static', value: index } },
            data: null,
            customFields: null,
        });
        slots.push({
            id: `content-${index}`,
            slot: `inside-${index}`,
            type: index === 2 ? 'image' : 'text',
            config: { content: { source: 'static', value: `Content ${index}` } },
            data: { number: index },
            customFields: null,
        });
    }
    const state = { block: { slots }, events: [] };
    state.$emit = (...args) => state.events.push(args);
    Object.entries(component.methods).forEach(([name, method]) => { state[name] = method.bind(state); });
    Object.defineProperty(state, 'locationCount', { get() { return component.computed.locationCount.call(state); } });
    return state;
}

const slot = (state, name) => state.block.slots.find((item) => item.slot === name);

test('add from one location and obey maximum 15', () => {
    const state = editor(1);
    state.addLocation();
    assert.equal(state.locationCount, 2);
    for (let i = 0; i < 20; i += 1) state.addLocation();
    assert.equal(state.locationCount, 15);
    assert.ok(state.events.length > 0);
});

test('remove middle location shifts settings and content, preserves slot IDs', () => {
    const state = editor(3);
    state.removeLocation(2);
    assert.equal(state.locationCount, 2);
    assert.equal(slot(state, 'location-settings-2').config.latitude.value, 3);
    assert.equal(slot(state, 'inside-2').config.content.value, 'Content 3');
    assert.equal(slot(state, 'inside-2').id, 'content-2');
    assert.equal(slot(state, 'inside-2').data.number, 3);
    assert.equal(slot(state, 'inside-3').config.content.value, '<p>Default</p>');
    assert.equal(slot(state, 'inside-3').data, null);
});

test('removing the first of two locations shifts second and preserves one', () => {
    const state = editor(2);
    state.removeLocation(1);
    assert.equal(state.locationCount, 1);
    assert.equal(slot(state, 'inside-1').type, 'image');
    assert.equal(slot(state, 'inside-1').config.content.value, 'Content 2');
    state.removeLocation(1);
    assert.equal(state.locationCount, 1);
});

test('no removal out of range, no invalid CMS configs', () => {
    const state = editor(2);
    state.removeLocation(4);
    assert.equal(state.locationCount, 2);
    state.removeLocation(2);
    for (const element of state.block.slots) assert.doesNotThrow(() => Object.keys(element.config));
});

test('inline controls exist for every location and no slot becomes unmounted', () => {
    const template = fs.readFileSync(path.join(base, 'templates/sw-cms-block-sec-ip2location-multiple.html.twig'), 'utf8');
    const slots = [...template.matchAll(/<slot name="([^"]+)"/g)];
    assert.equal(slots.length, 32);
    assert.equal((template.match(/@click\.stop\.prevent="removeLocation\(/g) || []).length, 15);
    assert.match(template, /@click\.stop\.prevent="addLocation"/);
    assert.doesNotMatch(template, /\bv-if=/);
});

test('SEC tree includes other extensions registered in shared category', () => {
    const sidebarScript = fs.readFileSync(path.join(base, 'sidebar.js'), 'utf8')
        .replace(/^import .*;\s*$/gm, '')
        .replace('template: sidebarTemplate,', 'template: "",');
    vm.runInContext(sidebarScript, context);
    const sidebar = overrides.get('sw-cms-sidebar');
    const instance = {
        cmsBlocks: {
            ip: { name: 'ip', category: 'sec-elements', label: 'Geo' },
            tabs: { name: 'tabs', category: 'sec-elements', label: 'Tabs' },
            other: { name: 'other', category: 'text', label: 'Text' },
        },
        $tc(value) { return value; },
    };
    const blocks = sidebar.computed.secElementsBlocks.call(instance);
    assert.deepEqual(Array.from(blocks, (block) => block.name), ['ip', 'tabs']);
    const markup = fs.readFileSync(path.join(base, 'templates/sw-cms-sidebar-sec-elements.html.twig'), 'utf8');
    assert.match(markup, /v-draggable=/);
    assert.match(markup, /blockCategory\.value !== 'sec-elements'/);
});

test('moving up swaps location settings and complete CMS content without changing slot IDs', () => {
    const state = editor(3);
    const originalIds = state.block.slots.map(({ id, slot: name }) => [name, id]);
    const first = slot(state, 'inside-1');
    first.customFields = { marker: 'first' };
    slot(state, 'inside-2').customFields = { marker: 'second' };
    const originalSecondType = slot(state, 'inside-2').type;

    state.moveLocation(2, -1);

    assert.equal(slot(state, 'location-settings-1').config.latitude.value, 2);
    assert.equal(slot(state, 'location-settings-2').config.latitude.value, 1);
    assert.equal(slot(state, 'inside-1').type, originalSecondType);
    assert.equal(slot(state, 'inside-1').config.content.value, 'Content 2');
    assert.equal(slot(state, 'inside-1').data.number, 2);
    assert.equal(slot(state, 'inside-1').customFields.marker, 'second');
    assert.equal(slot(state, 'inside-2').config.content.value, 'Content 1');
    assert.equal(slot(state, 'inside-2').data.number, 1);
    assert.equal(slot(state, 'inside-2').customFields.marker, 'first');
    assert.deepEqual(state.block.slots.map(({ id, slot: name }) => [name, id]), originalIds);
    assert.equal(state.events.length, 1);
});

test('moving down and back restores ordering and leaves the outside branch untouched', () => {
    const state = editor(3);
    state.block.slots.push({
        id: 'outside-id',
        slot: 'outside',
        type: 'text',
        config: { content: { source: 'static', value: 'Outside' } },
        data: null,
        customFields: null,
    });
    const before = state.block.slots.map((item) => structuredClone(item));
    state.moveLocation(2, 1);
    assert.equal(slot(state, 'location-settings-2').config.latitude.value, 3);
    assert.equal(slot(state, 'inside-2').config.content.value, 'Content 3');
    assert.equal(slot(state, 'inside-3').config.content.value, 'Content 2');
    state.moveLocation(3, -1);
    assert.deepEqual(state.block.slots, before);
    assert.equal(state.events.length, 2);
});

test('one location and both list boundaries cannot be moved', () => {
    const single = editor(1);
    single.moveLocation(1, -1);
    single.moveLocation(1, 1);
    single.moveLocation(1, 2);
    assert.equal(single.events.length, 0);

    const state = editor(3);
    for (const [index, direction] of [[1, -1], [3, 1], [0, 1], [4, -1], [2, 0], [1.1, 1]]) {
        state.moveLocation(index, direction);
    }
    assert.equal(state.events.length, 0);
    assert.equal(slot(state, 'inside-1').config.content.value, 'Content 1');
    assert.equal(slot(state, 'inside-3').config.content.value, 'Content 3');
});

test('moving the last of fifteen locations preserves all configs and the count', () => {
    const state = editor(15);
    state.moveLocation(15, -1);
    assert.equal(state.locationCount, 15);
    assert.equal(slot(state, 'location-settings-14').config.latitude.value, 15);
    assert.equal(slot(state, 'inside-14').config.content.value, 'Content 15');
    assert.equal(slot(state, 'location-settings-15').config.latitude.value, 14);
    for (const entry of state.block.slots) assert.doesNotThrow(() => Object.keys(entry.config));
});

test('up/down buttons exist on all locations and disable impossible directions', () => {
    const template = fs.readFileSync(path.join(base, 'templates/sw-cms-block-sec-ip2location-multiple.html.twig'), 'utf8');
    assert.equal((template.match(/@click\.stop\.prevent="moveLocation\(\d+, -1\)"/g) || []).length, 15);
    assert.equal((template.match(/@click\.stop\.prevent="moveLocation\(\d+, 1\)"/g) || []).length, 15);
    assert.equal((template.match(/:aria-label="\$tc\('sec-ip2location\.cms\.moveLocationUp'\)"/g) || []).length, 15);
    assert.equal((template.match(/:aria-label="\$tc\('sec-ip2location\.cms\.moveLocationDown'\)"/g) || []).length, 15);
    assert.match(template, /:disabled="!locationEnabled\(1\) \|\| 1 === 1"/);
    assert.match(template, /:disabled="!locationEnabled\(15\) \|\| 15 >= locationCount"/);
    assert.equal((template.match(/<slot name="/g) || []).length, 32);
});


test('no movement when an adjacent location slot is missing', () => {
    const state = editor(2);
    state.block.slots = state.block.slots.filter(({ slot: name }) => name !== 'inside-2');
    const originalLatitude = slot(state, 'location-settings-1').config.latitude.value;
    state.moveLocation(1, 1);
    assert.equal(slot(state, 'location-settings-1').config.latitude.value, originalLatitude);
    assert.equal(state.events.length, 0);
});
