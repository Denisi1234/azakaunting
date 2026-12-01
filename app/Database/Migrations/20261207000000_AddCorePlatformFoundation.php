<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCorePlatformFoundation extends Migration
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

    private function indexExists(string $table, string $indexName): bool
    {
        $realTable = $this->db->prefixTable($table);
        $row       = $this->db->query(
            'SELECT COUNT(*) AS cnt FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ?',
            [$this->db->database, $realTable, $indexName],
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
        if ($this->tableExists('organizations')) {
            $orgColumns = [
                'tenant_code'             => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true, 'default' => null],
                'legal_name'              => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true, 'default' => null],
                'industry'                => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'general'],
                'logo_path'               => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'address'                 => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'phone'                   => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true, 'default' => null],
                'email'                   => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'default' => null],
                'base_currency_code'      => ['type' => 'CHAR', 'constraint' => 3, 'default' => 'USD'],
                'currency_symbol'         => ['type' => 'VARCHAR', 'constraint' => 16, 'default' => '$'],
                'fiscal_year_start_month' => ['type' => 'TINYINT', 'constraint' => 2, 'default' => 1],
                'timezone'                => ['type' => 'VARCHAR', 'constraint' => 64, 'default' => 'UTC'],
                'date_format'             => ['type' => 'VARCHAR', 'constraint' => 32, 'default' => 'm/d/Y'],
                'time_format'             => ['type' => 'VARCHAR', 'constraint' => 32, 'default' => 'H:i:s'],
                'updated_at'              => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ];

            foreach ($orgColumns as $column => $definition) {
                $this->addColumnIfMissing('organizations', $column, $definition);
            }

            if (! $this->indexExists('organizations', 'organizations_tenant_code_uq')) {
                $orgsTable = $this->db->escapeIdentifiers($this->db->prefixTable('organizations'));
                $this->db->query("ALTER TABLE {$orgsTable} ADD UNIQUE KEY `organizations_tenant_code_uq` (`tenant_code`)");
            }

            $this->db->table('organizations')
                ->where('organization_id', 1)
                ->where('tenant_code IS NULL', null, false)
                ->update(['tenant_code' => 'default']);
        }

        if ($this->tableExists('legal_entities')) {
            $entityColumns = [
                'legal_name'         => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true, 'default' => null],
                'tax_id'             => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true, 'default' => null],
                'registration_no'    => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true, 'default' => null],
                'base_currency_code' => ['type' => 'CHAR', 'constraint' => 3, 'default' => 'USD'],
                'address'            => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'status'             => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            ];

            foreach ($entityColumns as $column => $definition) {
                $this->addColumnIfMissing('legal_entities', $column, $definition);
            }
        }

        if (! $this->tableExists('branches')) {
            $this->forge->addField([
                'branch_id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'legal_entity_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'code'              => ['type' => 'VARCHAR', 'constraint' => 40],
                'name'              => ['type' => 'VARCHAR', 'constraint' => 150],
                'address'           => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'phone'             => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true, 'default' => null],
                'timezone'          => ['type' => 'VARCHAR', 'constraint' => 64, 'default' => 'UTC'],
                'stock_location_id' => ['type' => 'INT', 'constraint' => 11, 'null' => true, 'default' => null],
                'is_default'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'status'            => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
                'created_at'        => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('branch_id', true);
            $this->forge->addUniqueKey(['organization_id', 'code'], 'branches_org_code_uq');
            $this->forge->addKey(['organization_id', 'legal_entity_id']);
            $this->forge->createTable('branches', true);
        }

        if (! $this->tableExists('organization_settings')) {
            $this->forge->addField([
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'setting_key'     => ['type' => 'VARCHAR', 'constraint' => 100],
                'setting_value'   => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'updated_at'      => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey(['organization_id', 'setting_key'], true);
            $this->forge->createTable('organization_settings', true);
        }

        $tenantTables = [
            'people',
            'employees',
            'customers',
            'suppliers',
            'items',
            'stock_locations',
            'sales',
            'receivings',
            'expenses',
            'projects',
            'purchase_orders',
            'register_shifts',
            'payment_reconciliations',
            'cash_up',
        ];

        foreach ($tenantTables as $table) {
            if (! $this->tableExists($table)) {
                continue;
            }

            $this->addColumnIfMissing($table, 'organization_id', [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'default'    => 1,
            ]);

            $indexName = $table . '_org_idx';
            if (! $this->indexExists($table, $indexName)) {
                $escapedTable = $this->db->escapeIdentifiers($this->db->prefixTable($table));
                $this->db->query("ALTER TABLE {$escapedTable} ADD INDEX `{$indexName}` (`organization_id`)");
            }
        }

        if ($this->tableExists('employees')) {
            $employeesTable = $this->db->escapeIdentifiers($this->db->prefixTable('employees'));
            if ($this->indexExists('employees', 'username')) {
                $this->db->query("ALTER TABLE {$employeesTable} DROP INDEX `username`");
            }
            if (! $this->indexExists('employees', 'employees_org_username_uq')) {
                $this->db->query("ALTER TABLE {$employeesTable} ADD UNIQUE KEY `employees_org_username_uq` (`organization_id`, `username`)");
            }
        }

        if ($this->tableExists('branches') && $this->tableExists('stock_locations') && $this->db->table('branches')->countAllResults() === 0) {
            $defaultLocation = $this->db->table('stock_locations')->where('deleted', 0)->orderBy('location_id', 'ASC')->get()->getRowArray();
            $this->db->table('branches')->insert([
                'organization_id'   => 1,
                'legal_entity_id'   => 1,
                'code'              => 'HQ',
                'name'              => $defaultLocation['location_name'] ?? 'Head Office',
                'timezone'          => 'UTC',
                'stock_location_id' => $defaultLocation['location_id'] ?? null,
                'is_default'        => 1,
                'status'            => 'active',
                'created_at'        => date('Y-m-d H:i:s'),
            ]);
        }

        if ($this->tableExists('platform_settings')) {
            $now      = date('Y-m-d H:i:s');
            $defaults = [
                'platform_name'           => 'Aza Group Business OS',
                'default_currency'        => 'USD',
                'default_timezone'        => 'UTC',
                'support_email'           => 'support@azagroup.local',
                'allow_self_registration' => '1',
                'default_trial_plan'      => 'trial',
            ];

            foreach ($defaults as $key => $value) {
                if ($this->db->table('platform_settings')->where('setting_key', $key)->countAllResults() === 0) {
                    $this->db->table('platform_settings')->insert([
                        'setting_key'   => $key,
                        'setting_value' => $value,
                        'updated_at'    => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        if ($this->tableExists('employees')) {
            $employeesTable = $this->db->escapeIdentifiers($this->db->prefixTable('employees'));
            if ($this->indexExists('employees', 'employees_org_username_uq')) {
                $this->db->query("ALTER TABLE {$employeesTable} DROP INDEX `employees_org_username_uq`");
            }
        }

        $this->forge->dropTable('organization_settings', true);
        $this->forge->dropTable('branches', true);
    }
}
