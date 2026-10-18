import assert from 'node:assert/strict';
import test from 'node:test';
import { assessAudit } from './npm-audit.mjs';

const now = new Date('2026-10-18T00:00:00Z');
function fixture() {
    return {
        report: { metadata: {}, vulnerabilities: {
            braces: { severity: 'high', nodes: ['node_modules/braces'], via: [{ name: 'braces', url: 'https://github.com/advisories/GHSA-vfj7-8cjw-p6xm' }] },
            chokidar: { severity: 'high', nodes: ['node_modules/chokidar'], via: ['braces'] },
        } },
        lock: { packages: { 'node_modules/braces': { dev: true, version: '3.0.3' }, 'node_modules/chokidar': { dev: true } } },
    };
}
test('only the reviewed build-only advisory is deferred', () => {
    const { report, lock } = fixture();
    assert.deepEqual(assessAudit(report, lock, now), { blocking: [], deferred: ['braces', 'chokidar'] });
});
test('production dependency paths are never exempt', () => {
    const { report, lock } = fixture();
    lock.packages['node_modules/braces'].dev = false;
    assert.equal(assessAudit(report, lock, now).blocking.length, 2);
});
test('new advisories on the same dependency fail', () => {
    const { report, lock } = fixture();
    report.vulnerabilities.braces.via.push({ name: 'braces', url: 'https://github.com/advisories/new' });
    assert.equal(assessAudit(report, lock, now).blocking.length, 2);
});
test('expiry and unexpected versions fail closed', () => {
    const { report, lock } = fixture();
    assert.equal(assessAudit(report, lock, new Date('2026-11-17T00:00:00Z')).blocking.length, 2);
    lock.packages['node_modules/braces'].version = '0.0.0';
    assert.equal(assessAudit(report, lock, now).blocking.length, 2);
});
test('network errors, incomplete reports and missing dependencies fail closed', () => {
    const { report, lock } = fixture();
    assert.throws(() => assessAudit({ error: {} }, lock, now));
    delete report.vulnerabilities.braces;
    assert.deepEqual(assessAudit(report, lock, now).blocking, ['chokidar']);
});
