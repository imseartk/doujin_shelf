<?php

namespace App\Controllers;

use App\Libraries\ShopProductReader;
use App\Libraries\SurugaSnapshotReader;
use CodeIgniter\HTTP\ResponseInterface;

final class ShopBrowser extends BaseController
{
    private const MELON_SAMPLES = [
        '3960212' => '可預約範例',
        '3936637' => '一般有貨範例',
        '3971112' => '一般缺貨範例',
        '3971456' => '電子商品（略過）範例',
    ];
    private const SURUGA_SAMPLES = [
        'ZHORO98795' => '本館有貨', 'ZHORE280370' => '本館缺貨',
        'ZHORE141557' => '本館與分店有貨', 'ZHORE48804' => '本館缺貨、分店有貨',
    ];
    public function index(): string
    {
        $sources = db_connect()->table('book_sources bs')
            ->select('bs.id, bs.item_url, b.title, s.name AS shop_name, s.category_id')
            ->join('books b', 'b.id = bs.book_id')->join('shops s', 's.id = bs.shop_id')
            ->where('b.status', 'wishlist')->where('s.is_active', 1)
            ->orderBy('s.name')->orderBy('b.title')->get()->getResultArray();
        $groups = ['Melonbooks' => [], '駿河屋' => [], 'Mandarake' => []];
        foreach ($sources as $source) {
            $identity = ShopProductReader::identify((string) $source['item_url']);
            if ((int) $source['category_id'] === 1) $groups['駿河屋'][] = $source;
            elseif ($identity && $identity['site'] !== '駿河屋') $groups[$identity['site']][] = $source;
        }
        $this->response->setHeader('Cache-Control', 'no-store')->setHeader('X-Frame-Options', 'DENY');
        return view('sources/browser', ['groups' => $groups, 'melonSamples' => self::MELON_SAMPLES, 'surugaSamples' => self::SURUGA_SAMPLES,
            'surugaShops' => db_connect()->table('shops')->select('id,name')->where('category_id',1)->where('is_active',1)->orderBy('name')->get()->getResultArray()]);
    }

