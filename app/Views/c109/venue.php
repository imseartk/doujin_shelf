<!doctype html>
<html lang="zh-Hant">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>C109 全館圖</title>
<style>
*{box-sizing:border-box}
body{margin:0;height:100vh;height:100dvh;display:flex;flex-direction:column;color:#163638;background:white;font:15px system-ui,sans-serif;padding:env(safe-area-inset-top) env(safe-area-inset-right) env(safe-area-inset-bottom) env(safe-area-inset-left)}
header,nav,footer{display:flex;align-items:center;padding:8px;gap:5px}
strong{font-size:18px;margin-right:auto}
button,select,a{font:inherit;color:inherit;background:white;border:1px solid #bccdca;border-radius:7px;min-height:44px;min-width:44px;display:grid;place-items:center;cursor:pointer}
button:hover,a:hover{background:#edf6f3}
select{padding:0 6px}
nav{padding-top:0}
nav button{flex:1;padding:0 2px;font-weight:650;font-size:14px}
button[aria-pressed=true]{background:#116764;color:white;border-color:#116764}
main{position:relative;flex:1;min-height:0;background:#eaf1f0;overflow:hidden}
canvas{position:absolute;width:100%;height:100%;touch-action:none;cursor:grab}
#streets{pointer-events:none;opacity:.76}
#streetState{position:absolute;bottom:5px;left:50%;transform:translateX(-50%);font-size:12px;background:white;color:#894114;pointer-events:none;white-space:nowrap}
#google{display:flex;align-items:center;gap:4px;color:#0757ba;font-weight:bold;padding:4px 8px;min-height:38px;border:1px solid #bccdca;text-decoration:none}
@media(max-width:380px){strong{font-size:14px}nav{gap:2px}nav button{font-size:12px}}
aside{position:absolute;right:8px;bottom:8px;display:grid;gap:4px}
#fix{position:absolute;top:8px;left:8px;right:8px;pointer-events:none;text-align:center;font-size:13px;font-weight:600}
#fix:not(:empty){background:#fffffff2;padding:6px;border-radius:5px}
#locate{font-size:14px;padding:0 10px}
#center:disabled{display:none}
#resetFix{position:absolute;bottom:8px;right:8px;font-size:14px}
#resetFix[hidden]{display:none}
#venue{user-select:none;-webkit-touch-callout:none}
@media(orientation:landscape){#resetFix{left:8px;right:auto}}
footer a{display:inline;border:0;min-height:0;color:inherit}
@media(orientation:portrait){aside{left:8px;right:auto}}
@media(orientation:landscape) and (max-height:550px){header{gap:2px;padding:4px}select{padding:0}}
footer{font-size:12px;color:#485d60;justify-content:center;flex-wrap:wrap}
footer b{color:#ab460e}
output{position:absolute;top:8px;left:8px;background:white;color:#962b20}
@media(orientation:landscape) and (max-height:550px){body{display:grid;grid-template-columns:210px 1fr;grid-template-rows:auto 1fr auto}main{grid-column:2;grid-row:1/4}nav{flex-wrap:wrap;align-content:start}nav button{flex-basis:45%}strong{font-size:14px}}
@media(orientation:landscape) and (max-height:550px){
header strong{display:none}
header{justify-content:space-between}
#locate{white-space:nowrap;padding:0 6px}
footer{padding:3px 6px}
}
</style>
</head>
<body>
<header>
<a href="/c109" aria-label="回 C109" title="回 C109"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m12 19-7-7 7-7M5 12h14"/></svg></a>
<strong><?= isset($live) ? 'C109 巡迴' : 'C109 全館圖' ?></strong>
<?php if (isset($live)): ?>
<button id="compass" aria-label="指南針" title="指南針" aria-pressed="false">方位</button>
<?php endif ?>
<button id="locate" aria-pressed="false">定位</button>
<select aria-label="日期"><option value="1">1日目</option><option value="2">2日目</option><option value="3" selected>3日目</option></select>
</header>
<nav><button id="area">周邊</button><?php foreach (['全館','西12','南12','東123','東7'] as $i=>$label): ?>
<button data-hall="<?= $i ?>"><?= $label ?></button>
<?php endforeach ?></nav>
<main>
<canvas id="streets" aria-hidden="true"></canvas>
<canvas id="venue" aria-label="C109 西南東館與連絡通道"></canvas>
<div id="streetState"></div>
<div id="fix"></div>
<button id="resetFix" hidden>清除校正</button>
<output role="status"></output>
<aside>
<button id="center" title="回到我的位置" aria-label="回到我的位置" disabled><svg width="24" height="24" viewBox="0 0 24 24" stroke="#0757ba" fill="none" stroke-width="2"><circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="3" fill="#0757ba"/><path d="M12 0v4m0 8v0m0 8v4M0 12h4m16 0h4"/></svg></button>
<button id="rotate" title="旋轉 90°" aria-label="旋轉 90°">↻</button>
<button id="plus" title="放大" aria-label="放大">＋</button>
<button id="minus" title="縮小" aria-label="縮小">−</button>
</aside>
</main>
<?php if (isset($live)): ?>
<?= view('c109/live', ['live'=>$live]) ?>
<?php endif ?>
<footer><a id="google" href="https://www.google.com/maps/dir/?api=1&amp;destination=Tokyo%20Big%20Sight%2C%20Ariake%2C%20Tokyo%2C%20Japan&amp;travelmode=walking" target="_blank" rel="noopener noreferrer">Google Maps 步行到會場 ↗</a>
<span><b>橘線：西往東</b> 通道與定位為估算，依現場引導 · <a href="https://maps.gsi.go.jp/development/ichiran.html" target="_blank" rel="noopener">地理院タイル加工</a></span></footer>
<script src="/assets/venue109.js?v=<?= filemtime(FCPATH.'assets/venue109.js') ?>"></script>
</body></html>
