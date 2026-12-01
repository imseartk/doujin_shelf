<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddShopCategory extends Migration
{
    public function up(): void
    {
        if (! $this->db->fieldExists('category_id', 'shops')) {
            $this->forge->addColumn('shops', [
                'category_id' => ['type' => 'INT', 'unsigned' => true, 'default' => 8],
            ]);
        }
    }

    public function down(): void
    {
        if ($this->db->fieldExists('category_id', 'shops')) {
            $this->forge->dropColumn('shops', 'category_id');
        }
    }
}
