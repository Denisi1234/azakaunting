<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddClientUuidToSales extends Migration
{
    public function up(): void
    {
        $table = $this->db->prefixTable('sales');

        if (! $this->columnExists($table, 'client_uuid')) {
            $this->db->query('ALTER TABLE `' . $table . '` ADD COLUMN `client_uuid` VARCHAR(64) NULL DEFAULT NULL');
        }

        if (! $this->indexExists($table, 'sales_client_uuid_uq')) {
            $this->db->query('ALTER TABLE `' . $table . '` ADD UNIQUE INDEX `sales_client_uuid_uq` (`client_uuid`)');
        }
    }

    public function down(): void
    {
        $table = $this->db->prefixTable('sales');

        if ($this->indexExists($table, 'sales_client_uuid_uq')) {
            $this->db->query('ALTER TABLE `' . $table . '` DROP INDEX `sales_client_uuid_uq`');
        }

        if ($this->columnExists($table, 'client_uuid')) {
            $this->db->query('ALTER TABLE `' . $table . '` DROP COLUMN `client_uuid`');
        }
    }

    private function columnExists(string $table, string $column): bool
    {
        $row = $this->db->query(
            'SELECT COUNT(*) AS cnt FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$this->db->database, $table, $column],
        )->getRow();

        return (int) ($row->cnt ?? 0) > 0;
    }

    private function indexExists(string $table, string $index): bool
    {
        $row = $this->db->query(
            'SELECT COUNT(*) AS cnt FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ?',
            [$this->db->database, $table, $index],
        )->getRow();

        return (int) ($row->cnt ?? 0) > 0;
    }
}
