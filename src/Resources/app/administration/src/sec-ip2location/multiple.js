import { createConfiguredSlot } from './cms-slot-defaults';
import blockTemplate from './templates/sw-cms-block-sec-ip2location-multiple.html.twig';
import previewTemplate from './templates/sw-cms-preview-sec-ip2location-multiple.html.twig';
import multipleSettingsTemplate from './templates/sw-cms-el-sec-ip2location-multiple-settings.html.twig';
import multipleConfigTemplate from './templates/sw-cms-el-config-sec-ip2location-multiple-settings.html.twig';
import locationSettingsTemplate from './templates/sw-cms-el-sec-ip2location-location-settings.html.twig';
import locationConfigTemplate from './templates/sw-cms-el-config-sec-ip2location-location-settings.html.twig';

const { Mixin } = Shopware;
const MAX_LOCATIONS = 15;

const slotByName = (block, name) => {
    const slots = block?.slots;
    return slots?.getSlot?.(name) || slots?.find?.((slot) => slot.slot === name);
};

Shopware.Component.register('sw-cms-block-sec-ip2location-multiple', {
    template: blockTemplate,
    compatConfig: Shopware.compatConfig,
    props: {
        block: {
            type: Object,
            required: false,
            default: null,
        },
    },
    computed: {
        locationCount() {
            const value = Number(slotByName(this.block, 'settings')?.config?.locationCount?.value ?? 1);
            return Number.isFinite(value) ? Math.min(MAX_LOCATIONS, Math.max(1, Math.trunc(value))) : 1;
        },
        outsideVisible() {
            return slotByName(this.block, 'settings')?.config?.outsideMode?.value !== 'hide';
        },
    },
    methods: {
        locationEnabled(index) {
            return index <= this.locationCount;
        },
        locationVisible(index) {
            return slotByName(this.block, `location-settings-${index}`)?.config?.insideMode?.value !== 'hide';
        },
        getLocationCountField() {
            return slotByName(this.block, 'settings')?.config?.locationCount;
        },
        updateLocationCount(nextCount) {
            const field = this.getLocationCountField();
            if (!field) {
                return;
            }

            field.value = Math.max(1, Math.min(MAX_LOCATIONS, nextCount));
            this.$emit('block-update', this.block);
        },
        addLocation() {
            if (this.locationCount < MAX_LOCATIONS) {
                this.updateLocationCount(this.locationCount + 1);
            }
        },
        copySlotContent(target, source) {
            if (!target || !source) {
                return;
            }

            // Keep each cms_slot entity and its ID; move only editable content.
            const cloneDeep = Shopware.Utils.object.cloneDeep;
            target.type = source.type;
            target.config = cloneDeep(source.config || {});
            target.data = cloneDeep(source.data ?? null);
            target.customFields = cloneDeep(source.customFields ?? null);
        },
        swapSlotContent(first, second) {
            // Swap editable data, not persistent CMS slot identities.
            const cloneDeep = Shopware.Utils.object.cloneDeep;
            const snapshot = {
                type: first.type,
                config: cloneDeep(first.config || {}),
                data: cloneDeep(first.data ?? null),
                customFields: cloneDeep(first.customFields ?? null),
            };

            this.copySlotContent(first, second);
            this.copySlotContent(second, snapshot);
        },
        moveLocation(index, direction) {
            const target = index + direction;
            if (!Number.isInteger(index) || ![-1, 1].includes(direction) ||
                index < 1 || index > this.locationCount ||
                target < 1 || target > this.locationCount) {
                return;
            }

            const settings = slotByName(this.block, `location-settings-${index}`);
            const otherSettings = slotByName(this.block, `location-settings-${target}`);
            const content = slotByName(this.block, `inside-${index}`);
            const otherContent = slotByName(this.block, `inside-${target}`);

            if (!settings || !otherSettings || !content || !otherContent) {
                return;
            }

            this.swapSlotContent(settings, otherSettings);
            this.swapSlotContent(content, otherContent);
            this.$emit('block-update', this.block);
        },
        resetLocation(index) {
            const cmsService = Shopware.Service('cmsService');
            const cloneDeep = Shopware.Utils.object.cloneDeep;
            const settings = slotByName(this.block, `location-settings-${index}`);
            const content = slotByName(this.block, `inside-${index}`);

            if (settings) {
                settings.type = 'sec-ip2location-location-settings';
                settings.config = cloneDeep(cmsService.getCmsElementConfigByName(settings.type)?.defaultConfig || {});
                settings.data = null;
                settings.customFields = null;
            }
            if (content) {
                content.type = 'text';
                content.config = cloneDeep(cmsService.getCmsElementConfigByName('text')?.defaultConfig || {});
                content.data = null;
                content.customFields = null;
            }
        },
        removeLocation(index) {
            const count = this.locationCount;
            if (count <= 1 || index < 1 || index > count) {
                return;
            }

            // Compact both slot pairs without changing persistent cms_slot IDs.
            for (let cursor = index; cursor < count; cursor += 1) {
                this.copySlotContent(
                    slotByName(this.block, `location-settings-${cursor}`),
                    slotByName(this.block, `location-settings-${cursor + 1}`),
                );
                this.copySlotContent(
                    slotByName(this.block, `inside-${cursor}`),
                    slotByName(this.block, `inside-${cursor + 1}`),
                );
            }
            this.resetLocation(count);
            this.updateLocationCount(count - 1);
        },
    },
});

