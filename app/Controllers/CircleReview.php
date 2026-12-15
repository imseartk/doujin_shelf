<?php

namespace App\Controllers;

class CircleReview extends BaseController
{
    // Rejected same-name matches, local circle IDs for C109 only.
    private const EXCLUDED = [30, 665, 905, 951];

    private static function key(?string $value): string
    {
        $value = mb_strtolower(mb_convert_kana($value ?? '', 'asKVC', 'UTF-8'));
        return preg_replace('/[^\p{L}\p{N}]+/u', '', $value);
    }

    public function index(): string
    {
        $db = db_connect();
        $local = $db->table('circles c')->select('c.id,c.name,c.name_kana,b.author')
            ->join('books b','b.circle_id=c.id','left')
            ->where("COALESCE(TRIM(c.webcatalog_circle_id),'') = ''", null, false)
            ->whereNotIn('c.id', self::EXCLUDED)->get()->getResultArray();
        $circles = $index = $matches = [];
        foreach ($local as $row) {
            $id = $row['id'];
            if (!isset($circles[$id])) {
                $name = self::key($row['name']);
                $kana = self::key($row['name_kana']);
                $circles[$id] = ['name'=>$row['name'], 'key'=>$name, 'kana'=>$kana, 'authors'=>[]];
                $index['n'.$name][$id] = true;
                if ($kana !== '') $index['k'.$kana][$id] = true;
                // Index local pairs only, then stream the larger catalogue.
                for ($i=0, $len=mb_strlen($name); $i<$len-1; $i++) {
                    $index['p'.mb_substr($name,$i,2)][$id] = true;
                }
            }
            $author = self::key($row['author']);
            if ($author !== '') {
                $circles[$id]['authors'][$author] = $row['author'];
                if (mb_strlen($author)>=2) $index['a'.$author][$id] = true;
            }
        }
        $query = $db->table('c109_circles p')
            ->select('p.circle_name,p.circle_kana,p.pen_name,p.wcid,p.position_label,p.day')
            ->where('p.event_id',240)->where('p.circle_id',null)->where('p.wcid >',0)
            ->where("NOT EXISTS (SELECT 1 FROM circles c WHERE c.webcatalog_circle_id = p.circlems_id AND c.webcatalog_circle_id <> '')",null,false)
            ->get();
        while ($p = $query->getUnbufferedRow('array')) {
            $name = self::key($p['circle_name']);
            $kana = self::key($p['circle_kana']);
            $author = self::key($p['pen_name']);
            $ids = ($index['n'.$name] ?? []) + ($index['k'.$kana] ?? []) + ($index['a'.$author] ?? []);
            for ($i=0, $len=mb_strlen($name); $i<$len-1; $i++) {
                $ids += $index['p'.mb_substr($name,$i,2)] ?? [];
            }
            foreach ($ids as $id => $_) {
                $c = $circles[$id];
                $key = $c['key'];
                $why = [];
                $score = 0;
                if ($key !== '' && $name === $key) {
                    $score = 90;
                    $why[] = '同名';
                } elseif (min(mb_strlen($key),$len)>=3 && max(mb_strlen($key),$len)<=80) {
                    // Map each Unicode character to one byte for PHP levenshtein.
                    $chars = array_unique(mb_str_split($name.$key));
                    $map = array_combine($chars, array_map('chr',range(1,count($chars))));
                    $ratio = 1-levenshtein(strtr($name,$map),strtr($key,$map))/max(mb_strlen($key),$len);
                    if ($ratio >= 0.66) {
                        $score = (int) round(80*$ratio);
                        $why[] = '名稱近似';
                    }
                }
                if ($kana !== '' && $kana === $c['kana']) {
                    $score += 65;
                    $why[] = '同讀音';
                }
                if (isset($c['authors'][$author]) && ($score || mb_strlen($author)>=3)) {
                    $score += 75;
                    $why[] = '作者相同';
                }
                if ($score) $matches[] = compact('score','id','c','p','why');
            }
        }
        usort($matches, static fn($a,$b)=> $b['score'] <=> $a['score'] ?: $a['id'] <=> $b['id']);
        return view('circles/review', ['matches'=>$matches]);
    }
}
