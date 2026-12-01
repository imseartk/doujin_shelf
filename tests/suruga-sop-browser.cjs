const {chromium}=require('playwright');
const {execFileSync}=require('child_process');
const fs=require('fs');
const assert=require('assert/strict');
(async()=>{
 const html=execFileSync('php',['-r',`define('FCPATH',getcwd().'/public/');function esc($s){return htmlspecialchars((string)$s,ENT_QUOTES);}function csrf_field(){return '<input type="hidden" name="csrf_test" value="test">';}class V{function extend($s){}function section($s){}function endSection(){}function render(){ $groups=['駿河屋'=>[]];$surugaShops=[['id'=>1,'name'=>'Main']];$melonSamples=[];$surugaSamples=[];include 'app/Views/sources/browser.php';}}(new V)->render();`],{encoding:'utf8'});
 const browser=await chromium.launch({headless:true,channel:'chrome'});
 try{for(const width of [1366,390]){
  const page=await browser.newPage({viewport:{width,height:900}});let current=0,scope='',followed=false;const writes=[];
  page.on('dialog',dialog=>dialog.accept());
  const errors=[];page.on('pageerror',e=>errors.push(e.message));
  const frame=Buffer.from((await page.evaluate(()=>{const c=document.createElement('canvas');c.width=10;c.height=10;return c.toDataURL('image/jpeg');})).split(',')[1],'base64');
  await page.addInitScript(()=>{const timer=window.setTimeout;window.setTimeout=(fn,ms,...args)=>timer(fn,ms===5000?30:ms,...args);});
  await page.route('https://test.local/**',route=>{
   const path=new URL(route.request().url()).pathname;
   if(path==='/tools/shop-browser/command'){
    const body=route.request().postData();const field=n=>body.match(new RegExp('name="'+n+'"\\r\\n\\r\\n([^\\r]+)'))?.[1];const action=field('action');
    if(action==='suruga_home')return route.fulfill({json:{url:'https://www.suruga-ya.jp/'}});
    if(action==='suruga_queue'){scope=field('scope');return route.fulfill({json:{items:[1,2,3].map(id=>({id,title:'Book '+id}))}});}
    if(action==='suruga_start'){current=Number(field('id'));followed=false;return route.fulfill({json:{url:'product'}});}
    if(action==='suruga_follow'){assert.equal(scope,'wishlist');assert.equal(current,1);followed=true;return route.fulfill({json:{url:'detail'}});}
    if(action==='suruga_apply'){writes.push([scope,current]);assert.ok(current===1 || (scope==='sources' && current===2));return route.fulfill({json:{written:1}});}
    const result=current===1?(scope==='wishlist'&&!followed?{status:'next'}:{status:'available',price:350}):
     current===2?(scope==='sources'?{status:'unavailable'}:{status:'search_review'}):{status:'branch_review'};
    return route.fulfill({json:{result}});
   }
   if(path==='/tools/shop-browser/frame')return route.fulfill({contentType:'image/jpeg',body:frame});
   if(path==='/assets/shop-browser.js')return route.fulfill({contentType:'text/javascript; charset=utf-8',body:fs.readFileSync('public/assets/shop-browser.js')});
   return route.fulfill({contentType:'text/html; charset=utf-8',body:'<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'+html});
  });
  await page.goto('https://test.local/');await page.addStyleTag({path:'public/assets/app.css'});
  assert.equal(await page.locator('#browser-product').isVisible(),false);
  await page.locator('#browser-open').click();
  for(const kind of ['sources','wishlist']){
   await page.locator('#suruga-'+kind).click();
   await page.waitForFunction(()=>document.querySelector('#suruga-progress').textContent.startsWith('完成'));
   assert.equal(await page.locator('#suruga-results > li').count(),3);
  }
  assert.deepEqual(writes,[['sources',1],['sources',2],['wishlist',1]]);
  assert.deepEqual(errors,[]);
  await page.screenshot({path:`artifacts/suruga-workflow-${width}.png`});await page.close();
  console.log(width+'px: homepage, cart writes, search follow and no writes for review passed');
 }}finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
