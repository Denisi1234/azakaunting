<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddRegisterShiftAndCashupControls extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('register_shifts', [
            'opening_witness_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'null'       => true,
                'default'    => null,
            ],
            'closing_witness_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'null'       => true,
                'default'    => null,
            ],
            'variance_approval_status' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'pending',
            ],
            'variance_approved_by' => [
                'type'       => 'INT',
                'constraint' => 10,
                'null'       => true,
                'default'    => null,
            ],
            'variance_approved_at' => [
                'type'    => 'DATETIME',
                'null'    => true,
                'default' => null,
            ],
        ]);

        $this->forge->addColumn('register_shift_movements', [
            'movement_category' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'regular',
            ],
            'reference_no' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => true,
                'default'    => null,
            ],
        ]);

        $this->forge->addColumn('cash_up', [
            'reviewed_by' => [
                'type'       => 'INT',
                'constraint' => 10,
                'null'       => true,
                'default'    => null,
            ],
            'reviewed_at' => [
                'type'    => 'DATETIME',
                'null'    => true,
                'default' => null,
            ],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('register_shifts', [
            'opening_witness_id',
            'closing_witness_id',
            'variance_approval_status',
            'variance_approved_by',
            'variance_approved_at',
        ]);
        $this->forge->dropColumn('register_shift_movements', [
            'movement_category',
            'reference_no',
        ]);
        $this->forge->dropColumn('cash_up', [
            'reviewed_by',
            'reviewed_at',
        ]);
    }
}
