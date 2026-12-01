<?php

namespace App\Libraries;

final class SurugaBranchResult
{
    public static function select(array $result, string $name): array
    {
        if ($result['status']==='branch_unavailable') {
            return ['status'=>SurugaMarketplaceReader::normalizeName($result['shop_name'])===SurugaMarketplaceReader::normalizeName($name)
                ? 'unavailable' : 'branch_review', 'shop_name'=>$name];
        }
        if ($result['status'] !== 'branch_offers') return $result + ['shop_name' => $name];
        $matches = array_values(array_filter($result['offers'], static fn ($offer) =>
            SurugaMarketplaceReader::normalizeName($offer['name']) === SurugaMarketplaceReader::normalizeName($name)));
        // Absence from the marketplace is not proof of stock loss or a correct name mapping.
        if (!$matches) return ['status'=>'branch_review', 'reason'=>'branch_not_listed', 'shop_name'=>$name, 'offers'=>$result['offers']];
        $prices = array_unique(array_column($matches, 'price'));
        if (count($prices) !== 1 || count($matches) !== 1 || $matches[0]['match'] !== 'matched') {
            return ['status'=>'branch_review', 'reason'=>'branch_ambiguous', 'shop_name'=>$name, 'offers'=>$matches];
        }
        return ['status'=>'available', 'price'=>$matches[0]['price'], 'shop_name'=>$name, 'offers'=>$matches];
    }
}
