<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddVisitorManagementEngine extends Migration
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
        if (! $this->tableExists('visitors')) {
            $this->forge->addField([
                'visitor_id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'full_name'          => ['type' => 'VARCHAR', 'constraint' => 150],
                'phone'              => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true, 'default' => null],
                'email'              => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'default' => null],
                'company_name'       => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'default' => null],
                'id_type'            => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true, 'default' => null],
                'id_number'          => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true, 'default' => null],
                'id_issuing_country' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true, 'default' => null],
                'id_expiry_date'     => ['type' => 'DATE', 'null' => true, 'default' => null],
                'is_blacklisted'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'blacklist_reason'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'notes'              => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'visit_count'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 0],
                'last_visit_at'      => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'created_at'         => ['type' => 'DATETIME'],
                'updated_at'         => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('visitor_id', true);
            $this->forge->addKey(['organization_id', 'full_name']);
            $this->forge->addKey(['organization_id', 'phone']);
            $this->forge->addKey(['organization_id', 'id_number']);
            $this->forge->createTable('visitors', true);
        }

        if (! $this->tableExists('visitor_appointments')) {
            $this->forge->addField([
                'appointment_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'reference'          => ['type' => 'VARCHAR', 'constraint' => 40],
                'pass_code'          => ['type' => 'VARCHAR', 'constraint' => 16],
                'visitor_id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'visitor_name'       => ['type' => 'VARCHAR', 'constraint' => 150],
                'visitor_phone'      => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true, 'default' => null],
                'visitor_email'      => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'default' => null],
                'company_name'       => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'default' => null],
                'host_employee_id'   => ['type' => 'INT', 'constraint' => 10],
                'department_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'branch_id'          => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'meeting_id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'visit_category'     => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'meeting'],
                'purpose'            => ['type' => 'VARCHAR', 'constraint' => 255],
                'scheduled_start'    => ['type' => 'DATETIME'],
                'scheduled_end'      => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'status'             => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'scheduled'],
                'verified_by'        => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'verified_at'        => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'verification_notes' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'created_by'         => ['type' => 'INT', 'constraint' => 10],
                'created_at'         => ['type' => 'DATETIME'],
                'updated_at'         => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('appointment_id', true);
            $this->forge->addUniqueKey(['organization_id', 'reference'], 'visitor_appointments_org_ref_uq');
            $this->forge->addUniqueKey(['organization_id', 'pass_code'], 'visitor_appointments_org_code_uq');
            $this->forge->addKey(['organization_id', 'scheduled_start', 'status']);
            $this->forge->createTable('visitor_appointments', true);
        }

        if ($this->tableExists('visitor_visits')) {
            $columns = [
                'visit_reference'      => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true, 'default' => null],
                'visitor_id'           => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'appointment_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'branch_id'            => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'department_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'visitor_email'        => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'default' => null],
                'visit_category'       => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'walk_in'],
                'id_type'              => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true, 'default' => null],
                'id_number'            => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true, 'default' => null],
                'id_verified'          => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'escort_required'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'vehicle_plate'        => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true, 'default' => null],
                'belongings_note'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'badge_status'         => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
                'status'               => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'checked_in'],
                'host_notified_at'     => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'host_acknowledged_at' => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'host_response_note'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'checked_in_by'        => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'checked_out_by'       => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'checkout_notes'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'duration_minutes'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'updated_at'           => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ];

            foreach ($columns as $column => $definition) {
                $this->addColumnIfMissing('visitor_visits', $column, $definition);
            }
        }

        if (! $this->tableExists('visitor_events')) {
            $this->forge->addField([
                'event_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'visit_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'appointment_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'actor_id'        => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'event_type'      => ['type' => 'VARCHAR', 'constraint' => 40],
                'summary'         => ['type' => 'VARCHAR', 'constraint' => 255],
                'details'         => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'created_at'      => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('event_id', true);
            $this->forge->addKey(['organization_id', 'visit_id']);
            $this->forge->addKey(['organization_id', 'appointment_id']);
            $this->forge->createTable('visitor_events', true);
        }
    }

    public function down(): void
    {
        foreach (['visitor_events', 'visitor_appointments', 'visitors'] as $table) {
            $this->forge->dropTable($table, true);
        }

        $addedColumns = [
            'visit_reference', 'visitor_id', 'appointment_id', 'branch_id', 'department_id',
            'visitor_email', 'visit_category', 'id_type', 'id_number', 'id_verified',
            'escort_required', 'vehicle_plate', 'belongings_note', 'badge_status', 'status',
            'host_notified_at', 'host_acknowledged_at', 'host_response_note', 'checked_in_by',
            'checked_out_by', 'checkout_notes', 'duration_minutes', 'updated_at',
        ];

        foreach ($addedColumns as $column) {
            if ($this->tableExists('visitor_visits') && $this->columnExists('visitor_visits', $column)) {
                $this->forge->dropColumn('visitor_visits', $column);
            }
        }
    }
}
