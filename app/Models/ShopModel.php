<?php

namespace App\Models;

use CodeIgniter\Model;

class ShopModel extends Model
{
    public const CATEGORIES = [
        1 => '駿河屋', 2 => 'Manderake', 3 => '虎之穴', 4 => 'Melonbooks',
        5 => '指南針', 6 => 'Amazon', 7 => '樂天', 8 => '其他',
    ];

    protected $table = 'shops';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = true;

    protected $allowedFields = [
        'name',
        'website_url',
        'category_id',
        'sort_order',
        'is_active',
    ];
}
