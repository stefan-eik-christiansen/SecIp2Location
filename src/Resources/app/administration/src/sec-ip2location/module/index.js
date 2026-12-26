import template from '../templates/sw-sec-ip2location-settings.html.twig';
import manualTemplate from '../templates/sw-sec-ip2location-manual.html.twig';
import manualHtml from '../manual-content.generated.js';

Shopware.Component.register('sw-sec-ip2location-settings', {
    template,
    compatConfig: Shopware.compatConfig,
    mixins: [Shopware.Mixin.getByName('notification')],
    inject: ['secIp2LocationApiStatus', 'acl'],
    data() {
        return {
            isSaving: false,
            isResetting: false,
            isStatusLoading: false,
            apiStatus: null,
        };
    },
    created() {
        this.loadApiStatus();
    },
    computed: {
        canResetApiStatus() {
            return this.acl.can('system_config:update');
        },
        isApiStatusAvailable() {
            return this.apiStatus !== null && this.apiStatus.available !== false;
        },
        statusExpiresAt() {
            if (!this.apiStatus || !this.apiStatus.expiresAt) {
                return null;
            }

            return new Date(this.apiStatus.expiresAt * 1000).toLocaleString();
        },
    },
    methods: {
        async loadApiStatus() {
            this.isStatusLoading = true;
            try {
                this.apiStatus = await this.secIp2LocationApiStatus.status();
                if (!this.apiStatus || typeof this.apiStatus !== 'object') {
                    throw new Error('invalid_status_response');
                }
            } catch (error) {
                const httpStatus = Number(error?.response?.status || error?.status || 0);
                this.apiStatus = {
                    available: false,
                    active: false,
                    reason: 'request_failed',
                    httpStatus: httpStatus >= 400 && httpStatus < 600 ? httpStatus : null,
                };
                this.createNotificationError({ message: this.$tc('sec-ip2location.module.statusLoadError') });
            } finally {
                this.isStatusLoading = false;
            }
        },
        async resetApiStatus() {
            if (!this.canResetApiStatus || this.isResetting || !this.isApiStatusAvailable || !this.apiStatus.active) {
                return;
            }

            this.isResetting = true;
            try {
                const result = await this.secIp2LocationApiStatus.reset();
                if (!result || result.available === false) {
                    throw new Error('reset_unavailable');
                }
                this.apiStatus = result;
                this.createNotificationSuccess({ message: this.$tc('sec-ip2location.module.statusResetSuccess') });
            } catch (error) {
                this.createNotificationError({ message: this.$tc('sec-ip2location.module.statusResetError') });
            } finally {
                this.isResetting = false;
            }
        },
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
                await this.loadApiStatus();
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
    extensionEntryRoute: {
        extensionName: 'SecIp2Location',
        route: 'sec.ip2location.index',
    },
    settingsItem: [{
        group: 'plugins',
        icon: 'regular-globe',
        name: 'IP2Location',
        to: 'sec.ip2location.index',
        label: 'sec-ip2location.module.title',
    }],
});