Shopware.Component.register('sw-cms-preview-sec-ip2location-multiple', {
    template: previewTemplate,
    compatConfig: Shopware.compatConfig,
});

Shopware.Component.register('sw-cms-el-sec-ip2location-multiple-settings', {
    template: multipleSettingsTemplate,
    compatConfig: Shopware.compatConfig,
    mixins: [Mixin.getByName('cms-element')],
    created() {
        this.initElementConfig('sec-ip2location-multiple-settings');
    },
});

Shopware.Component.register('sw-cms-el-config-sec-ip2location-multiple-settings', {
    template: multipleConfigTemplate,
    compatConfig: Shopware.compatConfig,
    emits: ['element-update'],
    mixins: [Mixin.getByName('cms-element')],
    computed: {
        matchOptions() {
            return [
                { value: 'all', label: this.$tc('sec-ip2location.cms.matchAll') },
                { value: 'nearest', label: this.$tc('sec-ip2location.cms.matchNearest') },
                { value: 'first', label: this.$tc('sec-ip2location.cms.matchFirst') },
            ];
        },
        modeOptions() {
            return [
                { value: 'show', label: this.$tc('sec-ip2location.cms.showElement') },
                { value: 'hide', label: this.$tc('sec-ip2location.cms.hideBlock') },
            ];
        },
        locationCount() {
            const count = Number(this.element.config.locationCount.value);
            return Number.isFinite(count) ? Math.min(MAX_LOCATIONS, Math.max(1, Math.trunc(count))) : 1;
        },
    },
    created() {
        this.initElementConfig('sec-ip2location-multiple-settings');
    },
    methods: {
        changeCount(delta) {
            this.element.config.locationCount.value = Math.max(1, Math.min(MAX_LOCATIONS, this.locationCount + delta));
            this.onConfigChange();
        },
        onConfigChange() {
            this.element.config.locationCount.value = this.locationCount;
            const height = Number(this.element.config.placeholderHeight.value);
            this.element.config.placeholderHeight.value = Number.isFinite(height)
                ? Math.min(1000, Math.max(0, Math.trunc(height))) : 0;
            this.$emit('element-update', this.element);
        },
    },
});

Shopware.Component.register('sw-cms-el-sec-ip2location-location-settings', {
    template: locationSettingsTemplate,
    compatConfig: Shopware.compatConfig,
    mixins: [Mixin.getByName('cms-element')],
    created() {
        this.initElementConfig('sec-ip2location-location-settings');
    },
});

Shopware.Component.register('sw-cms-el-config-sec-ip2location-location-settings', {
    template: locationConfigTemplate,
    compatConfig: Shopware.compatConfig,
    emits: ['element-update'],
    mixins: [Mixin.getByName('cms-element')],
    computed: {
        modeOptions() {
            return [
                { value: 'show', label: this.$tc('sec-ip2location.cms.showElement') },
                { value: 'hide', label: this.$tc('sec-ip2location.cms.hideLocation') },
            ];
        },
    },
    created() {
        this.initElementConfig('sec-ip2location-location-settings');
    },
    methods: {
        onConfigChange() {
            this.$emit('element-update', this.element);
        },
    },
});

Shopware.Service('cmsService').registerCmsElement({
    name: 'sec-ip2location-multiple-settings',
    label: 'sec-ip2location.cms.multiSettingsLabel',
    component: 'sw-cms-el-sec-ip2location-multiple-settings',
    configComponent: 'sw-cms-el-config-sec-ip2location-multiple-settings',
    previewComponent: 'sw-cms-el-preview-sec-ip2location-settings',
    hidden: true,
    removable: false,
    defaultConfig: {
        locationCount: { source: 'static', value: 1 },
        matchMode: { source: 'static', value: 'all' },
        outsideMode: { source: 'static', value: 'show' },
        placeholderHeight: { source: 'static', value: 0 },
    },
});

Shopware.Service('cmsService').registerCmsElement({
    name: 'sec-ip2location-location-settings',
    label: 'sec-ip2location.cms.locationSettingsLabel',
    component: 'sw-cms-el-sec-ip2location-location-settings',
    configComponent: 'sw-cms-el-config-sec-ip2location-location-settings',
    previewComponent: 'sw-cms-el-preview-sec-ip2location-settings',
    hidden: true,
    removable: false,
    defaultConfig: {
        latitude: { source: 'static', value: 0 },
        longitude: { source: 'static', value: 0 },
        radius: { source: 'static', value: 25 },
        insideMode: { source: 'static', value: 'show' },
    },
});

const locationSlots = {};
for (let index = 1; index <= MAX_LOCATIONS; index += 1) {
    locationSlots[`location-settings-${index}`] = createConfiguredSlot('sec-ip2location-location-settings');
    locationSlots[`inside-${index}`] = createConfiguredSlot('text');
}

Shopware.Service('cmsService').registerCmsBlock({
    name: 'sec-ip2location-multiple',
    label: 'sec-ip2location.cms.multiBlockLabel',
    category: 'sec-elements',
    component: 'sw-cms-block-sec-ip2location-multiple',
    previewComponent: 'sw-cms-preview-sec-ip2location-multiple',
    defaultConfig: {
        marginBottom: '0',
        marginLeft: '0',
        marginRight: '0',
        marginTop: '0',
        sizingMode: 'boxed',
    },
    slots: {
        settings: createConfiguredSlot('sec-ip2location-multiple-settings'),
        ...locationSlots,
        outside: createConfiguredSlot('text'),
    },
});
