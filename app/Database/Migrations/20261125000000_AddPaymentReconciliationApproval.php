<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPaymentReconciliationApproval extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('payment_reconciliations', [
            'approval_status' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'pending',
                'after'      => 'reconciled_at',
            ],
            'approved_by' => [
                'type'       => 'INT',
                'constraint' => 10,
                'null'       => true,
                'default'    => null,
                'after'      => 'approval_status',
            ],
            'approved_at' => [
                'type'    => 'DATETIME',
                'null'    => true,
                'default' => null,
                'after'   => 'approved_by',
            ],
        ]);

        $this->forge->addForeignKey('approved_by', 'employees', 'person_id', 'SET NULL', 'CASCADE', 'payment_reconciliations_approved_by_fk');
    }

    public function down(): void
    {
        $this->forge->dropForeignKey('payment_reconciliations', 'payment_reconciliations_approved_by_fk');
        $this->forge->dropColumn('payment_reconciliations', ['approval_status', 'approved_by', 'approved_at']);
    }
}
