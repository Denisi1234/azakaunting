<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddHrManagementTables extends Migration
{
    public function up(): void
    {
        if (! $this->db->tableExists('hr_allowances')) {
            $this->forge->addField([
                'allowance_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
                'employee_id'     => ['type' => 'INT', 'constraint' => 10],
                'allowance_type'  => ['type' => 'VARCHAR', 'constraint' => 80],
                'amount'          => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'frequency'       => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'monthly'],
                'effective_date'  => ['type' => 'DATE', 'null' => true],
                'status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
                'notes'           => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'created_at'      => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('allowance_id', true);
            $this->forge->createTable('hr_allowances', true);
        }

        if (! $this->db->tableExists('hr_deductions')) {
            $this->forge->addField([
                'deduction_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
                'employee_id'     => ['type' => 'INT', 'constraint' => 10],
                'deduction_type'  => ['type' => 'VARCHAR', 'constraint' => 80],
                'amount'          => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'frequency'       => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'monthly'],
                'effective_date'  => ['type' => 'DATE', 'null' => true],
                'status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
                'notes'           => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'created_at'      => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('deduction_id', true);
            $this->forge->createTable('hr_deductions', true);
        }

        if (! $this->db->tableExists('hr_loans')) {
            $this->forge->addField([
                'loan_id'             => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
                'employee_id'         => ['type' => 'INT', 'constraint' => 10],
                'loan_type'           => ['type' => 'VARCHAR', 'constraint' => 80],
                'principal_amount'    => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'monthly_installment' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'balance_amount'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'start_date'          => ['type' => 'DATE', 'null' => true],
                'status'              => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
                'notes'               => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'created_at'          => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('loan_id', true);
            $this->forge->createTable('hr_loans', true);
        }

        if (! $this->db->tableExists('hr_bulk_recoveries')) {
            $this->forge->addField([
                'recovery_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
                'batch_reference' => ['type' => 'VARCHAR', 'constraint' => 60],
                'recovery_type'   => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'deduction'],
                'pay_period'      => ['type' => 'VARCHAR', 'constraint' => 30],
                'total_amount'    => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending'],
                'notes'           => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'created_at'      => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('recovery_id', true);
            $this->forge->createTable('hr_bulk_recoveries', true);
        }

        if (! $this->db->tableExists('hr_status_changes')) {
            $this->forge->addField([
                'change_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
                'employee_id'     => ['type' => 'INT', 'constraint' => 10],
                'change_type'     => ['type' => 'VARCHAR', 'constraint' => 50],
                'effective_date'  => ['type' => 'DATE'],
                'reason'          => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'approved'],
                'created_at'      => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('change_id', true);
            $this->forge->createTable('hr_status_changes', true);
        }

        if (! $this->db->tableExists('hr_particular_changes')) {
            $this->forge->addField([
                'particular_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
                'employee_id'     => ['type' => 'INT', 'constraint' => 10],
                'change_category' => ['type' => 'VARCHAR', 'constraint' => 50],
                'old_value'       => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'new_value'       => ['type' => 'VARCHAR', 'constraint' => 150],
                'effective_date'  => ['type' => 'DATE'],
                'status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'approved'],
                'created_at'      => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('particular_id', true);
            $this->forge->createTable('hr_particular_changes', true);
        }

        if (! $this->db->tableExists('hr_designations')) {
            $this->forge->addField([
                'designation_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
                'title'           => ['type' => 'VARCHAR', 'constraint' => 120],
                'grade'           => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
                'description'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'created_at'      => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('designation_id', true);
            $this->forge->createTable('hr_designations', true);
        }

        if (! $this->db->tableExists('hr_banks')) {
            $this->forge->addField([
                'bank_id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
                'bank_name'       => ['type' => 'VARCHAR', 'constraint' => 120],
                'bank_code'       => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
                'swift_code'      => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
                'branch_name'     => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'created_at'      => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('bank_id', true);
            $this->forge->createTable('hr_banks', true);
        }
    }

    public function down(): void
    {
        foreach (['hr_banks', 'hr_designations', 'hr_particular_changes', 'hr_status_changes', 'hr_bulk_recoveries', 'hr_loans', 'hr_deductions', 'hr_allowances'] as $tbl) {
            $this->forge->dropTable($tbl, true);
        }
    }
}
