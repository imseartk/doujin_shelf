<?php

namespace App\Libraries;

use App\Models\CircleModel;
use RuntimeException;

final class C109CircleEditor
{
    public function save(int $id, array $input): array
    {
        $bind=($input['action'] ?? '')==='bind';
        $track=($input['action'] ?? '')==='track';
        if (!$bind && !$track && ($input['action'] ?? '')!=='save') throw new RuntimeException('Invalid action.');
        if (!$bind && !$track && (!array_key_exists($input['priority'] ?? '',CirclePriority::OPTIONS)
            || !is_string($input['note'] ?? null) || mb_strlen($input['note'])>10000)) throw new RuntimeException('Invalid preference values.');
        $db=db_connect();$db->transBegin();
        try {
            $row=$db->query('SELECT * FROM c109_circles WHERE id=? FOR UPDATE',[$id])->getRowArray();
            if (!$row) throw new RuntimeException('C109 booth not found.');
            if ((int)($row['circle_id'] ?? 0)!==(int)($input['circle_id'] ?? 0)) throw new RuntimeException('Binding changed. Please reload this page.');
            $model=new CircleModel();$circle=null;$created=false;
            $msId=trim((string)($row['circlems_id'] ?? ''));
            if (!empty($row['circle_id'])) $circle=$db->query('SELECT * FROM circles WHERE id=? FOR UPDATE',[$row['circle_id']])->getRowArray();
            if (!$circle && !$bind) throw new RuntimeException('This booth is not linked.');
            if (!$circle) {
                $matches=$msId!==''?$db->table('circles')->where('webcatalog_circle_id',$msId)->get()->getResultArray():[];
                if (!$matches) $matches=$db->table('circles')->where('name',trim($row['circle_name']))->get()->getResultArray();
                if (count($matches)>1) throw new RuntimeException('Multiple matching circles. Please link manually in the circle list.');
                $circle=$matches[0] ?? null;
                if ($circle && $msId!=='' && !empty($circle['webcatalog_circle_id']) && $circle['webcatalog_circle_id']!==$msId) throw new RuntimeException('Same name but different Circle.ms ID. Please link manually.');
                if (!$circle) {
                    $name=trim((string)$row['circle_name']);
                    if ($name==='') throw new RuntimeException('Missing circle name.');
                    $newId=$model->insert(['name'=>$name,'is_tracked'=>1,'priority'=>'normal'],true);
                    if (!$newId) throw new RuntimeException('Could not create circle.');
                    $circle=$model->find($newId);$created=true;
                }
            }
            $note=trim((string)($input['note'] ?? ''));
            $values=$bind?['is_tracked'=>1]:($track?['is_tracked'=>empty($circle['is_tracked'])?1:0]:['priority'=>$input['priority'],'note'=>$note===''?null:$note]);
            if ($bind) {
                foreach (['name_kana'=>'circle_kana','website_url'=>'website_url','twitter_url'=>'twitter_url','pixiv_url'=>'pixiv_url','webcatalog_cut_url'=>'cut_image_url'] as $to=>$from) {
                    if (empty($circle[$to]) && !empty($row[$from])) $values[$to]=$row[$from];
                }
                if ($msId!=='' && empty($circle['webcatalog_circle_id'])) $values['webcatalog_circle_id']=$msId;
                $db->table('c109_circles')->where('id',$id)->update(['circle_id'=>$circle['id']]);
                // Multiple days for the same stable Circle.ms identity share preferences.
                if ($msId!=='') $db->table('c109_circles')->where('event_id',$row['event_id'])->where('circlems_id',$msId)->where('circle_id',null)->update(['circle_id'=>$circle['id']]);
            }
            if (!$model->update($circle['id'],$values) || !$db->transStatus()) throw new RuntimeException('Could not save circle.');
            $saved=$model->find($circle['id']);
            $booths=$db->table('c109_circles')->select('id')->where('circle_id',$circle['id'])->get()->getResultArray();
            $db->transCommit();
            return ['circle'=>['id'=>(int)$saved['id'],'is_tracked'=>(bool)$saved['is_tracked'],'priority'=>$saved['priority'],'note'=>$saved['note'] ?? ''],
                'booth_ids'=>array_map('intval',array_column($booths,'id')),'created'=>$created];
        } catch (\Throwable $e) {$db->transRollback();throw $e;}
    }
}
