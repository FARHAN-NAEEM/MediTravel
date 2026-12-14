const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');

const output = path.resolve(process.env.TEAM_QA_OUTPUT || 'storage/app/team-qa');
const modules = process.env.QR_QA_MODULES || path.join(output, 'tools/node_modules');
const { PNG } = require(path.join(modules, 'pngjs'));
const jsQR = require(path.join(modules, 'jsqr'));

for (const locale of ['en', 'bn']) {
    for (const type of ['letterhead', 'long-noc', 'id_card']) {
        const pages = fs.readdirSync(output).filter(file => new RegExp(`^${type}-${locale}-[0-9]+\\.png$`).test(file));
        assert.ok(pages.length, `Render ${type}-${locale}.pdf before running this check`);
        const links = new Set();
        for (const file of pages) {
            const png = PNG.sync.read(fs.readFileSync(path.join(output, file)));
            // Scan each QR column separately: logo artwork can confuse full-page detection.
            for (let column = 0; column < 2; column++) {
                const width = Math.floor(png.width * (type === 'id_card' ? 0.5 : 0.25));
                const left = type === 'id_card' ? column * width : Math.floor(png.width * 0.5) + column * width;
                const top = Math.floor(png.height * (type === 'id_card' ? 0.2 : 0.14));
                const height = Math.floor(png.height * (type === 'id_card' ? 0.45 : 0.75));
                const data = new Uint8ClampedArray(width * height * 4);
                for (let y = 0; y < height; y++) {
                    const start = ((top + y) * png.width + left) * 4;
                    data.set(png.data.subarray(start, start + width * 4), y * width * 4);
                }
                const code = jsQR(data, width, height);
                if (code) links.add(code.data);
            }
        }
        assert.ok([...links].some(url => /\/about#member-AHC-\d{4}-\d{3,}$/.test(url)), `Missing About QR: ${type}-${locale}`);
        assert.ok([...links].some(url => /\/verify\/team\/[a-f0-9-]{36}$/.test(url)), `Missing verification QR: ${type}-${locale}`);
        if (type === 'letterhead') {
            const expected = JSON.parse(fs.readFileSync(path.join(output, `${type}-${locale}.json`)));
            assert.ok(links.has(expected.about_url));
            assert.ok(links.has(expected.verify_url));
        }
        console.log(JSON.stringify({ document: `${type}-${locale}`, pages: pages.length, qrCodes: [...links] }));
    }
}
