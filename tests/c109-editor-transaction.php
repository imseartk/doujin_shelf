<?php
if(getenv('C109_EDITOR_TEST')!=='1')exit("Set C109_EDITOR_TEST=1 to run rollback fixtures.\n");
define('ENVIRONMENT','production');define('FCPATH',getcwd().'/public/');require 'app/Config/Paths.php';$p=new Config\Paths();require $p->systemDirectory.'/Boot.php';CodeIgniter\Boot::bootConsole($p);
$db=db_connect();$db->transBegin();
try {
    $row=$db->table('c109_circles')->get(1)->getRowArray();unset($row['id']);
    $row['circle_id']=null;$row['circlems_id']='editor-test-'.bin2hex(random_bytes(5));$row['circle_name']=$row['circlems_id'];$row['wcid']=999999991;
    $db->table('c109_circles')->insert($row);$id=(int)$db->insertID();
    $row['wcid']=999999992;$db->table('c109_circles')->insert($row);$second=(int)$db->insertID();
    $editor=new App\Libraries\C109CircleEditor();$result=$editor->save($id,['action'=>'bind','circle_id'=>0]);$circle=$result['circle'];
    if(!$circle['is_tracked'] || !in_array($second,$result['booth_ids'],true))throw new RuntimeException('Bind/track/multi-day failed');
    $result=$editor->save($id,['action'=>'save','circle_id'=>$circle['id'],'priority'=>'blacklist','note'=>'Shared note']);
    if(!$result['circle']['is_tracked'])throw new RuntimeException('Preference save changed tracking');
    $result=$editor->save($id,['action'=>'track','circle_id'=>$circle['id']]);
    $saved=$db->table('circles')->where('id',$circle['id'])->get()->getRowArray();
    if((int)$saved['is_tracked']!==0 || $saved['priority']!=='blacklist' || $saved['note']!=='Shared note' || $saved['webcatalog_circle_id']!==$row['circlems_id'])throw new RuntimeException('Shared preferences/identity failed');
    $failed=false;try{$editor->save($id,['action'=>'bind','circle_id'=>0]);}catch(RuntimeException $e){$failed=true;}
    if(!$failed)throw new RuntimeException('Stale binding accepted');
    echo "C109 editor bind, shared preferences, stable identity and stale-binding protection passed; rolled back.\n";
}finally{$db->transRollback();}
