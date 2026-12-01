<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateBankRulesTable extends Migration
{
    public function up(): void
    {
        if ($this->db->tableExists('bank_rules')) {
            return;
        }

        $this->forge->addField([
            'rule_id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'company_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'default'    => 1,
            ],
            'rule_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
            ],
            'match_field' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'default'    => 'description',
            ],
            'match_operator' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'contains',
            ],
            'match_value' => [
                'type'       => 'VARCHAR',
                'constraint' => 190,
            ],
            'target_account_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'tx_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'spend',
            ],
            'priority' => [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 10,
            ],
            'is_active' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('rule_id', true);
        $this->forge->addKey(['company_id', 'is_active', 'priority']);
        $this->forge->createTable('bank_rules', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('bank_rules', true);
    }
}
