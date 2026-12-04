<?php
// Explicit opt-in: temporary fixtures are always rolled back, never real books.
if (getenv('MANDARAKE_TRANSACTION_TEST') !== '1') exit("Set MANDARAKE_TRANSACTION_TEST=1 to run.\n");
define('ENVIRONMENT','production');define('FCPATH',getcwd().'/public/');
require 'app/Config/Paths.php';$p=new Config\Paths();require $p->systemDirectory.'/Boot.php';CodeIgniter\Boot::bootConsole($p);
$db=db_connect();$db->transBegin();
try {
    $shops=$db->table('shops')->select('id,name')->where('category_id',2)->where('is_active',1)->orderBy('id')->get()->getResultArray();
    if (!$shops) throw new RuntimeException('No registered Mandarake shops');
    $db->table('books')->insert(['title'=>'Mandarake transaction fixture','status'=>'wishlist']);$id=$db->insertID();
    $state=['workflow'=>'mandarake','scope'=>'wishlist','book_id'=>$id,'title'=>'Mandarake transaction fixture','shops'=>$shops,'original_sources'=>[],'read_at'=>time()];
    $offer=['shop_id'=>(int)$shops[0]['id'],'status'=>'available','price'=>220,'url'=>'https://order.mandarake.co.jp/order/detailPage/item?itemCode=123'];
    $w=new App\Libraries\MandarakeWorkflow();$req=new class {function getPost($key){return null;}};
    $apply=function(array $result)use($w,$req,&$state){$state['result']=$result;session()->set('shop_browser',$state);return $w->command('mandarake_apply',$req,fn()=>throw new RuntimeException('Unexpected network'));};
    if($apply(['status'=>'mandarake_offers','offers'=>[$offer]])['written']!==1)throw new RuntimeException('Insert failed');
    $rows=fn()=>$db->table('book_sources')->where('book_id',$id)->orderBy('id')->get()->getResultArray();
    $state['original_sources']=$rows();$offer['price']=330;
    $apply(['status'=>'mandarake_offers','offers'=>[$offer]]);
    if((int)$rows()[0]['price']!==330)throw new RuntimeException('Price update failed');
    $state['original_sources']=$rows();$state['scope']='sources';$state['source']=$rows()[0];$offer['status']='unavailable';
    $apply(['status'=>'mandarake_offers','offers'=>[$offer]]);
    if($rows()[0]['availability_status']!=='unavailable')throw new RuntimeException('Stock update failed');
    if($apply(['status'=>'search_review'])['written']!==0)throw new RuntimeException('Review wrote data');
    echo "Mandarake insert, price, stock and review protection passed; fixtures rolled back.\n";
} finally {$db->transRollback();session()->remove('shop_browser');}
