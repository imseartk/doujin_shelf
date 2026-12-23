<?= $this->extend('layouts/app') ?>

<?= $this->section('content') ?>
<?php
    $returnTo = '/circles';
    $queryParams = array_filter([
        'q' => $q,
        'tracked' => $tracked,
        'priority' => $priority,
        'c109' => $binding,
        'works' => $works,
        'circlems' => $needsCirclems ? 'missing-with-booth' : '',
        'page' => $page > 1 ? $page : '',
    ], static fn ($value) => $value !== '' && $value !== null);
    if ($queryParams !== []) {
        $returnTo .= '?' . http_build_query($queryParams);
    }

    $socialLinks = static function (array $circle): array {
        return array_filter([
            'X' => $circle['twitter_url'] ?? null,
            'pixiv' => $circle['pixiv_url'] ?? null,
            'Web' => $circle['website_url'] ?? null,
            'BOOTH' => $circle['booth_url'] ?? null,
            'Melon' => $circle['melonbooks_url'] ?? null,
            'Tora' => $circle['toranoana_url'] ?? null,
        ], static fn ($url) => ! empty($url));
    };

    $pageUrl = static function (int $targetPage) use ($q, $tracked, $priority, $binding, $needsCirclems, $works): string {
        $params = array_filter([
            'q' => $q,
            'tracked' => $tracked,
            'priority' => $priority,
            'c109' => $binding,
            'works' => $works,
            'circlems' => $needsCirclems ? 'missing-with-booth' : '',
            'page' => $targetPage > 1 ? $targetPage : '',
        ], static fn ($value) => $value !== '' && $value !== null);

        return '/circles' . ($params === [] ? '' : '?' . http_build_query($params));
    };
?>
<section class="page-head">
    <div>
        <h1>社團清單</h1>
        <p>管理常買社團、追蹤優先度、社群連結與備註。</p>
    </div>
</section>

<form class="toolbar" method="get" action="/circles">
    <input type="search" name="q" value="<?= esc($q) ?>" placeholder="搜尋社團、首字、備註">
    <select name="tracked">
        <option value="">追蹤狀態</option>
        <option value="1" <?= $tracked === '1' ? 'selected' : '' ?>>追蹤中</option>
        <option value="0" <?= $tracked === '0' ? 'selected' : '' ?>>未追蹤</option>
    </select>
    <select name="priority">
        <option value="">全部優先度</option>
        <?php foreach ($priorityOptions as $value => $label): ?>
            <option value="<?= esc($value) ?>" <?= $priority === $value ? 'selected' : '' ?>><?= esc($label) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="c109" aria-label="C109 &#36899;&#21205;&#29376;&#24907;">
        <option value="">C109 &#20840;&#37096;</option>
        <option value="unlinked" <?= $binding === 'unlinked' ? 'selected' : '' ?>>C109 &#26410;&#36899;&#21205;</option>
        <option value="linked" <?= $binding === 'linked' ? 'selected' : '' ?>>C109 &#24050;&#36899;&#21205;</option>
    </select>
    <select name="circlems" aria-label="Circle.ms &#36899;&#21205;">
        <option value="">Circle.ms &#20840;&#37096;</option>
        <option value="missing-with-booth" <?= $needsCirclems ? 'selected' : '' ?>>有攤位或候選、未連動 Circle.ms</option>
    </select>
    <?= $this->include('c109/work_filter') ?>
    <button class="button primary" type="submit">搜尋</button>
    <a class="button ghost" href="/circles">清除</a>
</form>

<div class="list-summary">
    <span>共 <?= number_format((int) $total) ?> 個社團</span>
    <span>第 <?= number_format((int) $page) ?> / <?= number_format((int) $totalPages) ?> 頁</span>
</div>

<input type="hidden" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>">

