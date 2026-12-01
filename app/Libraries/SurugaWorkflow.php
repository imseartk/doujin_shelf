<?php

namespace App\Libraries;

final class SurugaWorkflow
{
    private function shops(): array
    {
        return db_connect()->table('shops')->select('id,name')->where('category_id',1)->where('is_active',1)->get()->getResultArray();
    }

    private function open(array $state, string $url, callable $agent): array
    {
        $old = session('shop_browser') ?? [];
        $opened = $agent(['action'=>'start','url'=>$url,'token'=>$old['token'] ?? '']);
        unset($state['result'], $state['read_at']);
        session()->set('shop_browser', $state + ['url'=>$url,'token'=>$opened['token'],'generation'=>$opened['generation']]);
        unset($opened['token']);
        return $opened;
    }

    public static function titleKey(string $title): string
    {
        if (class_exists(\Normalizer::class)) $title = \Normalizer::normalize($title, \Normalizer::FORM_KC);
        $title = str_replace(["\u{2018}", "\u{2019}", "\u{ff07}"], "'", $title);
        return preg_replace('/[\s\p{Z}]+/u', '', $title);
    }

    public static function candidates(array $snapshot, string $title): array
    {
        $matches = [];
        foreach ($snapshot['search']['items'] ?? [] as $item) {
            if (!self::sameTitle($item['title'] ?? '', $title)) continue;
            $u = parse_url($item['url'] ?? '');
            if (($u['scheme'] ?? '') !== 'https' || !in_array($u['host'] ?? '', ['www.suruga-ya.jp','suruga-ya.jp'], true)
                || isset($u['user']) || isset($u['port']) || !preg_match('~^/product/detail/[A-Za-z0-9]+$~D',$u['path'] ?? '')) continue;
            $matches['https://www.suruga-ya.jp'.$u['path']] = true;
        }
        return array_keys($matches);
    }

    public static function sameTitle(string $listing, string $title): bool
    {
        $listing=self::titleKey($listing); $title=self::titleKey($title);
        return $title !== '' && ($listing === $title || str_starts_with($listing,$title.'/'));
    }

