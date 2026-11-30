const {chromium}=require('playwright');
const {execFileSync}=require('child_process');
const fs=require('fs');
const assert=require('assert/strict');
(async()=>{
 const html=execFileSync('php',['-r',`define('FCPATH',getcwd().'/public/');function esc($s){return htmlspecialchars((string)$s,ENT_QUOTES);}function csrf_field(){return '<input type="hidden" name="csrf_test" value="test">';}class V{function extend($s){}function section($s){}function endSection(){}function render(){ $groups=['駿河屋'=>[]];foreach(range(1,4) as $id)$groups['駿河屋'][]=['id'=>$id,'shop_name'=>'駿河屋本館','title'=>'Case '.$id];$melonSamples=[];$surugaSamples=[];include 'app/Views/sources/browser.php';}}(new V)->render();`],{encoding:'utf8'});
 const browser=await chromium.launch({headless:true,channel:'chrome'});
 try{for(const width of [1366,390]){
  const page=await browser.newPage({viewport:{width,height:900}});const actions=[];let current=0,other=false;
  const frame=Buffer.from((await page.evaluate(()=>{const c=document.createElement('canvas');c.width=10;c.height=10;return c.toDataURL('image/jpeg');})).split(',')[1],'base64');
  await page.addInitScript(()=>{const timer=window.setTimeout;window.setTimeout=(fn,ms,...args)=>timer(fn,ms===5000?30:ms,...args);});
  await page.route('https://test.local/**',route=>{
   const path=new URL(route.request().url()).pathname;
   if(path==='/tools/shop-browser/command'){
    const body=route.request().postData();const field=n=>body.match(new RegExp('name="'+n+'"\\r\\n\\r\\n([^\\r]+)'))?.[1];const action=field('action');actions.push([action,current]);
    if(action==='start'){current=Number(field('source_id'));other=false;return route.fulfill({json:{url:'sample',read_supported:true}});}
    if(action==='suruga_other'){assert.equal(current,4);other=true;return route.fulfill({json:{url:'other'}});}
    const result=other?{status:'branch_offers',offers:[{name:'駿河屋 大牟田店',price:340,match:'matched'},{name:'Unknown',price:500,match:'unmatched'}]}:
     current===2?{status:'unavailable',shop_name:'駿河屋本館'}:current===4?{status:'unavailable',next_action:'suruga_other'}:{status:'available',price:350,shop_name:'駿河屋本館'};
    return route.fulfill({json:{result,url:'sample'}});
   }
   if(path==='/tools/shop-browser/frame')return route.fulfill({contentType:'image/jpeg',body:frame});
   if(path==='/assets/shop-browser.js')return route.fulfill({contentType:'text/javascript; charset=utf-8',body:fs.readFileSync('public/assets/shop-browser.js')});
   return route.fulfill({contentType:'text/html; charset=utf-8',body:'<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'+html});
  });
  await page.goto('https://test.local/');await page.addStyleTag({path:'public/assets/app.css'});
  await page.locator('#browser-open').click();await page.locator('#melon-batch').click();
  await page.waitForFunction(()=>document.querySelector('#melon-progress').textContent.startsWith('完成'));
  assert.equal(actions.filter(a=>a[0]==='suruga_other').length,1);
  assert.equal(await page.locator('#melon-results > li').count(),4);
  assert.match(await page.locator('#melon-results').innerText(),/已對應店鋪/);
  assert.match(await page.locator('#melon-results').innerText(),/店鋪清單無此店/);
  await page.screenshot({path:`artifacts/suruga-workflow-${width}.png`});await page.close();
  console.log(width+'px: all four cases, main-first and automatic branch navigation passed');
 }}finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
