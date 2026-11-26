<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddAdvancedAccountingFeatures extends Migration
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

    public function up(): void
    {
        if (! $this->tableExists('chart_of_accounts')) {
            $this->forge->addField([
                'account_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'account_code'    => ['type' => 'VARCHAR', 'constraint' => 20],
                'account_name'    => ['type' => 'VARCHAR', 'constraint' => 150],
                'account_type'    => ['type' => 'VARCHAR', 'constraint' => 20],
                'normal_balance'  => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'debit'],
                'opening_balance' => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
                'currency_code'   => ['type' => 'VARCHAR', 'constraint' => 3, 'default' => 'USD'],
                'description'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'is_system'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'deleted'         => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'created_at'      => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('account_id', true);
            $this->forge->addUniqueKey('account_code');
            $this->forge->addKey(['account_type', 'deleted']);
            $this->forge->createTable('chart_of_accounts', true);

            $now = date('Y-m-d H:i:s');
            $this->db->table('chart_of_accounts')->ignore(true)->insertBatch([
                ['account_code' => '1000', 'account_name' => 'Cash on Hand', 'account_type' => 'asset', 'normal_balance' => 'debit', 'opening_balance' => 0, 'currency_code' => 'USD', 'description' => 'POS till and register cash', 'is_system' => 1, 'deleted' => 0, 'created_at' => $now],
                ['account_code' => '1010', 'account_name' => 'Bank & Digital Accounts', 'account_type' => 'asset', 'normal_balance' => 'debit', 'opening_balance' => 0, 'currency_code' => 'USD', 'description' => 'Bank transfers, card settlements, and wallets', 'is_system' => 1, 'deleted' => 0, 'created_at' => $now],
                ['account_code' => '1100', 'account_name' => 'Accounts Receivable', 'account_type' => 'asset', 'normal_balance' => 'debit', 'opening_balance' => 0, 'currency_code' => 'USD', 'description' => 'Unpaid customer invoices', 'is_system' => 1, 'deleted' => 0, 'created_at' => $now],
                ['account_code' => '1200', 'account_name' => 'Merchandise Inventory', 'account_type' => 'asset', 'normal_balance' => 'debit', 'opening_balance' => 0, 'currency_code' => 'USD', 'description' => 'Inventory at landed cost valuation', 'is_system' => 1, 'deleted' => 0, 'created_at' => $now],
                ['account_code' => '1500', 'account_name' => 'Fixed Assets', 'account_type' => 'asset', 'normal_balance' => 'debit', 'opening_balance' => 0, 'currency_code' => 'USD', 'description' => 'Property, plant, and equipment at cost', 'is_system' => 1, 'deleted' => 0, 'created_at' => $now],
                ['account_code' => '1510', 'account_name' => 'Accumulated Depreciation', 'account_type' => 'asset', 'normal_balance' => 'credit', 'opening_balance' => 0, 'currency_code' => 'USD', 'description' => 'Contra-asset accumulated depreciation', 'is_system' => 1, 'deleted' => 0, 'created_at' => $now],
                ['account_code' => '2000', 'account_name' => 'Accounts Payable', 'account_type' => 'liability', 'normal_balance' => 'credit', 'opening_balance' => 0, 'currency_code' => 'USD', 'description' => 'Unpaid supplier bills and purchase order invoices', 'is_system' => 1, 'deleted' => 0, 'created_at' => $now],
                ['account_code' => '2100', 'account_name' => 'Sales Tax Payable', 'account_type' => 'liability', 'normal_balance' => 'credit', 'opening_balance' => 0, 'currency_code' => 'USD', 'description' => 'Output VAT / sales tax liability', 'is_system' => 1, 'deleted' => 0, 'created_at' => $now],
                ['account_code' => '3000', 'account_name' => 'Owner Equity & Retained Earnings', 'account_type' => 'equity', 'normal_balance' => 'credit', 'opening_balance' => 0, 'currency_code' => 'USD', 'description' => 'Owner capital and accumulated net earnings', 'is_system' => 1, 'deleted' => 0, 'created_at' => $now],
                ['account_code' => '4000', 'account_name' => 'Sales Revenue', 'account_type' => 'revenue', 'normal_balance' => 'credit', 'opening_balance' => 0, 'currency_code' => 'USD', 'description' => 'Revenue from goods and billable project services', 'is_system' => 1, 'deleted' => 0, 'created_at' => $now],
                ['account_code' => '5000', 'account_name' => 'Cost of Goods Sold', 'account_type' => 'expense', 'normal_balance' => 'debit', 'opening_balance' => 0, 'currency_code' => 'USD', 'description' => 'Direct cost of merchandise sold', 'is_system' => 1, 'deleted' => 0, 'created_at' => $now],
                ['account_code' => '6000', 'account_name' => 'Operating Expenses', 'account_type' => 'expense', 'normal_balance' => 'debit', 'opening_balance' => 0, 'currency_code' => 'USD', 'description' => 'General overhead and operating expenses', 'is_system' => 1, 'deleted' => 0, 'created_at' => $now],
                ['account_code' => '6100', 'account_name' => 'Depreciation Expense', 'account_type' => 'expense', 'normal_balance' => 'debit', 'opening_balance' => 0, 'currency_code' => 'USD', 'description' => 'Periodic depreciation of fixed assets', 'is_system' => 1, 'deleted' => 0, 'created_at' => $now],
            ]);
        }

        if (! $this->tableExists('journal_entries')) {
            $this->forge->addField([
                'journal_entry_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'entry_number'     => ['type' => 'VARCHAR', 'constraint' => 32],
                'entry_date'       => ['type' => 'DATE'],
                'reference'        => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true, 'default' => null],
                'description'      => ['type' => 'VARCHAR', 'constraint' => 255],
                'status'           => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'posted'],
                'currency_code'    => ['type' => 'VARCHAR', 'constraint' => 3, 'default' => 'USD'],
                'exchange_rate'    => ['type' => 'DECIMAL', 'constraint' => '15,6', 'default' => 1],
                'created_by'       => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'created_at'       => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('journal_entry_id', true);
            $this->forge->addUniqueKey('entry_number');
            $this->forge->addKey(['entry_date', 'status']);
            $this->forge->createTable('journal_entries', true);
        }

        if (! $this->tableExists('journal_entry_lines')) {
            $this->forge->addField([
                'line_id'          => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'journal_entry_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'account_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'debit'            => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
                'credit'           => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
                'memo'             => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('line_id', true);
            $this->forge->addKey('journal_entry_id');
            $this->forge->addKey('account_id');
            $this->forge->addForeignKey('journal_entry_id', 'journal_entries', 'journal_entry_id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('account_id', 'chart_of_accounts', 'account_id', 'RESTRICT', 'CASCADE');
            $this->forge->createTable('journal_entry_lines', true);
        }

        if (! $this->tableExists('fixed_assets')) {
            $this->forge->addField([
                'asset_id'                 => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'asset_code'               => ['type' => 'VARCHAR', 'constraint' => 32],
                'asset_name'               => ['type' => 'VARCHAR', 'constraint' => 150],
                'category'                 => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true, 'default' => null],
                'purchase_date'            => ['type' => 'DATE'],
                'purchase_cost'            => ['type' => 'DECIMAL', 'constraint' => '15,4'],
                'salvage_value'            => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
                'useful_life_months'       => ['type' => 'INT', 'constraint' => 10, 'default' => 36],
                'depreciation_method'      => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'straight_line'],
                'accumulated_depreciation' => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
                'last_depreciation_date'   => ['type' => 'DATE', 'null' => true, 'default' => null],
                'location_id'              => ['type' => 'INT', 'constraint' => 11, 'null' => true, 'default' => null],
                'status'                   => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
                'notes'                    => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'created_by'               => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'created_at'               => ['type' => 'DATETIME'],
                'deleted'                  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            ]);
            $this->forge->addKey('asset_id', true);
            $this->forge->addUniqueKey('asset_code');
            $this->forge->addKey(['status', 'deleted']);
            $this->forge->createTable('fixed_assets', true);
        }

        if (! $this->columnExists('purchase_orders', 'customs_duty')) {
            $this->forge->addColumn('purchase_orders', [
                'customs_duty'       => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
                'insurance_cost'     => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
                'handling_cost'      => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
                'landed_cost_method' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true, 'default' => null],
                'landed_cost_at'     => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
        }

        if (! $this->columnExists('purchase_order_items', 'allocated_landed_cost')) {
            $this->forge->addColumn('purchase_order_items', [
                'allocated_landed_cost' => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
                'landed_unit_cost'      => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
            ]);
        }

        if (! $this->tableExists('project_tasks')) {
            $this->forge->addField([
                'task_id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'project_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'task_name'       => ['type' => 'VARCHAR', 'constraint' => 150],
                'description'     => ['type' => 'TEXT', 'null' => true, 'default' => null],
                'hourly_rate'     => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
                'estimated_hours' => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0],
                'is_billable'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'open'],
                'created_at'      => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('task_id', true);
            $this->forge->addKey(['project_id', 'status']);
            $this->forge->addForeignKey('project_id', 'projects', 'project_id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('project_tasks', true);
        }

        if (! $this->tableExists('project_timesheets')) {
            $this->forge->addField([
                'timesheet_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'project_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'task_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'employee_id'  => ['type' => 'INT', 'constraint' => 10],
                'work_date'    => ['type' => 'DATE'],
                'hours'        => ['type' => 'DECIMAL', 'constraint' => '10,2'],
                'hourly_rate'  => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
                'is_billable'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'billed'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'sale_id'      => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'notes'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'created_by'   => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'created_at'   => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('timesheet_id', true);
            $this->forge->addKey(['project_id', 'billed']);
            $this->forge->addForeignKey('project_id', 'projects', 'project_id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('task_id', 'project_tasks', 'task_id', 'SET NULL', 'CASCADE');
            $this->forge->createTable('project_timesheets', true);
        }

        if (! $this->columnExists('suppliers', 'is_1099_eligible')) {
            $this->forge->addColumn('suppliers', [
                'is_1099_eligible'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'w9_status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'missing'],
                'tax_classification' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true, 'default' => null],
                'form_1099_type'     => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => '1099-NEC'],
                'portal_token'       => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true, 'default' => null],
            ]);
        }

        if (! $this->columnExists('customers', 'portal_token')) {
            $this->forge->addColumn('customers', [
                'portal_token' => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true, 'default' => null],
            ]);
        }

        $this->db->table('app_config')->ignore(true)->insertBatch([
            ['key' => 'accounting_lock_date', 'value' => ''],
            ['key' => 'tax_1099_threshold', 'value' => '600'],
        ]);
    }

    public function down(): void
    {
        if ($this->columnExists('customers', 'portal_token')) {
            $this->forge->dropColumn('customers', 'portal_token');
        }

        if ($this->columnExists('suppliers', 'is_1099_eligible')) {
            $this->forge->dropColumn('suppliers', ['is_1099_eligible', 'w9_status', 'tax_classification', 'form_1099_type', 'portal_token']);
        }

        $this->forge->dropTable('project_timesheets', true);
        $this->forge->dropTable('project_tasks', true);

        if ($this->columnExists('purchase_order_items', 'allocated_landed_cost')) {
            $this->forge->dropColumn('purchase_order_items', ['allocated_landed_cost', 'landed_unit_cost']);
        }

        if ($this->columnExists('purchase_orders', 'customs_duty')) {
            $this->forge->dropColumn('purchase_orders', ['customs_duty', 'insurance_cost', 'handling_cost', 'landed_cost_method', 'landed_cost_at']);
        }

        $this->forge->dropTable('fixed_assets', true);
        $this->forge->dropTable('journal_entry_lines', true);
        $this->forge->dropTable('journal_entries', true);
        $this->forge->dropTable('chart_of_accounts', true);

        $this->db->table('app_config')->whereIn('key', ['accounting_lock_date', 'tax_1099_threshold'])->delete();
    }
}
