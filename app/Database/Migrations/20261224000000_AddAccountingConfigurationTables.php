<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddAccountingConfigurationTables extends Migration
{
    public function up(): void
    {
        if (! $this->db->tableExists('accounting_account_groups')) {
            $this->forge->addField([
                'group_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
                'account_type'    => ['type' => 'VARCHAR', 'constraint' => 30],
                'class_name'      => ['type' => 'VARCHAR', 'constraint' => 100],
                'group_name'      => ['type' => 'VARCHAR', 'constraint' => 120],
                'code_prefix'     => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
                'description'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'is_active'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at'      => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('group_id', true);
            $this->forge->addKey(['organization_id', 'account_type']);
            $this->forge->createTable('accounting_account_groups', true);
        }

        if (! $this->db->tableExists('accounting_resource_settings')) {
            $this->forge->addField([
                'setting_id'          => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
                'resource_key'        => ['type' => 'VARCHAR', 'constraint' => 60],
                'resource_label'      => ['type' => 'VARCHAR', 'constraint' => 120],
                'default_account_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
                'optional_account_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
                'updated_at'          => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('setting_id', true);
            $this->forge->addUniqueKey(['organization_id', 'resource_key']);
            $this->forge->createTable('accounting_resource_settings', true);
        }

        if (! $this->db->tableExists('accounting_renewal_alerts')) {
            $this->forge->addField([
                'alert_id'          => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
                'account_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'renewal_title'     => ['type' => 'VARCHAR', 'constraint' => 150],
                'expiry_date'       => ['type' => 'DATE'],
                'alert_days_before' => ['type' => 'INT', 'constraint' => 5, 'default' => 30],
                'status'            => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
                'notes'             => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'created_at'        => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('alert_id', true);
            $this->forge->addKey(['organization_id', 'expiry_date']);
            $this->forge->createTable('accounting_renewal_alerts', true);
        }

        if (! $this->db->tableExists('accounting_journal_types')) {
            $this->forge->addField([
                'type_id'                   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'           => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
                'type_code'                 => ['type' => 'VARCHAR', 'constraint' => 30],
                'type_name'                 => ['type' => 'VARCHAR', 'constraint' => 120],
                'default_debit_account_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
                'default_credit_account_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
                'description'               => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'is_active'                 => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at'                => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('type_id', true);
            $this->forge->addUniqueKey(['organization_id', 'type_code']);
            $this->forge->createTable('accounting_journal_types', true);
        }
    }

    public function down(): void
    {
        $this->forge->dropTable('accounting_journal_types', true);
        $this->forge->dropTable('accounting_renewal_alerts', true);
        $this->forge->dropTable('accounting_resource_settings', true);
        $this->forge->dropTable('accounting_account_groups', true);
    }
}
