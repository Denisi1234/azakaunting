<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class SyncRegisterShiftsOrganizationId extends Migration
{
    public function up(): void
    {
        if (! $this->db->tableExists('register_shifts')
            || ! $this->db->fieldExists('organization_id', 'register_shifts')
            || ! $this->db->fieldExists('organization_id', 'employees')
        ) {
            return;
        }

        $shiftsTable    = $this->db->prefixTable('register_shifts');
        $employeesTable = $this->db->prefixTable('employees');

        $this->db->query(
            "UPDATE {$shiftsTable} rs
             INNER JOIN {$employeesTable} e ON e.person_id = rs.employee_id
             SET rs.organization_id = e.organization_id
             WHERE rs.organization_id != e.organization_id",
        );
    }

    public function down(): void
    {
        // Non-destructive data sync migration.
    }
}
