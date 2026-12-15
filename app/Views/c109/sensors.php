<!doctype html>
<html lang="zh-Hant">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>C109 感測器測試</title>
<style>
body{margin:0 auto;padding:18px;max-width:460px;font:16px system-ui;color:#153839;background:#f6faf9}
header,div,p{display:flex;align-items:center;justify-content:space-between;gap:10px}
h1{font-size:19px}a{color:#176664}
button{font:inherit;min-height:48px;border:0;border-radius:6px;background:#126860;color:white;flex:1}
button:disabled{opacity:.45}
section{margin:20px auto;width:162px;height:162px;border-radius:50%;border:2px solid #39736f;display:grid;place-items:center;background:repeating-conic-gradient(#699793 0 1deg,transparent 1deg 10deg)}
i{background:white;border-radius:50%;width:146px;height:146px;text-align:center;font:bold 18px system-ui;color:#b23c1f}
i:after{content:"";display:block;margin:auto;width:26px;height:98px;background:linear-gradient(#bf421b 50%,#789593 50%);clip-path:polygon(50% 0,100% 50%,50% 100%,0 50%)}
i.off{color:transparent}i.off:after{opacity:0}
strong{display:block;text-align:center;font-size:21px}
p{padding:10px 0;margin:0;border-bottom:1px solid #ccdad8;font-size:14px}
output{text-align:right;font-variant-numeric:tabular-nums}
small{display:block;margin-top:14px;color:#486260}
</style>
<header><h1>C109 感測器測試</h1><a href="/c109/venue">全館圖</a></header>
<div><button id="start">開始測試</button><button id="stop" disabled>停止並清除</button></div>
<section><i class="off">北</i></section>
<strong>尚未啟動</strong>
<p>方向來源<output id="source"></output></p>
<p>旋轉 α／β／γ<output id="angles"></output></p>
<p>加速度 m/s²<output id="acc"></output></p>
<p>方向／動作頻率<output id="rate"></output></p>
<p>定位精度<output id="accuracy"></output></p>
<p>緯度／經度<output id="coords"></output></p>
<small>手機平放，螢幕上緣朝前。方位未校正真北。資料只在本頁顯示，離開畫面即停止。</small>
<script src="/assets/sensors109.js?v=<?= filemtime(FCPATH.'assets/sensors109.js') ?>"></script>
</html>
