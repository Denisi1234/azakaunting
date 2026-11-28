<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddDocumentSequences extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'sequence_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'sequence_type' => ['type' => 'VARCHAR', 'constraint' => 64],
            'entity_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'period_key'    => ['type' => 'VARCHAR', 'constraint' => 16, 'default' => ''],
            'prefix'        => ['type' => 'VARCHAR', 'constraint' => 32, 'default' => ''],
            'next_value'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'default' => 1],
            'padding'       => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'default' => 1],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('sequence_id', true);
        $this->forge->addUniqueKey(['sequence_type', 'entity_id', 'period_key'], 'document_sequences_unique');
        $this->forge->createTable('document_sequences', true);

        $this->seedFromConfig('invoice', 'last_used_invoice_number');
        $this->seedFromConfig('quote', 'last_used_quote_number');
        $this->seedFromConfig('work_order', 'last_used_work_order_number');
        $this->seedReceipts();
    }

    public function down(): void
    {
        $this->forge->dropTable('document_sequences', true);
    }

    private function seedFromConfig(string $sequenceType, string $configKey): void
    {
        $row      = $this->db->table('app_config')->where('key', $configKey)->get()->getRow();
        $lastUsed = (int) ($row->value ?? 1);

        $this->db->table('document_sequences')->insert([
            'sequence_type' => $sequenceType,
            'entity_id'     => 0,
            'period_key'    => '',
            'prefix'        => '',
            'next_value'    => $lastUsed + 1,
            'padding'       => 1,
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
    }

    private function seedReceipts(): void
    {
        $year  = date('Y');
        $table = $this->db->prefixTable('payment_receipts');
        $row   = $this->db->query(
            "SELECT MAX(CAST(SUBSTRING_INDEX(receipt_number, '-', -1) AS UNSIGNED)) AS max_seq FROM {$table} WHERE receipt_number LIKE ?",
            ['RC-' . $year . '-%'],
        )->getRow();
        $maxSequence = (int) ($row->max_seq ?? 0);

        $this->db->table('document_sequences')->insert([
            'sequence_type' => 'receipt',
            'entity_id'     => 0,
            'period_key'    => $year,
            'prefix'        => 'RC-' . $year . '-',
            'next_value'    => $maxSequence + 1,
            'padding'       => 3,
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
    }
}
