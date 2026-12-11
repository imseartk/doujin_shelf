<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;

class BookSearchApi extends BaseController
{
    public function index(): ResponseInterface
    {
        $this->response->setHeader('Cache-Control', 'no-store, private')
            ->setHeader('Referrer-Policy', 'no-referrer');
        $hash = (string) env('BOOK_SEARCH_TOKEN_SHA256', '');
        $token = $this->request->getGet('token');
        if (! preg_match('/^[a-f0-9]{64}$/', $hash)) {
            return $this->response->setStatusCode(503)->setJSON(['error' => 'API not configured']);
        }
        if (! is_string($token) || strlen($token) > 512 || ! hash_equals($hash, hash('sha256', $token))) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Invalid token']);
        }

        $q = $this->request->getGet('q');
        $page = $this->request->getGet('page') ?? '1';
        if (! is_string($q) || ! mb_check_encoding($q, 'UTF-8') || trim($q) === '' || mb_strlen($q) > 200
            || ! is_string($page) || ! preg_match('/^[1-9][0-9]{0,6}$/', $page)) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'q must contain 1-200 characters; page must be a positive integer']);
        }
        $q = trim($q);
        $db = db_connect();
        $builder = $db->table('books b')->groupStart()
            ->like('b.title', $q)->orLike('b.circle', $q)
            ->orLike('b.author', $q)->orLike('b.circle_kana', $q);
        foreach (['tags' => 'tag', 'works' => 'work', 'characters' => 'character'] as $table => $key) {
            $subquery = $db->table('book_' . $table . ' rel')->select('1', false)
                ->join($table . ' term', 'term.id = rel.' . $key . '_id')
                ->where('rel.book_id = b.id', null, false)->like('term.name', $q)->getCompiledSelect();
            $builder->orWhere('EXISTS (' . $subquery . ')', null, false);
        }
        $builder->groupEnd();
        $total = (clone $builder)->countAllResults();
        $pages = max(1, (int) ceil($total / 30));
        $page = min((int) $page, $pages);
        $items = $builder->select('b.id, b.title, b.type, b.status, b.circle, b.circle_kana, b.author, b.cover_url')
            ->orderBy('b.title', 'ASC')->orderBy('b.id', 'DESC')
            ->limit(30, ($page - 1) * 30)->get()->getResultArray();
        foreach ($items as &$item) {
            $item['id'] = (int) $item['id'];
        }
        unset($item);
        return $this->response->setJSON([
            'q' => $q, 'page' => $page, 'per_page' => 30,
            'total' => $total, 'total_pages' => $pages, 'items' => $items,
        ]);
    }
}
