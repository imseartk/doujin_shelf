<?php
define('FCPATH',dirname(__DIR__).'/public/');
function esc($s){return htmlspecialchars((string)$s,ENT_QUOTES);}
function csrf_field(){return '<input name="csrf_test" value="test">';}
class LocationViewFixture {
 function extend($s){}function section($s){}function endSection(){}
 function render(){
  $q=$relation=$priority='';$day='2';$page=1;$totalPages=3;$total=210;$rows=[];$unreadNotices=[];
  $summary=['total'=>210,'known'=>0,'tracked'=>0];$hall='E7';$block='A';$blockOptions=['A'=>['E7'],'a'=>['S12'],'ア'=>['E123']];
  include __DIR__.'/../app/Views/c109/index.php';
 }
}
ob_start();(new LocationViewFixture())->render();$html=ob_get_clean();
$dom=new DOMDocument();libxml_use_internal_errors(true);$dom->loadHTML('<?xml encoding="UTF-8">'.$html);$x=new DOMXPath($dom);
if($x->query('//div[@class="c108-legend"]')->length)throw new RuntimeException('Legend still shown');
if($x->query('//select[@name="hall"]/option[@selected and @value="E7"]')->length!==1)throw new RuntimeException('Hall filter');
if($x->query('//select[@name="block"]/option[@selected and @value="A"]')->length!==1)throw new RuntimeException('Block filter');
foreach($x->query('//nav[contains(@class,"pagination")]/a') as $a){
 if($a->getAttribute('href')==='#')continue;
 parse_str(parse_url($a->getAttribute('href'),PHP_URL_QUERY),$params);
 if(($params['hall']??'')!=='E7'||($params['block']??'')!=='A'||($params['day']??'')!=='2')throw new RuntimeException('Lost pagination filters');
}
if($x->query('//thead/tr/th')->item(2)->textContent!=='C109資訊')throw new RuntimeException('Column order');
echo "C109 filters, pagination, legend removal and column order passed.\n";
