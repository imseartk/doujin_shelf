<?php
require __DIR__.'/../app/Libraries/SurugaMarketplaceReader.php';
use App\Libraries\SurugaMarketplaceReader;
$reader = new SurugaMarketplaceReader();
$url='https://www.suruga-ya.jp/product/other/ZHORE141557';
$offer=['visible'=>true,'url'=>'https://www.suruga-ya.jp/product/detail/ZHORE141557?branch_number=0001&tenpo_cd=400499',
    'seller'=>'駿河屋　ゆめタウン大牟田店','seller_code'=>'400499','price'=>'340円'];
$snapshot=['schemaVersion'=>3,'url'=>$url,'suruga'=>['offers'=>[$offer,$offer]]];
$shops=[['id'=>7,'name'=>"駿河屋 \tゆめタウン大牟田店"]];
$r=$reader->parse($snapshot,'ZHORE141557',$shops);
if($r['status']!=='branch_offers' || count($r['offers'])!==1 || $r['offers'][0]['shop_id']!==7 || $r['offers'][0]['price']!==340)throw new RuntimeException('Match/deduplication');
if($reader->parse($snapshot,'ZHORE141557',[])['offers'][0]['match']!=='unmatched')throw new RuntimeException('Unknown shop');
$shops[]=['id'=>8,'name'=>'駿河屋ゆめタウン大牟田店'];
if($reader->parse($snapshot,'ZHORE141557',$shops)['offers'][0]['match']!=='ambiguous')throw new RuntimeException('Ambiguous shop');
$snapshot['suruga']['offers'][0]['seller_code']='999';$snapshot['suruga']['offers']=[$snapshot['suruga']['offers'][0]];
if($reader->parse($snapshot,'ZHORE141557',$shops)['status']!=='unknown')throw new RuntimeException('Wrong seller ID');
$snapshot['challenge']=true;
if($reader->parse($snapshot,'ZHORE141557',$shops)['status']!=='verification')throw new RuntimeException('Challenge');
echo "Suruga marketplace: names, prices, seller identity, duplicates and challenges passed.\n";
$sold=['schemaVersion'=>3,'url'=>'https://www.suruga-ya.jp/product/detail/ABC?tenpo_cd=123',
    'suruga'=>['offers'=>[],'sellers'=>[['code'=>'123','name'=>'Shop A']],'buttons'=>[],
    'soldOut'=>[['visible'=>true,'class'=>'out-of-stock-text','ancestors'=>[['id'=>'cart']]]]]];
if($reader->parse($sold,'ABC',[])['status']!=='branch_unavailable')throw new RuntimeException('Explicit branch sold out');
$sold['suruga']['sellers'][0]['code']='456';
if($reader->parse($sold,'ABC',[])['status']==='branch_unavailable')throw new RuntimeException('Wrong seller');
