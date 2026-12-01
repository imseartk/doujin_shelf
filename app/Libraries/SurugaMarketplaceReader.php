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
        parse_str($url['query'] ?? '', $params);
        if (($url['scheme'] ?? '') === 'https' && in_array($url['host'] ?? '', ['www.suruga-ya.jp','suruga-ya.jp'], true)
            && !isset($url['user']) && !isset($url['port']) && ($url['path'] ?? '') === '/product/detail/'.$productCode && empty($params['tenpo_cd'])) {
            return ['status'=>'branch_review', 'reason'=>'branch_not_listed'];
        }
        $redirected = ($url['path'] ?? '') === '/product/detail/'.$productCode && is_string($params['tenpo_cd'] ?? null) && ctype_digit($params['tenpo_cd']);
        if (($url['scheme'] ?? '') !== 'https' || !in_array($url['host'] ?? '', ['www.suruga-ya.jp','suruga-ya.jp'], true)
            || isset($url['user']) || isset($url['port']) || (($url['path'] ?? '') !== '/product/other/'.$productCode && !$redirected)) return ['status'=>'identity'];
        if (($snapshot['schemaVersion'] ?? 0) < 3 || !isset($snapshot['suruga']['offers'])) return ['status'=>'unknown','reason'=>'old_snapshot'];
        if ($redirected) {
            $cart=$snapshot['suruga'];
            $names=array_values(array_unique(array_column(array_filter($cart['sellers'] ?? [], static fn($s)=>($s['code'] ?? '')===$params['tenpo_cd']),'name')));
            $sold=array_filter($cart['soldOut'] ?? [], static fn($n)=>!empty($n['visible'])
                && in_array('out-of-stock-text',preg_split('/\s+/', $n['class'] ?? ''),true)
                && array_filter($n['ancestors'] ?? [],static fn($p)=>($p['id'] ?? '')==='cart'));
            // Only seller-specific, explicit sold-out evidence can remove a branch source.
            if (count($names)===1 && $sold && empty($cart['buttons'])) {
                return ['status'=>'branch_unavailable','shop_name'=>$names[0]];
            }
        }
        $index = [];
        foreach ($shops as $shop) {
            $index[self::normalizeName($shop['name'])][] = $shop;
        }
        $offers = [];
        $rows = $redirected ? $this->redirectedOffer($snapshot, $params['tenpo_cd']) : $snapshot['suruga']['offers'];
        foreach ($rows as $row) {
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

    private function redirectedOffer(array $snapshot, string $sellerCode): array
    {
        $cart = $snapshot['suruga'];
        $names = array_values(array_unique(array_column(array_filter($cart['sellers'] ?? [], static fn($s) => ($s['code'] ?? '') === $sellerCode), 'name')));
        if (count($names) !== 1) return [];
        $active = false;
        foreach ($cart['buttons'] ?? [] as $button) {
            $parents = $button['ancestors'] ?? [];
            if (($button['visible'] ?? false) && ($button['disabled'] ?? true) === false && ($button['ariaDisabled'] ?? true) === false
                && ($button['classDisabled'] ?? true) === false && ($button['pointerEvents'] ?? 'none') !== 'none'
                && trim($button['text'] ?? '') === 'カートに入れる'
                && array_filter($parents, static fn($p) => ($p['tag'] ?? '') === 'form' && in_array('add-cart', preg_split('/\s+/', $p['class'] ?? ''), true))) $active = true;
        }
        if (!$active || !empty($cart['soldOut'])) return [];
        $prices = [];
        foreach ($cart['prices'] ?? [] as $node) {
            $parents = $node['ancestors'] ?? [];
            if (!empty($node['visible']) && in_array('price-buy', preg_split('/\s+/', $node['class'] ?? ''), true)
                && array_filter($parents, static fn($p) => ($p['id'] ?? '') === 'cart')
                && array_filter($parents, static fn($p) => in_array('selected_price', preg_split('/\s+/', $p['class'] ?? ''), true))) $prices[] = trim($node['text']);
        }
        $prices = array_values(array_unique($prices));
        if (count($prices) !== 1) return [];
        return [['visible'=>true,'seller'=>$names[0],'seller_code'=>$sellerCode,'url'=>$snapshot['url'],'price'=>$prices[0]]];
    }
}
