<?php

namespace App\Libraries;

final class C109Works
{
    public const FILTERS = ['registered' => '有登記作品', 'new' => '有新刊', 'menu' => '有お品書'];

    public static function matchingBooths(array $summaries, string $filter): array
    {
        $field = match ($filter) {
            'new' => 'fresh',
            'menu' => 'menu',
            default => 'total',
        };
        return array_keys(array_filter($summaries, static fn ($row) => ! empty($row[$field])));
    }

    private const MENU = 'お品書|おしなが|品書き|頒布物一覧|メニュー';

    public static function summaries(): array
    {
        $rows = db_connect()->query(
            'SELECT wcid, COUNT(*) AS total, SUM(new_book = 1) AS fresh,
             MAX(CONCAT_WS(" ", name, introduction) REGEXP ?) AS menu
             FROM c109_works GROUP BY wcid', [self::MENU]
        )->getResultArray();
        return array_column($rows, null, 'wcid');
    }

    public static function items(int $wcid): ?array
    {
        $db = db_connect();
        if (! $db->table('c109_work_scans')->where('wcid', $wcid)->countAllResults()) {
            return null;
        }
        return $db->query(
            "SELECT name, introduction, new_book, price, page, size, r18, source_updated_at AS update_date,
             IF(image_sha256 IS NULL, '', CONCAT('/c109/work-image/', wcid, '/', work_id)) AS image_url,
             (name REGEXP ?) AS menu, (introduction REGEXP ?) AS menu_reference
             FROM c109_works WHERE wcid = ?
             ORDER BY menu DESC, new_book DESC, num, work_id",
            [self::MENU, self::MENU, $wcid]
        )->getResultArray();
    }
}
