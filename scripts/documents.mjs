import { readFile, realpath } from 'node:fs/promises';
import { join, posix, sep } from 'node:path';
import MarkdownIt from 'markdown-it';

export function render(markdown, entry) {
    const md = new MarkdownIt({ html: false, linkify: false, typographer: false });
    const links = [];
    const headings = [];
    const used = new Set();
    md.renderer.rules.image = () => { throw Error('Images are not supported yet'); };
    md.renderer.rules.link_open = (tokens, index, options, env, self) => {
        const link = tokens[index];
        const href = link.attrGet('href');
        if (/^https:\/\//i.test(href)) {
            link.attrSet('target', '_blank');
            link.attrSet('rel', 'noopener noreferrer');
        } else {
            const [file, ...parts] = href.split('#');
            const path = decodeURIComponent(file);
            const anchor = decodeURIComponent(parts.join('#'));
            const target = path ? posix.join(posix.dirname(entry), path) : entry;
            if (/^(\/|[a-z]+:)|[\\?#\0]/i.test(path) || target.startsWith('../') || !target.endsWith('.md')) {
                throw Error('Invalid local link: ' + href);
            }
            links.push({ entry: target, anchor });
            link.attrSet('href', '#spm-' + encodeURIComponent(anchor));
            link.attrSet('data-spm-entry', target);
            link.attrSet('data-spm-anchor', anchor);
        }
        return self.renderToken(tokens, index, options);
    };
    const tokens = md.parse(markdown, {});
    for (const [i, token] of tokens.entries()) {
        if (token.type !== 'heading_open') continue;
        const title = tokens[i + 1].children.map(t => t.type === 'text' || t.type === 'code_inline' ? t.content : '').join('').trim();
        const base = title.toLowerCase().replace(/[^\p{L}\p{M}\p{N}_ -]/gu, '').replaceAll(' ', '-') || 'section';
        let anchor = base;
        let n = 0;
        while (used.has(anchor)) anchor = base + '-' + ++n;
        used.add(anchor);
        token.attrSet('id', 'spm-' + anchor);
        token.attrSet('tabindex', '-1');
        headings.push({ title: title || anchor, anchor, level: Number(token.tag.slice(1)) });
    }
    const html = md.renderer.render(tokens, md.options, {});
    return { html, headings, links };
}

export async function collect(docs, manual) {
    const targets = [{ entry: manual.entry }];
    const ids = new Set();
    function visit(chapters = []) {
        for (const chapter of chapters) {
            if (ids.has(chapter.id)) throw Error('Duplicate chapter ID: ' + chapter.id);
            ids.add(chapter.id);
            targets.push(chapter);
            visit(chapter.children);
        }
    }
    visit(manual.chapters);
    const documents = Object.create(null);
    for (const { entry, anchor } of targets) {
        if (!documents[entry]) {
            const source = await realpath(join(docs, entry));
            if (!source.startsWith(docs + sep)) throw Error('Entry outside docs');
            const markdown = await readFile(source, 'utf8');
            if (!markdown.trim()) throw Error('Empty manual: ' + entry);
            const { html, headings, links } = render(markdown, entry);
            documents[entry] = { html, headings };
            targets.push(...links);
        }
        if (anchor && !documents[entry].headings.some(item => item.anchor === anchor)) {
            throw Error('Missing anchor: ' + entry + '#' + anchor);
        }
    }
    return documents;
}
