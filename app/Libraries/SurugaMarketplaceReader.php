<?php
namespace App\Libraries;

final class SurugaMarketplaceReader
{
    public static function normalizeName(string $name): string
    {
        return preg_replace('/[\s\p{Z}\x{200B}\x{FEFF}]+/u', '', $name);
    }

    public function parse(array $snapshot, string $productCode, array $shops): array
    {
        if (!empty($snapshot['challenge'])) return ['status'=>'verification'];
        $url = parse_url((string)($snapshot['url'] ?? ''));
        if (($url['scheme'] ?? '') !== 'https' || !in_array($url['host'] ?? '', ['www.suruga-ya.jp','suruga-ya.jp'], true)
            || ($url['path'] ?? '') !== '/product/other/'.$productCode) return ['status'=>'identity'];
        if (($snapshot['schemaVersion'] ?? 0) < 3 || !isset($snapshot['suruga']['offers'])) return ['status'=>'unknown','reason'=>'old_snapshot'];
        $index = [];
        foreach ($shops as $shop) {
            $index[self::normalizeName($shop['name'])][] = $shop;
        }
        $offers = [];
        foreach ($snapshot['suruga']['offers'] as $row) {
            if (empty($row['visible'])) continue;
            $link = parse_url((string)($row['url'] ?? ''));
            parse_str($link['query'] ?? '', $query);
            if (($link['scheme'] ?? '') !== 'https' || !in_array($link['host'] ?? '', ['www.suruga-ya.jp','suruga-ya.jp'], true)
                || ($link['path'] ?? '') !== '/product/detail/'.$productCode || isset($link['user']) || isset($link['port'])
                || !is_string($query['tenpo_cd'] ?? null) || !ctype_digit($query['tenpo_cd'])
                || ($row['seller_code'] ?? '') !== $query['tenpo_cd']) continue;
            if (!preg_match('/^([0-9]{1,3}(?:,[0-9]{3})*|[0-9]{1,8})\s*円(?:\s*\(税込\))?$/uD', trim($row['price'] ?? ''), $price)) continue;
            $name = trim((string)($row['seller'] ?? ''));
            if ($name === '') continue;
            $matches = $index[self::normalizeName($name)] ?? [];
            $offer = ['name'=>$name, 'price'=>(int)str_replace(',', '', $price[1]), 'url'=>$row['url'],
                'shop_id'=>count($matches)===1?(int)$matches[0]['id']:null,
                'match'=>count($matches)===1?'matched':(count($matches)>1?'ambiguous':'unmatched')];
            $offers[$row['url'].'|'.$offer['price']] = $offer;
        }
        // An unparsed/empty list is not evidence that all sellers are out of stock.
        return $offers ? ['status'=>'branch_offers','offers'=>array_values($offers)] : ['status'=>'unknown','reason'=>'unparsed_sellers'];
    }
}