    public function command(string $action, $request, callable $agent): array
    {
        $db = db_connect();
        $state = session('shop_browser') ?? [];
        if ($action === 'suruga_home') return $this->open(['workflow'=>true,'stage'=>'home'], 'https://www.suruga-ya.jp/', $agent);
        if ($action === 'suruga_queue') {
            if ($request->getPost('scope') === 'wishlist') {
                return ['items'=>$db->table('books')->select('id,title')->where('status','wishlist')->orderBy('title')->get()->getResultArray()];
            }
            return ['items'=>$db->table('book_sources bs')->select('bs.id,b.title,s.name AS shop_name')
                ->join('books b','b.id=bs.book_id')->join('shops s','s.id=bs.shop_id')
                ->where('b.status','wishlist')->where('s.category_id',1)->where('s.is_active',1)
                ->where('bs.availability_status !=','unavailable')->orderBy('s.name')->orderBy('b.title')->get()->getResultArray()];
        }
        if ($action === 'suruga_start') {
            $scope = $request->getPost('scope') === 'wishlist' ? 'wishlist' : 'sources';
            $id = (int) $request->getPost('id');
            $target = null;
            if ($scope === 'sources') {
                $source = $db->table('book_sources bs')->select('bs.*,s.name AS shop_name')->join('shops s','s.id=bs.shop_id')
                    ->join('books b','b.id=bs.book_id')->where('bs.id',$id)->where('s.category_id',1)->where('s.is_active',1)
                    ->where('b.status','wishlist')->where('bs.availability_status !=','unavailable')->get()->getRowArray();
                if (!$source) throw new \RuntimeException('來源已變更，請重新執行');
                $book = $db->table('books')->where('id',$source['book_id'])->get()->getRowArray();
                $target = ['id'=>$source['shop_id'],'name'=>$source['shop_name']];
                $identity = ShopProductReader::identify($source['item_url'] ?? '');
                if (($identity['site'] ?? '') !== '駿河屋') return ['skip'=>true,'status'=>'unsupported'];
                $url = 'https://www.suruga-ya.jp'.parse_url($source['item_url'],PHP_URL_PATH);
                $stage = SurugaMarketplaceReader::normalizeName($target['name']) === '駿河屋本館' ? 'main' : 'branch';
                if ($stage === 'branch') $url = str_replace('/detail/','/other/',$url);
            } else {
                $book = $db->table('books')->where('id',$id)->where('status','wishlist')->get()->getRowArray();
                if (!$book) throw new \RuntimeException('書籍已不在願望清單');
                $shopId = (int) $request->getPost('shop_id');
                if ($shopId) {
                    foreach ($this->shops() as $shop) if ((int)$shop['id'] === $shopId) $target = $shop;
                    if (!$target) throw new \RuntimeException('指定店鋪已停用或不屬於駿河屋');
                }
                $stage = 'search';
                $url = 'https://www.suruga-ya.jp/search?searchbox=1&category=11000002&search_word='.rawurlencode($book['title']);
            }
            return $this->open(['workflow'=>true,'scope'=>$scope,'stage'=>$stage,'book_id'=>$book['id'],'title'=>$book['title'],
                'target'=>$target,'source'=>$source ?? null,
                'original_sources'=>$db->table('book_sources')->where('book_id',$book['id'])->get()->getResultArray()], $url, $agent);
        }
        if (empty($state['workflow']) || empty($state['token'])) throw new \RuntimeException('請先開啟駿河屋首頁');
        if ($action === 'suruga_follow') {
            if (empty($state['next_url'])) throw new \RuntimeException('沒有已確認的下一步網址');
            $url = $state['next_url']; $stage = $state['next_stage'];
            unset($state['url'],$state['token'],$state['generation'],$state['next_url'],$state['next_stage']);
            $state['stage'] = $stage;
            return $this->open($state,$url,$agent);
        }
        if ($action === 'suruga_apply') return $this->apply($state);
        if ($action !== 'suruga_read' || $state['stage'] === 'home') throw new \RuntimeException('不支援的工作流程操作');
        $data = $agent(['action'=>'read','token'=>$state['token'],'generation'=>$state['generation']]);
        if (!empty($data['dom_mismatch'])) {
            unset($state['result'], $state['read_at'], $state['next_url'], $state['next_stage']);
            session()->set('shop_browser', $state);
            return ['result'=>['status'=>'search_review', 'reason'=>'search_rewritten']];
        }
        if (empty($data['snapshot'])) return ['result'=>['status'=>'dom_pending']];
        $s = $data['snapshot'];
        unset($state['next_url'],$state['next_stage']);
        if (!empty($s['challenge'])) $result = ['status'=>'verification'];
        elseif ($state['stage'] === 'search') {
            $candidates = self::candidates($s,$state['title']);
            $result = ['status'=>'search_review','candidates'=>$candidates];
            if (count($candidates) === 1) {
                $branch = $state['target'] && SurugaMarketplaceReader::normalizeName($state['target']['name']) !== '駿河屋本館';
                $state['next_url'] = $branch ? str_replace('/detail/','/other/',$candidates[0]) : $candidates[0];
                $state['next_stage'] = $branch ? 'branch' : 'main';
                $result['status'] = 'next';
            }
        } elseif ($state['stage'] === 'branch') {
            $result = (new SurugaMarketplaceReader())->parse($s,basename(parse_url($state['url'],PHP_URL_PATH)),$this->shops());
            if ($state['target']) $result = SurugaBranchResult::select($result,$state['target']['name']);
        } else {
            $result = (new SurugaSnapshotReader())->parse($s,$state['url'],'駿河屋本館');
            if ($state['scope'] === 'wishlist' && !array_filter($s['headings'] ?? [], static fn($h) =>
                ($h['id'] ?? '') === 'item_title' && self::sameTitle($h['text'] ?? '',$state['title']))) {
                $result=['status'=>'search_review'];
            }
            // Main-first fallback is for discovery, never for an existing source's stock update.
            if ($state['scope'] === 'wishlist' && !$state['target'] && $result['status'] === 'unavailable') {
                $other = 'https://www.suruga-ya.jp/product/other/'.basename(parse_url($state['url'],PHP_URL_PATH));
                if (($s['suruga']['otherUrl'] ?? '') === $other) {
                    $state['next_url']=$other; $state['next_stage']='branch'; $result=['status'=>'next'];
                }
            }
        }
        $state['result']=$result; $state['read_at']=time();
        session()->set('shop_browser',$state);
        return ['result'=>$result];
    }

