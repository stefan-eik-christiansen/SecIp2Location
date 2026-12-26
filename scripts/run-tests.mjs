import { spawnSync } from 'node:child_process';
import { readdirSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { join, resolve } from 'node:path';

const root = fileURLToPath(new URL('..', import.meta.url));
const directory = resolve(root, 'tests');
const files = readdirSync(directory).sort();
const nodeTests = files.filter((name) => name.endsWith('Test.cjs'));
const phpTests = files.filter((name) => name.endsWith('Test.php'));

function run(command, args) {
    const result = spawnSync(command, args, {
        cwd: root,
        stdio: 'inherit',
        encoding: 'utf8',
    });

    if (result.error) {
        console.error(`${command} could not be started: ${result.error.message}`);
        process.exitCode = 1;
        return;
    }

    if (result.status !== 0) {
        process.exitCode = result.status || 1;
    }
}

run(process.execPath, ['--test', ...nodeTests.map((name) => join(directory, name))]);

for (const name of phpTests) {
    run('php', [join(directory, name)]);
}
