<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddProjectsAndCompliance extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'project_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'name'            => ['type' => 'VARCHAR', 'constraint' => 200],
            'manager_id'      => ['type' => 'INT', 'constraint' => 10],
            'budget'          => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'start_date'      => ['type' => 'DATE', 'null' => true, 'default' => null],
            'due_date'        => ['type' => 'DATE', 'null' => true, 'default' => null],
            'status'          => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'active'],
            'created_at'      => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('project_id', true);
        $this->forge->addKey(['organization_id', 'status']);
        $this->forge->createTable('projects', true);

        $this->forge->addField([
            'risk_id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'title'           => ['type' => 'VARCHAR', 'constraint' => 200],
            'category'        => ['type' => 'VARCHAR', 'constraint' => 60],
            'severity'        => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'medium'],
            'owner_id'        => ['type' => 'INT', 'constraint' => 10],
            'mitigation_plan' => ['type' => 'TEXT', 'null' => true, 'default' => null],
            'status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'open'],
            'created_at'      => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('risk_id', true);
        $this->forge->addKey(['organization_id', 'severity', 'status']);
        $this->forge->createTable('risk_register', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('risk_register', true);
    }
}
