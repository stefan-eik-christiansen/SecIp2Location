import metadata from '../version.json';
import template from './template.html.twig';
import './style.scss';
import { defaultLocale, fallbackLocales, catalog, loaders } from '../generated/index.generated.js';
import { direction, localeOrder, nativeName, normalizeLocale } from '../locale.mjs';
import { navigation, outline } from '../navigation.mjs';

export default function createPage({ key }) {
    return {
        template,
        compatConfig: Shopware.compatConfig,
        data() {
            return {
                labels: key,
                version: metadata.version,
                failed: false,
                notice: false,
                expanded: !window.matchMedia('(max-width: 760px)').matches,
                html: '',
                selection: '',
                requestId: 0,
                entry: '',
                actual: '',
                headings: [],
                current: -1,
                languages: Object.keys(catalog).sort().map(code => ({ code, name: code === 'de-DE' ? 'Deutsch ( Deutschland )' : code === 'en-GB' ? 'British English' : nativeName(code) })),
            };
        },
        computed: {
            requested() {
                return this.selection || normalizeLocale(this.$i18n.locale);
            },
            order() {
                return localeOrder({ manuals: catalog, defaultLocale, fallbackLocales }, this.$i18n.locale, this.selection);
            },
            language() {
                return this.order[0];
            },
            chapters() {
                return navigation(catalog, defaultLocale, this.order);
            },
            items() {
                return this.chapters.length ? this.chapters : outline(this.headings, this.entry, this.actual);
            },
            destination() {
                const { chapter, document, section } = this.$route.query;
                return JSON.stringify([this.order, chapter, document, section]);
            },
        },
        watch: {
            destination: {
                immediate: true,
                handler() {
                    this.load();
                },
            },
        },
        methods: {
            direction,
            nativeName,
            async load() {
                const request = ++this.requestId;
                const { chapter, document, section } = this.$route.query;
                const row = this.chapters.find(item => item.id === chapter);
                const locale = row?.locale || this.language;
                this.notice = Boolean(chapter && !row);
                this.failed = false;
                this.html = '';
                this.current = -1;
                this.actual = locale;
                try {
                    const { documents } = await loaders[locale]();
                    if (request !== this.requestId) return;
                    const entry = row?.entry || (!chapter && typeof document === 'string' && document);
                    this.entry = entry && Object.hasOwn(documents, entry) ? entry : catalog[locale].entry;
                    if (entry && entry !== this.entry) this.notice = true;
                    const content = documents[this.entry];
                    this.headings = content.headings;
                    this.html = content.html.replace(/(<(?:h[1-6] id|a href)="[#]?)spm-/g, '$1' + key + '-heading-');
                    const anchor = row?.anchor || (!chapter && !this.notice && section) || '';
                    await this.$nextTick();
                    if (request !== this.requestId) return;
                    const article = this.$refs.article;
                    const heading = Array.from(article.querySelectorAll('[id]')).find(el => el.id === key + '-heading-' + anchor);
                    if (anchor && !heading) this.notice = true;
                    const pane = this.$refs.pane;
                    pane.scrollTop = heading ? heading.getBoundingClientRect().top - pane.getBoundingClientRect().top + pane.scrollTop : 0;
                    this.current = this.items.findIndex(item => item.entry === this.entry && item.locale === locale &&
                        (item.anchor || '') === anchor);
                    if (article.getClientRects().length && (chapter || section || document)) (heading || article).focus({ preventScroll: true });
                } catch {
                    if (request === this.requestId) this.failed = true;
                }
            },
            async toggleContents() {
                const pane = this.$refs.pane;
                const origin = pane.getBoundingClientRect().top;
                const nodes = this.$refs.article?.querySelectorAll('h1,h2,h3,h4,h5,h6,p,li,pre,table') || [];
                const first = Array.from(nodes).find(node => node.getBoundingClientRect().bottom > origin);
                const offset = first?.getBoundingClientRect().top;
                this.expanded = !this.expanded;
                await this.$nextTick();
                if (first?.isConnected) pane.scrollTop += first.getBoundingClientRect().top - offset;
            },
            go(item) {
                if (window.matchMedia('(max-width: 760px)').matches) this.expanded = false;
                const query = { ...this.$route.query };
                for (const key of ['chapter', 'document', 'section']) delete query[key];
                if (item.id) query.chapter = item.id;
                else {
                    query.document = item.entry;
                    if (item.anchor) query.section = item.anchor;
                }
                const target = { name: this.$route.name, params: this.$route.params, query };
                if (this.$router.resolve(target).fullPath === this.$route.fullPath) {
                    this.load();
                } else {
                    this.$router.push(target);
                }
            },
            follow(event) {
                const link = event.target.closest('a[data-spm-entry]');
                if (!link) return;
                event.preventDefault();
                const { spmEntry: entry, spmAnchor: anchor } = link.dataset;
                const match = this.chapters.find(item => item.entry === entry && (item.anchor || '') === anchor);
                this.go(match || { entry, anchor });
            },
            track() {
                if (!this.$refs.article) return;
                const top = this.$refs.pane.getBoundingClientRect().top + 8;
                let active = -1;
                let nearest = -Infinity;
                const elements = new Map(Array.from(this.$refs.article.querySelectorAll('[id]'), el => [el.id, el]));
                this.items.forEach((item, index) => {
                    if (item.entry !== this.entry || item.locale !== this.actual) return;
                    const el = item.anchor ? elements.get(key + '-heading-' + item.anchor) : this.$refs.article;
                    const y = el?.getBoundingClientRect().top;
                    if (y <= top && y >= nearest) {
                        active = index;
                        nearest = y;
                    }
                });
                if (this.current >= 0 && this.items[this.current]?.anchor &&
                    this.$refs.pane.scrollTop + this.$refs.pane.clientHeight >= this.$refs.pane.scrollHeight - 1) return;
                this.current = active;
            },
        },
    };
}
