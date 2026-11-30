const {chromium} = require('playwright');
const fs = require('node:fs');
const assert = require('node:assert/strict');
(async () => {
    const jquery = await (await fetch('https://code.jquery.com/jquery-3.7.1.min.js')).text();
    const browser = await chromium.launch({headless: true, channel: 'chrome'});
    try {
        for (const width of [1366, 390]) {
            const page = await browser.newPage({viewport: {width, height: 900}});
            await page.route('https://test.local/**', route => {
                if (route.request().url().includes('/candidates')) return route.fulfill({json: {candidates: [
                    {id: 1, name: 'ふぇると工房', name_kana: 'フェルトコウボウ', pen_name: 'Flugel', position: '1日目 西 う32b', cut_url: 'https://test.local/cover.svg'},
                    {id: 2, name: '画像なしの社團', pen_name: '', position: '2日目 西 い26b', cut_url: ''}
                ]}});
                if (route.request().url().endsWith('cover.svg')) return route.fulfill({contentType: 'image/svg+xml', body: fs.readFileSync('public/assets/cover-placeholder.svg')});
                return route.fulfill({contentType: 'text/html', body: '<button class="js-c108-bind-open" data-circle-name="ふぇると工房" data-url="/candidates">Open</button><div class="circlems-bind-modal js-c108-bind-modal" hidden><section class="circlems-bind-card"><div class="js-c108-bind-results"></div></section></div>'});
            });
            await page.goto('https://test.local/');
            await page.addStyleTag({path: 'public/assets/app.css'});
            await page.addScriptTag({content: jquery});
            await page.addScriptTag({path: 'public/assets/app.js'});
            await page.locator('.js-c108-bind-open').click();
            const cards = page.locator('.c109-bind-result-card');
            await cards.first().waitFor();
            assert.equal(await cards.count(), 2);
            assert.match(await cards.first().innerText(), /作者：Flugel/);
            assert.match(await cards.nth(1).innerText(), /作者：未提供/);
            assert(await cards.first().locator('img').evaluate(img => img.complete && img.naturalWidth > 0));
            for (const card of await cards.all()) {
                assert(await card.evaluate(el => el.scrollWidth <= el.clientWidth));
                assert((await card.locator('.circlems-result-body').boundingBox()).width > 150);
            }
            fs.mkdirSync('artifacts', {recursive:true});
            await page.screenshot({path: `artifacts/c109-candidates-${width}.png`});
            await page.close();
            console.log(`C109 candidates ${width}px: author, cover, empty fallback and layout passed`);
        }
    } finally {await browser.close();}
})().catch(error => {console.error(error);process.exitCode=1;});
