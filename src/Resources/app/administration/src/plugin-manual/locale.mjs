export function normalizeLocale(value) {
    if (typeof value !== 'string') return '';
    const match = /^([a-z]{2,3})(?:-([a-z]{4}))?(?:-([a-z]{2}|[0-9]{3}))?$/i.exec(value);
    if (!match) return '';
    const [, language, script, region] = match;
    return [
        language.toLowerCase(),
        script && script[0].toUpperCase() + script.slice(1).toLowerCase(),
        region?.toUpperCase(),
    ].filter(Boolean).join('-');
}

export function localeOrder({ manuals, defaultLocale, fallbackLocales = [] }, ui, selection) {
    const keys = Object.keys(manuals).sort();
    const explicit = normalizeLocale(selection);
    const requested = keys.includes(explicit) ? explicit : normalizeLocale(ui);
    const result = new Set();
    function add(locale) {
        if (keys.includes(locale)) result.add(locale);
    }
    if (requested) {
        const [language, second] = requested.split('-');
        const script = second?.length === 4 ? second : '';
        add(requested);
        if (script) add(language + '-' + script);
        add(language);
        for (const key of [defaultLocale, ...keys]) {
            const [otherLanguage, other] = key.split('-');
            if (otherLanguage !== language) continue;
            if (script && other?.length === 4 && other !== script) continue;
            add(key);
        }
    }
    fallbackLocales.forEach(add);
    add(defaultLocale);
    return [...result];
}

export function nativeName(locale) {
    try {
        return new Intl.DisplayNames([locale], { type: 'language' }).of(locale) || locale;
    } catch {
        return locale;
    }
}

export function direction(locale) {
    try {
        const language = new Intl.Locale(locale);
        const info = language.getTextInfo?.() ?? language.textInfo;
        return info?.direction || 'auto';
    } catch {
        return 'auto';
    }
}

export function chapterFor(manuals, order, id) {
    function lookup(list) {
        for (const item of list ?? []) {
            if (item.id === id) return item;
            const nested = lookup(item.children);
            if (nested) return nested;
        }
    }
    for (const locale of order) {
        const chapter = lookup(manuals[locale]?.chapters);
        if (chapter) return { locale, chapter };
    }
    return null;
}
