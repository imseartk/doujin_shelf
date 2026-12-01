<?php
require __DIR__.'/../app/Libraries/SurugaWorkflow.php';
use App\Libraries\SurugaWorkflow;
$url='https://www.suruga-ya.jp/product/detail/ABC123';
$snapshot=['search'=>['items'=>[
 ['title'=>'Test Book','url'=>$url],['title'=>'Test Book','url'=>$url.'?branch_number=1'],
 ['title'=>'Test Book 2','url'=>'https://www.suruga-ya.jp/product/detail/XYZ'],
 ['title'=>'Test Book','url'=>'https://evil.test/product/detail/ABC123'],
]]];
if (SurugaWorkflow::candidates($snapshot,'Test Book')!==[$url]) throw new RuntimeException('Exact title and trusted URL required');
if (SurugaWorkflow::candidates($snapshot,'Unknown')!==[]) throw new RuntimeException('No fuzzy match');
if (!SurugaWorkflow::sameTitle('Test Book / Author / Circle','Test Book')) throw new RuntimeException('Author suffix');
if (SurugaWorkflow::sameTitle('Test Book 2 / Author','Test Book')) throw new RuntimeException('Wrong volume');
$snapshot['search']['items'][]=['title'=>'Test Book','url'=>'https://www.suruga-ya.jp/product/detail/SECOND'];
if (count(SurugaWorkflow::candidates($snapshot,'Test Book'))!==2) throw new RuntimeException('Ambiguous editions must remain ambiguous');
echo "Search matching checks passed.\n";
if (!SurugaWorkflow::sameTitle("Civilian Dummies\u{2019} Catalog Vol.2 / Author", "Civilian Dummies' Catalog Vol.2")) throw new RuntimeException('Typographic apostrophe');
if (SurugaWorkflow::sameTitle("Civilian Dummies\u{2019} Catalog Vol.1 / Author", "Civilian Dummies' Catalog Vol.2")) throw new RuntimeException('Wrong volume with apostrophe');
