<?php
namespace App\Libraries;

final class MelonSnapshotReader
{
    public function parse(array $snapshot, string $url): array
    {
        $key = ShopProductReader::identify($url)['key'] ?? null;
        if (!$key || (ShopProductReader::identify($url)['site'] ?? '') !== 'Melonbooks') return ['status' => 'unsupported'];
        if (!empty($snapshot['challenge'])) return ['status' => 'verification'];
        foreach (['url', 'canonical'] as $field) {
            if ((ShopProductReader::identify((string)($snapshot[$field] ?? ''))['key'] ?? null) !== $key) return ['status' => 'identity'];
        }
        $format = $this->format($snapshot, $key);
        if ($format === 'digital') return ['status'=>'excluded_digital', 'reason'=>'digital_product'];
        if ($format !== 'physical') return ['status'=>'unknown', 'reason'=>'product_format_unknown'];
        $prices = [];
        foreach ($snapshot['prices'] ?? [] as $node) {
            if (!in_array('price--value', preg_split('/\s+/', $node['class'] ?? ''), true)) continue;
            $text = preg_replace('/[\s,\x{00a0}]/u', '', (string)($node['text'] ?? ''));
            if (preg_match('/^(?:[¥￥])?([0-9]{1,8})(?:円)?$/uD', $text, $match)) $prices[] = (int)$match[1];
        }
        $states = [];
        foreach ($snapshot['stock'] ?? [] as $node) {
            if (!in_array('product-info__inventory-status__text', preg_split('/\s+/', $node['class'] ?? ''), true)) continue;
            $text = trim((string)($node['text'] ?? ''));
            if (preg_match('/^(在庫あり|残りわずか|在庫有り)$/u', $text)) $states[] = 'in_stock';
            if (preg_match('/^(予約受付中|予約可|予約可能)$/u', $text)) $states[] = 'preorder';
            if (preg_match('/^(在庫なし|品切れ|売り切れ|販売終了)$/u', $text)) $states[] = 'sold_out';
        }
        // Only an exact product's structured offer may corroborate the DOM evidence.
        foreach ($snapshot['structured'] ?? [] as $product) {
            if ((ShopProductReader::identify((string)($product['url'] ?? ''))['key'] ?? null) !== $key) continue;
            foreach ($product['offers'] ?? [] as $offer) {
                if (!empty($offer['url']) && (ShopProductReader::identify($offer['url'])['key'] ?? null) !== $key) continue;
                $state = basename((string)($offer['availability'] ?? ''));
                if (isset(['InStock'=>1,'PreOrder'=>1,'OutOfStock'=>1,'SoldOut'=>1][$state])) {
                    $states[] = ['InStock'=>'in_stock','PreOrder'=>'preorder','OutOfStock'=>'sold_out','SoldOut'=>'sold_out'][$state];
                }
                if (($offer['priceCurrency'] ?? '') === 'JPY' && preg_match('/^([0-9]{1,8})(?:\.00)?$/D', (string)($offer['price'] ?? ''), $match)) $prices[] = (int)$match[1];
            }
        }
        $states = array_values(array_unique($states));
        $prices = array_values(array_unique($prices));
        if (count($states) !== 1) return ['status'=>'unknown', 'reason'=>'insufficient_or_conflicting_stock'];
        if ($states[0] === 'sold_out') return ['status'=>'unavailable', 'reason'=>'explicit_sold_out'];
        if (count($prices) !== 1) return ['status'=>'unknown', 'reason'=>'ambiguous_price'];
        return ['status'=>'available', 'price'=>$prices[0], 'availability'=>$states[0]];
    }

    private function format(array $snapshot, string $key): ?string
    {
        // Explicit product examples supplied by the owner; not inventory overrides.
        if ($key === 'melon:3971456') return 'digital';
        $names = array_column($snapshot['headings'] ?? [], 'text');
        foreach ($snapshot['structured'] ?? [] as $product) {
            if ((ShopProductReader::identify((string)($product['url'] ?? ''))['key'] ?? null) === $key) {
                $names[] = (string)($product['name'] ?? '');
            }
        }
        // Do not inspect recommendations, navigation or generic site-title text.
        foreach ($names as $name) {
            if (preg_match('/[【\[（(](?:電子書籍|電子版|ダウンロード版|DL版|デジタル版)[】\]）)]/u', $name)) return 'digital';
        }
        if (in_array($key, ['melon:3960212','melon:3936637','melon:3971112'], true)) return 'physical';
        // Until the site's format field is verified, other products require review.
        return null;
    }
}
