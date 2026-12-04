<?php
namespace App\Libraries;

final class MandarakeWorkflow
{
    private function shops(): array
    {
        return db_connect()->table('shops')->select('id,name')->where('category_id',2)->where('is_active',1)->orderBy('id')->get()->getResultArray();
    }

    private function open(array $state,string $url,callable $agent): array
    {
        $opened=$agent(['action'=>'start','url'=>$url,'token'=>session('shop_browser')['token'] ?? '']);
        unset($state['url'],$state['token'],$state['generation'],$state['result'],$state['read_at']);
        session()->set('shop_browser',$state+['workflow'=>'mandarake','url'=>$url,'token'=>$opened['token'],'generation'=>$opened['generation']]);
        unset($opened['token']);return $opened;
    }

    public function command(string $action,$request,callable $agent): array
    {
        $db=db_connect();$state=session('shop_browser') ?? [];
        if($action==='mandarake_home')return $this->open(['stage'=>'home'],'https://order.mandarake.co.jp/order/listPage/list?categoryCode=03&keyword=%E7%9D%A1%E7%9C%A0',$agent);
        if($action==='mandarake_queue') {
            if($request->getPost('scope')==='wishlist')return ['items'=>$db->table('books')->select('id,title')->where('status','wishlist')->orderBy('title')->get()->getResultArray()];
            return ['items'=>$db->table('book_sources bs')->select('bs.id,b.title,s.name AS shop_name')->join('books b','b.id=bs.book_id')->join('shops s','s.id=bs.shop_id')
                ->where('b.status','wishlist')->where('s.category_id',2)->where('s.is_active',1)->where('bs.availability_status !=','unavailable')->orderBy('s.name')->orderBy('b.title')->get()->getResultArray()];
        }
        if($action==='mandarake_start') {
            $scope=$request->getPost('scope')==='wishlist'?'wishlist':'sources';$id=(int)$request->getPost('id');$source=null;
            if($scope==='sources') {
                $source=$db->table('book_sources bs')->select('bs.*')->join('shops s','s.id=bs.shop_id')->join('books b','b.id=bs.book_id')->where('bs.id',$id)
                    ->where('s.category_id',2)->where('s.is_active',1)->where('b.status','wishlist')->where('bs.availability_status !=','unavailable')->get()->getRowArray();
                if(!$source)throw new \RuntimeException('來源已變更，請重新執行');
                $url=MandarakeSnapshotReader::url($source['item_url'] ?? '');
                if(!$url)return ['skip'=>true,'status'=>'unsupported'];
                $book=$db->table('books')->where('id',$source['book_id'])->get()->getRowArray();$stage='detail';
            } else {
                $book=$db->table('books')->where('id',$id)->where('status','wishlist')->get()->getRowArray();
                if(!$book)throw new \RuntimeException('書籍已不在願望清單');
                $url='https://order.mandarake.co.jp/order/listPage/list?categoryCode=03&keyword='.rawurlencode($book['title']);$stage='search';
            }
            return $this->open(['scope'=>$scope,'stage'=>$stage,'book_id'=>$book['id'],'title'=>$book['title'],'source'=>$source,
                'shops'=>$this->shops(),'original_sources'=>$db->table('book_sources')->where('book_id',$book['id'])->orderBy('id')->get()->getResultArray()],$url,$agent);
        }
        if(($state['workflow'] ?? '')!=='mandarake')throw new \RuntimeException('請先開啟 Mandarake 驗證頁');
        if($action==='mandarake_follow') {
            if(empty($state['next_url']))throw new \RuntimeException('沒有已確認的商品連結');
            $url=$state['next_url'];unset($state['next_url']);$state['stage']='detail';return $this->open($state,$url,$agent);
        }
        if($action==='mandarake_apply')return $this->apply($state);
        if($action!=='mandarake_read' || $state['stage']==='home')throw new \RuntimeException('不支援的操作');
        $data=$agent(['action'=>'read','token'=>$state['token'],'generation'=>$state['generation']]);
        unset($state['result'],$state['read_at'],$state['next_url']);
        $s=$data['snapshot'] ?? [];$m=$s['mandarake'] ?? [];
        if(!empty($s['challenge']))$result=['status'=>'verification'];
        elseif(!$s || empty($m['ready']))$result=['status'=>'dom_pending'];
        elseif($state['stage']==='search') {
            $candidates=MandarakeSnapshotReader::candidates($s,$state['title']);
            $known=array_filter(array_map(static fn($source)=>MandarakeSnapshotReader::url($source['item_url'] ?? ''),$state['original_sources']));
            $searchUrls=array_filter(array_map(static fn($i)=>MandarakeSnapshotReader::url($i['url'] ?? ''),$m['search'] ?? []));
            $candidates=array_values(array_unique(array_merge($candidates,array_intersect($known,$searchUrls))));
            $result=['status'=>'search_review'];
            $observed=array_unique(array_filter(array_map(static fn($i)=>MandarakeSnapshotReader::url($i['url'] ?? ''),$m['search'] ?? [])));
            if($candidates && is_int($m['resultCount'] ?? null) && $m['resultCount']===count($observed)) {
                $state['candidates']=$candidates;$state['next_url']=$candidates[0];$result=['status'=>'next'];
            }
            if(empty($m['search'])) {
                $result=['status'=>'unknown','reason'=>'unparsed_search'];
                if(($m['resultCount'] ?? null)===0)$result=['status'=>'search_review'];
            }
        } else {
            $result=(new MandarakeSnapshotReader())->parse($s,$state['url'],$state['shops']);
            if($state['scope']==='wishlist' && $result['status']==='mandarake_offers') {
                $titleMatch=array_filter($m['headings'] ?? [],static fn($h)=>MandarakeSnapshotReader::sameTitle($h['text'] ?? '',$state['title']));
                $known=array_filter(array_map(static fn($source)=>MandarakeSnapshotReader::url($source['item_url'] ?? ''),$state['original_sources']));
                if((!$titleMatch && !array_intersect($known,$result['links'])) || array_diff($state['candidates'] ?? [],$result['links'])) $result=['status'=>'search_review'];
            }
            if($state['scope']==='sources' && $result['status']==='mandarake_offers') {
                $result['offers']=array_values(array_filter($result['offers'],static fn($o)=>(int)$o['shop_id']===(int)$state['source']['shop_id']));
                if(!$result['offers'])$result=['status'=>'branch_review'];
            }
        }
        $state['result']=$result;$state['read_at']=time();session()->set('shop_browser',$state);
        return ['result'=>$result];
    }

