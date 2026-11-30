const {chromium}=require('playwright');
const {execFileSync}=require('child_process');
const fs=require('fs');
const assert=require('assert/strict');
(async()=>{
 const html=execFileSync('php',['-r',`define('FCPATH',getcwd().'/public/'); function esc($s){return htmlspecialchars((string)$s,ENT_QUOTES);} function csrf_field(){return '<input type="hidden" name="csrf_test" value="test">';} class V{function extend($s){} function section($s){} function endSection(){} function render(){ $groups=['Melonbooks'=>[],'Mandarake'=>[]]; $melonSamples=['3960212'=>'可預約範例','3936637'=>'一般有貨範例','3971112'=>'一般缺貨範例']; include 'app/Views/sources/browser.php';}} (new V)->render();`],{encoding:'utf8'});
 const browser=await chromium.launch({headless:true,channel:'chrome'});
 try{for(const width of [1366,390]){
  const page=await browser.newPage({viewport:{width,height:900}});
  const frame=Buffer.from((await page.evaluate(()=>{const c=document.createElement('canvas');c.width=10;c.height=10;return c.toDataURL('image/jpeg');})).split(',')[1],'base64');
  let reads=0;const actions=[];
  await page.route('https://test.local/**',route=>{
   const path=new URL(route.request().url()).pathname;
   if(path==='/tools/shop-browser/command'){
    const body=route.request().postData();const action=body.match(/name="action"\r\n\r\n([^\r]+)/)?.[1];actions.push(action);
    return route.fulfill({json:action==='read'?{result:++reads===1?{status:'excluded_digital'}:reads===2?{status:'available',price:1100,availability:'preorder'}:{status:'verification'},url:'sample'}:{url:'sample',read_supported:true}});
   }
   if(path==='/tools/shop-browser/frame')return route.fulfill({contentType:'image/jpeg',body:frame});
   if(path==='/assets/shop-browser.js')return route.fulfill({contentType:'text/javascript; charset=utf-8',body:fs.readFileSync('public/assets/shop-browser.js')});
   return route.fulfill({contentType:'text/html; charset=utf-8',body:'<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'+html});
  });
  await page.goto('https://test.local/');await page.addStyleTag({path:'public/assets/app.css'});
  await page.locator('#browser-open').click();
  await page.locator('#melon-batch-scope').selectOption('samples');
  await page.locator('#melon-batch').click();
  await page.waitForFunction(()=>document.querySelector('#melon-progress').textContent.includes('已停止'),{},{timeout:25000}).catch(async e=>{console.log(actions,await page.locator('#browser-status').innerText(),await page.locator('#melon-progress').innerText());throw e;});
  assert.equal(reads,3);assert.equal(await page.locator('#melon-results li').count(),3);
  assert.match(await page.locator('#melon-results').innerText(),/電子商品/);
  assert.match(await page.locator('#melon-results').innerText(),/可預約/);
  assert.match(await page.locator('#melon-progress').innerText(),/未寫入資料庫/);
  assert(actions.every(a=>['start','read'].includes(a)));
  fs.mkdirSync('artifacts',{recursive:true});await page.screenshot({path:`artifacts/melon-workflow-${width}.png`});
  await page.close();console.log(width+'px: samples, preorder and verification pause passed');
 }}finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
