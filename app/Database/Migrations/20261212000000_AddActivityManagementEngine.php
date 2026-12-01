<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddActivityManagementEngine extends Migration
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
        if (! $this->tableExists('activity_categories')) {
            $this->forge->addField([
                'category_id'           => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
                'code'                  => ['type' => 'VARCHAR', 'constraint' => 60],
                'name'                  => ['type' => 'VARCHAR', 'constraint' => 120],
                'default_department_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'sla_hours'             => ['type' => 'INT', 'constraint' => 5, 'default' => 48],
                'requires_approval'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'is_active'             => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at'            => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('category_id', true);
            $this->forge->addUniqueKey(['organization_id', 'code'], 'activity_categories_org_code_uq');
            $this->forge->createTable('activity_categories', true);

            $now = date('Y-m-d H:i:s');
            $this->db->table('activity_categories')->insertBatch([
                ['organization_id' => 1, 'code' => 'operations', 'name' => 'General Operations', 'sla_hours' => 48, 'requires_approval' => 0, 'is_active' => 1, 'created_at' => $now],
                ['organization_id' => 1, 'code' => 'procurement', 'name' => 'Procurement & Purchasing', 'sla_hours' => 72, 'requires_approval' => 1, 'is_active' => 1, 'created_at' => $now],
                ['organization_id' => 1, 'code' => 'hr_admin', 'name' => 'HR & Administration', 'sla_hours' => 48, 'requires_approval' => 1, 'is_active' => 1, 'created_at' => $now],
                ['organization_id' => 1, 'code' => 'finance', 'name' => 'Finance & Budget', 'sla_hours' => 48, 'requires_approval' => 1, 'is_active' => 1, 'created_at' => $now],
                ['organization_id' => 1, 'code' => 'it_service', 'name' => 'IT & Systems Support', 'sla_hours' => 24, 'requires_approval' => 0, 'is_active' => 1, 'created_at' => $now],
                ['organization_id' => 1, 'code' => 'maintenance', 'name' => 'Facilities & Maintenance', 'sla_hours' => 24, 'requires_approval' => 0, 'is_active' => 1, 'created_at' => $now],
                ['organization_id' => 1, 'code' => 'compliance', 'name' => 'Compliance & Audit', 'sla_hours' => 72, 'requires_approval' => 1, 'is_active' => 1, 'created_at' => $now],
                ['organization_id' => 1, 'code' => 'customer_delivery', 'name' => 'Customer Delivery & Service', 'sla_hours' => 24, 'requires_approval' => 0, 'is_active' => 1, 'created_at' => $now],
            ]);
        }

        if (! $this->tableExists('activities')) {
            $this->forge->addField([
                'activity_id'               => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'           => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'reference'                 => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true, 'default' => null],
                'category_id'               => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'category_code'             => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'operations'],
                'title'                     => ['type' => 'VARCHAR', 'constraint' => 200],
                'description'               => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'originating_department_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'responsible_department_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'owner_employee_id'         => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'created_by'                => ['type' => 'INT', 'constraint' => 10],
                'priority'                  => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'normal'],
                'status'                    => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'open'],
                'stage'                     => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true, 'default' => null],
                'progress_percent'          => ['type' => 'INT', 'constraint' => 3, 'default' => 0],
                'amount'                    => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'source_type'               => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true, 'default' => null],
                'source_id'                 => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'workflow_instance_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'due_at'                    => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'completed_at'              => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'created_at'                => ['type' => 'DATETIME'],
                'updated_at'                => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('activity_id', true);
            $this->forge->addUniqueKey(['organization_id', 'reference'], 'activities_org_reference_uq');
            $this->forge->addKey(['organization_id', 'status']);
            $this->forge->addKey(['organization_id', 'originating_department_id']);
            $this->forge->addKey(['organization_id', 'responsible_department_id']);
            $this->forge->addKey(['source_type', 'source_id']);
            $this->forge->createTable('activities', true);
        }

        if (! $this->tableExists('activity_events')) {
            $this->forge->addField([
                'event_id'           => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'activity_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'actor_id'           => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'event_type'         => ['type' => 'VARCHAR', 'constraint' => 40],
                'from_department_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'to_department_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'from_status'        => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true, 'default' => null],
                'to_status'          => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true, 'default' => null],
                'summary'            => ['type' => 'VARCHAR', 'constraint' => 255],
                'details'            => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'created_at'         => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('event_id', true);
            $this->forge->addKey(['organization_id', 'activity_id']);
            $this->forge->createTable('activity_events', true);
        }

        if (! $this->tableExists('activity_links')) {
            $this->forge->addField([
                'link_id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'activity_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'linked_type'     => ['type' => 'VARCHAR', 'constraint' => 60],
                'linked_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'link_role'       => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'related'],
                'created_at'      => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('link_id', true);
            $this->forge->addKey(['organization_id', 'activity_id']);
            $this->forge->addKey(['linked_type', 'linked_id']);
            $this->forge->createTable('activity_links', true);
        }

        $this->addColumnIfMissing('universal_requests', 'activity_id', [
            'type'       => 'INT',
            'constraint' => 10,
            'unsigned'   => true,
            'null'       => true,
            'default'    => null,
        ]);

        $this->addColumnIfMissing('purchase_requisitions', 'workflow_instance_id', [
            'type'       => 'INT',
            'constraint' => 10,
            'unsigned'   => true,
            'null'       => true,
            'default'    => null,
        ]);
        $this->addColumnIfMissing('purchase_requisitions', 'activity_id', [
            'type'       => 'INT',
            'constraint' => 10,
            'unsigned'   => true,
            'null'       => true,
            'default'    => null,
        ]);
        $this->addColumnIfMissing('purchase_requisitions', 'po_reference', [
            'type'       => 'VARCHAR',
            'constraint' => 60,
            'null'       => true,
            'default'    => null,
        ]);
        $this->addColumnIfMissing('purchase_requisitions', 'receiving_reference', [
            'type'       => 'VARCHAR',
            'constraint' => 60,
            'null'       => true,
            'default'    => null,
        ]);
        $this->addColumnIfMissing('purchase_requisitions', 'updated_at', [
            'type'    => 'DATETIME',
            'null'    => true,
            'default' => null,
        ]);
    }

    public function down(): void
    {
        foreach (['activity_links', 'activity_events', 'activities', 'activity_categories'] as $table) {
            $this->forge->dropTable($table, true);
        }
    }
}
