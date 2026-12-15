<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;

final class WishlistApi extends BaseController
{
    public function index(): ResponseInterface
    {
        $response = $this->response->setContentType('text/plain', 'UTF-8')
            ->setHeader('Cache-Control', 'no-store, private')
            ->setHeader('Referrer-Policy', 'no-referrer')
            ->setHeader('X-Content-Type-Options', 'nosniff');
        $hash = (string) env('BOOK_SEARCH_TOKEN_SHA256', '');
        $token = $this->request->getGet('token');
        if (!preg_match('/^[a-f0-9]{64}$/D', $hash)) {
            return $response->setStatusCode(503)->setBody('API not configured');
        }
        if (!is_string($token) || $token === '' || strlen($token) > 512 || !hash_equals($hash, hash('sha256', $token))) {
            return $response->setStatusCode(401)->setBody('Invalid token');
        }
        $type = $this->request->getGet('type');
        if (!in_array($type, ['cart', 'none', 'all'], true)) {
            return $response->setStatusCode(400)->setBody('Expected type=cart, none or all');
        }

        // Filter in the joins so books with only inactive or unavailable sources survive.
        $rows = db_connect()->table('books b')
            ->select('b.id, b.title, b.circle, b.author, s.name AS shop')
            ->join('book_sources bs', "bs.book_id = b.id AND bs.availability_status != 'unavailable'", 'left', false)
            ->join('shops s', 's.id = bs.shop_id AND s.is_active = 1', 'left', false)
            ->where('b.status', 'wishlist')
            ->orderBy('b.title')->orderBy('b.id', 'DESC')->orderBy('s.name')->get();
        $books = [];
        while ($row = $rows->getUnbufferedRow('array')) {
            $id = $row['id'];
            $books[$id] ??= ['fields' => [$row['title'], $row['circle'], $row['author']], 'shops' => []];
            if ($row['shop'] !== null) {
                $books[$id]['shops'][$row['shop']] = $row['shop'];
            }
        }
        $body = "書名\t社團\t作者\t商店名稱\n";
        foreach ($books as ['fields' => $fields, 'shops' => $shops]) {
            if (($type === 'cart' && !$shops) || ($type === 'none' && $shops)) {
                continue;
            }
            $fields[] = implode(',', $shops);
            $body .= implode("\t", str_replace(["\r", "\n", "\t"], ' ', $fields)) . "\n";
        }
        return $response->setBody($body);
    }
}
