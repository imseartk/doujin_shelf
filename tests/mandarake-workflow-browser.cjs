const {chromium}=require('playwright');
const {execFileSync}=require('child_process');
const fs=require('fs');
const assert=require('assert/strict');
(async()=>{
 const html=execFileSync('php',['-r',`define('FCPATH',getcwd().'/public/');function esc($s){return htmlspecialchars((string)$s,ENT_QUOTES);}function csrf_field(){return '';}class V{function extend($s){}function section($s){}function endSection(){}function render(){ $groups=['Mandarake'=>[]];$surugaShops=[];$melonSamples=[];$surugaSamples=[];include 'app/Views/sources/browser.php';}}(new V)->render();`],{encoding:'utf8'});
 const browser=await chromium.launch({headless:true,channel:'chrome'});
 try {for(const width of [1366,390]){
  const page=await browser.newPage({viewport:{width,height:900}});
  let scope='',id=0,followed=false;const writes=[],errors=[];
  const frame=Buffer.from((await page.evaluate(()=>{const c=document.createElement('canvas');c.width=10;c.height=10;return c.toDataURL('image/jpeg');})).split(',')[1],'base64');
  page.on('dialog',d=>d.accept());page.on('pageerror',e=>errors.push(e.message));
  await page.addInitScript(()=>{const timer=window.setTimeout;window.setTimeout=(fn,ms,...args)=>timer(fn,ms===5000?10:ms,...args);});
  await page.route('https://test.local/**',route=>{
   const path=new URL(route.request().url()).pathname;
   if(path.endsWith('/command')){
    const body=route.request().postData();const field=n=>body.match(new RegExp('name="'+n+'"\\r\\n\\r\\n([^\\r]+)'))?.[1];const action=field('action');
    let result={};
    if(action==='mandarake_home')result={url:'https://order.mandarake.co.jp/order/listPage/list?categoryCode=03&keyword=test'};
    else if(action==='mandarake_queue'){scope=field('scope');result={items:[1,2,3].map(id=>({id,title:'Book '+id}))};}
    else if(action==='mandarake_start'){id=Number(field('id'));followed=false;result={url:'product'};}
    else if(action==='mandarake_follow'){followed=true;result={url:'detail'};}
    else if(action==='mandarake_apply'){assert.equal(id,1);writes.push(scope);result={written:2};}
    else if(action==='mandarake_read')result={result:id===1?(scope==='wishlist'&&!followed?{status:'next'}:{status:'mandarake_offers',offers:[{name:'Shop A',price:220,status:'available'},{name:'Shop B',status:'unavailable'}]}):id===2?{status:'search_review'}:{status:'verification'}};
    else throw Error('Unexpected command '+action);
    return route.fulfill({json:result});
   }
   if(path.endsWith('/frame'))return route.fulfill({contentType:'image/jpeg',body:frame});
   if(path==='/assets/shop-browser.js')return route.fulfill({contentType:'text/javascript',body:fs.readFileSync('public/assets/shop-browser.js')});
   return route.fulfill({contentType:'text/html; charset=utf-8',body:'<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'+html});
  });
  await page.goto('https://test.local/');await page.addStyleTag({path:'public/assets/app.css'});
  await page.locator('#browser-form').evaluate(form=>{const input=document.createElement('input');input.type='hidden';input.name='csrf_test';input.value='test';form.append(input);});
  assert.equal(await page.locator('#suruga-target').isVisible(),false);
  await page.locator('#browser-open').click();
  for(const scope of ['sources','wishlist']){
   await page.locator('#suruga-'+scope).click();
   await page.waitForFunction(()=>!document.querySelector('#suruga-'+ 'sources').disabled && document.querySelector('#suruga-results').children.length===3);
  }
  assert.deepEqual(writes,['sources','wishlist']);assert.deepEqual(errors,[]);
  await page.screenshot({path:`artifacts/mandarake-workflow-${width}.png`});await page.close();
  console.log(width+'px: Mandarake home, both queues, writes and verification pause passed');
 }}finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
