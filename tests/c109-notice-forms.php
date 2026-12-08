<?php
define('FCPATH',dirname(__DIR__).'/public/');
function esc($s){return htmlspecialchars((string)$s,ENT_QUOTES);}
function csrf_field(){return '<input type="hidden" name="csrf_test_name" value="fixture-token">';}
class NoticeViewFixture
{
    function extend($s){} function section($s){} function endSection(){}
    function render(){
        $q=$day=$relation=$priority='';$page=$totalPages=1;$total=0;$rows=[];
        $summary=['total'=>0,'known'=>0,'tracked'=>0];
        $unreadNotices=[['id'=>123,'circle_name'=>'Fixture','update_notice_text'=>'Update']];
        include __DIR__.'/../app/Views/c109/index.php';
    }
}
ob_start();(new NoticeViewFixture())->render();$html=ob_get_clean();
$dom=new DOMDocument();libxml_use_internal_errors(true);$dom->loadHTML($html);$xpath=new DOMXPath($dom);
foreach(['/c109/notices/read-all','/c109/notices/123/read'] as $action){
    $tokens=$xpath->query('//form[@method="post" and @action="'.$action.'"]/input[@type="hidden" and @name="csrf_test_name" and @value="fixture-token"]');
    if($tokens->length!==1)throw new RuntimeException('Missing CSRF token: '.$action);
}
echo "C109 all-read and single-read forms include CSRF tokens.\n";
