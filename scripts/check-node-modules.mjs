// Refuses a build from node_modules that no longer match package-lock.json, because the committed dist/
// must equal what CI builds after `npm ci`. npm records what it installed in node_modules/.package-lock.json.
import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('..', import.meta.url));

function packages(file) {
    try {
        return JSON.parse(readFileSync(root + file, 'utf8')).packages ?? {};
    } catch {
        return null;
    }
}

/** @returns {string[]} One line per package that is missing, extra or at another version. */
export function staleness(locked, installed) {
    const problems = [];
    for (const [path, entry] of Object.entries(locked)) {
        if (path === '' || !path.startsWith('node_modules/') || entry.link) continue;
        const actual = installed[path];
        if (!actual) {
            // Optional packages for other platforms (native binaries) are never installed here.
            if (!entry.optional && !entry.devOptional) problems.push(`missing ${path.slice(13)}@${entry.version}`);
        } else if (actual.version !== entry.version) {
            problems.push(`${path.slice(13)} is ${actual.version}, lock has ${entry.version}`);
        }
    }
    for (const path of Object.keys(installed)) {
        if (path.startsWith('node_modules/') && !(path in locked)) problems.push(`extra ${path.slice(13)}`);
    }
    return problems;
}

if (process.argv[1] === fileURLToPath(import.meta.url)) {
    const locked = packages('package-lock.json');
    const installed = packages('node_modules/.package-lock.json');
    const problems = !locked ? ['package-lock.json is unreadable'] : !installed ? ['node_modules is not installed'] : staleness(locked, installed);
    if (problems.length) {
        console.error(`node_modules does not match package-lock.json, so the build would differ from CI:\n  ${problems.slice(0, 10).join('\n  ')}${problems.length > 10 ? `\n  … ${problems.length - 10} more` : ''}\nRun npm ci, then build again.`);
        process.exit(1);
    }
}
