const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');

async function main() {
    const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
    const browser = await chromium.launch({ channel: 'msedge', headless: true });
    const output = path.resolve('storage/app/team-qa');
    fs.mkdirSync(output, { recursive: true });
    try {
        const page = await browser.newPage();
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        for (const locale of ['bn', 'en']) {
            const html = fs.readFileSync(path.join(output, `about-${locale}.html`), 'utf8');
            await page.route(`**/qa-about-${locale}`, route => route.fulfill({ contentType: 'text/html; charset=utf-8', body: html }));
            for (const width of [390, 768, 1280, 1440]) {
                await page.setViewportSize({ width, height: 900 });
                await page.goto(`http://localhost:8000/qa-about-${locale}`, { waitUntil: 'networkidle' });
                await page.evaluate(() => document.fonts.ready);
                assert.equal(await page.locator('.team-profile').count(), 5);
                for (const image of await page.locator('.team-portrait img').all()) {
                    await image.scrollIntoViewIfNeeded();
                    await image.evaluate(img => img.decode());
                }
                await page.evaluate(() => window.scrollTo(0, 0));
                const layout = await page.evaluate(() => ({
                    overflow: document.documentElement.scrollWidth > innerWidth,
                    images: [...document.querySelectorAll('.team-portrait img')].every(img => img.complete && img.naturalWidth > 0),
                    clipped: [...document.querySelectorAll('.team-profile, .about-intro h1, .team-profile h3')].some(el => el.scrollWidth > el.clientWidth + 1),
                }));
                if (layout.overflow) {
                    await page.screenshot({ path: path.join(output, `overflow-${locale}-${width}.png`), fullPage: true });
                    console.log(await page.evaluate(() => [...document.querySelectorAll('body *')].filter(el => el.getBoundingClientRect().right > innerWidth + 1).slice(0, 15).map(el => ({ tag: el.tagName, class: el.className }))));
                }
                assert.equal(layout.overflow, false, `Horizontal overflow: ${locale} ${width}`);
                assert.equal(layout.images, true);
                assert.equal(layout.clipped, false);
                await page.screenshot({ path: path.join(output, `about-${locale}-${width}.png`), fullPage: true });
                await page.locator('details summary').first().click();
                assert.equal(await page.locator('details').first().getAttribute('open'), '');
                console.log(JSON.stringify({ locale, width, ...layout }));
            }
        }
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto('http://localhost:8000/about', { waitUntil: 'networkidle' });
        await page.locator('header').getByRole('link', { name: 'English', exact: true }).filter({ visible: true }).click();
        await page.waitForLoadState('networkidle');
        assert.equal(await page.locator('html').getAttribute('lang'), 'en');
        await page.locator('header').getByRole('link', { name: 'বাংলা', exact: true }).filter({ visible: true }).click();
        await page.waitForLoadState('networkidle');
        assert.equal(await page.locator('html').getAttribute('lang'), 'bn');
        assert.deepEqual(errors, []);
        console.log('Live locale switching and responsive fixtures passed.');
    } finally {
        await browser.close();
    }
}
main().catch(error => { console.error(error); process.exitCode = 1; });
