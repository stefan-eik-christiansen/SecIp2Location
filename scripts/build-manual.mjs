import { mkdir, readFile, readdir, unlink, writeFile } from 'node:fs/promises';
import { join } from 'node:path';
import { fileURLToPath } from 'node:url';
import Ajv from 'ajv/dist/2020.js';
import addFormats from 'ajv-formats';
import { collect } from './documents.mjs';

const root = fileURLToPath(new URL('../', import.meta.url));
const docs = join(root, 'docs');
const output = join(root, 'src/Resources/app/administration/src/plugin-manual/generated');
const read = path => readFile(path, 'utf8');
const ajv = new Ajv({ allErrors: true });
addFormats(ajv);
const validate = ajv.compile(JSON.parse(await read(new URL('./manual.schema.json', import.meta.url))));
const manifest = JSON.parse(await read(join(docs, 'manual.json')));
if (!validate(manifest)) throw Error(ajv.errorsText(validate.errors));
if (!Object.hasOwn(manifest.manuals, manifest.defaultLocale)) throw Error('Missing default locale');
const fallbackLocales = manifest.fallbackLocales ?? [];
if (fallbackLocales.some(locale => !Object.hasOwn(manifest.manuals, locale))) {
    throw Error('Unknown fallback locale');
}
if (fallbackLocales.includes(manifest.defaultLocale) && fallbackLocales.at(-1) !== manifest.defaultLocale) {
    throw Error('Default locale must be last in fallbackLocales');
}

const files = new Map();
const loaders = [];
const catalog = {};
for (const locale of Object.keys(manifest.manuals).sort()) {
    const { entry, chapters = [] } = manifest.manuals[locale];
    catalog[locale] = { entry, chapters };
    const documents = await collect(docs, catalog[locale]);
    const name = locale + '.generated.js';
    files.set(name, [
        'export const documents = ' + JSON.stringify(documents) + ';',
        'export default documents[' + JSON.stringify(entry) + '].html;',
        '',
    ].join('\n'));
    loaders.push("    '" + locale + "': () => import('./" + name + "'),");
}
files.set('index.generated.js', [
    'export const defaultLocale = ' + JSON.stringify(manifest.defaultLocale) + ';',
    'export const fallbackLocales = ' + JSON.stringify(fallbackLocales) + ';',
    'export const catalog = ' + JSON.stringify(catalog) + ';',
    'export const loaders = {',
    ...loaders,
    '};',
    'export const manuals = Object.fromEntries(Object.entries(loaders).map(([key, load]) => [key, () => load().then(module => module.default)]));',
    '',
].join('\n'));

const existing = await readdir(output).catch(error => {
    if (error.code === 'ENOENT') return [];
    throw error;
});
const obsolete = existing.filter(name => /^[a-z]{2,3}(?:-[A-Za-z0-9]+)*\.generated\.js$/.test(name) && !files.has(name));
if (process.argv.includes('--check')) {
    if (obsolete.length) throw Error('Obsolete modules: ' + obsolete.join(', '));
    for (const [name, content] of files) {
        if (!existing.includes(name) || await read(join(output, name)) !== content) {
            throw Error('Run npm run build:manual to update ' + name);
        }
    }
    console.log('Manual modules are up to date.');
} else {
    await mkdir(output, { recursive: true });
    for (const [name, content] of files) await writeFile(join(output, name), content);
    for (const name of obsolete) await unlink(join(output, name));
    console.log('Built manuals: ' + Object.keys(manifest.manuals).join(', '));
}
