<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddEnterpriseFinanceAndAccountingEngine extends Migration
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
        if ($this->tableExists('chart_of_accounts')) {
            $coaColumns = [
                'organization_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
                'parent_account_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'sub_type'             => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true, 'default' => null],
                'is_control_account'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'cost_centre_required' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'is_active'            => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            ];
            foreach ($coaColumns as $col => $def) {
                $this->addColumnIfMissing('chart_of_accounts', $col, $def);
            }

            $now = date('Y-m-d H:i:s');
            $enterpriseAccounts = [
                ['account_code' => '1020', 'account_name' => 'Petty Cash Imprest Fund', 'account_type' => 'asset', 'normal_balance' => 'debit', 'opening_balance' => 0, 'currency_code' => 'USD', 'description' => 'Custodian petty cash floats and vouchers', 'is_system' => 1, 'deleted' => 0, 'created_at' => $now],
                ['account_code' => '1210', 'account_name' => 'Goods Received Not Invoiced (GRNI)', 'account_type' => 'liability', 'normal_balance' => 'credit', 'opening_balance' => 0, 'currency_code' => 'USD', 'description' => 'Procurement stock clearing prior to supplier invoice match', 'is_system' => 1, 'deleted' => 0, 'created_at' => $now],
                ['account_code' => '2110', 'account_name' => 'Input VAT / Recoverable Tax', 'account_type' => 'asset', 'normal_balance' => 'debit', 'opening_balance' => 0, 'currency_code' => 'USD', 'description' => 'Recoverable tax paid on supplier bills and expenses', 'is_system' => 1, 'deleted' => 0, 'created_at' => $now],
                ['account_code' => '2200', 'account_name' => 'Payroll & Wages Payable', 'account_type' => 'liability', 'normal_balance' => 'credit', 'opening_balance' => 0, 'currency_code' => 'USD', 'description' => 'Accrued net employee salaries payable', 'is_system' => 1, 'deleted' => 0, 'created_at' => $now],
                ['account_code' => '4100', 'account_name' => 'Sales Returns & Allowances', 'account_type' => 'revenue', 'normal_balance' => 'debit', 'opening_balance' => 0, 'currency_code' => 'USD', 'description' => 'Contra-revenue credit notes and sales returns', 'is_system' => 1, 'deleted' => 0, 'created_at' => $now],
                ['account_code' => '5100', 'account_name' => 'Inventory Adjustments & Shrinkage', 'account_type' => 'expense', 'normal_balance' => 'debit', 'opening_balance' => 0, 'currency_code' => 'USD', 'description' => 'Stock count variances, spoilage, and write-offs', 'is_system' => 1, 'deleted' => 0, 'created_at' => $now],
                ['account_code' => '5200', 'account_name' => 'Purchase Price Variance', 'account_type' => 'expense', 'normal_balance' => 'debit', 'opening_balance' => 0, 'currency_code' => 'USD', 'description' => 'PO receiving vs supplier invoice variance', 'is_system' => 1, 'deleted' => 0, 'created_at' => $now],
                ['account_code' => '6200', 'account_name' => 'Salaries & Payroll Expense', 'account_type' => 'expense', 'normal_balance' => 'debit', 'opening_balance' => 0, 'currency_code' => 'USD', 'description' => 'Employee wages, allowances, and payroll runs', 'is_system' => 1, 'deleted' => 0, 'created_at' => $now],
                ['account_code' => '6300', 'account_name' => 'Foreign Exchange Gain / Loss', 'account_type' => 'expense', 'normal_balance' => 'debit', 'opening_balance' => 0, 'currency_code' => 'USD', 'description' => 'Realized and unrealized currency conversion differences', 'is_system' => 1, 'deleted' => 0, 'created_at' => $now],
                ['account_code' => '6400', 'account_name' => 'Bank Charges & Fees', 'account_type' => 'expense', 'normal_balance' => 'debit', 'opening_balance' => 0, 'currency_code' => 'USD', 'description' => 'Bank account maintenance and transaction charges', 'is_system' => 1, 'deleted' => 0, 'created_at' => $now],
            ];
            $this->db->table('chart_of_accounts')->ignore(true)->insertBatch($enterpriseAccounts);

            $controlUpdates = [
                '1000' => ['sub_type' => 'cash', 'is_control_account' => 0],
                '1010' => ['sub_type' => 'bank', 'is_control_account' => 0],
                '1020' => ['sub_type' => 'petty_cash', 'is_control_account' => 0],
                '1100' => ['sub_type' => 'ar', 'is_control_account' => 1],
                '1200' => ['sub_type' => 'inventory', 'is_control_account' => 1],
                '2000' => ['sub_type' => 'ap', 'is_control_account' => 1],
                '2100' => ['sub_type' => 'tax', 'is_control_account' => 1],
            ];
            foreach ($controlUpdates as $code => $patch) {
                $this->db->table('chart_of_accounts')->where('account_code', $code)->update($patch);
            }
        }

        if ($this->tableExists('journal_entries')) {
            $jeColumns = [
                'organization_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
                'period_id'            => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'entry_type'           => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'standard'],
                'source_type'          => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true, 'default' => null],
                'source_id'            => ['type' => 'INT', 'constraint' => 11, 'null' => true, 'default' => null],
                'department_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'cost_centre_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'is_auto_posted'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'reversed_by_entry_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'reversal_of_entry_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'reversal_reason'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'approved_by'          => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'approved_at'          => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'posted_at'            => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ];
            foreach ($jeColumns as $col => $def) {
                $this->addColumnIfMissing('journal_entries', $col, $def);
            }
        }

        if ($this->tableExists('journal_entry_lines')) {
            $jelColumns = [
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
                'cost_centre_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'department_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'party_type'      => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true, 'default' => null],
                'party_id'        => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'tax_code_id'     => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'base_debit'      => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
                'base_credit'     => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
            ];
            foreach ($jelColumns as $col => $def) {
                $this->addColumnIfMissing('journal_entry_lines', $col, $def);
            }
        }

        if (! $this->tableExists('accounting_periods')) {
            $this->forge->addField([
                'period_id'               => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'fiscal_year'             => ['type' => 'INT', 'constraint' => 4],
                'period_code'             => ['type' => 'VARCHAR', 'constraint' => 20],
                'name'                    => ['type' => 'VARCHAR', 'constraint' => 100],
                'start_date'              => ['type' => 'DATE'],
                'end_date'                => ['type' => 'DATE'],
                'status'                  => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'open'],
                'closing_journal_entry_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'net_income_closed'       => ['type' => 'DECIMAL', 'constraint' => '15,4', 'null' => true, 'default' => null],
                'closed_by'               => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'closed_at'               => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'reopened_by'             => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'reopened_at'             => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'notes'                   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'created_at'              => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('period_id', true);
            $this->forge->addUniqueKey(['organization_id', 'period_code'], 'acct_periods_org_code_uq');
            $this->forge->addKey(['organization_id', 'start_date', 'end_date']);
            $this->forge->createTable('accounting_periods', true);
        }

        if (! $this->tableExists('cost_centres')) {
            $this->forge->addField([
                'cost_centre_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'code'           => ['type' => 'VARCHAR', 'constraint' => 30],
                'name'           => ['type' => 'VARCHAR', 'constraint' => 150],
                'department_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'manager_id'     => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'status'         => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
                'description'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'created_at'     => ['type' => 'DATETIME'],
                'updated_at'     => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('cost_centre_id', true);
            $this->forge->addUniqueKey(['organization_id', 'code'], 'cost_centres_org_code_uq');
            $this->forge->createTable('cost_centres', true);
        }

        if (! $this->tableExists('budgets')) {
            $this->forge->addField([
                'budget_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'budget_code'     => ['type' => 'VARCHAR', 'constraint' => 40],
                'name'            => ['type' => 'VARCHAR', 'constraint' => 150],
                'fiscal_year'     => ['type' => 'INT', 'constraint' => 4],
                'start_date'      => ['type' => 'DATE'],
                'end_date'        => ['type' => 'DATE'],
                'department_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'cost_centre_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'currency_code'   => ['type' => 'CHAR', 'constraint' => 3, 'default' => 'USD'],
                'total_allocated' => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
                'status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'approved'],
                'approved_by'     => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'approved_at'     => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'created_by'      => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'created_at'      => ['type' => 'DATETIME'],
                'updated_at'      => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('budget_id', true);
            $this->forge->addUniqueKey(['organization_id', 'budget_code'], 'budgets_org_code_uq');
            $this->forge->addKey(['organization_id', 'fiscal_year', 'department_id']);
            $this->forge->createTable('budgets', true);
        }

        if (! $this->tableExists('budget_lines')) {
            $this->forge->addField([
                'budget_line_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'budget_id'             => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'account_id'            => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'department_id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'cost_centre_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'allocated_amount'      => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
                'committed_amount'      => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
                'spent_amount'          => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
                'warning_threshold_pct' => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'default' => 80],
                'block_overrun'         => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at'            => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('budget_line_id', true);
            $this->forge->addKey(['organization_id', 'budget_id', 'account_id']);
            $this->forge->createTable('budget_lines', true);
        }

        if (! $this->tableExists('cash_bank_accounts')) {
            $this->forge->addField([
                'cash_account_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'account_code'    => ['type' => 'VARCHAR', 'constraint' => 30],
                'account_name'    => ['type' => 'VARCHAR', 'constraint' => 150],
                'account_type'    => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'bank'],
                'gl_account_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'bank_name'       => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'default' => null],
                'account_number'  => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true, 'default' => null],
                'iban_swift'      => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true, 'default' => null],
                'currency_code'   => ['type' => 'CHAR', 'constraint' => 3, 'default' => 'USD'],
                'opening_balance' => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
                'current_balance' => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
                'custodian_id'    => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'imprest_limit'   => ['type' => 'DECIMAL', 'constraint' => '15,4', 'null' => true, 'default' => null],
                'is_default'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'is_active'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at'      => ['type' => 'DATETIME'],
                'updated_at'      => ['type' => 'DATETIME', 'null' => true, 'default' => null],
            ]);
            $this->forge->addKey('cash_account_id', true);
            $this->forge->addUniqueKey(['organization_id', 'account_code'], 'cash_bank_org_code_uq');
            $this->forge->createTable('cash_bank_accounts', true);
        }

        if (! $this->tableExists('bank_reconciliations')) {
            $this->forge->addField([
                'reconciliation_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'          => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'cash_account_id'          => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'statement_reference'      => ['type' => 'VARCHAR', 'constraint' => 64],
                'statement_date'           => ['type' => 'DATE'],
                'opening_balance'          => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
                'statement_ending_balance' => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
                'book_balance'             => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
                'cleared_balance'          => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
                'variance'                 => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
                'status'                   => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'in_progress'],
                'reconciled_by'            => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'reconciled_at'            => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'approved_by'              => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'approved_at'              => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'notes'                    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'created_at'               => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('reconciliation_id', true);
            $this->forge->addKey(['organization_id', 'cash_account_id', 'statement_date']);
            $this->forge->createTable('bank_reconciliations', true);
        }

        if (! $this->tableExists('bank_statement_lines')) {
            $this->forge->addField([
                'statement_line_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'          => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'reconciliation_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'cash_account_id'          => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'txn_date'                 => ['type' => 'DATE'],
                'reference'                => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true, 'default' => null],
                'description'              => ['type' => 'VARCHAR', 'constraint' => 255],
                'deposit_amount'           => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
                'withdrawal_amount'        => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
                'matched_journal_entry_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'match_status'             => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'unmatched'],
                'matched_by'               => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'matched_at'               => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'created_at'               => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('statement_line_id', true);
            $this->forge->addKey(['organization_id', 'reconciliation_id', 'match_status']);
            $this->forge->createTable('bank_statement_lines', true);
        }

        if (! $this->tableExists('petty_cash_vouchers')) {
            $this->forge->addField([
                'voucher_id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'voucher_number'     => ['type' => 'VARCHAR', 'constraint' => 40],
                'cash_account_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'voucher_type'       => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'disbursement'],
                'voucher_date'       => ['type' => 'DATE'],
                'payee_name'         => ['type' => 'VARCHAR', 'constraint' => 150],
                'department_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'cost_centre_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'expense_account_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'amount'             => ['type' => 'DECIMAL', 'constraint' => '15,4'],
                'purpose'            => ['type' => 'VARCHAR', 'constraint' => 255],
                'receipt_reference'  => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true, 'default' => null],
                'status'             => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'pending_approval'],
                'requested_by'       => ['type' => 'INT', 'constraint' => 10],
                'approved_by'        => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'approved_at'        => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'disbursed_by'       => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'disbursed_at'       => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'journal_entry_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'created_at'         => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('voucher_id', true);
            $this->forge->addUniqueKey(['organization_id', 'voucher_number'], 'petty_cash_org_num_uq');
            $this->forge->createTable('petty_cash_vouchers', true);
        }

        if (! $this->tableExists('supplier_payment_schedules')) {
            $this->forge->addField([
                'schedule_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'purchase_order_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'po_invoice_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'supplier_id'       => ['type' => 'INT', 'constraint' => 10],
                'scheduled_date'    => ['type' => 'DATE'],
                'due_date'          => ['type' => 'DATE'],
                'amount_due'        => ['type' => 'DECIMAL', 'constraint' => '15,4'],
                'currency_code'     => ['type' => 'CHAR', 'constraint' => 3, 'default' => 'USD'],
                'priority'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'normal'],
                'cash_account_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'status'            => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'scheduled'],
                'authorized_by'     => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'authorized_at'     => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'paid_at'           => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'journal_entry_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'notes'             => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'created_by'        => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'created_at'        => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('schedule_id', true);
            $this->forge->addKey(['organization_id', 'due_date', 'status']);
            $this->forge->createTable('supplier_payment_schedules', true);
        }

        if (! $this->tableExists('spending_limit_policies')) {
            $this->forge->addField([
                'policy_id'                   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'             => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'name'                        => ['type' => 'VARCHAR', 'constraint' => 150],
                'scope_type'                  => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'global'],
                'department_id'               => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'cost_centre_id'              => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'role_id'                     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'transaction_type'            => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'all'],
                'single_txn_limit'            => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
                'daily_limit'                 => ['type' => 'DECIMAL', 'constraint' => '15,4', 'null' => true, 'default' => null],
                'monthly_limit'               => ['type' => 'DECIMAL', 'constraint' => '15,4', 'null' => true, 'default' => null],
                'requires_approval_above'     => ['type' => 'DECIMAL', 'constraint' => '15,4', 'default' => 0],
                'approver_employee_id'        => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'is_active'                   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_by'                  => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'created_at'                  => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('policy_id', true);
            $this->forge->addKey(['organization_id', 'transaction_type', 'is_active']);
            $this->forge->createTable('spending_limit_policies', true);
        }

        if (! $this->tableExists('payment_authorizations')) {
            $this->forge->addField([
                'authorization_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'organization_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'auth_number'        => ['type' => 'VARCHAR', 'constraint' => 40],
                'source_type'        => ['type' => 'VARCHAR', 'constraint' => 40],
                'source_id'          => ['type' => 'INT', 'constraint' => 11, 'null' => true, 'default' => null],
                'supplier_id'        => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'customer_id'        => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'department_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'cost_centre_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'account_id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'cash_account_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'amount'             => ['type' => 'DECIMAL', 'constraint' => '15,4'],
                'currency_code'      => ['type' => 'CHAR', 'constraint' => 3, 'default' => 'USD'],
                'payment_method'     => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'Bank Transfer'],
                'description'        => ['type' => 'VARCHAR', 'constraint' => 255],
                'budget_verified'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'budget_check_note'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'limit_check_passed' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'limit_check_note'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'status'             => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'pending_approval'],
                'requested_by'       => ['type' => 'INT', 'constraint' => 10],
                'requested_at'       => ['type' => 'DATETIME'],
                'approved_by'        => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'approved_at'        => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'rejection_reason'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
                'executed_by'        => ['type' => 'INT', 'constraint' => 10, 'null' => true, 'default' => null],
                'executed_at'        => ['type' => 'DATETIME', 'null' => true, 'default' => null],
                'journal_entry_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'created_at'         => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('authorization_id', true);
            $this->forge->addUniqueKey(['organization_id', 'auth_number'], 'pay_auth_org_num_uq');
            $this->forge->addKey(['organization_id', 'status']);
            $this->forge->createTable('payment_authorizations', true);
        }

        if ($this->tableExists('expenses')) {
            $expenseCols = [
                'department_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'cost_centre_id'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'cash_account_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
                'approval_status'  => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'approved'],
                'journal_entry_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
            ];
            foreach ($expenseCols as $col => $def) {
                $this->addColumnIfMissing('expenses', $col, $def);
            }
        }

        if ($this->tableExists('purchase_order_invoices')) {
            $poiCols = [
                'organization_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
                'due_date'         => ['type' => 'DATE', 'null' => true, 'default' => null],
                'currency_code'    => ['type' => 'CHAR', 'constraint' => 3, 'default' => 'USD'],
                'exchange_rate'    => ['type' => 'DECIMAL', 'constraint' => '15,6', 'default' => 1],
                'journal_entry_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'default' => null],
            ];
            foreach ($poiCols as $col => $def) {
                $this->addColumnIfMissing('purchase_order_invoices', $col, $def);
            }
        }
    }

    public function down(): void
    {
        foreach ([
            'payment_authorizations',
            'spending_limit_policies',
            'supplier_payment_schedules',
            'petty_cash_vouchers',
            'bank_statement_lines',
            'bank_reconciliations',
            'cash_bank_accounts',
            'budget_lines',
            'budgets',
            'cost_centres',
            'accounting_periods',
        ] as $table) {
            $this->forge->dropTable($table, true);
        }
    }
}
