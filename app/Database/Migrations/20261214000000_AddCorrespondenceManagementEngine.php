<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCorrespondenceManagementEngine extends Migration
{
    private function tableExists(string $table): bool
    {
        $realTable = $this->db->prefixTable($table);
        $row       = $this->db->query(
            'SELECT COUNT(*) AS cnt FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?',
            [$this->db->database, $realTable],
        )->getRow();

        return (int) ($row->cnt ?? 0) > 0;
    }

    private function columnExists(string $table, string $column): bool
    {
        $realTable = $this->db->prefixTable($table);
        $row       = $this->db->query(
            'SELECT COUNT(*) AS cnt FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$this->db->database, $realTable, $column],
        )->getRow();

        return (int) ($row->cnt ?? 0) > 0;
    }

    private function addColumnIfMissing(string $table, string $column, array $definition): void
    {
        if ($this->tableExists($table) && ! $this->columnExists($table, $column)) {
            $this->forge->addColumn($table, [$column => $definition]);
        }
    }

    public function up(): void
    {
        if ($this->tableExists('correspondence')) {
            $columns = [
                'correspondence_type'      => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'incoming_letter'],
                'tracking_code'            => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true, 'default' => null],
                'body'                     => ['type' => 'LONGTEXT', 'null' => true, 'default' => null],
                'summary'                  => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'priority'                 => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'normal'],
                'confidentiality'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'internal'],
                'origin_department_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'target_department_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'sender_person_id'         => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'recipient_person_id'      => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'sender_organization'      => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'default' => null],
                'recipient_organization'   => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'default' => null],
                'received_at'              => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'letter_date'              => ['type' => 'DATE', 'null' => true, 'default' => null],
                'effective_date'           => ['type' => 'DATE', 'null' => true, 'default' => null],
                'expires_at'               => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'requires_response'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'requires_acknowledgement' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'parent_correspondence_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'linked_document_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'acknowledged_by'          => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'responded_at'             => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'closed_at'                => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'closed_by'                => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'created_by'               => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'updated_at'               => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ];

            foreach ($columns as $column => $definition) {
                $this->addColumnIfMissing('correspondence', $column, $definition);
            }
        }

        if (! $this->tableExists('correspondence_recipients')) {
            $this->forge->addField([
                'recipient_row_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'correspondence_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'recipient_type'    => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'department'],
                'department_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'person_id'         => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'distribution_role' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'to'],
                'status'            => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending'],
                'read_at'           => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'acknowledged_at'   => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'acknowledged_by'   => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'note'              => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'created_at'        => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('recipient_row_id', true);
            $this->forge->addKey(['organization_id', 'correspondence_id']);
            $this->forge->addKey(['organization_id', 'department_id', 'status']);
            $this->forge->addKey(['organization_id', 'person_id', 'status']);
            $this->forge->createTable('correspondence_recipients', true);
        }

        if (! $this->tableExists('correspondence_dispatches')) {
            $this->forge->addField([
                'dispatch_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'dispatch_number'    => ['type' => 'VARCHAR', 'constraint' => 60],
                'correspondence_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'document_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'from_department_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'to_department_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'recipient_name'     => ['type' => 'VARCHAR', 'constraint' => 150],
                'recipient_address'  => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'channel'            => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'courier'],
                'carrier_name'       => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true, 'default' => null],
                'tracking_reference' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'default' => null],
                'status'             => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'queued'],
                'dispatched_by'      => ['type' => 'INT', 'constraint' => 10],
                'dispatched_at'      => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'delivered_at'       => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'received_by_name'   => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'default' => null],
                'delivery_notes'     => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'created_at'         => ['type' => 'DATETIME'],
                'updated_at'         => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('dispatch_id', true);
            $this->forge->addKey(['organization_id', 'status']);
            $this->forge->addKey(['organization_id', 'correspondence_id']);
            $this->forge->addKey(['organization_id', 'document_id']);
            $this->forge->createTable('correspondence_dispatches', true);
        }

        if (! $this->tableExists('correspondence_tracking_events')) {
            $this->forge->addField([
                'event_id'           => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'correspondence_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'event_type'         => ['type' => 'VARCHAR', 'constraint' => 40],
                'actor_id'           => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'from_department_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'to_department_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'from_status'        => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true, 'default' => null],
                'to_status'          => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true, 'default' => null],
                'location_note'      => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'default' => null],
                'summary'            => ['type' => 'VARCHAR', 'constraint' => 255],
                'metadata_json'      => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'created_at'         => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('event_id', true);
            $this->forge->addKey(['organization_id', 'correspondence_id', 'event_id']);
            $this->forge->createTable('correspondence_tracking_events', true);
        }
    }

    public function down(): void
    {
        foreach (['correspondence_tracking_events', 'correspondence_dispatches', 'correspondence_recipients'] as $table) {
            $this->forge->dropTable($table, true);
        }
    }
}
