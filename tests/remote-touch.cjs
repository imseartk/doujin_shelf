const {chromium} = require('playwright');
const assert = require('node:assert/strict');
const path = require('node:path');

(async () => {
    const browser = await chromium.launch({channel:'chrome'});
    try {
        const page = await browser.newPage({viewport:{width:390,height:844},hasTouch:true,isMobile:true});
        await page.route('https://localhost/**', route => route.fulfill({contentType:'text/html', body:`
            <meta name="viewport" content="width=device-width"><form id="ticket-form"><input type="hidden" name="csrf"><button id="ticket-open">Open</button></form>
            <style>.ticket-modes button{height:44px;width:90px}</style>
            <button id="ticket-close"></button><p id="ticket-status"></p>
            <div class="ticket-modes"><button data-mode="drag">drag</button><button id="ticket-zoom">zoom</button></div><div style="overflow:auto;height:250px"><canvas style="touch-action:none;width:100%" id="ticket-screen" tabindex="0"></canvas></div>
            <form id="ticket-text-form"><input id="ticket-text"></form>`}));
        await page.goto('https://localhost/tools/yahoo-browser');
        await page.evaluate(() => {
            window.sent = [];
            window.fetch = async (url, opts) => {
                if (url.endsWith('/frame')) return new Response(await new Promise(resolve =>
                    document.querySelector('canvas').toBlob(resolve,'image/jpeg')));
                if (opts.body.get('action') === 'input') sent.push(opts.body.get('kind'));
                return new Response('{}');
            };
        });
        await page.addScriptTag({path:path.resolve(__dirname,'../public/assets/ticket-browser.js')});
        await page.click('#ticket-open');
        const cdp=await page.context().newCDPSession(page);
        async function swipe(){
            for(const [type,y] of [['touchStart',210],['touchMove',150],['touchMove',90],['touchEnd',0]]){
                await cdp.send('Input.dispatchTouchEvent',{type,touchPoints:y?[{x:160,y}]:[]});
            }
            await page.waitForTimeout(500);
            return page.evaluate(()=>sent.splice(0));
        }
        await page.tap('canvas');
        assert.deepEqual(await page.evaluate(()=>sent.splice(0)),['click']);
        assert.deepEqual(await swipe(),['move','wheel','wheel']);
        await page.tap('[data-mode="drag"]');
        assert.deepEqual(await swipe(),['down','move','move','up']);
        await page.tap('#ticket-zoom');
        await page.waitForFunction(()=>document.querySelector('#ticket-zoom').textContent==='2×',null,{timeout:1500});
        assert.deepEqual(await swipe(),[]);
        assert(await page.evaluate(()=>document.querySelector('canvas').parentElement.scrollTop>100));
        console.log('PASS');
    } finally { await browser.close(); }
})();
