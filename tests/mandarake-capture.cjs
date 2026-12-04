const {chromium} = require('playwright');
const fs = require('fs');
const assert = require('assert/strict');

(async () => {
    const browser = await chromium.launch({headless:true, channel:'chrome'});
    try {
        const page = await browser.newPage();
        const url = 'https://order.mandarake.co.jp/order/listPage/list?categoryCode=03&keyword=Test';
        await page.route('**/*', route => route.fulfill({contentType:'text/html', body:'<body></body>'}));
        await page.goto(url);
        const capture = fs.readFileSync('tools/shop-browser/extension/capture.js', 'utf8');
        async function snapshot(html) {
            await page.setContent(html);
            await page.evaluate(() => {
                window.chrome = {runtime:{sendMessage:async message => {window.captured = message.snapshot;}}};
                window.setInterval = () => 0;
            });
            await page.evaluate(capture);
            return page.evaluate(() => window.captured);
        }
        let data = await snapshot('<a href="#adult_confirm">Test book</a>');
        assert.equal(data.challenge, true);
        assert.deepEqual(data.mandarake.search, []);
        data = await snapshot('<a href="/order/detailPage/item?itemCode=123">Test book</a>');
        assert.equal(data.challenge, false);
        assert.deepEqual(data.mandarake.search, [{url:'https://order.mandarake.co.jp/order/detailPage/item?itemCode=123', title:'Test book'}]);
        data = await snapshot('<a href="#adult_confirm" style="display:none">Hidden</a>');
        assert.equal(data.challenge, false);
        assert.equal('structure' in data.mandarake, false);
        data = await snapshot('<div class="item_list_head">&#26908;&#32034;&#32080;&#26524; 0</div>');
        assert.equal(data.mandarake.resultCount, 0);
        await page.goto('https://order.mandarake.co.jp/order/detailPage/item?itemCode=123');
        data = await snapshot('<div class="detail_panel">Product</div><aside><a href="#adult_confirm">Recommended book</a></aside>');
        assert.equal(data.challenge, false);
        console.log('Mandarake capture: age gate, normal link, hidden controls and diagnostics cleanup passed.');
    } finally {
        await browser.close();
    }
})().catch(error => {console.error(error);process.exitCode=1;});
