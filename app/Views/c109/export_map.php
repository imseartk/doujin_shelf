<?php
use App\Libraries\CirclePriority;
$colors = ['known'=>'#20934c','high'=>'#1461cc','must'=>'#da1826','ignore'=>'#9299a3','blacklist'=>'#161616'];
?>
<!doctype html>
<html lang="zh-Hant">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>C109 第<?= $day ?>天 <?= $title ?>｜分區列印</title>
<style>
@page{size:A4 <?= $portrait ? 'portrait' : 'landscape' ?>;margin:8mm}
*{box-sizing:border-box}
body{margin:0;background:#e6ebeb;color:#142329;font:10pt/1.25 system-ui,sans-serif;print-color-adjust:exact;-webkit-print-color-adjust:exact}
nav{position:sticky;left:0;top:0;padding:10px;text-align:center;background:#153b40;color:white;z-index:1}
button{font:inherit;padding:8px 18px;background:white;color:#153b40;border:none;border-radius:5px;margin-left:12px;cursor:pointer}
section{margin:0 auto 12px;width:279mm;height:192mm;background:white;break-after:page}
header{height:10mm;display:flex;align-items:center;gap:4mm;border-bottom:.4mm solid #234b50}
strong{font-size:14pt;margin-right:auto}
i{display:inline-block;width:3mm;height:3mm;border:1px solid;vertical-align:middle;margin-right:1mm}
svg{display:block;width:100%;height:auto}
ul{list-style:none;margin:0;padding:1mm 0 0;display:grid;grid-template-columns:repeat(4,minmax(0,1fr));column-gap:4mm;border-top:.4mm solid #234b50}
li{display:flex;align-items:baseline;gap:1.5mm;min-height:8mm;padding:1mm 0;border-bottom:.2mm solid #bccccc;overflow-wrap:anywhere;font-size:10.5pt}
li:before{content:'';border:.3mm solid #465458;width:3mm;height:3mm;flex:none}
b{flex:none;border-left:1.2mm solid;padding-left:1mm;font:700 11pt monospace}
nav a{color:white;margin:0 6px}
form{display:inline-flex;flex-wrap:wrap;align-items:center;gap:5px;justify-content:center}
select{font:inherit;padding:6px;border-radius:4px}
.details{flex:1;min-width:0}
.note{display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;font-size:10pt;line-height:1.4;color:#263a40;margin-top:.6mm}
.rank{display:block;text-align:center;font:700 9pt/1.35 system-ui,sans-serif}
.must .rank{background:#111;color:white}
.high .rank{box-shadow:inset 0 0 0 1px currentColor}
#costs{margin-top:8px;display:flex;gap:6px;justify-content:center;align-items:center;flex-wrap:wrap}
#costs button{margin:0;padding:6px 10px}
#costs button[aria-pressed=true]{background:#b9f1dc;box-shadow:inset 0 0 0 2px #38b998}
#total{font-weight:bold;margin:0 8px}
.sheet-choice{display:block;margin:0 auto;background:transparent;text-decoration:underline}
.mono{color:#111}
.mono header,.mono ul,.mono li,.mono li:before{border-color:#777}
.mono .note{color:#222}
.mono image{filter:grayscale(1)}
.mono rect{fill:#000;fill-opacity:.12;stroke:#000}
.mono .known{--tone:#ddd}
.mono .high{--tone:#aaa}
.mono .must{--tone:#000}
.mono .ignore{--tone:#fafafa}
.mono .blacklist{--tone:#888}
.mono rect.high{fill-opacity:.33}
/* Invert only the marked half, including the printed number underneath. */
.mono rect.must{fill:white;fill-opacity:1;stroke:none;mix-blend-mode:difference}
rect.ignore,rect.blacklist{stroke-dasharray:6 4}
i.ignore,i.blacklist{border:1.5px dashed #222}
.mono rect.ignore{fill-opacity:.02}
.mono rect.blacklist{fill-opacity:.48}
.mono i{background:var(--tone)!important}
.mono b{border-color:var(--tone)!important}
<?php if ($portrait): ?>
section{width:192mm;height:279mm}
header{height:16mm;display:grid;grid-template-columns:repeat(5,max-content) 1fr auto;gap:0 4mm}
strong{grid-column:1/6}
header span:last-of-type{grid-area:1/6;text-align:right}
small{grid-area:1/7}
svg{max-height:242mm;margin:auto}
ul{grid-template-columns:repeat(3,minmax(0,1fr))}
<?php endif ?>
@media print{
    nav,.sheet-choice,body[data-batch=color] .mono,body[data-batch=mono] section:not(.mono){display:none}
    body{background:white}section{margin:0 auto}
}
</style>
<nav>
<form action="/c109/export-map" method="get">
<?php foreach ([
    'day' => ['日期', $day, [1=>'1日目',2=>'2日目',3=>'3日目']],
    'map' => ['館別', $map, $mapNames],
    'relation' => ['關係', $relation, ['known'=>'追蹤中 + 買過的社團','tracked'=>'追蹤中']],
    'priority' => ['優先度', $priority, [''=>'全部優先度'] + CirclePriority::OPTIONS],
] as $name => [$caption, $current, $options]): ?>
<select name="<?= $name ?>" aria-label="<?= $caption ?>">
<?php foreach ($options as $value => $label): ?>
<option value="<?= esc((string)$value) ?>" <?= (string)$value === $current ? 'selected' : '' ?>><?= esc($label) ?></option>
<?php endforeach ?>
</select>
<?php endforeach ?>
<button type="submit">產生輸出圖</button>
</form>
A4 <?= $portrait ? '直向' : '橫向' ?>　<span id="state">載入中</span>
<button id="print" disabled onclick="delete document.body.dataset.batch;window.print()">全部列印 / PDF</button>
<a href="/c109/map?<?= esc(http_build_query(compact('day','map','relation','priority'))) ?>">回地圖</a>
<div id="costs"></div>
</nav>
<?php foreach ($zones as $zone => $rows):
    [$labelTitle, $x, $y, $w, $h] = $panels[$zone];
    $checklist = array_filter($rows, static fn($r) =>
        !empty($r['is_tracked']) || in_array($r['priority'] ?? '', ['must', 'high'], true)
    );
?>
<section>
<header>
<strong>C109　<?= $day ?>日目　<?= $labelTitle ?></strong>
<?php foreach (['known'=>'買過／普通','high'=>'優先','must'=>'必看','ignore'=>'忽略','blacklist'=>'黑名單'] as $key=>$label): ?>
<span><i class="<?= $key ?>" style="background:<?= $colors[$key] ?>99"></i><?= $label ?></span>
<?php endforeach ?>
<span>清單 <?= count($checklist) ?> ／ 標記 <?= count($rows) ?></span>
<small></small>
</header>
<svg xmlns="http://www.w3.org/2000/svg" viewBox="<?= "$x $y $w $h" ?>" style="max-width:<?= 242*$w/$h ?>mm" overflow="hidden">
<image href="<?= esc($image['url']) ?>" width="<?= $image['width'] ?>" height="<?= $image['height'] ?>"/>
<?php foreach ($rows as $row):
    $key = CirclePriority::mapKey($row);
    $color = $colors[$key];
    $stroke = !empty($row['is_tracked']) ? 3.5 : (in_array($key, ['ignore','blacklist'], true) ? 2 : 1);
    $vertical = $row['axis'] === 'y';
    $width = $vertical ? 36 : 16;
    $height = $vertical ? 14 : 36;
?>
<rect class="<?= $key ?>" x="<?= $row['left']-$width/2 ?>" y="<?= $row['top']-$height/2 ?>" width="<?= $width ?>" height="<?= $height ?>"
 fill="<?= $color ?>" fill-opacity=".49" stroke="<?= empty($row['is_tracked']) ? $color : '#101619' ?>" stroke-width="<?= $stroke ?>"/>
<?php endforeach ?>
</svg>
<ul>
<?php foreach ($checklist as $row): $key = CirclePriority::mapKey($row); ?>
<li class="<?= $key ?>"><b style="border-color:<?= $colors[$key] ?>"><?= esc(mb_convert_kana($row['block_name'],'a').sprintf('%02d',$row['space_no']).$row['space_no_sub']) ?>
<?php if (isset(CirclePriority::OPTIONS[$key])): ?><span class="rank"><?= CirclePriority::OPTIONS[$key] ?></span><?php endif ?>
</b>
<div class="details"><?= esc($row['circle_name']) ?>
<?php $note = trim((string)($row['note'] ?? '')); ?>
<?php if ($note !== ''): ?>
<span class="note" title="<?= esc($note) ?>"><?= esc($note) ?></span>
<?php endif ?>
</div></li>
<?php endforeach ?>
</ul>
</section>
<?php endforeach ?>
<script>
const state=document.querySelector('#state');
function setupCosts(){
    const sheets=[...document.querySelectorAll('section')];
    const bar=document.querySelector('#costs');
    const price=(color)=>15*color+2*(sheets.length-color);
    const button=(label,click)=>{
        const el=document.createElement('button');
        el.textContent=label;
        el.onclick=click;
        bar.append(el);
        return el;
    };
    const choices=sheets.map((sheet,i)=>{
        const control=button('',()=>{
            sheet.classList.toggle('mono');
            update();
        });
        control.className='sheet-choice';
        sheet.before(control);
        return control;
    });
    const modes=[
        ['全彩',()=>false],
        ['地圖彩色・續表黑白',sheet=>!sheet.querySelector('svg')],
        ['全黑白',()=>true]
    ].map(([label,isMono])=>{
        const flags=sheets.map(isMono);
        const el=button(label+' $'+price(flags.filter(flag=>!flag).length),()=>{
            sheets.forEach((sheet,i)=>sheet.classList.toggle('mono',flags[i]));
            update();
        });
        return {flags,el};
    });
    const total=document.createElement('span');
    total.id='total';
    bar.append(total);
    const batches=['color','mono'].map(type=>button(type==='color'?'只印彩色頁':'只印黑白頁',()=>{
        document.body.dataset.batch=type;
        window.print();
    }));
    window.addEventListener('afterprint',()=>delete document.body.dataset.batch);
    function update(){
        const flags=sheets.map(sheet=>sheet.classList.contains('mono'));
        const mono=flags.filter(Boolean).length,color=flags.length-mono;
        choices.forEach((el,i)=>el.textContent='第 '+(i+1)+' 頁 · '+(flags[i]?'黑白 $2，改彩色':'彩色 $15，改黑白'));
        const selected=modes.find(mode=>mode.flags.every((v,i)=>v===flags[i]));
        modes.forEach(mode=>mode.el.setAttribute('aria-pressed',mode===selected));
        total.textContent='彩色 '+color+' 張 · 黑白 '+mono+' 張 · 共 NT$'+price(color);
        batches.forEach(el=>el.hidden=!color||!mono);
    }
    update();
}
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
                next.querySelector('strong').append('　清單續表');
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
        setupCosts();
        state.textContent=pages.length+' 頁';
        document.querySelector('#print').disabled=false;
    }catch{state.textContent='底圖載入失敗，請重新整理'}
});
</script>
</html>
