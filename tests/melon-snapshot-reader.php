<?php
require __DIR__.'/../app/Libraries/ShopProductReader.php';
require __DIR__.'/../app/Libraries/MelonSnapshotReader.php';
$url='https://www.melonbooks.co.jp/detail/detail.php?product_id=3960212';
$reader=new App\Libraries\MelonSnapshotReader();
$base=['url'=>$url,'canonical'=>$url,'prices'=>[['class'=>'price--value','text'=>'1,100']], 'stock'=>[]];
foreach (['在庫あり'=>'available','残りわずか'=>'available','予約受付中'=>'available','在庫なし'=>'unavailable'] as $label=>$expected) {
    $data=$base;$data['stock']=[['class'=>'product-info__inventory-status__text','text'=>$label]];
    $result=$reader->parse($data,$url);
    if($result['status']!==$expected)throw new RuntimeException($label);
    if($expected==='available' && $result['price']!==1100)throw new RuntimeException('Price');
    if($label==='予約受付中' && $result['availability']!=='preorder')throw new RuntimeException('Preorder');
}
if($reader->parse($base,$url)['status']!=='unknown')throw new RuntimeException('Missing button cannot mean sold out');
$data=$base;$data['challenge']=true;
if($reader->parse($data,$url)['status']!=='verification')throw new RuntimeException('Challenge');
$data=$base;$data['canonical']=str_replace('3960212','3936637',$url);
if($reader->parse($data,$url)['status']!=='identity')throw new RuntimeException('Wrong product');
$data=$base;$data['stock']=[['class'=>'product-info__inventory-status__text','text'=>'在庫あり'],['class'=>'product-info__inventory-status__text','text'=>'在庫なし']];
if($reader->parse($data,$url)['status']!=='unknown')throw new RuntimeException('Conflict');
echo "Melon snapshot: stock, preorder, missing evidence, identity and challenge tests passed.\n";
