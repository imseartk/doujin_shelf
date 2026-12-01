<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<style>
.browser-tools { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin: 12px 0; }
.browser-tools [hidden], #suruga-workflow[hidden], #melon-workflow[hidden] { display: none !important; }
.browser-tools select { max-width: 100%; min-width: 0; }
.browser-tools .browser-product { flex: 1 1 320px; }
.browser-screen { width: 100%; max-width: 1200px; aspect-ratio: 3 / 2; display: block; background: #eceff0; border: 1px solid #66797c; touch-action: none; }
.browser-screen:focus { outline: 2px solid #25787e; outline-offset: 2px; }
.browser-status, .browser-result { overflow-wrap: anywhere; }
.browser-result { padding: 12px 0; border-bottom: 1px solid var(--line); }
.browser-tools input { max-width: 100%; min-width: 0; flex: 1 1 220px; }
.browser-key { width: 40px; height: 36px; padding: 0; }
</style>
<section class="page-head"><div><h1>店家驗證</h1></div><a href="/sources">回購物車</a></section>
<form id="browser-form" class="browser-tools">
    <?= csrf_field() ?>
    <label for="browser-site">平台</label>
    <select id="browser-site"><?php foreach ($groups as $name => $items): ?><option value="<?= esc($name) ?>"><?= esc($name) ?></option><?php endforeach; ?></select>
    <select id="browser-product" class="browser-product" aria-label="商品">
        <?php foreach (($surugaSamples ?? []) as $id => $label): ?>
        <option data-site="駿河屋" value="sample:<?= esc((string)$id) ?>"><?= esc('解析範例 · ' . $label . ' · ' . $id) ?></option>
        <?php endforeach; ?>
        <?php foreach ($melonSamples as $id => $label): ?>
        <option data-site="Melonbooks" value="sample:<?= esc((string)$id) ?>"><?= esc($label . ' · ' . $id) ?></option>
        <?php endforeach; ?>
        <?php foreach ($groups as $name => $items): ?>
        <?php foreach ($items as $item): ?><option data-site="<?= esc($name) ?>" value="<?= (int) $item['id'] ?>"><?= esc($item['shop_name'] . ' · ' . $item['title']) ?></option><?php endforeach; ?>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="button primary" id="browser-open">開啟商品</button>
    <button type="button" class="button" id="browser-read" disabled>完成驗證，讀取結果</button>
    <button type="button" class="button ghost" id="browser-close" disabled>關閉工作階段</button>
</form>
<section id="suruga-workflow" hidden>
    <h2>更新價格與庫存</h2>
    <div class="browser-tools">
        <button type="button" class="button primary" id="suruga-sources" disabled>更新現有購物車（含分店）</button>
        <select id="suruga-target" aria-label="願望清單搜尋店鋪">
            <option value="">本館優先，缺貨查已分類分店</option>
            <?php foreach (($surugaShops ?? []) as $shop): ?>
                <option value="<?= (int)$shop['id'] ?>"><?= esc($shop['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="button" class="button primary" id="suruga-wishlist" disabled>搜尋願望清單並更新來源</button>
        <button type="button" class="button ghost" id="suruga-stop" disabled>停止</button>
    </div>
    <p id="suruga-progress" role="status">尚未開始</p>
    <ol id="suruga-results"></ol>
</section>
<section id="melon-workflow">
    <h2 id="workflow-title">批次驗證 SOP</h2>
    <ol><li>開啟商品並完成驗證</li><li>批次核對價格與庫存</li><li>檢查結果</li></ol>
    <div class="browser-tools">
        <select id="melon-batch-scope" aria-label="試跑範圍"><option value="sources">現有來源（含分店）</option><option value="samples">自動核對解析範例</option></select>
        <button type="button" class="button primary" id="melon-batch" disabled>完成驗證，批次試跑</button>
        <button type="button" class="button ghost" id="melon-stop" disabled>停止試跑</button>
    </div>
    <p id="melon-progress" role="status">尚未開始 · 唯讀</p>
    <ol id="melon-results"></ol>
    <p id="suruga-rule" hidden>本館有貨：只採本館。確認本館缺貨後，自動讀取分店清單，去除店名空白後比對現有啟用店鋪。無法辨識或驗證受阻時暫停。</p>
    <details><summary>待接續項目</summary><p>願望清單搜尋、同書配對、來源新增與庫存寫入。</p></details>
</section>
<p id="browser-status" class="browser-status" role="status" aria-live="polite">尚未開啟商品</p>
<div id="browser-result" class="browser-result" hidden></div>
<canvas id="browser-screen" class="browser-screen" width="1200" height="800" tabindex="0" aria-label="AWS 遠端商品頁"></canvas>
<form id="browser-text-form" class="browser-tools">
    <input id="browser-text" type="password" autocomplete="off" aria-label="輸入到遠端欄位的文字" placeholder="輸入文字">
    <button type="submit" class="button">送出文字</button>
    <button type="button" class="button browser-key" data-key="Tab" title="下一個欄位" aria-label="下一個欄位">⇥</button>
    <button type="button" class="button browser-key" data-key="Enter" title="Enter" aria-label="Enter">↵</button>
    <button type="button" class="button browser-key" data-key="Backspace" title="刪除前一字" aria-label="刪除前一字">⌫</button>
    <button type="button" class="button browser-key" data-key="ArrowUp" title="向上" aria-label="向上">↑</button>
    <button type="button" class="button browser-key" data-key="ArrowDown" title="向下" aria-label="向下">↓</button>
</form>
<script src="/assets/shop-browser.js?v=<?= filemtime(FCPATH . 'assets/shop-browser.js') ?>" defer></script>
<?= $this->endSection() ?>
