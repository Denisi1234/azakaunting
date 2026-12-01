<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddDeletedColumnToSales extends Migration
{
    public function up(): void
    {
        $this->db->query(
            'ALTER TABLE `ospos_sales` ADD COLUMN `deleted` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0 AFTER `invoice_number`',
        );
    }

    public function down(): void
    {
        $this->db->query('ALTER TABLE `ospos_sales` DROP COLUMN `deleted`');
    }
}
