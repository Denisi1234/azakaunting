<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddAppointmentsAndRoomBookings extends Migration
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
        if (! $this->tableExists('meeting_rooms')) {
            $this->forge->addField([
                'room_id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'branch_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'code'            => ['type' => 'VARCHAR', 'constraint' => 30],
                'name'            => ['type' => 'VARCHAR', 'constraint' => 120],
                'capacity'        => ['type' => 'INT', 'constraint' => 5, 'unsigned' => true, 'default' => 8],
                'floor_location'  => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'default' => null],
                'amenities'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
                'created_at'      => ['type' => 'DATETIME'],
                'updated_at'      => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('room_id', true);
            $this->forge->addUniqueKey(['organization_id', 'code'], 'meeting_rooms_org_code_uq');
            $this->forge->createTable('meeting_rooms', true);
        }

        if (! $this->tableExists('room_bookings')) {
            $this->forge->addField([
                'booking_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'reference'       => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true, 'default' => null],
                'room_id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'meeting_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'appointment_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'booked_by'       => ['type' => 'INT', 'constraint' => 10],
                'title'           => ['type' => 'VARCHAR', 'constraint' => 200],
                'starts_at'       => ['type' => 'DATETIME'],
                'ends_at'         => ['type' => 'DATETIME'],
                'status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'confirmed'],
                'notes'           => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'cancel_reason'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'cancelled_at'    => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'created_at'      => ['type' => 'DATETIME'],
                'updated_at'      => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('booking_id', true);
            $this->forge->addKey(['organization_id', 'room_id', 'starts_at', 'ends_at']);
            $this->forge->addKey(['organization_id', 'meeting_id']);
            $this->forge->addKey(['organization_id', 'appointment_id']);
            $this->forge->createTable('room_bookings', true);
        }

        if ($this->tableExists('meetings')) {
            $meetingCols = [
                'room_id'           => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'reminder_minutes'  => ['type' => 'INT', 'constraint' => 5, 'unsigned' => true, 'default' => 30],
                'reminder_sent_at'  => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'reschedule_count'  => ['type' => 'INT', 'constraint' => 5, 'unsigned' => true, 'default' => 0],
                'rescheduled_at'    => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'reschedule_reason' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
            ];

            foreach ($meetingCols as $column => $definition) {
                $this->addColumnIfMissing('meetings', $column, $definition);
            }
        }

        if ($this->tableExists('visitor_appointments')) {
            $aptCols = [
                'room_id'          => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'reminder_minutes' => ['type' => 'INT', 'constraint' => 5, 'unsigned' => true, 'default' => 30],
                'reminder_sent_at' => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'reschedule_count' => ['type' => 'INT', 'constraint' => 5, 'unsigned' => true, 'default' => 0],
                'cancel_reason'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
            ];

            foreach ($aptCols as $column => $definition) {
                $this->addColumnIfMissing('visitor_appointments', $column, $definition);
            }
        }
    }

    public function down(): void
    {
        foreach (['room_bookings', 'meeting_rooms'] as $table) {
            $this->forge->dropTable($table, true);
        }

        foreach (['room_id', 'reminder_minutes', 'reminder_sent_at', 'reschedule_count', 'rescheduled_at', 'reschedule_reason'] as $column) {
            if ($this->tableExists('meetings') && $this->columnExists('meetings', $column)) {
                $this->forge->dropColumn('meetings', $column);
            }
        }

        foreach (['room_id', 'reminder_minutes', 'reminder_sent_at', 'reschedule_count', 'cancel_reason'] as $column) {
            if ($this->tableExists('visitor_appointments') && $this->columnExists('visitor_appointments', $column)) {
                $this->forge->dropColumn('visitor_appointments', $column);
            }
        }
    }
}
