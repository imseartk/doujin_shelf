<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateC109Works extends Migration
{
    public function up()
    {
        $this->db->query('CREATE TABLE c109_work_scans (
            wcid BIGINT UNSIGNED PRIMARY KEY,
            circle_id BIGINT UNSIGNED NOT NULL,
            work_count INT UNSIGNED NOT NULL,
            fetched_at_utc DATETIME NOT NULL,
            KEY idx_scan_circle (circle_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        $this->db->query('CREATE TABLE c109_works (
            wcid BIGINT UNSIGNED NOT NULL,
            work_id VARCHAR(64) CHARACTER SET ascii NOT NULL,
            circlems_id BIGINT UNSIGNED NULL,
            num INT NULL,
            name TEXT NOT NULL,
            size VARCHAR(255) NULL,
            page INT NULL,
            genre TEXT NULL,
            dist_date DATE NULL,
            new_book TINYINT NOT NULL,
            introduction MEDIUMTEXT NULL,
            r18 TINYINT NOT NULL,
            price INT NULL,
            source_updated_at DATETIME NULL,
            image_url TEXT NULL,
            image_mime VARCHAR(64) NULL,
            image_sha256 CHAR(64) CHARACTER SET ascii NULL,
            image_data MEDIUMBLOB NULL,
            source_json MEDIUMTEXT NOT NULL,
            PRIMARY KEY (wcid, work_id),
            KEY idx_work_id (work_id),
            KEY idx_work_date (new_book, source_updated_at),
            CONSTRAINT fk_c109_work_scan FOREIGN KEY (wcid) REFERENCES c109_work_scans(wcid)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }

    public function down()
    {
        $this->forge->dropTable('c109_works', true);
        $this->forge->dropTable('c109_work_scans', true);
    }
}
