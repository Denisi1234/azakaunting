<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddUniversalCore extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'name'            => ['type' => 'VARCHAR', 'constraint' => 150],
            'registration_no' => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true, 'default' => null],
            'tax_id'          => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true, 'default' => null],
            'status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_at'      => ['type' => 'DATETIME', 'null' => true, 'default' => null],
        ]);
        $this->forge->addKey('organization_id', true);
        $this->forge->createTable('organizations', true);

        $this->forge->addField([
            'legal_entity_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'organization_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'parent_entity_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
            'name'             => ['type' => 'VARCHAR', 'constraint' => 150],
            'entity_type'      => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'company'],
            'created_at'       => ['type' => 'DATETIME', 'null' => true, 'default' => null],
        ]);
        $this->forge->addKey('legal_entity_id', true);
        $this->forge->addKey('organization_id');
        $this->forge->createTable('legal_entities', true);

        $this->forge->addField([
            'department_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'organization_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'legal_entity_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'parent_department_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
            'name'                 => ['type' => 'VARCHAR', 'constraint' => 120],
            'head_employee_id'     => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
            'created_at'           => ['type' => 'DATETIME', 'null' => true, 'default' => null],
        ]);
        $this->forge->addKey('department_id', true);
        $this->forge->addKey(['organization_id', 'legal_entity_id']);
        $this->forge->createTable('departments', true);

        $this->forge->addField([
            'position_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'department_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'title'          => ['type' => 'VARCHAR', 'constraint' => 120],
            'approval_limit' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
        ]);
        $this->forge->addKey('position_id', true);
        $this->forge->addKey('department_id');
        $this->forge->createTable('positions', true);

        $this->forge->addField([
            'assignment_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'employee_id'     => ['type' => 'INT', 'constraint' => 10],
            'position_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'is_primary'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'is_acting'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'valid_from'      => ['type' => 'DATE', 'null' => true, 'default' => null],
            'valid_to'        => ['type' => 'DATE', 'null' => true, 'default' => null],
        ]);
        $this->forge->addKey('assignment_id', true);
        $this->forge->addKey(['organization_id', 'employee_id']);
        $this->forge->createTable('employee_assignments', true);

        $this->forge->addField([
            'delegation_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'delegator_id'    => ['type' => 'INT', 'constraint' => 10],
            'delegate_id'     => ['type' => 'INT', 'constraint' => 10],
            'scope'           => ['type' => 'VARCHAR', 'constraint' => 80],
            'valid_from'      => ['type' => 'DATETIME'],
            'valid_to'        => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('delegation_id', true);
        $this->forge->addKey(['organization_id', 'delegate_id']);
        $this->forge->createTable('delegated_authorities', true);

        $this->forge->addField([
            'request_id'           => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'organization_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'requester_id'         => ['type' => 'INT', 'constraint' => 10],
            'target_department_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
            'request_type'         => ['type' => 'VARCHAR', 'constraint' => 60],
            'title'                => ['type' => 'VARCHAR', 'constraint' => 200],
            'description'          => ['type' => 'TEXT', 'null' => true, 'default' => null],
            'amount'               => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'priority'             => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'normal'],
            'status'               => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'pending_approval'],
            'created_at'           => ['type' => 'DATETIME'],
            'updated_at'           => ['type' => 'DATETIME', 'null' => true, 'default' => null],
        ]);
        $this->forge->addKey('request_id', true);
        $this->forge->addKey(['organization_id', 'status']);
        $this->forge->createTable('universal_requests', true);

        $this->forge->addField([
            'workflow_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'request_type'    => ['type' => 'VARCHAR', 'constraint' => 60],
            'department_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
            'amount_min'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'amount_max'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'null' => true, 'default' => null],
            'is_active'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
        ]);
        $this->forge->addKey('workflow_id', true);
        $this->forge->addKey(['organization_id', 'request_type']);
        $this->forge->createTable('approval_workflows', true);

        $this->forge->addField([
            'step_id'          => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'workflow_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'step_order'       => ['type' => 'INT', 'constraint' => 5],
            'approver_role'    => ['type' => 'VARCHAR', 'constraint' => 80],
            'approver_user_id' => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
        ]);
        $this->forge->addKey('step_id', true);
        $this->forge->addKey('workflow_id');
        $this->forge->createTable('approval_steps', true);

        $this->forge->addField([
            'approval_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'entity_type' => ['type' => 'VARCHAR', 'constraint' => 60],
            'entity_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'step_order'  => ['type' => 'INT', 'constraint' => 5, 'default' => 1],
            'approver_id' => ['type' => 'INT', 'constraint' => 10],
            'decision'    => ['type' => 'VARCHAR', 'constraint' => 20],
            'comment'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
            'decided_at'  => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('approval_id', true);
        $this->forge->addKey(['entity_type', 'entity_id']);
        $this->forge->createTable('approval_records', true);

        $this->forge->addField([
            'task_id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'source_type'     => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true, 'default' => null],
            'source_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
            'title'           => ['type' => 'VARCHAR', 'constraint' => 200],
            'assigned_to'     => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
            'department_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
            'due_date'        => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            'status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'open'],
            'created_at'      => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('task_id', true);
        $this->forge->addKey(['organization_id', 'assigned_to', 'status']);
        $this->forge->createTable('tasks', true);

        $this->forge->addField([
            'document_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'entity_type'     => ['type' => 'VARCHAR', 'constraint' => 60],
            'entity_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'file_path'       => ['type' => 'VARCHAR', 'constraint' => 255],
            'category'        => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'general'],
            'version'         => ['type' => 'INT', 'constraint' => 5, 'default' => 1],
            'uploaded_by'     => ['type' => 'INT', 'constraint' => 10],
            'created_at'      => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('document_id', true);
        $this->forge->addKey(['organization_id', 'entity_type', 'entity_id']);
        $this->forge->createTable('documents', true);

        $this->forge->addField([
            'audit_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'actor_id'        => ['type' => 'INT', 'constraint' => 10],
            'action'          => ['type' => 'VARCHAR', 'constraint' => 60],
            'entity_type'     => ['type' => 'VARCHAR', 'constraint' => 60],
            'entity_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'before_json'     => ['type' => 'TEXT', 'null' => true, 'default' => null],
            'after_json'      => ['type' => 'TEXT', 'null' => true, 'default' => null],
            'created_at'      => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('audit_id', true);
        $this->forge->addKey(['organization_id', 'entity_type', 'entity_id']);
        $this->forge->createTable('audit_logs', true);

        $this->forge->addField([
            'event_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'event_name'      => ['type' => 'VARCHAR', 'constraint' => 100],
            'payload_json'    => ['type' => 'TEXT'],
            'status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending'],
            'created_at'      => ['type' => 'DATETIME'],
            'dispatched_at'   => ['type' => 'DATETIME', 'null' => true, 'default' => null],
        ]);
        $this->forge->addKey('event_id', true);
        $this->forge->addKey(['organization_id', 'event_name', 'status']);
        $this->forge->createTable('domain_events', true);

        $now = date('Y-m-d H:i:s');
        $this->db->table('organizations')->insert([
            'organization_id' => 1,
            'name'            => 'Default Organization',
            'status'          => 'active',
            'created_at'      => $now,
        ]);
        $this->db->table('legal_entities')->insert([
            'legal_entity_id' => 1,
            'organization_id' => 1,
            'name'            => 'Head Office',
            'entity_type'     => 'head_office',
            'created_at'      => $now,
        ]);
    }

    public function down(): void
    {
        foreach ([
            'domain_events',
            'audit_logs',
            'documents',
            'tasks',
            'approval_records',
            'approval_steps',
            'approval_workflows',
            'universal_requests',
            'delegated_authorities',
            'employee_assignments',
            'positions',
            'departments',
            'legal_entities',
            'organizations',
        ] as $table) {
            $this->forge->dropTable($table, true);
        }
    }
}
