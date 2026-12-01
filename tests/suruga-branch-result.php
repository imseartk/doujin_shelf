<?php
require __DIR__.'/../app/Libraries/SurugaMarketplaceReader.php';
require __DIR__.'/../app/Libraries/SurugaBranchResult.php';
use App\Libraries\SurugaBranchResult;
$offer=['name'=>'Shop A','price'=>340,'match'=>'matched'];
$result=['status'=>'branch_offers','offers'=>[$offer]];
if (SurugaBranchResult::select($result,'ShopA')['status']!=='available') throw new RuntimeException('Whitespace match');
if (SurugaBranchResult::select($result,'ShopB')['status']!=='branch_review') throw new RuntimeException('Missing branch is not sold out');
$result['offers'][]=$offer;
if (SurugaBranchResult::select($result,'ShopA')['status']!=='branch_review') throw new RuntimeException('Ambiguous offers');
if (SurugaBranchResult::select(['status'=>'verification'],'ShopA')['status']!=='verification') throw new RuntimeException('Challenge');
echo "Branch selection checks passed.\n";
if (SurugaBranchResult::select(['status'=>'branch_unavailable','shop_name'=>'Shop A'],'ShopA')['status']!=='unavailable') throw new RuntimeException('Explicit seller stock');
if (SurugaBranchResult::select(['status'=>'branch_unavailable','shop_name'=>'Shop A'],'ShopB')['status']!=='branch_review') throw new RuntimeException('Other seller stock must not remove source');
