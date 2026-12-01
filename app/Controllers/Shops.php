<?php

namespace App\Controllers;

use App\Models\ShopModel;
use CodeIgniter\HTTP\RedirectResponse;

class Shops extends BaseController
{
    public function index(): string
    {
        $category = (string) $this->request->getGet('category');
        $model = new ShopModel();
        if (isset(ShopModel::CATEGORIES[$category])) {
            $model->where('category_id', (int) $category);
        } else {
            $category = '';
        }
        return view('shops/index', [
            'shops' => $model->orderBy('name', 'ASC')->findAll(),
            'categories' => ShopModel::CATEGORIES,
            'category' => $category,
        ]);
    }

    public function create(): RedirectResponse
    {
        $category = (string) $this->request->getPost('category_id');
        if (! isset(ShopModel::CATEGORIES[$category])) {
            return redirect()->to('/shops')->with('error', '請選擇有效的店鋪分類。');
        }
        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return redirect()->to('/shops')->with('error', '請輸入店鋪名稱。');
        }

        (new ShopModel())->insert([
            'category_id' => (int) $category,
            'name' => $name,
            'website_url' => $this->websiteUrlPost(),
            'sort_order' => 0,
            'is_active' => 1,
        ]);

        return redirect()->to('/shops')->with('message', '已新增店鋪。');
    }

    public function update(int $id): RedirectResponse
    {
        $category = (string) $this->request->getPost('category_id');
        if (! isset(ShopModel::CATEGORIES[$category])) {
            return redirect()->to('/shops')->with('error', '請選擇有效的店鋪分類。');
        }
        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return redirect()->to('/shops')->with('error', '請輸入店鋪名稱。');
        }

        $shopModel = new ShopModel();
        if (! $shopModel->find($id)) {
            return redirect()->to('/shops')->with('error', '找不到這間店鋪。');
        }

        $shopModel->update($id, [
            'category_id' => (int) $category,
            'name' => $name,
            'website_url' => $this->websiteUrlPost(),
        ]);

        return redirect()->to('/shops')->with('message', '已儲存店鋪。');
    }

    public function delete(int $id): RedirectResponse
    {
        (new ShopModel())->delete($id);
        return redirect()->to('/shops')->with('message', '已刪除店鋪。');
    }

    private function websiteUrlPost(): ?string
    {
        $websiteUrl = trim((string) $this->request->getPost('website_url'));
        return $websiteUrl === '' ? null : $websiteUrl;
    }
}
