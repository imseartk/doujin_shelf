const {chromium}=require('playwright');
const {execFileSync}=require('child_process');
const fs=require('fs');const assert=require('assert/strict');
(async()=>{
 const html=execFileSync('php',['-r',`define('FCPATH',getcwd().'/public/');function esc($s){return htmlspecialchars((string)$s,ENT_QUOTES);}function csrf_field(){return '<input name="csrf_test" value="initial">';}require 'app/Libraries/CirclePriority.php';class V{function extend($s){}function section($s){}function endSection(){}function render(){$q=$day=$relation=$priority='';$page=$totalPages=1;$total=3;$unreadNotices=[];$summary=['total'=>3,'known'=>2,'tracked'=>0];$rows=[];foreach([1,2,3] as $id)$rows[]=['id'=>$id,'circle_name'=>'Circle '.$id,'local_circle_id'=>$id===3?null:5,'is_tracked'=>0,'priority'=>'normal','note'=>'Existing note','cut_image_url'=>'/cover.png'];include 'app/Views/c109/index.php';}}(new V)->render();`],{encoding:'utf8'});
 const browser=await chromium.launch({channel:'chrome',headless:true});
 try{for(const width of [1366,390]){
  const page=await browser.newPage({viewport:{width,height:950}});const errors=[];page.on('pageerror',e=>errors.push(e.message));let calls=0;
  const cover=Buffer.from(await page.evaluate(()=>{const c=document.createElement('canvas');c.width=211;c.height=300;const ctx=c.getContext('2d');ctx.fillStyle='#178d79';ctx.fillRect(0,0,211,300);return c.toDataURL().split(',')[1];}),'base64');
  await page.route('https://test.local/**',route=>{
   const path=new URL(route.request().url()).pathname;
   if(path.endsWith('/preferences')){
    const raw=route.request().postData();const field=n=>raw.match(new RegExp('name="'+n+'"\\r\\n\\r\\n([^\\r]*)'))?.[1];
    calls++;assert.equal(field('csrf_test'),calls===1?'initial':'renewed');
    if(path.includes('/3/'))assert.equal(field('action'),'bind');else if(field('action')==='track'){assert.equal(field('priority'),undefined);assert.equal(field('note'),undefined);}else {assert.equal(field('action'),'save');assert.equal(field('priority'),'high');assert.equal(field('is_tracked'),undefined);}
    return route.fulfill({json:{csrf:'renewed',circle:{id:5,is_tracked:field('action')==='bind',priority:field('action')==='save'?'high':'must',note:'Saved note'},booth_ids:[1,2,3],summary:{total:3,known:3,tracked:3}}});
   }
   if(path==='/assets/c109-list.js')return route.fulfill({contentType:'text/javascript',body:fs.readFileSync('public/assets/c109-list.js')});
   if(path==='/cover.png')return route.fulfill({contentType:'image/png',body:cover});
   return route.fulfill({contentType:'text/html; charset=utf-8',body:'<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'+html});
  });
  await page.goto('https://test.local/');await page.addStyleTag({path:'public/assets/app.css'});
  const row=page.locator('[data-booth-id="3"]');assert.equal(await row.locator('[data-field="note"]').isVisible(),false);
  await page.locator('.c109-cut-button').first().click();assert.equal(await page.locator('dialog').isVisible(),true);
  const image=await page.locator('dialog img').boundingBox();assert.ok(Math.abs(image.width/image.height-211/300)<.01);
  await page.screenshot({path:`artifacts/c109-image-${width}.png`});await page.keyboard.press('Escape');
  await row.locator('.c109-save').click();await page.waitForFunction(()=>document.querySelector('[data-booth-id="3"]').dataset.circleId==='5');
  const first=page.locator('[data-booth-id="1"]');
  await first.locator('[data-field="priority"]').selectOption('high');
  await first.locator('[data-field="note"]').fill('Unsaved draft');
  assert.equal(calls,1);
  await first.locator('[data-field="is_tracked"]').click();
  await page.waitForFunction(()=>document.querySelector('[data-booth-id="1"] [data-field="is_tracked"]').getAttribute('aria-pressed')==='false');
  assert.equal(await first.locator('[data-field="priority"]').inputValue(),'high');
  assert.equal(await first.locator('[data-field="note"]').inputValue(),'Unsaved draft');
  assert.ok(await first.locator('[data-field="is_tracked"]').evaluate(el=>el.classList.contains('ghost')));
  await first.locator('.c109-save').click();
  await page.waitForFunction(()=>!document.querySelector('.c109-save').disabled);
  assert.equal(calls,3);assert.equal(await first.locator('[data-field="note"]').inputValue(),'Saved note');assert.deepEqual(errors,[]);
  await page.screenshot({path:`artifacts/c109-list-${width}.png`});await page.close();console.log(width+'px: image, bind, shared preferences and CSRF passed');
 }}finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
