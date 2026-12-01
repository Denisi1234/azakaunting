<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddFrontOfficeAndOperations extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'visit_id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'organization_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'visitor_name'     => ['type' => 'VARCHAR', 'constraint' => 150],
            'visitor_phone'    => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true, 'default' => null],
            'company_name'     => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'default' => null],
            'host_employee_id' => ['type' => 'INT', 'constraint' => 10],
            'purpose'          => ['type' => 'VARCHAR', 'constraint' => 255],
            'badge_no'         => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true, 'default' => null],
            'checked_in_at'    => ['type' => 'DATETIME'],
            'checked_out_at'   => ['type' => 'DATETIME', 'null' => true, 'default' => null],
        ]);
        $this->forge->addKey('visit_id', true);
        $this->forge->addKey(['organization_id', 'checked_in_at']);
        $this->forge->createTable('visitor_visits', true);

        $this->forge->addField([
            'correspondence_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'organization_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'direction'         => ['type' => 'VARCHAR', 'constraint' => 20],
            'reference_no'      => ['type' => 'VARCHAR', 'constraint' => 64],
            'subject'           => ['type' => 'VARCHAR', 'constraint' => 200],
            'sender'            => ['type' => 'VARCHAR', 'constraint' => 150],
            'recipient'         => ['type' => 'VARCHAR', 'constraint' => 150],
            'assigned_to'       => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
            'due_date'          => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            'status'            => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'open'],
            'acknowledged_at'   => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            'created_at'        => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('correspondence_id', true);
        $this->forge->addKey(['organization_id', 'direction', 'status']);
        $this->forge->createTable('correspondence', true);

        $this->forge->addField([
            'meeting_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'title'           => ['type' => 'VARCHAR', 'constraint' => 200],
            'scheduled_at'    => ['type' => 'DATETIME'],
            'location'        => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'default' => null],
            'organizer_id'    => ['type' => 'INT', 'constraint' => 10],
            'minutes'         => ['type' => 'TEXT', 'null' => true, 'default' => null],
            'status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'scheduled'],
            'created_at'      => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('meeting_id', true);
        $this->forge->addKey(['organization_id', 'scheduled_at']);
        $this->forge->createTable('meetings', true);

        $this->forge->addField([
            'decision_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'meeting_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'decision_text'   => ['type' => 'TEXT'],
            'owner_id'        => ['type' => 'INT', 'constraint' => 10],
            'department_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
            'due_date'        => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            'task_id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
            'status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'open'],
            'created_at'      => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('decision_id', true);
        $this->forge->addKey(['organization_id', 'meeting_id']);
        $this->forge->createTable('meeting_decisions', true);

        $this->forge->addField([
            'ticket_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'ticket_type'     => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'request'],
            'subject'         => ['type' => 'VARCHAR', 'constraint' => 200],
            'description'     => ['type' => 'TEXT'],
            'reporter_id'     => ['type' => 'INT', 'constraint' => 10],
            'department_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
            'assigned_to'     => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
            'priority'        => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'normal'],
            'status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'open'],
            'created_at'      => ['type' => 'DATETIME'],
            'resolved_at'     => ['type' => 'DATETIME', 'null' => true, 'default' => null],
        ]);
        $this->forge->addKey('ticket_id', true);
        $this->forge->addKey(['organization_id', 'ticket_type', 'status']);
        $this->forge->createTable('service_tickets', true);
    }

    public function down(): void
    {
        foreach (['service_tickets', 'meeting_decisions', 'meetings', 'correspondence', 'visitor_visits'] as $table) {
            $this->forge->dropTable($table, true);
        }
    }
}
