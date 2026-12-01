<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class DeleteDraftPayrollRuns extends Migration
{
    public function up(): void
    {
        $this->db->table('payroll_runs')
            ->whereIn('payroll_run_id', [1, 2, 3, 4])
            ->where('status', 'draft')
            ->delete();
    }

    public function down(): void
    {
        // Intentionally empty: the removed rows are not recreated.
    }
}
