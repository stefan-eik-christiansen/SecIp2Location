export function createConfiguredSlot(type) {
    const cmsElement = Shopware.Service('cmsService').getCmsElementConfigByName(type);
    const defaultConfig = cmsElement?.defaultConfig || {};

    return {
        type,
        default: {
            config: Shopware.Utils.object.cloneDeep(defaultConfig),
        },
    };
}
