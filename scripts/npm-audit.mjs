import { spawnSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { pathToFileURL } from 'node:url';

const exception = {
    name: 'braces',
    url: 'https://github.com/advisories/GHSA-vfj7-8cjw-p6xm',
    version: '3.0.3',
    expires: '2026-11-17T00:00:00Z',
};

export function assessAudit(report, lock, now = new Date()) {
    if (report.error || !report.vulnerabilities || !report.metadata || !lock.packages) {
        throw new Error('Security audit did not return a complete report.');
    }
    const vulnerabilities = report.vulnerabilities;
    function buildOnlyException(name, visited = new Set()) {
        const item = vulnerabilities[name];
        if (!item || visited.has(name) || now >= new Date(exception.expires)) return false;
        const next = new Set([...visited, name]);
        if (!item.nodes?.length || !item.nodes.every(node => lock.packages[node]?.dev === true)) return false;
        return item.via?.length > 0 && item.via.every(via => {
            if (typeof via === 'string') return buildOnlyException(via, next);
            return name === exception.name && via.name === exception.name && via.url === exception.url
                && item.nodes.every(node => lock.packages[node].version === exception.version);
        });
    }
    const blocking = [];
    const deferred = [];
    for (const [name, item] of Object.entries(vulnerabilities)) {
        if (['info', 'low'].includes(item.severity)) continue;
        (buildOnlyException(name) ? deferred : blocking).push(name);
    }
    return { blocking, deferred };
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
    try {
        if (!process.env.npm_execpath) throw new Error('Run through npm run audit:security.');
        const result = spawnSync(process.execPath, [process.env.npm_execpath, 'audit', '--json'], {
            encoding: 'utf8', timeout: 120000, maxBuffer: 10 * 1024 * 1024,
        });
        if (result.error || ![0, 1].includes(result.status)) throw new Error('npm audit failed to execute.');
        const report = JSON.parse(result.stdout);
        const lock = JSON.parse(readFileSync(new URL('../package-lock.json', import.meta.url), 'utf8'));
        const { blocking, deferred } = assessAudit(report, lock);
        if (deferred.length) {
            console.warn(`Build-only advisory ${exception.url} remains in ${deferred.join(', ')}.`);
            console.warn(`Trusted repository patterns only; exception expires ${exception.expires}. See docs/dependency-security.md.`);
        }
        if (blocking.length) throw new Error(`Unaccepted security advisories: ${blocking.join(', ')}. Run npm audit for details.`);
        console.log('Security policy passed: no unaccepted moderate/high/critical advisories.');
    } catch (error) {
        console.error(error.message);
        process.exitCode = 1;
    }
}
