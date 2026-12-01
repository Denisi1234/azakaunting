<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateRecurringSchedulesTable extends Migration
{
    public function up(): void
    {
        if ($this->db->tableExists('recurring_schedules')) {
            return;
        }

        $this->forge->addField([
            'schedule_id' => [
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
            'doc_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'invoice',
            ],
            'template_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'frequency' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'monthly',
            ],
            'next_run_date' => [
                'type' => 'DATE',
            ],
            'end_date' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'active',
            ],
            'last_run_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('schedule_id', true);
        $this->forge->addKey(['company_id', 'status', 'next_run_date']);
        $this->forge->createTable('recurring_schedules', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('recurring_schedules', true);
    }
}
