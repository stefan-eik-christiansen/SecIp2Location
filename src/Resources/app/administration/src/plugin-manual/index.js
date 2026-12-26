import { createTabs } from './tabs.js';
import de from './snippets/de-DE.json';
import en from './snippets/en-GB.json';
import { createPluginManual as configure } from './integration.mjs';

export function createPluginManual(options) {
    const key = options.module + '-manual';
    Shopware.Locale.extend('de-DE', { [key]: de });
    Shopware.Locale.extend('en-GB', { [key]: en });

    const manual = configure(
        options,
        (name, factory) => Shopware.Component.register(name, factory),
        async settings => {
            try {
                const { default: createPage } = await import('./page/index.js');
                return createPage({ ...settings, key });
            } catch {
                return {
                    template: '<p role="alert">{{ $tc(message) }}</p>',
                    data: () => ({ message: key + '.error' }),
                };
            }
        },
    );
    if (options.tabs !== false) {
        Shopware.Component.register(manual.tabsComponent, createTabs(manual));
    }
    return manual;
}
