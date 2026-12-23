const {chromium} = require('playwright');
const {execFileSync} = require('node:child_process');
const assert = require('node:assert/strict');
(async () => {
    const browser = await chromium.launch({channel:'chrome'});
    try {
        for (const hidden of [0,1]) {
            const page = await browser.newPage({viewport:hidden ? {width:1280,height:800} : {width:390,height:844}});
            const html = execFileSync('php', ['-r', "define('FCPATH','public/');function covers_hidden(){return " + hidden + ";}include 'app/Views/c109/work_dialog.php';"]).toString();
            await page.route('**/*', route => {
                const path = new URL(route.request().url()).pathname;
                if (path.startsWith('/assets/')) return route.fulfill({path:'public'+path});
                if (path.startsWith('/c109/works/')) return route.fulfill({json:{items:[
                    {menu:true,name:'お品書',image_url:'/photo',price:null},
                    {name:'<test>',new_book:1,price:1200,introduction:'説明'}
                ]}});
                if (path==='/photo') return route.fulfill({contentType:'image/svg+xml',body:'<svg xmlns="http://www.w3.org/2000/svg" width="450" height="820"/>'});
                return route.fulfill({contentType:'text/html; charset=utf-8',body:'<button class="work109-open" data-work-id="1" data-work-title="Test">作品</button>'+html});
            });
            page.on('pageerror',e=>console.error(e));
            page.setDefaultTimeout(6000);
            await page.goto('http://localhost/');
            await page.click('.work109-open');
            await page.waitForSelector('.work109-thumb');
            assert.match(await page.innerText('#work109'),/未標價/);
            assert.match(await page.innerText('#work109'),/¥1,200/);
            assert.equal(await page.locator('.work109-thumb img').count(),1-hidden);
            await page.click('.work109-thumb');
            await page.waitForFunction(()=>document.querySelector('#work109-photo img').naturalWidth>0);
            await page.click('#work109-photo img');
            await page.keyboard.press('Escape');
            await page.waitForSelector('#work109-photo',{state:'hidden'});
            assert(await page.isVisible('#work109'));
            await page.keyboard.press('Escape');
            await page.waitForSelector('#work109',{state:'hidden'});
            await page.evaluate(async()=>{
                const box=document.querySelector('.work109-list');
                let release;
                window.fetch=url=>new Promise(resolve=>{
                    const done=()=>resolve({ok:true,json:async()=>({items:[{name:url}]})});
                    if(url.endsWith('/1')) release=done; else done();
                });
                const old=window.C109Works.load(box,1);
                await window.C109Works.load(box,2);
                release();
                await old;
            });
            assert.match(await page.textContent('.work109-list'),/works\/2/);
            await page.close();
        }
    } finally { await browser.close(); }
})();
