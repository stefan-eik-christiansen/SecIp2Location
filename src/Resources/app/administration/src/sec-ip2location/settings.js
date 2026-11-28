import settingsTemplate from './templates/sw-cms-el-sec-ip2location-settings.html.twig';
import configTemplate from './templates/sw-cms-el-config-sec-ip2location-settings.html.twig';
import previewTemplate from './templates/sw-cms-el-preview-sec-ip2location-settings.html.twig';

const { Mixin } = Shopware;

Shopware.Component.register('sw-cms-el-sec-ip2location-settings', {
    template: settingsTemplate,
    compatConfig: Shopware.compatConfig,
    mixins: [Mixin.getByName('cms-element')],
    created() {
        this.initElementConfig('sec-ip2location-settings');
    },
});

Shopware.Component.register('sw-cms-el-preview-sec-ip2location-settings', {
    template: previewTemplate,
    compatConfig: Shopware.compatConfig,
});

Shopware.Component.register('sw-cms-el-config-sec-ip2location-settings', {
    template: configTemplate,
    compatConfig: Shopware.compatConfig,
    emits: ['element-update'],
    mixins: [Mixin.getByName('cms-element')],
    computed: {
        modeOptions() {
            return [
                { value: 'show', label: this.$tc('sec-ip2location.cms.showElement') },
                { value: 'hide', label: this.$tc('sec-ip2location.cms.hideBlock') },
            ];
        },
    },
    created() {
        this.initElementConfig('sec-ip2location-settings');
    },
    methods: {
        onConfigChange() {
            this.$emit('element-update', this.element);
        },
    },
});

Shopware.Service('cmsService').registerCmsElement({
    name: 'sec-ip2location-settings',
    label: 'sec-ip2location.cms.elementLabel',
    component: 'sw-cms-el-sec-ip2location-settings',
    configComponent: 'sw-cms-el-config-sec-ip2location-settings',
    previewComponent: 'sw-cms-el-preview-sec-ip2location-settings',
    hidden: true,
    removable: false,
    defaultConfig: {
        latitude: { source: 'static', value: 0 },
        longitude: { source: 'static', value: 0 },
        radius: { source: 'static', value: 25 },
        insideMode: { source: 'static', value: 'show' },
        outsideMode: { source: 'static', value: 'hide' },
    },
});
