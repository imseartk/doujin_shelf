const { chromium } = require('playwright');
const assert = require('node:assert/strict');
(async () => {
    const browser = await chromium.launch({channel:'chrome'});
    try {
        const page = await browser.newPage();
        const form = path => `<form action="/c109/notices/${path}" method="post"><button>Read</button></form>`;
        let calls = 0;
        await page.route('https://localhost/**', route => {
            const req = route.request();
            if (req.method() === 'GET') return route.fulfill({contentType:'text/html', body:`
                <div id="c109-csrf"><input name="csrf" value="token0"></div>
                <dialog id="c109-image-dialog"></dialog><textarea>draft</textarea>
                <div id="c109-notices">${form('123/read')}</div><div id="c109-notice-error" hidden></div>`});
            assert(req.postData().includes('token'+calls));
            assert.equal(req.headers()['x-requested-with'],'XMLHttpRequest');
            calls++;
            return route.fulfill({status:calls===1?500:200,json:{
                csrf:'token'+calls,html:calls===2?form('read-all'):''
            }});
        });
        await page.goto('https://localhost/c109');
        await page.addScriptTag({path:'public/assets/c109-list.js'});
        await page.click('button');
        await page.waitForSelector('#c109-notice-error');
        await page.click('button');
        await page.click('form[action$="read-all"] button');
        await page.waitForSelector('button',{state:'detached'});
        assert.equal(await page.inputValue('textarea'),'draft');
        assert.equal(calls,3);
        console.log('Notice retry, single, all and token rotation passed');
    } finally { await browser.close(); }
})();
