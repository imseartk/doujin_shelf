<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<h1>C109 連動候選</h1>
<p><?= count(array_unique(array_column($matches,'id'))) ?> 個未綁定社團，<?= count($matches) ?> 筆候選</p>
<div style="overflow-x:auto">
<table>
<thead><tr><th>我的社團／藏書作者</th><th>C109 社團／筆名</th><th>攤位</th><th>相符項目</th><th>Circle.ms</th></tr></thead>
<tbody>
<?php foreach ($matches as ['id'=>$id,'c'=>$c,'p'=>$p,'why'=>$why]): ?>
<tr>
    <td><strong><?= esc($c['name']) ?></strong><div><?= esc(implode('、',$c['authors']) ?: '無作者資料') ?></div></td>
    <td><strong><?= esc($p['circle_name']) ?></strong><div><?= esc($p['pen_name'] ?: '無筆名') ?></div></td>
    <td><?= (int)$p['day'] ?>日目 <?= esc($p['position_label']) ?><div class="muted">WCID <?= (int)$p['wcid'] ?></div></td>
    <td><?= esc(implode('、',$why)) ?></td>
    <td><a class="button small" target="_blank" rel="noopener" href="/circles/<?= (int)$id ?>/circlems?event_id=240&amp;q=<?= (int)$p['wcid'] ?>">核對綁定</a></td>
</tr>
<?php endforeach ?>
</tbody>
</table>
</div>
<?= $this->endSection() ?>
