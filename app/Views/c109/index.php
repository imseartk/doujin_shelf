<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<?php
    $hall = $hall ?? '';
    $block = $block ?? '';
    $blockOptions = $blockOptions ?? [];
    $pageUrl = static function (int $targetPage) use ($q, $day, $relation, $priority, $hall, $block): string {
        $params = array_filter([
            'q' => $q,
            'day' => $day,
            'relation' => $relation,
            'priority' => $priority,
            'hall' => $hall,
            'block' => $block,
            'page' => $targetPage > 1 ? $targetPage : '',
        ], static fn ($value) => $value !== '' && $value !== null);

        return '/c109' . ($params === [] ? '' : '?' . http_build_query($params));
    };

    $rowClass = static function (array $row): string {
        if (! empty($row['is_tracked'])) {
            return 'c108-row-tracked';
        }
        if (! empty($row['local_circle_id'])) {
            return 'c108-row-known';
        }

        return 'c108-row-unknown';
    };
    $mapNoticeUrl = static function (array $row): string {
        $params = array_filter([
            'q' => (string) ($row['circle_name'] ?? ''),
            'day' => (string) ($row['day'] ?? ''),
            'map' => (string) ($row['map_filename'] ?? ''),
            'relation' => 'all',
        ], static fn ($value) => $value !== '' && $value !== null);

        return '/c109/map?' . http_build_query($params);
    };
    $webCatalogNoticeUrl = static function (array $row): string {
        $wcid = (int) ($row['wcid'] ?? 0);
        if ($wcid <= 0) {
            return '';
        }

        return 'https://webcatalog.circle.ms/circle/' . $wcid;
    };
?>
<section class="page-head">
    <div>
        <h1>C109</h1>
        <p>確認這次活動的社團、攤位與巡迴候選。</p>
    </div>
    <a class="button ghost" href="/c109/map">地圖</a>
</section>

<?php if (! empty($unreadNotices)): ?>
    <section class="c108-notices">
        <div class="c108-notices-head">
            <div>
                <h2>追蹤社團更新</h2>
                <p><?= number_format(count($unreadNotices)) ?> 件未讀更新。點進確認後可以標記已讀。</p>
            </div>
            <form method="post" action="/c109/notices/read-all">
                <?= csrf_field() ?>
                <button class="button small ghost" type="submit">全部已讀</button>
            </form>
        </div>
        <div class="c108-notice-list">
            <?php foreach ($unreadNotices as $notice): ?>
                <article class="c108-notice-card <?= ! empty($notice['is_tracked']) ? 'tracked' : 'known' ?>">
                    <?php $noticeCutUrl = (string) ($notice['cut_image_url'] ?? ''); ?>
                    <?php if ($noticeCutUrl !== ''): ?>
                        <img class="c108-notice-cut" src="<?= esc($noticeCutUrl) ?>" alt="">
                    <?php else: ?>
                        <div class="c108-notice-cut c108-notice-cut-empty">no image</div>
                    <?php endif; ?>
                    <div class="c108-notice-body">
                        <div class="c108-notice-title">
                            <strong><?= esc($notice['circle_name'] ?? '') ?></strong>
                            <span><?= esc($notice['position_label'] ?? '') ?></span>
                        </div>
                        <div><?= esc($notice['update_notice_text'] ?? '社團資訊更新') ?></div>
                        <?php if (! empty($notice['description'])): ?>
                            <div class="muted"><?= esc(mb_strimwidth((string) $notice['description'], 0, 120, '...', 'UTF-8')) ?></div>
                        <?php endif; ?>
                        <div class="muted">偵測時間 <?= esc($notice['update_detected_at'] ?? '') ?></div>
                    </div>
                    <div class="c108-notice-actions">
                        <a class="button small" href="<?= esc($mapNoticeUrl($notice)) ?>">地圖</a>
                        <?php $webCatalogUrl = $webCatalogNoticeUrl($notice); ?>
                        <?php if ($webCatalogUrl !== ''): ?>
                            <a class="button small ghost" href="<?= esc($webCatalogUrl) ?>" target="_blank" rel="noopener">公式</a>
                        <?php endif; ?>
                        <form method="post" action="/c109/notices/<?= (int) $notice['id'] ?>/read">
                            <?= csrf_field() ?>
                            <button class="button small ghost" type="submit">已讀</button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<section class="c108-summary">
    <div><strong><?= number_format((int) $summary['total']) ?></strong><span>全部社團</span></div>
    <div><strong><?= number_format((int) $summary['known']) ?></strong><span>買過 / 已建檔</span></div>
    <div><strong><?= number_format((int) $summary['tracked']) ?></strong><span>追蹤中</span></div>
