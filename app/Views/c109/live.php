<style>
#tour{padding:6px 8px;border-top:1px solid #cadbd6;background:white;min-width:0}
#tour div{display:flex;gap:4px}
#tour button{flex:1;padding:3px;font-size:14px}
#tour #goal{width:100%;display:block;text-align:left;padding:5px 8px;color:#fff;background:#115957;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
#goal span{display:block;font-size:12px;margin-top:2px}
#goal span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;min-height:16px}
#compass{font-size:13px;padding:0 4px}
@media(max-width:400px){body:has(#tour) header strong:not(#visitTitle){display:none}}
#where{display:block;font-size:13px;font-weight:600;min-height:21px}
#tour div{margin-top:5px}
#visit{width:min(100%,520px);max-height:78dvh;border:0;border-radius:8px;padding:0;color:inherit}
#visit::backdrop{background:#14292877}
#visit header{position:sticky;top:0;background:white;border-bottom:1px solid #dce5e3}
#visitContent{padding:10px;overflow-wrap:anywhere}
#visitContent button{width:100%;display:block;text-align:left;padding:10px;margin-bottom:6px}
#visitContent button.primary{background:#115957;color:white;text-align:center}
#visitContent span{display:block;font-size:13px;margin-top:4px}
#visitContent p{white-space:pre-wrap}
#visitContent input{width:100%;padding:10px;font:16px system-ui;margin-bottom:8px}
#visitContent h3{margin:6px 0}
#visit strong{display:block;font-size:17px}
body:has(#tour) footer{padding:2px;font-size:11px}
body:has(#tour) #google{display:none}
@media(orientation:landscape) and (max-height:550px){
body:has(#tour){grid-template-columns:218px 1fr;grid-template-rows:auto auto 1fr auto;overflow:auto}
body:has(#tour) main{grid-row:1/5;position:sticky;top:0;height:100dvh}
#tour div{display:grid;grid-template-columns:1fr 1fr}
#tour{padding:3px}
#tour button{min-height:36px}
#tour #goal{font-size:13px}
body:has(#tour) header{gap:2px}
body:has(#tour) #locate{padding:0 2px;font-size:12px}
body:has(#tour) select{font-size:13px}
}
@media(max-height:540px){body:has(#tour) aside{display:flex;bottom:2px}}
</style>
<div id="tour">
<span id="where"></span>
<button id="goal"></button>
<div>
<button id="pin" aria-pressed="false">手動定位</button>
<button id="near">附近</button>
<button id="nextStop">下一攤</button>
<button id="roster">清單</button>
</div>
</div>
<dialog id="visit">
<header><strong id="visitTitle"></strong><button id="closeVisit" aria-label="關閉">×</button></header>
<div id="visitContent"></div>
</dialog>
<script id="tourData" type="application/json"><?= json_encode($live, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
<script src="/assets/live109.js?v=<?= filemtime(FCPATH.'assets/live109.js') ?>"></script>
