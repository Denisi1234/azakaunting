<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCrmEngine extends Migration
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
        if ($this->tableExists('customers')) {
            $customerCols = [
                'customer_type'      => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'individual'],
                'industry'           => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'default' => null],
                'segment'            => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'standard'],
                'crm_status'         => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'active'],
                'lead_source'        => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true, 'default' => null],
                'website'            => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true, 'default' => null],
                'account_manager_id' => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'crm_notes'          => ['type' => 'TEXT', 'null' => true, 'default' => null],
            ];

            foreach ($customerCols as $column => $definition) {
                $this->addColumnIfMissing('customers', $column, $definition);
            }
        }

        if (! $this->tableExists('customer_contacts')) {
            $this->forge->addField([
                'contact_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'customer_id'     => ['type' => 'INT', 'constraint' => 10],
                'full_name'       => ['type' => 'VARCHAR', 'constraint' => 150],
                'job_title'       => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'default' => null],
                'department'      => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'default' => null],
                'email'           => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'default' => null],
                'phone'           => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true, 'default' => null],
                'mobile'          => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true, 'default' => null],
                'is_primary'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'is_billing'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
                'notes'           => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'created_at'      => ['type' => 'DATETIME'],
                'updated_at'      => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('contact_id', true);
            $this->forge->addKey(['organization_id', 'customer_id']);
            $this->forge->createTable('customer_contacts', true);
        }

        if (! $this->tableExists('crm_leads')) {
            $this->forge->addField([
                'lead_id'               => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'reference'             => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true, 'default' => null],
                'lead_name'             => ['type' => 'VARCHAR', 'constraint' => 150],
                'company_name'          => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'default' => null],
                'job_title'             => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'default' => null],
                'email'                 => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'default' => null],
                'phone'                 => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true, 'default' => null],
                'source'                => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'website'],
                'stage'                 => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'new'],
                'estimated_value'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'probability'           => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'default' => 10],
                'expected_close_date'   => ['type' => 'DATE', 'null' => true, 'default' => null],
                'assigned_to'           => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'next_follow_up_at'     => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'converted_customer_id' => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'converted_at'          => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'lost_reason'           => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'notes'                 => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'created_by'            => ['type' => 'INT', 'constraint' => 10],
                'created_at'            => ['type' => 'DATETIME'],
                'updated_at'            => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('lead_id', true);
            $this->forge->addKey(['organization_id', 'stage']);
            $this->forge->addKey(['organization_id', 'assigned_to']);
            $this->forge->createTable('crm_leads', true);
        }

        if (! $this->tableExists('crm_interactions')) {
            $this->forge->addField([
                'interaction_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'customer_id'       => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'lead_id'           => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'contact_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'channel'           => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'call'],
                'direction'         => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'outbound'],
                'subject'           => ['type' => 'VARCHAR', 'constraint' => 200],
                'summary'           => ['type' => 'TEXT'],
                'outcome'           => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'neutral'],
                'occurred_at'       => ['type' => 'DATETIME'],
                'next_follow_up_at' => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'follow_up_status'  => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'none'],
                'follow_up_note'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'reminder_sent_at'  => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'assigned_to'       => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'created_by'        => ['type' => 'INT', 'constraint' => 10],
                'created_at'        => ['type' => 'DATETIME'],
                'updated_at'        => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('interaction_id', true);
            $this->forge->addKey(['organization_id', 'customer_id', 'occurred_at']);
            $this->forge->addKey(['organization_id', 'lead_id', 'occurred_at']);
            $this->forge->addKey(['organization_id', 'follow_up_status', 'next_follow_up_at']);
            $this->forge->createTable('crm_interactions', true);
        }
    }

    public function down(): void
    {
        foreach (['crm_interactions', 'crm_leads', 'customer_contacts'] as $table) {
            $this->forge->dropTable($table, true);
        }

        foreach (['customer_type', 'industry', 'segment', 'crm_status', 'lead_source', 'website', 'account_manager_id', 'crm_notes'] as $column) {
            if ($this->tableExists('customers') && $this->columnExists('customers', $column)) {
                $this->forge->dropColumn('customers', $column);
            }
        }
    }
}
