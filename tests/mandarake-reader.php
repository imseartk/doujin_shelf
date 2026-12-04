<?php
require __DIR__.'/../app/Libraries/SurugaWorkflow.php';
require __DIR__.'/../app/Libraries/MandarakeSnapshotReader.php';
use App\Libraries\MandarakeSnapshotReader as R;
$url='https://order.mandarake.co.jp/order/detailPage/item?itemCode=1129969086';
$button=['visible'=>true,'disabled'=>false,'ariaDisabled'=>false,'classDisabled'=>false,'pointerEvents'=>'auto','text'=>'カートに入れる'];
$sold=$button;$sold['text']='売り切れ';
$s=['url'=>$url,'mandarake'=>['ready'=>true,'listCount'=>1,'blockCount'=>2,
 'basicinfo'=>[['label'=>'発送店舗','values'=>['うめだ店']],['label'=>'販売価格','values'=>['1,800円 (税込 1,980円)']]],
 'primary'=>['addcart'=>[$button],'soldout'=>[]],
 'branches'=>[
 ['shop'=>'中野店','price'=>'1,650円','visible'=>true,'addcart'=>[$button],'soldout'=>[],'urls'=>['https://order.mandarake.co.jp/order/detailPage/item?itemCode=2']],
 ['shop'=>'SAHRA','price'=>'2,200円','visible'=>true,'addcart'=>[],'soldout'=>[$sold],'urls'=>['https://order.mandarake.co.jp/order/detailPage/item?itemCode=3']]]]];
$shops=[['id'=>1,'name'=>'まんだらけ うめだ'],['id'=>2,'name'=>'まんだらけ 中野'],['id'=>3,'name'=>'まんだらけ SAHRA'],['id'=>4,'name'=>'まんだらけ 札幌']];
$r=new R();$result=$r->parse($s,$url,$shops);
if(array_column($result['offers'],'status')!==['available','available','unavailable','unavailable'])throw new RuntimeException('Stock/missing rules');
if(array_column($result['offers'],'price')!==[1980,1650,2200])throw new RuntimeException('Tax-inclusive prices');
$s['mandarake']['listCount']=0;$result=$r->parse($s,$url,$shops);
if(count($result['offers'])!==3)throw new RuntimeException('Incomplete list must not remove absent shop');
$s['mandarake']['branches'][0]['soldout']=[$sold];
if($r->parse($s,$url,$shops)['status']!=='unknown')throw new RuntimeException('Conflicting evidence');
$s['challenge']=true;if($r->parse($s,$url,$shops)['status']!=='verification')throw new RuntimeException('Challenge');
if(!R::sameTitle('Circle (Author) Book Vol.2','Book Vol.2') || R::sameTitle('Circle (Author) Book Vol.1','Book Vol.2'))throw new RuntimeException('Book editions');
if(R::url('https://evil.test/order/detailPage/item?itemCode=1')!==null)throw new RuntimeException('Untrusted URL');
echo "Mandarake prices, stock, absent-store safety, titles and identity passed.\n";
