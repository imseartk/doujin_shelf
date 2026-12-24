<?php
use App\Libraries\CirclePriority;
$colors = ['known'=>'#20934c','high'=>'#1461cc','must'=>'#da1826','ignore'=>'#9299a3','blacklist'=>'#161616'];
?>
<!doctype html>
<html lang="zh-Hant">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>C109 第三天 <?= $title ?>｜分區列印</title>
<style>
@page{size:A4 <?= $portrait ? 'portrait' : 'landscape' ?>;margin:8mm}
*{box-sizing:border-box}
body{margin:0;background:#e6ebeb;color:#142329;font:10pt/1.25 system-ui,sans-serif;print-color-adjust:exact;-webkit-print-color-adjust:exact}
nav{position:sticky;left:0;top:0;padding:10px;text-align:center;background:#153b40;color:white;z-index:1}
button{font:inherit;padding:8px 18px;background:white;color:#153b40;border:none;border-radius:5px;margin-left:12px;cursor:pointer}
section{margin:12px auto;width:279mm;height:192mm;background:white;break-before:page}
section:first-of-type{break-before:auto}
header{height:10mm;display:flex;align-items:center;gap:4mm;border-bottom:.4mm solid #234b50}
strong{font-size:14pt;margin-right:auto}
i{display:inline-block;width:3mm;height:3mm;border:1px solid;vertical-align:middle;margin-right:1mm}
svg{display:block;width:100%;height:auto}
ul{list-style:none;margin:0;padding:1mm 0 0;display:grid;grid-template-columns:repeat(4,minmax(0,1fr));column-gap:4mm;border-top:.4mm solid #234b50}
li{display:flex;align-items:baseline;gap:1.5mm;min-height:8mm;padding:1mm 0;border-bottom:.2mm solid #bccccc;overflow-wrap:anywhere;font-size:10.5pt}
li:before{content:'';border:.3mm solid #465458;width:3mm;height:3mm;flex:none}
b{flex:none;border-left:1.2mm solid;padding-left:1mm;font:700 11pt monospace}
nav a{color:white;margin:0 6px}
<?php if ($portrait): ?>
section{width:192mm;height:279mm}
header{height:16mm;display:grid;grid-template-columns:repeat(5,max-content) 1fr auto;gap:0 4mm}
strong{grid-column:1/6}
header span:last-of-type{grid-area:1/6;text-align:right}
small{grid-area:1/7}
svg{max-height:242mm;margin:auto}
ul{grid-template-columns:repeat(3,minmax(0,1fr))}
<?php endif ?>
@media print{nav{display:none}body{background:white}section{margin:0 auto}}
</style>
<nav>第三天・<?= $title ?>　A4 <?= $portrait ? '直向' : '橫向' ?>　<span id="state">載入中</span><button disabled onclick="window.print()">列印 / PDF</button>
<a href="/c109/print-e123">東123</a><a href="/c109/print-e7">東7</a><a href="/c109/print-w12">西12</a><a href="/c109/print-s12">南12</a></nav>
<?php foreach ($zones as $zone => $rows):
    [$labelTitle, $x, $y, $w, $h] = $panels[$zone];
    $tracked = array_filter($rows, static fn($r) => !empty($r['is_tracked']));
?>
<section>
<header>
<strong>C109　3日目　<?= $labelTitle ?></strong>
<?php foreach (['known'=>'買過／普通','high'=>'優先','must'=>'必看','ignore'=>'忽略','blacklist'=>'黑名單'] as $key=>$label): ?>
<span><i style="background:<?= $colors[$key] ?>99"></i><?= $label ?></span>
<?php endforeach ?>
<span>粗框追蹤 <?= count($tracked) ?> ／ 標記 <?= count($rows) ?></span>
<small></small>
</header>
<svg xmlns="http://www.w3.org/2000/svg" viewBox="<?= "$x $y $w $h" ?>" style="max-width:<?= 242*$w/$h ?>mm" overflow="hidden">
<image href="<?= esc($image['url']) ?>" width="<?= $image['width'] ?>" height="<?= $image['height'] ?>"/>
<?php foreach ($rows as $row):
    $color = $colors[CirclePriority::mapKey($row)];
    $vertical = $row['axis'] === 'y';
    $width = $vertical ? 36 : 16;
    $height = $vertical ? 14 : 36;
?>
<rect x="<?= $row['left']-$width/2 ?>" y="<?= $row['top']-$height/2 ?>" width="<?= $width ?>" height="<?= $height ?>"
 fill="<?= $color ?>" fill-opacity=".49" stroke="<?= empty($row['is_tracked']) ? $color : '#101619' ?>" stroke-width="<?= empty($row['is_tracked']) ? 1 : 3.5 ?>"/>
<?php endforeach ?>
</svg>
<ul>
<?php foreach ($tracked as $row): ?>
<li><b style="border-color:<?= $colors[CirclePriority::mapKey($row)] ?>"><?= esc(mb_convert_kana($row['block_name'],'a').sprintf('%02d',$row['space_no']).$row['space_no_sub']) ?></b><?= esc($row['circle_name']) ?></li>
<?php endforeach ?>
</ul>
</section>
<?php endforeach ?>
<script>
const state=document.querySelector('#state');
window.addEventListener('load',async()=>{
    await document.fonts.ready;
    // Measure actual wrapped Japanese names, keeping each grid row on one sheet.
    for(const sheet of document.querySelectorAll('section')){
        let page=sheet,list=page.querySelector('ul');
        const entries=[...list.children];
        list.replaceChildren();
        const columns=getComputedStyle(list).gridTemplateColumns.split(' ').length;
        for(let i=0;i<entries.length;i+=columns){
            const row=entries.slice(i,i+columns);
            list.append(...row);
            if(list.getBoundingClientRect().bottom>page.getBoundingClientRect().bottom-1){
                const next=document.createElement('section');
                next.append(sheet.querySelector('header').cloneNode(true));
                next.querySelector('strong').append('　追蹤續表');
                list=document.createElement('ul');
                next.append(list);
                page.after(next);
                page=next;
                list.append(...row);
            }
        }
    }
    const pages=document.querySelectorAll('small');
    pages.forEach((el,i)=>el.textContent=(i+1)+' / '+pages.length);
    const probe=new Image();
    probe.src=document.querySelector('image').getAttribute('href');
    try{
        await probe.decode();
        state.textContent=pages.length+' 頁';
        document.querySelector('button').disabled=false;
    }catch{state.textContent='底圖載入失敗，請重新整理'}
});
</script>
</html>
