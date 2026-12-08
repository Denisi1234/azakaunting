<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class IsolateAllTenantDataAndSettings extends Migration
{
    private const TENANT_TABLES = [
        'document_sequences',
        'dinner_tables',
        'customers_packages',
        'tax_rates',
        'tax_codes',
        'tax_categories',
        'tax_jurisdictions',
        'item_kits',
        'giftcards',
        'expense_categories',
        'attribute_definitions',
        'discounts',
        'timeclocks',
        'payroll_runs',
        'payroll_items',
        'salary_structures',
        'sales_price_approvals',
        'bank_rules',
        'recurring_schedules',
        'stock_pickings',
        'audit_logs',
    ];

    public function up(): void
    {
        $this->seedDefaultOrganizationSettings();

        foreach (self::TENANT_TABLES as $table) {
            if (! $this->db->tableExists($table)) {
                continue;
            }

            if (! $this->db->fieldExists('organization_id', $table)) {
                $this->forge->addColumn($table, [
                    'organization_id' => [
                        'type'       => 'INT',
                        'constraint' => 10,
                        'unsigned'   => true,
                        'default'    => 1,
                    ],
                ]);
            }

            $indexName = $table . '_org_idx';
            if (! $this->indexExists($table, $indexName)) {
                $escapedTable = $this->db->escapeIdentifiers($this->db->prefixTable($table));
                $this->db->query("ALTER TABLE {$escapedTable} ADD INDEX `{$indexName}` (`organization_id`)");
            }
        }

        if ($this->db->tableExists('document_sequences') && $this->db->fieldExists('organization_id', 'document_sequences')) {
            $seqTable = $this->db->escapeIdentifiers($this->db->prefixTable('document_sequences'));
            if ($this->indexExists('document_sequences', 'document_sequences_unique')) {
                $this->db->query("ALTER TABLE {$seqTable} DROP INDEX `document_sequences_unique`");
            }
            if (! $this->indexExists('document_sequences', 'document_sequences_org_unique')) {
                $this->db->query("ALTER TABLE {$seqTable} ADD UNIQUE KEY `document_sequences_org_unique` (`organization_id`, `sequence_type`, `entity_id`, `period_key`)");
            }
        }
    }

    public function down(): void
    {
        if ($this->db->tableExists('document_sequences')) {
            $seqTable = $this->db->escapeIdentifiers($this->db->prefixTable('document_sequences'));
            if ($this->indexExists('document_sequences', 'document_sequences_org_unique')) {
                $this->db->query("ALTER TABLE {$seqTable} DROP INDEX `document_sequences_org_unique`");
            }
            if (! $this->indexExists('document_sequences', 'document_sequences_unique')) {
                $this->db->query("ALTER TABLE {$seqTable} ADD UNIQUE KEY `document_sequences_unique` (`sequence_type`, `entity_id`, `period_key`)");
            }
        }

        foreach (self::TENANT_TABLES as $table) {
            if (! $this->db->tableExists($table)) {
                continue;
            }

            $indexName = $table . '_org_idx';
            if ($this->indexExists($table, $indexName)) {
                $escapedTable = $this->db->escapeIdentifiers($this->db->prefixTable($table));
                $this->db->query("ALTER TABLE {$escapedTable} DROP INDEX `{$indexName}`");
            }

            if ($this->db->fieldExists('organization_id', $table)) {
                $this->forge->dropColumn($table, 'organization_id');
            }
        }
    }

    private function seedDefaultOrganizationSettings(): void
    {
        if (! $this->db->tableExists('app_config') || ! $this->db->tableExists('organization_settings')) {
            return;
        }

        $existing = [];

        foreach ($this->db->table('organization_settings')->select('setting_key')->where('organization_id', 1)->get()->getResultArray() as $row) {
            $existing[(string) $row['setting_key']] = true;
        }

        $now  = date('Y-m-d H:i:s');
        $rows = [];

        foreach ($this->db->table('app_config')->get()->getResultArray() as $row) {
            $key = (string) ($row['key'] ?? '');
            if ($key === '' || isset($existing[$key])) {
                continue;
            }
            $rows[] = [
                'organization_id' => 1,
                'setting_key'     => $key,
                'setting_value'   => (string) ($row['value'] ?? ''),
                'updated_at'      => $now,
            ];
        }

        if ($rows !== []) {
            $this->db->table('organization_settings')->insertBatch($rows);
        }
    }

    private function indexExists(string $table, string $indexName): bool
    {
        $prefixed = $this->db->prefixTable($table);
        $rows     = $this->db->query("SHOW INDEX FROM `{$prefixed}` WHERE Key_name = ?", [$indexName])->getResultArray();

        return $rows !== [];
    }
}
