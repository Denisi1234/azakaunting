<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddDeliveryNoteSequence extends Migration
{
    public function up(): void
    {
        $this->seedDeliveryNoteSequence();
        $this->updateStoredFormat();
    }

    public function down(): void
    {
        $this->db->table('document_sequences')
            ->where('sequence_type', 'delivery_note')
            ->where('entity_id', 0)
            ->where('period_key', '')
            ->delete();

        $table = $this->db->prefixTable('app_config');
        $this->db->query(
            "UPDATE {$table} SET value = REPLACE(value, '{DSEQ', '{ISEQ') WHERE `key` = 'sales_delivery_note_format'",
        );
    }

    private function seedDeliveryNoteSequence(): void
    {
        $exists = $this->db->table('document_sequences')
            ->where('sequence_type', 'delivery_note')
            ->where('entity_id', 0)
            ->where('period_key', '')
            ->countAllResults() > 0;

        if ($exists) {
            return;
        }

        $table = $this->db->prefixTable('sales');
        $row   = $this->db->query(
            "SELECT MAX(CAST(SUBSTRING_INDEX(delivery_note_number, '-', -1) AS UNSIGNED)) AS max_seq FROM {$table} WHERE delivery_note_number IS NOT NULL AND delivery_note_number <> ''",
        )->getRow();
        $maxSequence = (int) ($row->max_seq ?? 0);

        $this->db->table('document_sequences')->insert([
            'sequence_type' => 'delivery_note',
            'entity_id'     => 0,
            'period_key'    => '',
            'prefix'        => '',
            'next_value'    => $maxSequence + 1,
            'padding'       => 5,
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
    }

    private function updateStoredFormat(): void
    {
        $table = $this->db->prefixTable('app_config');
        $this->db->query(
            "UPDATE {$table} SET value = REPLACE(REPLACE(value, '{ISEQ', '{DSEQ'), '{INV', '{DSEQ') WHERE `key` = 'sales_delivery_note_format'",
        );
    }
}