</section>

<form class="toolbar c109-filters" method="get" action="/c109">
    <input type="search" name="q" value="<?= esc($q) ?>" placeholder="搜尋社團、作者、攤位、備註">
    <select name="day">
        <option value="">全部日別</option>
        <option value="1" <?= $day === '1' ? 'selected' : '' ?>>1日目</option>
        <option value="2" <?= $day === '2' ? 'selected' : '' ?>>2日目</option>
        <option value="3" <?= $day === '3' ? 'selected' : '' ?>>3日目</option>
    </select>
    <select name="hall" aria-label="館別">
        <option value="">全部館別</option>
        <?php foreach (['E123'=>'東123','E7'=>'東7','W12'=>'西','S12'=>'南'] as $value=>$label): ?>
            <option value="<?= esc($value) ?>" <?= $hall===$value?'selected':'' ?>><?= esc($label) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="block" aria-label="排別">
        <option value="">全部排別</option>
        <?php foreach ($blockOptions as $value=>$maps): ?>
            <option value="<?= esc($value) ?>" data-halls="<?= esc(implode('|',$maps)) ?>" <?= $block===(string)$value?'selected':'' ?>><?= esc($value) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="relation">
        <option value="">全部社團</option>
        <option value="unknown" <?= $relation === 'unknown' ? 'selected' : '' ?>>一般社團</option>
        <option value="known" <?= $relation === 'known' ? 'selected' : '' ?>>買過的社團</option>
        <option value="tracked" <?= $relation === 'tracked' ? 'selected' : '' ?>>追蹤中</option>
    </select>
    <select name="priority">
        <option value="">全部優先度</option>
        <option value="must" <?= $priority === 'must' ? 'selected' : '' ?>>必看</option>
        <option value="high" <?= $priority === 'high' ? 'selected' : '' ?>>優先</option>
        <option value="normal" <?= $priority === 'normal' ? 'selected' : '' ?>>普通</option>
        <option value="ignore" <?= $priority === 'ignore' ? 'selected' : '' ?>>忽略</option>
        <option value="blacklist" <?= $priority === 'blacklist' ? 'selected' : '' ?>>黑名單</option>
    </select>
    <button class="button primary" type="submit">搜尋</button>
    <a class="button ghost" href="/c109">清除</a>
</form>

<div class="list-summary">
    <span>共 <?= number_format((int) $total) ?> 筆</span>
    <span>第 <?= number_format((int) $page) ?> / <?= number_format((int) $totalPages) ?> 頁</span>
</div>

