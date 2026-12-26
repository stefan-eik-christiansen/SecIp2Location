const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

const root = path.resolve(__dirname, '..');
const moduleFile = path.join(root, 'src/Resources/app/administration/src/sec-ip2location/module/index.js');

async function loadModule() {
    const { createPluginManual } = await import('../src/Resources/app/administration/src/plugin-manual/integration.mjs');
    const source = fs.readFileSync(moduleFile, 'utf8')
        .replace(/^import .*;\s*$/gm, '');
    const registeredModules = new Map();
    const registeredComponents = new Map();
    const Shopware = {
        compatConfig: {},
        Mixin: { getByName() { return {}; } },
        Component: {
            register(name, component) {
                registeredComponents.set(name, component);
            },
        },
        Module: {
            register(name, configuration) {
                registeredModules.set(name, configuration);
            },
        },
    };
    const context = vm.createContext({
        Shopware,
        template: '',
        createPluginManual: options => createPluginManual(options, Shopware.Component.register),
    });
    vm.runInContext(source, context, { filename: 'module/index.js' });

    return { registeredModules, registeredComponents };
}

test('module advertises the custom settings route for the extension entry', async () => {
    const { registeredModules } = await loadModule();
    const module = registeredModules.get('sec-ip2location');

    assert.ok(module, 'The plugin module is registered');
    assert.equal(module.type, 'plugin');
    assert.equal(module.extensionEntryRoute.extensionName, 'SecIp2Location');
    assert.equal(module.extensionEntryRoute.route, 'sec.ip2location.index');
    assert.equal(module.settingsItem[0].to, module.extensionEntryRoute.route);
    assert.equal(module.routes.index.path, 'index');
    assert.equal(module.routes.index.component, 'sw-sec-ip2location-settings');
});

test('manual route and navigation stay available without overriding core modules', async () => {
    const { registeredModules, registeredComponents } = await loadModule();
    const module = registeredModules.get('sec-ip2location');

    assert.equal(registeredModules.size, 1);
    assert.equal(module.routes.manual.path, 'manual');
    assert.equal(module.routes.manual.component, module.routes.index.component);
    assert.equal(module.routes.manual.meta.parentPath, 'sec.ip2location.index');
    assert.ok(registeredComponents.has('sw-sec-ip2location-settings'));
    assert.ok(registeredComponents.has('sec-ip2location-manual'));
    assert.equal(registeredComponents.has('sw-extension-config'), false);
});

test('both entry points edit the one existing SystemConfig domain', async () => {
    const content = fs.readFileSync(
        path.join(root, 'src/Resources/app/administration/src/sec-ip2location/templates/sw-sec-ip2location-settings.html.twig'),
        'utf8'
    );
    const config = fs.readFileSync(path.join(root, 'src/Resources/config/config.xml'), 'utf8');

    assert.match(content, /<sw-system-config ref="systemConfig" domain="SecIp2Location\.config"\s*\/>/);
    assert.match(config, /<config\s+xmlns:xsi=/);
    assert.doesNotMatch(content, /domain="SecIp2Location\.custom"/);
});
