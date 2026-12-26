import template from './tabs.html.twig';
import metadata from './version.json';
import './tabs.scss';

export function createTabs(manual) {
    return {
        template,
        compatConfig: Shopware.compatConfig,
        inject: ['acl'],
        emits: ['tab-change'],
        data() {
            const activeTab = manual.initialTab(this.$route, this.acl);
            return {
                activeTab,
                component: manual.component,
                manualLoaded: activeTab === 'manual',
                version: metadata.version,
            };
        },
        computed: {
            canReadManual() {
                return manual.canRead(this.acl);
            },
            tabs() {
                const items = [{ name: 'settings', label: this.$tc(this.component + '.settings') }];
                if (this.canReadManual) items.push({ name: 'manual', label: this.$tc(this.component + '.action') });
                return items;
            },
        },
        created() {
            this.$emit('tab-change', this.activeTab);
        },
        mounted() {
            const { workspace } = this.$refs;
            const page = workspace.closest('.sw-page');
            const title = page?.querySelector('.smart-bar__header h2, .smart-bar__header h1') || page?.querySelector('.smart-bar__header');
            if (!title) return;
            const align = () => {
                const start = title.getBoundingClientRect().left - workspace.getBoundingClientRect().left;
                workspace.style.setProperty('--spm-start', Math.max(0, start) + 'px');
            };
            align();
            this.spmObserver = new ResizeObserver(align);
            this.spmObserver.observe(workspace);
            this.spmObserver.observe(title);
            this.spmObserver.observe(page);
        },
        beforeUnmount() {
            this.spmObserver?.disconnect();
        },
        methods: {
            selectTab(name) {
                this.activeTab = name === 'manual' && this.canReadManual ? 'manual' : 'settings';
                if (this.activeTab === 'manual') this.manualLoaded = true;
                this.$emit('tab-change', this.activeTab);
            },
        },
    };
}
