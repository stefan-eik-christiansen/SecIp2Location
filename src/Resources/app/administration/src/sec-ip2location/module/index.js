import template from '../templates/sw-sec-ip2location-settings.html.twig';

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
    },
    settingsItem: [{
        group: 'plugins',
        icon: 'regular-globe',
        name: 'IP2Location',
        to: 'sec.ip2location.index',
        label: 'sec-ip2location.module.title',
    }],
});
