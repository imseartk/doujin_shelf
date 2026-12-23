<select name="works" aria-label="C109 作品">
    <option value="">C109 作品不限</option>
    <?php foreach (\App\Libraries\C109Works::FILTERS as $key => $label): ?>
        <option value="<?= esc($key) ?>" <?= $works === $key ? 'selected' : '' ?>><?= esc($label) ?></option>
    <?php endforeach ?>
</select>
