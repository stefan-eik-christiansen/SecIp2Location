import { chapterFor } from './locale.mjs';

export function navigation(catalog, defaultLocale, order) {
    const rows = [];
    const baseline = new Set();
    function visit(items = [], depth = 0, supplement = false) {
        for (const item of items) {
            if (!supplement) baseline.add(item.id);
            const include = !supplement || !baseline.has(item.id);
            if (include) {
                const { locale, chapter } = chapterFor(catalog, order, item.id);
                rows.push({ ...chapter, locale, depth, supplement });
            }
            visit(item.children, depth + Number(include), supplement);
        }
    }
    visit(catalog[defaultLocale].chapters);
    if (order[0] !== defaultLocale) visit(catalog[order[0]].chapters, 0, true);
    return rows;
}

export function outline(headings, entry, locale) {
    const rows = [];
    let parent = false;
    for (const { level, anchor, title } of headings) {
        if (level !== 2 && level !== 3) continue;
        rows.push({ anchor, title, entry, locale, depth: Number(level === 3 && parent) });
        if (level === 2) parent = true;
    }
    return rows.length >= 2 ? rows : [];
}
