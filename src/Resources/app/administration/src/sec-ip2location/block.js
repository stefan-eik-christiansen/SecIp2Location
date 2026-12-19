import { createConfiguredSlot } from './cms-slot-defaults';
import blockTemplate from './templates/sw-cms-block-sec-ip2location.html.twig';
import previewTemplate from './templates/sw-cms-preview-sec-ip2location.html.twig';

Shopware.Component.register('sw-cms-block-sec-ip2location', {
    template: blockTemplate,
    compatConfig: Shopware.compatConfig,
    props: {
        block: {
            type: Object,
            required: false,
            default: null,
        },
    },
    methods: {
        branchVisible(name) {
            // Block data is optional in Shopware's CMS block renderer.
            // If it is unavailable, keep slots editable rather than rendering an empty block.
            const slots = this.block?.slots;
            const settings = slots?.getSlot?.('settings')
                || slots?.find?.((slot) => slot.slot === 'settings');
            const field = name === 'inside' ? 'insideMode' : 'outsideMode';

            return settings?.config?.[field]?.value !== 'hide';
        },
    },
});

Shopware.Component.register('sw-cms-preview-sec-ip2location', {
    template: previewTemplate,
    compatConfig: Shopware.compatConfig,
});

Shopware.Service('cmsService').registerCmsBlock({
    name: 'sec-ip2location',
    label: 'sec-ip2location.cms.blockLabel',
    category: 'sec-elements',
    component: 'sw-cms-block-sec-ip2location',
    previewComponent: 'sw-cms-preview-sec-ip2location',
    defaultConfig: {
        marginBottom: '0',
        marginLeft: '0',
        marginRight: '0',
        marginTop: '0',
        sizingMode: 'boxed',
    },
    slots: {
        settings: createConfiguredSlot('sec-ip2location-settings'),
        inside: createConfiguredSlot('text'),
        outside: createConfiguredSlot('text'),
    },
});