    public function command(): ResponseInterface
    {
        $reply = fn (array $data) => $this->response->setHeader('Cache-Control', 'no-store')->setJSON($data + ['csrf' => csrf_hash()]);
        $action = (string) $this->request->getPost('action');
        if (str_starts_with($action, 'mandarake_')) {
            try {
                return $reply((new \App\Libraries\MandarakeWorkflow())->command($action, $this->request, fn($payload) => $this->agent($payload)));
            } catch (\RuntimeException $error) {
                return $reply(['error'=>$error->getMessage()]);
            }
        }
        if (str_starts_with($action, 'suruga_') && $action !== 'suruga_other') {
            try {
                return $reply((new \App\Libraries\SurugaWorkflow())->command($action, $this->request, fn($payload) => $this->agent($payload)));
            } catch (\RuntimeException $error) {
                return $reply(['error'=>$error->getMessage()]);
            }
        }
        if (! in_array($action, ['start', 'suruga_other', 'input', 'read', 'close'], true)) return $reply(['error' => '不支援的操作']);
        $state = session('shop_browser') ?? [];
        $payload = ['action' => $action, 'token' => $state['token'] ?? '', 'generation' => $state['generation'] ?? ''];
        if ($action === 'start' || $action === 'suruga_other') {
            $sampleId = (string) $this->request->getPost('sample_id');
            if ($action === 'suruga_other') {
                if (($state['last_result'] ?? '') !== 'unavailable' || empty($state['other_url'])) return $reply(['error'=>'尚未確認本館缺貨或沒有分店連結']);
                $source = ['id'=>$state['source_id'], 'price'=>null, 'shop_name'=>'駿河屋分店', 'item_url'=>$state['other_url']];
            } elseif (isset(self::SURUGA_SAMPLES[$sampleId])) {
                $source = ['id'=>0, 'price'=>null, 'shop_name'=>'駿河屋本館', 'item_url'=>'https://www.suruga-ya.jp/product/detail/'.$sampleId];
            } elseif (isset(self::MELON_SAMPLES[$sampleId])) {
                $source = ['id' => 0, 'price' => null, 'shop_name' => 'Melonbooks',
                    'item_url' => 'https://www.melonbooks.co.jp/detail/detail.php?product_id=' . $sampleId];
            } else {
            $source = db_connect()->table('book_sources bs')->select('bs.*, s.name AS shop_name, s.category_id')
                ->join('books b', 'b.id = bs.book_id')->join('shops s', 's.id = bs.shop_id')
                ->where('bs.id', (int) $this->request->getPost('source_id'))
                ->where('b.status', 'wishlist')->where('s.is_active', 1)->get()->getRowArray();
            }
            if ($action !== 'suruga_other' && (! $source || ! ShopProductReader::identify((string) $source['item_url']))) return $reply(['error' => '找不到支援的商品來源']);
            if ($action === 'start' && (ShopProductReader::identify($source['item_url'])['site'] ?? '') === '駿河屋') {
                $source['item_url'] = 'https://www.suruga-ya.jp' . parse_url($source['item_url'], PHP_URL_PATH);
                if (\App\Libraries\SurugaMarketplaceReader::normalizeName($source['shop_name']) !== '駿河屋本館') {
                    $source['item_url'] = str_replace('/detail/', '/other/', $source['item_url']);
                    $source['branch_check'] = true;
                }
            }
            $payload['action'] = 'start';
            $payload['url'] = preg_replace('~^http:~i', 'https:', $source['item_url']);
        } elseif (! $state) {
            return $reply(['error' => '請先開啟商品']);
        }
        if ($action === 'input') {
            foreach (['kind', 'key', 'text', 'x', 'y', 'delta'] as $key) $payload[$key] = $this->request->getPost($key);
            if (strlen((string) ($payload['text'] ?? '')) > 8000) return $reply(['error' => '輸入文字過長']);
        }
        try {
            $result = $this->agent($payload);
            if ($action === 'start' || $action === 'suruga_other') {
                session()->set('shop_browser', [
                    'token' => $result['token'], 'generation' => $result['generation'],
                    'url' => $payload['url'], 'shop_name' => $source['shop_name'],
                    'source_id' => $source['id'], 'price' => $source['price'],
                    'stage' => !empty($source['branch_check']) ? 'branch' : ($action === 'suruga_other' ? 'other' : 'main'),
                ]);
                unset($result['token']);
            } elseif ($action === 'read') {
                // Never write to book_sources: this endpoint is deliberately a dry-run.
                if (isset($result['snapshot']) || isset($result['dom_pending'])) {
                    $parsed = ['status' => isset($result['snapshot']) ? 'dom_observed' : 'dom_pending'];
                    if (isset($result['snapshot']) && in_array($state['stage'] ?? '', ['other', 'branch'], true)) {
                        $code = basename(parse_url($state['url'], PHP_URL_PATH));
                        $shops = db_connect()->table('shops')->select('id,name')->where('is_active', 1)->where('category_id', 1)->get()->getResultArray();
                        $parsed = (new \App\Libraries\SurugaMarketplaceReader())->parse($result['snapshot'], $code, $shops);
                        if ($state['stage'] === 'branch') {
                            $parsed = \App\Libraries\SurugaBranchResult::select($parsed, $state['shop_name']);
                        }
                    }
                    if (isset($result['snapshot']) && str_starts_with(ShopProductReader::identify($state['url'])['key'] ?? '', 'suruga:')) {
                        $parsed = (new SurugaSnapshotReader())->parse($result['snapshot'], $state['url'], $state['shop_name']);
                        $state['last_result'] = $parsed['status'];
                        $otherUrl = 'https://www.suruga-ya.jp/product/other/' . basename(parse_url($state['url'], PHP_URL_PATH));
                        $observed = $result['snapshot']['suruga']['otherUrl'] ?? '';
                        $state['other_url'] = $observed === $otherUrl ? $otherUrl : '';
                        session()->set('shop_browser', $state);
                        if ($parsed['status'] === 'unavailable' && $state['other_url'] !== '') $parsed['next_action'] = 'suruga_other';
                        if ($parsed['status'] === 'unavailable' && ($result['snapshot']['schemaVersion'] ?? 0) < 3) $parsed = ['status'=>'unknown','reason'=>'old_snapshot'];
                        $parsed['shop_name'] = '駿河屋本館';
                    }
                    if (isset($result['snapshot']) && (ShopProductReader::identify($state['url'])['site'] ?? '') === 'Melonbooks') {
                        $parsed = (new \App\Libraries\MelonSnapshotReader())->parse($result['snapshot'], $state['url']);
                    }
                    return $reply([
                        'result' => $parsed, 'old_price' => $state['price'],
                        'snapshot' => $result['snapshot'] ?? null, 'url' => $result['url'], 'dry_run' => true,
                    ]);
                }
                $parsed = (new ShopProductReader())->parse($result['html'], $state['url'], $state['shop_name']);
                $result = ['result' => $parsed, 'url' => $result['url'], 'old_price' => $state['price'], 'dry_run' => true, 'diagnostics' => $result['diagnostics'] ?? null];
            } elseif ($action === 'close') {
                session()->remove('shop_browser');
            }
            return $reply($result);
        } catch (\RuntimeException $error) {
            if (in_array($error->getCode(), [401, 409], true)) session()->remove('shop_browser');
            return $reply(['error' => $error->getMessage()]);
        }
    }

    public function frame(): ResponseInterface
    {
        $state = session('shop_browser') ?? [];
        $this->response->setHeader('Cache-Control', 'no-store')->setHeader('X-Content-Type-Options', 'nosniff');
        if (! $state) return $this->response->setStatusCode(401)->setBody('No browser session');
        try {
            $body = $this->agent(['action' => 'frame', 'token' => $state['token'], 'generation' => $state['generation']], true);
            return $this->response->setContentType('image/jpeg')->setBody($body);
        } catch (\RuntimeException $error) {
            return $this->response->setStatusCode(503)->setBody('Browser unavailable');
        }
    }

    private function agent(array $payload, bool $image = false): array|string
    {
        $curl = curl_init('http://localhost/command');
        curl_setopt_array($curl, [
            CURLOPT_UNIX_SOCKET_PATH => '/run/doujin-shop-browser/agent.sock',
            CURLOPT_PROXY => '', CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($payload), CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_TIMEOUT => $payload['action'] === 'start' ? 45 : 12,
        ]);
        $body = curl_exec($curl);
        $code = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);
        if ($body === false) throw new \RuntimeException('遠端瀏覽器未啟動或連線逾時');
        if ($code !== 200) {
            $message = match ($code) {
                401 => '操作工作階段已逾時，請重新開啟商品',
                409 => '瀏覽器正由另一個視窗使用，請先在原視窗關閉，或等待閒置逾時',
                default => '瀏覽器操作失敗，請稍後重試',
            };
            throw new \RuntimeException($message, $code);
        }
        return $image ? $body : json_decode($body, true, 512, JSON_THROW_ON_ERROR);
    }
}