    private function apply(array $state): array
    {
        if(time()-($state['read_at'] ?? 0)>120 || empty($state['result']))throw new \RuntimeException('結果已過期');
        $result=$state['result'];unset($state['result']);session()->set('shop_browser',$state);
        if($result['status']!=='mandarake_offers')return ['written'=>0];
        $db=db_connect();$db->transBegin();
        try {
            $book=$db->query('SELECT id,title,status FROM books WHERE id=? FOR UPDATE',[$state['book_id']])->getRowArray();
            if(!$book || $book['status']!=='wishlist' || $book['title']!==$state['title'])throw new \RuntimeException('書籍已變更，未寫入');
            if($this->shops()!==$state['shops'])throw new \RuntimeException('店鋪分類或名稱已變更，未寫入');
            $current=$db->table('book_sources')->where('book_id',$book['id'])->orderBy('id')->get()->getResultArray();
            if($current!==$state['original_sources'])throw new \RuntimeException('來源已變更，未寫入');
            $written=0;
            foreach($result['offers'] as $offer) {
                $matches=array_values(array_filter($current,static fn($r)=>(int)$r['shop_id']===(int)$offer['shop_id']));
                if($state['scope']==='sources')$matches=array_values(array_filter($matches,static fn($r)=>(int)$r['id']===(int)$state['source']['id']));
                if(count($matches)>1)throw new \RuntimeException('同店來源重複，請先核對');
                if(!$matches && $offer['status']==='unavailable')continue;
                $now=date('Y-m-d H:i:s');$values=['availability_status'=>$offer['status'],'checked_at'=>$now,'updated_at'=>$now];
                if($offer['status']==='available')$values+=['price'=>$offer['price'],'item_url'=>$offer['url']];
                if($matches)$db->table('book_sources')->where('id',$matches[0]['id'])->update($values);
                else $db->table('book_sources')->insert($values+['book_id'=>$book['id'],'shop_id'=>$offer['shop_id'],'created_at'=>$now]);
                $written++;
            }
            if(!$db->transStatus())throw new \RuntimeException('寫入失敗');
            $db->transCommit();return ['written'=>$written];
        } catch(\Throwable $e){$db->transRollback();throw $e;}
    }
}
