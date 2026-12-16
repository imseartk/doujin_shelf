<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<style>
.ticket-toolbar{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin:12px 0}
.ticket-screen{width:100%;max-width:1200px;aspect-ratio:3/2;display:block;background:#e9eeee;border:1px solid #637779;touch-action:none}
.ticket-screen:focus{outline:2px solid #25787e}
.ticket-toolbar input{min-width:0;flex:1 1 180px;max-width:500px}
.ticket-key{width:42px;height:38px;padding:0}
#ticket-status{overflow-wrap:anywhere}
.ticket-viewport{overflow:auto;max-width:1200px;contain:inline-size}
.ticket-modes{display:none}
@media(any-pointer:coarse),(max-width:800px){
    .ticket-modes{display:flex;gap:4px;margin-bottom:8px}
    .ticket-viewport{max-height:68dvh}
    .ticket-modes button{flex:1;min-height:44px;padding:4px;font-size:14px}
    .ticket-modes button[aria-pressed=true]{background:#176865;color:white}
    .ticket-viewport .ticket-screen{max-width:none;height:auto}
}
</style>
<section class="page-head"><h1><?= esc($browserSite) ?></h1><a href="/">&#x56DE;&#x9996;&#x9801;</a></section>
<form id="ticket-form" class="ticket-toolbar" data-site="<?= esc($browserSite) ?>" data-persistent="<?= (int) $persistent ?>">
<?= csrf_field() ?>
<button type="submit" id="ticket-open" class="button primary">&#x958B;&#x555F;&#x700F;&#x89BD;&#x5668;</button>
<button type="button" id="ticket-close" class="button" disabled><?= $persistent ? '關閉並保留登入' : '關閉並清除登入狀態' ?></button>
</form>
<p id="ticket-status" role="status" aria-live="polite">&#x5C1A;&#x672A;&#x958B;&#x555F;</p>
<div class="ticket-modes" role="group" aria-label="觸控模式">
    <button data-mode="scroll" aria-pressed="true">滑頁</button>
    <button data-mode="drag" aria-pressed="false">拖曳</button>
    <button data-mode="pan" aria-pressed="false">移動畫面</button>
    <button id="ticket-zoom" aria-label="切換放大倍率">1×</button>
</div>
<div class="ticket-viewport">
<canvas id="ticket-screen" class="ticket-screen" width="1200" height="800" tabindex="0" aria-label="<?= esc($browserSite) ?> remote browser"></canvas>
</div>
<form id="ticket-text-form" class="ticket-toolbar" autocomplete="off">
<input id="ticket-text" type="password" autocomplete="off" aria-label="Remote input" maxlength="2000">
<button type="submit" class="button">&#x9001;&#x51FA;&#x6587;&#x5B57;</button>
<button type="button" class="button ticket-key" data-key="Tab" title="Tab">&#x21E5;</button>
<button type="button" class="button ticket-key" data-key="Enter" title="Enter">&#x21B5;</button>
<button type="button" class="button ticket-key" data-key="Backspace" title="Backspace">&#x232B;</button>
<button type="button" class="button ticket-key" data-key="Escape" title="Escape">Esc</button>
</form>
<script src="/assets/ticket-browser.js?v=<?= filemtime(FCPATH . 'assets/ticket-browser.js') ?>" defer></script>
<?= $this->endSection() ?>
