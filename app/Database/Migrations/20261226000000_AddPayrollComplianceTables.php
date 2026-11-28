<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPayrollComplianceTables extends Migration
{
    public function up(): void
    {
        if (! $this->db->tableExists('payroll_compliance_settings')) {
            $this->forge->addField([
                'compliance_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
                'code'              => ['type' => 'VARCHAR', 'constraint' => 30],
                'name'              => ['type' => 'VARCHAR', 'constraint' => 120],
                'employee_rate_pct' => ['type' => 'DECIMAL', 'constraint' => '6,2', 'default' => 0],
                'employer_rate_pct' => ['type' => 'DECIMAL', 'constraint' => '6,2', 'default' => 0],
                'is_active'         => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'notes'             => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'updated_at'        => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('compliance_id', true);
            $this->forge->createTable('payroll_compliance_settings', true);
        }

        if (! $this->db->tableExists('payroll_paye_brackets')) {
            $this->forge->addField([
                'bracket_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
                'min_income'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'max_income'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'null' => true],
                'fixed_amount'    => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'rate_pct'        => ['type' => 'DECIMAL', 'constraint' => '6,2', 'default' => 0],
                'is_active'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            ]);
            $this->forge->addKey('bracket_id', true);
            $this->forge->createTable('payroll_paye_brackets', true);
        }

        if (! $this->db->tableExists('payroll_health_schemes')) {
            $this->forge->addField([
                'scheme_id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
                'scheme_name'       => ['type' => 'VARCHAR', 'constraint' => 120],
                'employee_rate_pct' => ['type' => 'DECIMAL', 'constraint' => '6,2', 'default' => 0],
                'employer_rate_pct' => ['type' => 'DECIMAL', 'constraint' => '6,2', 'default' => 0],
                'fixed_amount'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'is_active'         => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            ]);
            $this->forge->addKey('scheme_id', true);
            $this->forge->createTable('payroll_health_schemes', true);
        }

        if (! $this->db->tableExists('payroll_statutory_returns')) {
            $this->forge->addField([
                'return_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
                'return_type'     => ['type' => 'VARCHAR', 'constraint' => 30],
                'pay_period'      => ['type' => 'VARCHAR', 'constraint' => 20],
                'total_amount'    => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'reference_no'    => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
                'status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'draft'],
                'filed_at'        => ['type' => 'DATETIME', 'null' => true],
                'notes'           => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'created_at'      => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('return_id', true);
            $this->forge->createTable('payroll_statutory_returns', true);
        }
    }

    public function down(): void
    {
        foreach (['payroll_statutory_returns', 'payroll_health_schemes', 'payroll_paye_brackets', 'payroll_compliance_settings'] as $tbl) {
            $this->forge->dropTable($tbl, true);
        }
    }
}
