import template from '../templates/sw-sec-ip2location-settings.html.twig';
import manualTemplate from '../templates/sw-sec-ip2location-manual.html.twig';
import manualHtml from '../manual-content.generated.js';

Shopware.Component.register('sw-sec-ip2location-settings', {
    template,
    compatConfig: Shopware.compatConfig,
    mixins: [Shopware.Mixin.getByName('notification')],
    data() {
        return {
            isSaving: false,
        };
    },
    methods: {
        openManual() {
            this.$router.push({ name: 'sec.ip2location.manual' });
        },
        async save() {
            if (this.isSaving || !this.$refs.systemConfig) {
                return;
            }

            this.isSaving = true;
            try {
                await this.$refs.systemConfig.saveAll();
                this.createNotificationSuccess({
                    message: this.$tc('sec-ip2location.module.saveSuccess'),
                });
            } catch (error) {
                this.createNotificationError({
                    message: this.$tc('sec-ip2location.module.saveError'),
                });
            } finally {
                this.isSaving = false;
            }
        },
    },
});

Shopware.Component.register('sw-sec-ip2location-manual', {
    template: manualTemplate,
    compatConfig: Shopware.compatConfig,
    data() {
        return {
            manualHtml,
        };
    },
    methods: {
        openSettings() {
            this.$router.push({ name: 'sec.ip2location.index' });
        },
    },
});

Shopware.Module.register('sec-ip2location', {
    type: 'plugin',
    name: 'IP2Location',
    title: 'sec-ip2location.module.title',
    description: 'sec-ip2location.module.description',
    color: '#64748b',
    icon: 'regular-globe',
    routes: {
        index: {
            component: 'sw-sec-ip2location-settings',
            path: 'index',
        },
        manual: {
            component: 'sw-sec-ip2location-manual',
            path: 'manual',
            meta: {
                parentPath: 'sec.ip2location.index',
            },
        },
    },
    settingsItem: [{
        group: 'plugins',
        icon: 'regular-globe',
        name: 'IP2Location',
        to: 'sec.ip2location.index',
        label: 'sec-ip2location.module.title',
    }],
});
