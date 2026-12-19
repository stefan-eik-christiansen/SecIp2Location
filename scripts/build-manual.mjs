import { readFile, mkdir, writeFile } from 'node:fs/promises';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import MarkdownIt from 'markdown-it';

const pluginRoot = fileURLToPath(new URL('../', import.meta.url));
const sourcePath = resolve(pluginRoot, 'docs/de-DE/manual.md');
const targetPath = resolve(
    pluginRoot,
    'src/Resources/app/administration/src/sec-ip2location/manual-content.generated.js'
);

const markdown = await readFile(sourcePath, 'utf8');
const renderer = new MarkdownIt({
    html: false,
    linkify: false,
    typographer: false,
});

const originalLinkOpen = renderer.renderer.rules.link_open || (
    (tokens, index, options, environment, instance) => instance.renderToken(tokens, index, options)
);

renderer.renderer.rules.link_open = (tokens, index, options, environment, instance) => {
    tokens[index].attrSet('target', '_blank');
    tokens[index].attrSet('rel', 'noopener noreferrer');

    return originalLinkOpen(tokens, index, options, environment, instance);
};

const html = renderer.render(markdown);
const generated = [
    '// Generated from docs/de-DE/manual.md. Do not edit manually.',
    `export default ${JSON.stringify(html)};`,
    '',
].join('\n');

if (process.argv.includes('--check')) {
    const existing = await readFile(targetPath, 'utf8').catch(() => null);

    if (existing !== generated) {
        process.stderr.write('Die Anleitung ist nicht aktuell. Bitte npm run build:manual ausführen.\n');
        process.exitCode = 1;
    } else {
        process.stdout.write('Die generierte Anleitung ist aktuell.\n');
    }
} else {
    await mkdir(dirname(targetPath), { recursive: true });
    await writeFile(targetPath, generated, 'utf8');
    process.stdout.write('Die Anleitung wurde für die Administration generiert.\n');
}