<div class="table-wrap">
    <table class="data-table c108-table c109-list-table">
        <thead>
            <tr>
                <th>圖片</th>
                <th>社團名</th>
                <th>C109資訊</th>
                <th>是否追蹤</th>
                <th>優先度</th>
                <th>備註</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $row): ?>
                <tr class="<?= esc($rowClass($row)) ?>" data-booth-id="<?= (int)$row['id'] ?>" data-circle-id="<?= (int)($row['local_circle_id'] ?? 0) ?>">
                    <td>
                        <?php $cutUrl = (string) ($row['cut_image_url'] ?? ''); ?>
                        <?php if ($cutUrl !== ''): ?>
                            <button type="button" class="c109-cut-button" aria-label="放大社團圖片"><img class="c108-cut" src="<?= esc($cutUrl) ?>" alt="<?= esc($row['circle_name']) ?>"></button>
                        <?php else: ?>
                            <div class="c108-cut-empty">no image</div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="title-main"><?= esc($row['circle_name']) ?></div>
                        <?php if (! empty($row['circle_kana'])): ?>
                            <div class="muted"><?= esc($row['circle_kana']) ?></div>
                        <?php endif; ?>
                        <?php if (! empty($row['pen_name'])): ?>
                            <div class="muted"><?= esc($row['pen_name']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="title-main"><?= esc($row['position_label'] ?? '') ?></div>
                        <div class="muted">
                            <?= esc(trim((string) ($row['map_name'] ?? '') . ' ' . (string) ($row['area_name'] ?? '') . ' ' . (string) ($row['space_label'] ?? ''))) ?>
                        </div>
                        <div class="muted">x/y <?= esc((string) ($row['xpos'] ?? '')) ?>, <?= esc((string) ($row['ypos'] ?? '')) ?></div>
                    </td>
                    <td>
                        <button type="button" data-field="is_tracked" class="button small circle-track-toggle c109-editor <?= !empty($row['is_tracked'])?'primary':'ghost' ?>" aria-pressed="<?= !empty($row['is_tracked'])?'true':'false' ?>" <?= empty($row['local_circle_id'])?'hidden':'' ?>><?= !empty($row['is_tracked'])?'追蹤中':'未追蹤' ?></button>
                    </td>
                    <td>
                        <select class="c109-editor" data-field="priority" aria-label="優先度" <?= empty($row['local_circle_id'])?'hidden':'' ?>>
                            <?php foreach (\App\Libraries\CirclePriority::OPTIONS as $value=>$label): ?>
                                <option value="<?= esc($value) ?>" <?= ($row['priority'] ?? 'normal')===$value?'selected':'' ?>><?= esc($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td>
                        <textarea class="c109-editor" data-field="note" rows="3" maxlength="10000" aria-label="社團備註" <?= empty($row['local_circle_id'])?'hidden':'' ?>><?= esc($row['note'] ?? '') ?></textarea>
                        <button class="button small c109-save" type="button"><?= empty($row['local_circle_id'])?'綁定並追蹤':'儲存' ?></button>
                        <span class="c109-save-status" role="status"></span>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($rows === []): ?>
                <tr><td colspan="6" class="empty">沒有符合條件的 C109 社團。</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if ($totalPages > 1): ?>
    <nav class="pagination">
        <a class="button small <?= $page <= 1 ? 'disabled' : '' ?>" href="<?= $page <= 1 ? '#' : esc($pageUrl($page - 1)) ?>">上一頁</a>
        <?php
            $start = max(1, $page - 3);
            $end = min($totalPages, $page + 3);
        ?>
        <?php if ($start > 1): ?>
            <a class="button small" href="<?= esc($pageUrl(1)) ?>">1</a>
            <?php if ($start > 2): ?><span class="pagination-gap">...</span><?php endif; ?>
        <?php endif; ?>
        <?php for ($i = $start; $i <= $end; $i++): ?>
            <a class="button small <?= $i === $page ? 'primary' : '' ?>" href="<?= esc($pageUrl($i)) ?>"><?= $i ?></a>
        <?php endfor; ?>
        <?php if ($end < $totalPages): ?>
            <?php if ($end < $totalPages - 1): ?><span class="pagination-gap">...</span><?php endif; ?>
            <a class="button small" href="<?= esc($pageUrl($totalPages)) ?>"><?= $totalPages ?></a>
        <?php endif; ?>
        <a class="button small <?= $page >= $totalPages ? 'disabled' : '' ?>" href="<?= $page >= $totalPages ? '#' : esc($pageUrl($page + 1)) ?>">下一頁</a>
    </nav>
<?php endif; ?>
<div id="c109-csrf" hidden><?= csrf_field() ?></div>
<dialog id="c109-image-dialog" aria-label="社團圖片">
    <form method="dialog"><button type="submit" class="button ghost" aria-label="關閉">&#215;</button></form>
    <img alt="">
</dialog>
<style>
.c109-filters { flex-wrap:wrap; }
.c109-filters input[type="search"] { flex:1 1 260px; min-width:180px; }
.c109-list-table th:nth-child(3), .c109-list-table td:nth-child(3) { min-width:230px; }
.c109-list-table th:nth-child(5), .c109-list-table td:nth-child(5) { min-width:130px; }
.c109-editor[hidden] { display:none !important; }
.c109-cut-button { display:block; border:0; padding:0; background:transparent; cursor:zoom-in; }
.c109-cut-button .c108-cut { object-fit:contain; }
.c109-editor[data-field="note"] { width:100%; min-width:180px; max-width:360px; }
.c109-save-status { display:block; max-width:360px; overflow-wrap:anywhere; }
#c109-image-dialog { border:1px solid #718581; border-radius:8px; padding:12px; max-width:95vw; max-height:95dvh; }
#c109-image-dialog::backdrop { background:rgba(0,0,0,.65); }
#c109-image-dialog form { display:flex; justify-content:flex-end; margin:0 0 8px; }
#c109-image-dialog img { display:block; width:auto; height:auto; max-width:85vw; max-height:78dvh; object-fit:contain; }
</style>
<script src="/assets/c109-list.js?v=<?= filemtime(FCPATH . 'assets/c109-list.js') ?>" defer></script>
<?= $this->endSection() ?>
