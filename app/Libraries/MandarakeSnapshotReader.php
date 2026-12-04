<?php
namespace App\Libraries;

final class MandarakeSnapshotReader
{
    public static function url(string $url): ?string
    {
        $u=parse_url($url);parse_str($u['query'] ?? '',$q);
        if (($u['scheme'] ?? '')!=='https' || ($u['host'] ?? '')!=='order.mandarake.co.jp' || isset($u['user']) || isset($u['port'])
            || ($u['path'] ?? '')!=='/order/detailPage/item' || !is_string($q['itemCode'] ?? null) || !ctype_digit($q['itemCode'])) return null;
        return 'https://order.mandarake.co.jp/order/detailPage/item?itemCode='.$q['itemCode'];
    }

    public static function shopKey(string $name): string
    {
        $name=preg_replace('/[\s\p{Z}]+/u','',$name);
        $name=preg_replace('/^まんだらけ/u','',$name);
        return preg_replace('/店$/u','',$name);
    }

    public static function sameTitle(string $listing,string $title): bool
    {
        $key=SurugaWorkflow::titleKey($title);$listing=SurugaWorkflow::titleKey($listing);
        if ($key==='') return false;
        if ($listing===$key) return true;
        // The catalogue prefixes book titles with a circle and parenthesized author.
        return str_ends_with($listing,')'.$key) || str_ends_with($listing,']'.$key);
    }

    public static function candidates(array $s,string $title): array
    {
        $urls=[];
        foreach ($s['mandarake']['search'] ?? [] as $item) {
            $url=self::url($item['url'] ?? '');
            if ($url && self::sameTitle($item['title'] ?? '',$title)) $urls[$url]=true;
        }
        return array_keys($urls);
    }

    private function stock(array $row): ?string
    {
        $in=array_filter($row['addcart'] ?? [],static fn($n)=>!empty($n['visible']) && empty($n['disabled']) && empty($n['ariaDisabled'])
            && empty($n['classDisabled']) && ($n['pointerEvents'] ?? '')!=='none');
        $out=array_filter($row['soldout'] ?? [],static fn($n)=>!empty($n['visible']) && str_contains($n['text'] ?? '', '売り切れ'));
        return $in && !$out ? 'available' : ($out && !$in ? 'unavailable' : null);
    }

    private function price(string $text,bool $primary=false): ?int
    {
        $regex=$primary ? '/税込\s*([0-9,]+)円/u' : '/^\s*([0-9,]+)円\s*$/uD';
        return preg_match($regex,$text,$m) ? (int)str_replace(',','',$m[1]) : null;
    }

    public function parse(array $s,string $url,array $shops): array
    {
        if (!empty($s['challenge'])) return ['status'=>'verification'];
        $m=$s['mandarake'] ?? [];
        if (empty($m['ready'])) return ['status'=>'dom_pending'];
        if (!self::url($url) || self::url($s['url'] ?? '')!==self::url($url)) return ['status'=>'identity'];
        $info=[];foreach ($m['basicinfo'] ?? [] as $row) $info[$row['label']]=$row['values'][0] ?? '';
        $name=$info['発送店舗'] ?? ''; $price=$this->price($info['販売価格'] ?? '',true); $stock=$this->stock($m['primary'] ?? []);
        if (!$name || $price===null || !$stock) return ['status'=>'unknown'];
        $rows=[['name'=>$name,'price'=>$price,'status'=>$stock,'url'=>self::url($url)]];
        $links=[self::url($url)];
        foreach ($m['branches'] ?? [] as $b) {
            $stock=$this->stock($b);$price=$this->price($b['price'] ?? '');
            $urls=array_values(array_unique(array_filter(array_map([self::class,'url'],$b['urls'] ?? []))));
            if (empty($b['visible']) || empty($b['shop']) || !$stock || $price===null || count($urls)!==1) return ['status'=>'unknown'];
            $links[]=$urls[0];$rows[]=['name'=>$b['shop'],'price'=>$price,'status'=>$stock,'url'=>$urls[0]];
        }
        // Only a fully observed branch list authorizes missing-shop removal.
        $complete=($m['listCount'] ?? 0)===1 && ($m['blockCount'] ?? -1)===count($m['branches'] ?? []);
        $byName=[];foreach($rows as $row)$byName[self::shopKey($row['name'])][]=$row;
        $offers=[];$seen=[];
        foreach ($shops as $shop) {
            $key=self::shopKey($shop['name']);
            if(isset($seen[$key]))return ['status'=>'branch_review'];$seen[$key]=true;
            $matches=$byName[$key] ?? [];
            if (!$matches) {
                if($complete)$offers[]=['shop_id'=>(int)$shop['id'],'name'=>$shop['name'],'status'=>'unavailable','reason'=>'absent_from_complete_list'];
                continue;
            }
            $available=array_values(array_filter($matches,static fn($r)=>$r['status']==='available'));
            usort($available,static fn($a,$b)=>$a['price']<=>$b['price']);
            $best=$available[0] ?? $matches[0];
            $offers[]=$best+['shop_id'=>(int)$shop['id'],'local_name'=>$shop['name']];
        }
        $unmatched=array_values(array_filter($rows,static fn($r)=>!isset($seen[self::shopKey($r['name'])])));
        return ['status'=>'mandarake_offers','offers'=>$offers,'unmatched'=>$unmatched,'links'=>array_values(array_unique($links)),'complete'=>$complete];
    }
}