<div class="table-wrap">
    <table class="data-table circles-table">
        <thead>
            <tr>
                <th>圖片</th>
                <th>是否追蹤</th>
                <th>優先度</th>
                <th>名稱</th>
                <th>社群資訊</th>
                <th>備註</th>
                <th>相關書籍</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($circles as $circle): ?>
            <?php
                $circleId = (int) $circle['id'];
                $formId = 'circle-form-' . $circleId;
                $isTracked = ! empty($circle['is_tracked']);
                $links = $socialLinks($circle);
            ?>
            <tr data-circle-row="<?= $circleId ?>">
                <td>
                    <?php if (! empty($circle['webcatalog_cut_url'])): ?>
                        <img class="circle-list-cut" src="<?= esc($circle['webcatalog_cut_url']) ?>" alt="">
                    <?php else: ?>
                        <div class="circle-list-cut-empty">no image</div>
                    <?php endif; ?>
                </td>
                <td>
                    <button
                        class="button small circle-track-toggle js-circle-track-toggle <?= $isTracked ? 'primary' : 'ghost' ?>"
                        type="button"
                        data-url="/circles/<?= $circleId ?>/track"
                    ><?= $isTracked ? '追蹤中' : '未追蹤' ?></button>
                </td>
                <td>
                    <select form="<?= esc($formId) ?>" name="priority">
                        <?php foreach ($priorityOptions as $value => $label): ?>
                            <option value="<?= esc($value) ?>" <?= ($circle['priority'] ?? 'normal') === $value ? 'selected' : '' ?>><?= esc($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </td>
                <td>
                    <div class="circle-name"><?= esc($circle['name']) ?></div>
                    <div class="muted circlems-binding-state js-circlems-binding-state">
                        <?= ! empty($circle['webcatalog_circle_id']) ? 'Circle.ms ' . esc($circle['webcatalog_circle_id']) : '未連動 Circle.ms' ?>
                    </div>
                    <div class="muted c108-binding-state js-c108-binding-state">
                        C109 <?= number_format((int) ($circle['c108_binding_count'] ?? 0)) ?> 攤位
                    </div>
                    <input class="circle-kana-input" form="<?= esc($formId) ?>" name="name_kana" value="<?= esc($circle['name_kana'] ?? '') ?>" placeholder="首字 / 讀音">
                    <div class="js-c109-placements">
                        <?php foreach (($placements[$circleId] ?? []) as $placement): ?>
                            <?= view('c109/work_button', ['booth' => $placement, 'workSummaries' => $workSummaries ?? []]) ?>
                            <div><a href="/c109/map?<?= esc(http_build_query(['day' => $placement['day'], 'map' => $placement['map_filename'], 'q' => $placement['position_label'], 'relation' => 'all'])) ?>">C109 <?= esc($placement['position_label']) ?></a></div>
                        <?php endforeach; ?>
                        <?php if (empty($placements[$circleId])): ?><span class="muted">&#23578;&#26410;&#36899;&#21205; C109</span><?php endif; ?>
                    </div>
                    <?php if (!empty($review[$circleId])): ?>
                        <details <?= count($review[$circleId]) === 1 ? 'open' : '' ?>>
                            <summary>C109 候選（<?= count($review[$circleId]) ?>）</summary>
                            <div>藏書作者：<?= esc(implode('、', $review[$circleId][0]['c']['authors']) ?: '無資料') ?></div>
                            <?php foreach ($review[$circleId] as ['p' => $candidate, 'why' => $why]): ?>
                                <p>
                                    <strong><?= esc($candidate['circle_name']) ?></strong> ／ <?= esc($candidate['pen_name'] ?: '無筆名') ?><br>
                                    <?= (int) $candidate['day'] ?>日目 <?= esc($candidate['position_label']) ?> · <?= esc(implode('、', $why)) ?><br>
                                    <a target="_blank" rel="noopener" href="/circles/<?= $circleId ?>/circlems?event_id=240&amp;q=<?= (int) $candidate['wcid'] ?>">核對綁定 WCID <?= (int) $candidate['wcid'] ?></a>
                                </p>
                            <?php endforeach ?>
                        </details>
                    <?php endif ?>
                </td>
                <td>
                    <div class="circle-social-links">
                        <?php foreach ($links as $label => $url): ?>
                            <a class="social-badge" href="<?= esc($url) ?>" target="_blank" rel="noopener noreferrer"><?= esc($label) ?></a>
                        <?php endforeach; ?>
                        <?php if ($links === []): ?>
                            <span class="muted">未設定</span>
                        <?php endif; ?>
                    </div>
                    <details class="circle-social-editor">
                        <summary>編輯連結</summary>
                        <input form="<?= esc($formId) ?>" name="twitter_url" value="<?= esc($circle['twitter_url'] ?? '') ?>" placeholder="X URL">
                        <input form="<?= esc($formId) ?>" name="pixiv_url" value="<?= esc($circle['pixiv_url'] ?? '') ?>" placeholder="pixiv URL">
                        <input form="<?= esc($formId) ?>" name="website_url" value="<?= esc($circle['website_url'] ?? '') ?>" placeholder="Website URL">
                        <input form="<?= esc($formId) ?>" name="booth_url" value="<?= esc($circle['booth_url'] ?? '') ?>" placeholder="BOOTH URL">
                        <input form="<?= esc($formId) ?>" name="melonbooks_url" value="<?= esc($circle['melonbooks_url'] ?? '') ?>" placeholder="Melonbooks URL">
                        <input form="<?= esc($formId) ?>" name="toranoana_url" value="<?= esc($circle['toranoana_url'] ?? '') ?>" placeholder="Toranoana URL">
                    </details>
                </td>
                <td>
                    <textarea form="<?= esc($formId) ?>" name="note" rows="3" placeholder="備註"><?= esc($circle['note'] ?? '') ?></textarea>
                </td>
                <td>
                    <a class="js-circle-books" href="/circles/<?= $circleId ?>/books" data-circle-name="<?= esc($circle['name'], 'attr') ?>" aria-haspopup="dialog">
                        <?= number_format((int) $circle['book_count']) ?> 本
                    </a>
                    <?php if ((int) $circle['wishlist_count'] > 0): ?>
                        <div class="muted">願望 <?= number_format((int) $circle['wishlist_count']) ?> 本</div>
                    <?php endif; ?>
                </td>
                <td class="actions">
                    <div class="circle-row-actions">
                        <button
                            class="button small ghost js-circlems-bind-open"
                            type="button"
                            data-circle-id="<?= $circleId ?>"
                            data-circle-name="<?= esc($circle['name']) ?>"
                            data-url="/circles/<?= $circleId ?>/circlems/candidates"
                            data-bind-url="/circles/<?= $circleId ?>/circlems/bind"
                        >連動</button>
                        <button
                            class="button small ghost js-c108-bind-open"
                            type="button"
                            data-circle-id="<?= $circleId ?>"
                            data-circle-name="<?= esc($circle['name']) ?>"
                            data-url="/circles/<?= $circleId ?>/c109/candidates"
                            data-bind-url="/circles/<?= $circleId ?>/c109/bind"
                        >C109</button>
                        <form id="<?= esc($formId) ?>" method="post" action="/circles/<?= $circleId ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="return_to" value="<?= esc($returnTo) ?>">
                            <button class="button small" type="submit">儲存</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if ($circles === []): ?>
            <tr><td colspan="8" class="empty">沒有符合條件的社團。</td></tr>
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

<div class="circlems-bind-modal js-c108-bind-modal" hidden>
    <div class="circlems-bind-backdrop js-c108-bind-close"></div>
    <section class="circlems-bind-card" role="dialog" aria-modal="true" aria-labelledby="c108-bind-title">
        <button class="circlems-bind-close js-c108-bind-close" type="button" aria-label="關閉">×</button>
        <div class="circlems-bind-head">
            <h2 id="c108-bind-title">C109 攤位連動</h2>
            <div class="muted js-c108-bind-current"></div>
        </div>
        <form class="circlems-bind-search js-c108-bind-search">
            <select name="day" class="js-c108-bind-day">
                <option value="">全部日程</option>
                <option value="1">1日目</option>
                <option value="2">2日目</option>
                <option value="3">3日目</option>
            </select>
            <input type="search" name="q" class="js-c108-bind-q" placeholder="社團、作者、發布物、簡介">
            <button class="button" type="submit">搜尋</button>
        </form>
        <div class="notice error js-c108-bind-error" hidden></div>
        <div class="circlems-bind-results js-c108-bind-results"></div>
    </section>
</div>

<div class="circlems-bind-modal js-circlems-bind-modal" hidden>
    <div class="circlems-bind-backdrop js-circlems-bind-close"></div>
    <section class="circlems-bind-card" role="dialog" aria-modal="true" aria-labelledby="circlems-bind-title">
        <button class="circlems-bind-close js-circlems-bind-close" type="button" aria-label="關閉">×</button>
        <div class="circlems-bind-head">
            <h2 id="circlems-bind-title">Circle.ms 連動</h2>
            <div class="muted js-circlems-bind-current"></div>
        </div>
        <form class="circlems-bind-search js-circlems-bind-search">
            <select name="event_id" class="js-circlems-bind-event"></select>
            <input type="search" name="q" class="js-circlems-bind-q" placeholder="社團名稱">
            <input class="short-input js-circlems-bind-page" type="number" name="page" value="1" min="1" placeholder="頁">
            <button class="button" type="submit">搜尋</button>
        </form>
        <div class="notice error js-circlems-bind-error" hidden></div>
        <div class="circlems-bind-results js-circlems-bind-results"></div>
    </section>
</div>
<dialog id="circle-books-dialog" aria-labelledby="circle-books-title">
    <header class="circle-books-heading">
        <h2 id="circle-books-title"></h2>
        <button type="button" class="button ghost" data-close aria-label="關閉" title="關閉">&#215;</button>
    </header>
    <div class="circle-books-content" aria-live="polite"></div>
</dialog>
<link rel="stylesheet" href="/assets/circle-books.css?v=<?= filemtime(FCPATH . 'assets/circle-books.css') ?>">
<script src="/assets/circle-books.js?v=<?= filemtime(FCPATH . 'assets/circle-books.js') ?>" defer></script>
<?= $this->include('c109/work_dialog') ?>
<?= $this->endSection() ?>
