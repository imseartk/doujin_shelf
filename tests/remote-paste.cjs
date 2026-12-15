const {chromium} = require('playwright');
const assert = require('node:assert/strict');
const path = require('node:path');

(async () => {
    const browser = await chromium.launch({channel:'chrome'});
    try {
        const page = await browser.newPage({permissions:['clipboard-read','clipboard-write']});
        await page.route('https://localhost/**', route => route.fulfill({contentType:'text/html', body:`
            <form id="ticket-form"><input type="hidden" name="csrf"><button id="ticket-open">Open</button></form>
            <button id="ticket-close"></button><p id="ticket-status"></p>
            <canvas id="ticket-screen" tabindex="0"></canvas>
            <form id="ticket-text-form"><input id="ticket-text"></form>`}));
        await page.goto('https://localhost/tools/yahoo-browser');
        await page.evaluate(() => {
            window.sent = [];
            window.fetch = async (url, opts) => {
                if (url.endsWith('/frame')) return new Response(await new Promise(resolve =>
                    document.querySelector('canvas').toBlob(resolve,'image/jpeg')));
                if (opts.body.get('action') === 'input') sent.push(opts.body.get('text'));
                return new Response('{}');
            };
        });
        await page.addScriptTag({path:path.resolve(__dirname,'../public/assets/ticket-browser.js')});
        await page.click('#ticket-open');
        await page.focus('canvas');
        for (const value of ['東京都江東区\n有明３丁目','test+1@example.com','あ'.repeat(700)]) {
            await page.evaluate(v=>navigator.clipboard.writeText(v), value);
            await page.keyboard.press('Control+v');
        }
        await page.focus('#ticket-text');
        await page.keyboard.press('Control+v');
        assert.equal(await page.inputValue('#ticket-text'),'あ'.repeat(700));
        assert.deepEqual(await page.evaluate(()=>sent),['東京都江東区 有明３丁目','test+1@example.com']);
        console.log('PASS');
    } finally { await browser.close(); }
})();
