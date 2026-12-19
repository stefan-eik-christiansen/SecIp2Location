import sidebarTemplate from './templates/sw-cms-sidebar-sec-elements.html.twig';

// Keep the native Shopware CMS block list; only expose the shared SEC category as a tree.
Shopware.Component.override('sw-cms-sidebar', {
    template: sidebarTemplate,
    data() {
        return {
            secElementsExpanded: true,
        };
    },
    computed: {
        secElementsBlocks() {
            const available = Object.values(this.cmsBlocks || {});
            const collator = new Intl.Collator(Shopware.Store.get('session')?.currentLocale || undefined);

            return available
                .filter((block) => block && block.category === 'sec-elements' && !block.hidden)
                .sort((left, right) => {
                    const leftLabel = left.label ? this.$tc(left.label) : left.name;
                    const rightLabel = right.label ? this.$tc(right.label) : right.name;

                    return collator.compare(leftLabel || '', rightLabel || '');
                });
        },
    },
    methods: {
        toggleSecElements() {
            this.secElementsExpanded = !this.secElementsExpanded;
        },
    },
});
