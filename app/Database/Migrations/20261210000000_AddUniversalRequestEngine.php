<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddUniversalRequestEngine extends Migration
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
        if ($this->tableExists('universal_requests')) {
            $columns = [
                'reference'          => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true, 'default' => null],
                'legal_entity_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'branch_id'          => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'current_step_order' => ['type' => 'INT', 'constraint' => 5, 'default' => 1],
                'total_steps'        => ['type' => 'INT', 'constraint' => 5, 'default' => 1],
                'payload_json'       => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'sla_due_at'         => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'fulfilled_at'       => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ];

            foreach ($columns as $column => $definition) {
                $this->addColumnIfMissing('universal_requests', $column, $definition);
            }
        }

        if (! $this->tableExists('request_types')) {
            $this->forge->addField([
                'type_id'               => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
                'code'                  => ['type' => 'VARCHAR', 'constraint' => 60],
                'name'                  => ['type' => 'VARCHAR', 'constraint' => 120],
                'default_department_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'sla_hours'             => ['type' => 'INT', 'constraint' => 5, 'default' => 48],
                'requires_approval'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'is_active'             => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            ]);
            $this->forge->addKey('type_id', true);
            $this->forge->addUniqueKey(['organization_id', 'code'], 'request_types_org_code_uq');
            $this->forge->createTable('request_types', true);

            $this->db->table('request_types')->insertBatch([
                ['organization_id' => 1, 'code' => 'leave', 'name' => 'Leave Request', 'sla_hours' => 48, 'requires_approval' => 1, 'is_active' => 1],
                ['organization_id' => 1, 'code' => 'purchase', 'name' => 'Purchase Request', 'sla_hours' => 72, 'requires_approval' => 1, 'is_active' => 1],
                ['organization_id' => 1, 'code' => 'maintenance', 'name' => 'Maintenance Request', 'sla_hours' => 24, 'requires_approval' => 1, 'is_active' => 1],
                ['organization_id' => 1, 'code' => 'it_support', 'name' => 'IT Support Request', 'sla_hours' => 12, 'requires_approval' => 0, 'is_active' => 1],
                ['organization_id' => 1, 'code' => 'expense_claim', 'name' => 'Expense Claim', 'sla_hours' => 48, 'requires_approval' => 1, 'is_active' => 1],
                ['organization_id' => 1, 'code' => 'payment', 'name' => 'Payment Request', 'sla_hours' => 48, 'requires_approval' => 1, 'is_active' => 1],
                ['organization_id' => 1, 'code' => 'document', 'name' => 'Document Request', 'sla_hours' => 24, 'requires_approval' => 1, 'is_active' => 1],
                ['organization_id' => 1, 'code' => 'internal_service', 'name' => 'Internal Service Request', 'sla_hours' => 48, 'requires_approval' => 1, 'is_active' => 1],
            ]);
        }

        if (! $this->tableExists('request_comments')) {
            $this->forge->addField([
                'comment_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'request_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'author_id'       => ['type' => 'INT', 'constraint' => 10],
                'comment'         => ['type' => 'TEXT'],
                'created_at'      => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('comment_id', true);
            $this->forge->addKey(['organization_id', 'request_id']);
            $this->forge->createTable('request_comments', true);
        }

        if (! $this->tableExists('case_links')) {
            $this->forge->addField([
                'link_id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'request_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'linked_type'     => ['type' => 'VARCHAR', 'constraint' => 60],
                'linked_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'link_role'       => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'fulfillment'],
                'created_at'      => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('link_id', true);
            $this->forge->addKey(['organization_id', 'request_id']);
            $this->forge->addKey(['linked_type', 'linked_id']);
            $this->forge->createTable('case_links', true);
        }
    }

    public function down(): void
    {
        foreach (['case_links', 'request_comments', 'request_types'] as $table) {
            $this->forge->dropTable($table, true);
        }
    }
}
