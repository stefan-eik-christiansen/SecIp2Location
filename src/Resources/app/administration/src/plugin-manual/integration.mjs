export function createPluginManual({ module, title, routePrefixName, parentRoute, privilege, hostComponent }, register, loadPage) {
    if (!/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/.test(module)) throw Error('Invalid manual module name');
    const prefix = routePrefixName || module.split('-').join('.');
    const name = prefix + '.manual';
    const component = module + '-manual';
    const parentPath = parentRoute || prefix + '.index';
    const meta = { parentPath };
    if (privilege) meta.privilege = privilege;

    register(component, () => loadPage({ title, parentPath }));

    return {
        name,
        component,
        tabsComponent: component + '-tabs',
        route: { component: hostComponent || module + '-index', path: 'manual', meta },
        canRead: acl => !privilege || acl.can(privilege),
        initialTab(route, acl) {
            const direct = route.name === name || route.query?.chapter || route.query?.document;
            return direct && (!privilege || acl.can(privilege)) ? 'manual' : 'settings';
        },
    };
}
