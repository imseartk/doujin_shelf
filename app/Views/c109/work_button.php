<?php if (! empty($workSummaries[$booth['wcid'] ?? 0])): ?>
    <?php $summaryRow = $workSummaries[$booth['wcid']]; ?>
    <button type="button" class="button small ghost work109-open" aria-haspopup="dialog"
            data-work-id="<?= (int) $booth['wcid'] ?>"
            data-work-title="<?= esc($booth['circle_name'] . ' · ' . $booth['position_label'], 'attr') ?>">
        作品 <?= (int) $summaryRow['total'] ?>
        <?php if ($summaryRow['fresh']): ?> · 新刊 <?= (int) $summaryRow['fresh'] ?><?php endif ?>
        <?php if ($summaryRow['menu']): ?> · お品書<?php endif ?>
    </button>
<?php endif ?>