    private function apply(array $state): array
    {
        if (empty($state['result']) || time()-($state['read_at'] ?? 0)>120) throw new \RuntimeException('結果已過期，請重新檢查');
        $result=$state['result'];
        unset($state['result']); session()->set('shop_browser',$state);
        $offers=[];
        if ($state['scope'] === 'sources') {
            if (!in_array($result['status'],['available','unavailable'],true)) return ['written'=>0];
            $offers=[['shop_id'=>$state['source']['shop_id'],'price'=>$result['price'] ?? null,'url'=>$state['source']['item_url'],'status'=>$result['status']]];
        } elseif ($result['status']==='available') {
            $target=$state['target'];
            if (!$target) foreach ($this->shops() as $shop) if (SurugaMarketplaceReader::normalizeName($shop['name'])==='駿河屋本館') {
                if ($target) throw new \RuntimeException('本館店名重複');
                $target=$shop;
            }
            if ($target) $offers=[['shop_id'=>$target['id'],'price'=>$result['price'],'url'=>$result['offers'][0]['url'] ?? $state['url'],'status'=>'available']];
        } elseif ($result['status']==='branch_offers') {
            foreach ($result['offers'] as $offer) if ($offer['match']==='matched') $offers[]=$offer+['status'=>'available'];
            $ids=array_column($offers,'shop_id');
            if (count($ids)!==count(array_unique($ids))) return ['written'=>0,'review'=>true];
        }
        if (!$offers) return ['written'=>0];
        $db=db_connect(); $db->transBegin();
        try {
            $book=$db->query('SELECT id,title,status FROM books WHERE id=? FOR UPDATE',[$state['book_id']])->getRowArray();
            if (!$book || $book['status']!=='wishlist' || $book['title']!==$state['title']) throw new \RuntimeException('書籍已變更，未寫入');
            $written=0;
            foreach ($offers as $offer) {
                $shop=$db->table('shops')->where('id',$offer['shop_id'])->where('category_id',1)->where('is_active',1)->get()->getRowArray();
                if (!$shop) throw new \RuntimeException('店鋪已變更，未寫入');
                $current=$db->table('book_sources')->where('book_id',$book['id'])->where('shop_id',$offer['shop_id'])->get()->getResultArray();
                $original=array_values(array_filter($state['original_sources'],static fn($r)=>(int)$r['shop_id']===(int)$offer['shop_id']));
                if ($current!==$original || count($current)>1) throw new \RuntimeException('來源已變更或重複，未寫入');
                $now=date('Y-m-d H:i:s');
                $values=['availability_status'=>$offer['status'],'checked_at'=>$now,'updated_at'=>$now];
                if ($offer['status']==='available') $values+=['price'=>$offer['price'],'item_url'=>$offer['url']];
                if ($current) $db->table('book_sources')->where('id',$current[0]['id'])->update($values);
                else $db->table('book_sources')->insert($values+['book_id'=>$book['id'],'shop_id'=>$offer['shop_id'],'created_at'=>$now]);
                $written++;
            }
            if (!$db->transStatus()) throw new \RuntimeException('寫入失敗');
            $db->transCommit(); return ['written'=>$written];
        } catch (\Throwable $e) { $db->transRollback(); throw $e; }
    }
}
