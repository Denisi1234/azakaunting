<?php

namespace App\Libraries;

use App\Models\AccountingModel;
use App\Models\AuditLog;
use App\Models\PurchaseOrder;
use CodeIgniter\Database\BaseConnection;
use Config\Database;
use DateTimeImmutable;

class FinanceControlService
{
    private BaseConnection $db;
    private AccountingPostingService $posting;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
        $this->posting = new AccountingPostingService($this->db);
    }

    public function getAccountingPeriods(int $organizationId): array
    {
        if (! $this->db->tableExists('accounting_periods')) {
            return [];
        }

        return $this->db->table('accounting_periods')
            ->where('organization_id', $organizationId)
            ->orderBy('start_date', 'DESC')
            ->get()
            ->getResultArray();
    }

    public function saveAccountingPeriod(int $organizationId, array $data): int|false
    {
        if (! $this->db->tableExists('accounting_periods')) {
            return false;
        }

        $code = strtoupper(trim((string) ($data['period_code'] ?? '')));
        $name = trim((string) ($data['name'] ?? ''));
        $start = trim((string) ($data['start_date'] ?? ''));
        $end = trim((string) ($data['end_date'] ?? ''));
        $fy = (int) ($data['fiscal_year'] ?? (int) substr($start, 0, 4));
        if ($code === '' || $name === '' || $start === '' || $end === '' || $end < $start) {
            return false;
        }

        $existing = $this->db->table('accounting_periods')
            ->where('organization_id', $organizationId)
            ->where('period_code', $code)
            ->get()
            ->getRowArray();

        if ($existing !== null) {
            return (int) $existing['period_id'];
        }

        $inserted = $this->db->table('accounting_periods')->insert([
            'organization_id' => $organizationId,
            'fiscal_year'     => $fy,
            'period_code'     => $code,
            'name'            => mb_substr($name, 0, 100),
            'start_date'      => $start,
            'end_date'        => $end,
            'is_year_end'     => ! empty($data['is_year_end']) ? 1 : 0,
            'status'          => 'open',
            'notes'           => trim((string) ($data['notes'] ?? '')) ?: null,
            'created_at'      => date('Y-m-d H:i:s'),
        ]);

        return $inserted ? (int) $this->db->insertID() : false;
    }

    public function closeAccountingPeriod(int $organizationId, int $periodId, int $actorId, bool $closeToRetainedEarnings = false): array
    {
        if (! $this->db->tableExists('accounting_periods')) {
            return ['success' => false, 'message' => 'Accounting periods table unavailable.'];
        }

        $period = $this->db->table('accounting_periods')
            ->where('organization_id', $organizationId)
            ->where('period_id', $periodId)
            ->get()
            ->getRowArray();
        if ($period === null || in_array($period['status'], ['closed', 'locked'], true)) {
            return ['success' => false, 'message' => 'Period is invalid or already closed.'];
        }

        if ($this->db->tableExists('payment_authorizations')) {
            $pendingAuths = $this->db->table('payment_authorizations')
                ->where('organization_id', $organizationId)
                ->where('status', 'pending_approval')
                ->countAllResults();
            if ($pendingAuths > 0 && ! $closeToRetainedEarnings) {
                // Allow closing but include info if needed; strict draft journal check below
            }
        }

        $draftJournals = $this->db->table('journal_entries')
            ->where('status', 'draft')
            ->where('entry_date >=', $period['start_date'])
            ->where('entry_date <=', $period['end_date'])
            ->countAllResults();
        if ($draftJournals > 0) {
            return ['success' => false, 'message' => 'Cannot close period with unposted draft journal entries.'];
        }

        $closingEntryId = null;
        $netIncome = 0.0;

        if ($closeToRetainedEarnings) {
            $pl = (new AccountingModel($this->db))->getLedgerProfitLoss($organizationId, $period['start_date'], $period['end_date']);
            $netIncome = round((float) $pl['net_profit'], 4);
            $retainedId = $this->posting->ensureAccount($organizationId, '3000', 'Owner Equity & Retained Earnings', 'equity', 'credit');
            $lines = [];

            foreach ($pl['revenue_lines'] as $r) {
                $bal = round((float) $r['amount'], 4);
                if (abs($bal) > 0.001) {
                    $lines[] = [
                        'account_id' => (int) $r['account_id'],
                        'debit'      => $bal > 0 ? $bal : 0,
                        'credit'     => $bal < 0 ? abs($bal) : 0,
                        'memo'       => 'Close revenue ' . $period['period_code'],
                    ];
                }
            }
            foreach ($pl['expense_lines'] as $e) {
                $bal = round((float) $e['amount'], 4);
                if (abs($bal) > 0.001) {
                    $lines[] = [
                        'account_id' => (int) $e['account_id'],
                        'debit'      => $bal < 0 ? abs($bal) : 0,
                        'credit'     => $bal > 0 ? $bal : 0,
                        'memo'       => 'Close expense ' . $period['period_code'],
                    ];
                }
            }

            if ($lines !== [] && abs($netIncome) > 0.001) {
                $lines[] = [
                    'account_id' => $retainedId,
                    'debit'      => $netIncome < 0 ? abs($netIncome) : 0,
                    'credit'     => $netIncome > 0 ? $netIncome : 0,
                    'memo'       => 'Transfer net income to Retained Earnings (' . $period['period_code'] . ')',
                ];
                $je = $this->posting->postBalancedJournal([
                    'organization_id' => $organizationId,
                    'entry_date'      => $period['end_date'],
                    'description'     => 'Period Closing Entry ' . $period['period_code'],
                    'reference'       => 'CLOSE-' . $period['period_code'],
                    'entry_type'      => 'closing',
                    'source_type'     => 'period_close',
                    'source_id'       => $periodId,
                    'ignore_lock'     => true,
                    'created_by'      => $actorId,
                    'lines'           => $lines,
                ]);
                if ($je > 0) {
                    $closingEntryId = $je;
                }
            }
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('accounting_periods')->where('period_id', $periodId)->update([
            'status'                   => 'closed',
            'closing_journal_entry_id' => $closingEntryId,
            'net_income_closed'        => $netIncome,
            'closed_by'                => $actorId,
            'closed_at'                => $now,
        ]);

        (new AccountingModel($this->db))->setLockDate($period['end_date']);
        $this->audit($organizationId, $actorId, 'accounting_period_closed', 'accounting_period', $periodId, null, [
            'period_code'      => $period['period_code'],
            'closing_entry_id' => $closingEntryId,
            'net_income'       => $netIncome,
        ]);

        return ['success' => true, 'closing_entry_id' => $closingEntryId, 'net_income' => $netIncome];
    }

    public function postOpeningBalances(int $organizationId, string $asOfDate, array $accountBalances, int $actorId): int
    {
        $equityId = $this->posting->ensureAccount($organizationId, '3000', 'Owner Equity & Retained Earnings', 'equity', 'credit');
        $accounts = $this->db->table('chart_of_accounts')->where('deleted', 0)->get()->getResultArray();
        $map = [];
        foreach ($accounts as $a) {
            $map[(int) $a['account_id']] = $a;
        }

        $lines = [];
        $netEquityPlug = 0.0;

        foreach ($accountBalances as $item) {
            $accId = (int) ($item['account_id'] ?? 0);
            $amt   = round((float) ($item['balance'] ?? 0), 4);
            if ($accId < 1 || abs($amt) < 0.001 || ! isset($map[$accId]) || $accId === $equityId) {
                continue;
            }
            $acc = $map[$accId];
            $this->db->table('chart_of_accounts')->where('account_id', $accId)->update(['opening_balance' => $amt]);
            $isCredit = $acc['normal_balance'] === 'credit';
            $debit = (!$isCredit && $amt > 0) || ($isCredit && $amt < 0) ? abs($amt) : 0.0;
            $credit = ($isCredit && $amt > 0) || (!$isCredit && $amt < 0) ? abs($amt) : 0.0;
            $lines[] = ['account_id' => $accId, 'debit' => $debit, 'credit' => $credit, 'memo' => 'Opening balance ' . $acc['account_code']];
            $netEquityPlug += ($debit - $credit);
        }

        if ($lines === []) {
            return -1;
        }
        if (abs($netEquityPlug) > 0.001) {
            $lines[] = [
                'account_id' => $equityId,
                'debit'      => $netEquityPlug < 0 ? abs($netEquityPlug) : 0,
                'credit'     => $netEquityPlug > 0 ? $netEquityPlug : 0,
                'memo'       => 'Opening balance equity offset',
            ];
        }

        $jeId = $this->posting->postBalancedJournal([
            'organization_id' => $organizationId,
            'entry_date'      => $asOfDate,
            'description'     => 'Opening Balances as of ' . $asOfDate,
            'reference'       => 'OPEN-' . str_replace('-', '', $asOfDate),
            'entry_type'      => 'opening_balance',
            'source_type'     => 'opening_balance',
            'source_id'       => (int) str_replace('-', '', $asOfDate),
            'created_by'      => $actorId,
            'lines'           => $lines,
        ]);

        if ($jeId > 0) {
            $this->audit($organizationId, $actorId, 'opening_balances_posted', 'journal_entry', $jeId, null, ['as_of_date' => $asOfDate]);
        }

        return $jeId;
    }

    public function getCostCentres(int $organizationId): array
    {
        if (! $this->db->tableExists('cost_centres')) {
            return [];
        }

        $centres = $this->db->table('cost_centres AS cc')
            ->select('cc.*, d.name AS department_name, p.first_name AS manager_first_name, p.last_name AS manager_last_name')
            ->join('departments AS d', 'd.department_id = cc.department_id', 'left')
            ->join('people AS p', 'p.person_id = cc.manager_id', 'left')
            ->where('cc.organization_id', $organizationId)
            ->orderBy('cc.code', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($centres as &$cc) {
            $spentRow = $this->db->table('journal_entry_lines AS jel')
                ->select('IFNULL(SUM(jel.base_debit - jel.base_credit), 0) AS net_spend', false)
                ->join('journal_entries AS je', 'je.journal_entry_id = jel.journal_entry_id')
                ->join('chart_of_accounts AS coa', 'coa.account_id = jel.account_id')
                ->where('je.status', 'posted')
                ->where('jel.cost_centre_id', (int) $cc['cost_centre_id'])
                ->where('coa.account_type', 'expense')
                ->get()
                ->getRowArray();
            $cc['actual_expenditure'] = round((float) ($spentRow['net_spend'] ?? 0), 2);
        }
        unset($cc);

        return $centres;
    }

    public function saveCostCentre(int $organizationId, int $actorId, array $data): int|false
    {
        if (! $this->db->tableExists('cost_centres')) {
            return false;
        }

        $code = strtoupper(trim((string) ($data['code'] ?? '')));
        $name = trim((string) ($data['name'] ?? ''));
        if ($code === '' || $name === '') {
            return false;
        }

        $payload = [
            'organization_id' => $organizationId,
            'code'            => mb_substr($code, 0, 30),
            'name'            => mb_substr($name, 0, 150),
            'department_id'   => ! empty($data['department_id']) ? (int) $data['department_id'] : null,
            'manager_id'      => ! empty($data['manager_id']) ? (int) $data['manager_id'] : null,
            'status'          => trim((string) ($data['status'] ?? 'active')) ?: 'active',
            'description'     => trim((string) ($data['description'] ?? '')) ?: null,
            'updated_at'      => date('Y-m-d H:i:s'),
        ];

        $existing = $this->db->table('cost_centres')->where('organization_id', $organizationId)->where('code', $payload['code'])->get()->getRowArray();
        if ($existing !== null) {
            $this->db->table('cost_centres')->where('cost_centre_id', (int) $existing['cost_centre_id'])->update($payload);

            return (int) $existing['cost_centre_id'];
        }

        $payload['created_at'] = date('Y-m-d H:i:s');
        $inserted = $this->db->table('cost_centres')->insert($payload);
        if (! $inserted) {
            return false;
        }

        $id = (int) $this->db->insertID();
        $this->audit($organizationId, $actorId, 'cost_centre_created', 'cost_centre', $id, null, $payload);

        return $id;
    }

    public function getBudgets(int $organizationId, ?int $fiscalYear = null): array
    {
        if (! $this->db->tableExists('budgets')) {
            return [];
        }

        $builder = $this->db->table('budgets AS b')
            ->select('b.*, d.name AS department_name, cc.code AS cost_centre_code, cc.name AS cost_centre_name')
            ->join('departments AS d', 'd.department_id = b.department_id', 'left')
            ->join('cost_centres AS cc', 'cc.cost_centre_id = b.cost_centre_id', 'left')
            ->where('b.organization_id', $organizationId);
        if ($fiscalYear !== null) {
            $builder->where('b.fiscal_year', $fiscalYear);
        }

        $budgets = $builder->orderBy('b.fiscal_year', 'DESC')->orderBy('b.budget_id', 'DESC')->get()->getResultArray();
        foreach ($budgets as &$b) {
            $b['lines'] = $this->db->table('budget_lines AS bl')
                ->select('bl.*, coa.account_code, coa.account_name')
                ->join('chart_of_accounts AS coa', 'coa.account_id = bl.account_id', 'left')
                ->where('bl.budget_id', (int) $b['budget_id'])
                ->get()
                ->getResultArray();
            $b['total_committed'] = array_sum(array_map(static fn (array $l): float => (float) $l['committed_amount'], $b['lines']));
            $b['total_spent'] = array_sum(array_map(static fn (array $l): float => (float) $l['spent_amount'], $b['lines']));
            $b['remaining'] = round((float) $b['total_allocated'] - $b['total_committed'] - $b['total_spent'], 2);
        }
        unset($b);

        return $budgets;
    }

    public function createBudget(int $organizationId, int $actorId, array $data): int|false
    {
        if (! $this->db->tableExists('budgets') || ! $this->db->tableExists('budget_lines')) {
            return false;
        }

        $code = strtoupper(trim((string) ($data['budget_code'] ?? ('BDG-' . date('YmdHis')))));
        $name = trim((string) ($data['name'] ?? ''));
        $allocated = round((float) ($data['allocated_amount'] ?? 0), 4);
        $fy = (int) ($data['fiscal_year'] ?? date('Y'));
        if ($name === '' || $allocated <= 0) {
            return false;
        }

        $deptId = ! empty($data['department_id']) ? (int) $data['department_id'] : null;
        $ccId = ! empty($data['cost_centre_id']) ? (int) $data['cost_centre_id'] : null;
        $accountId = ! empty($data['account_id']) ? (int) $data['account_id'] : null;
        $now = date('Y-m-d H:i:s');

        $this->db->transStart();
        $this->db->table('budgets')->insert([
            'organization_id' => $organizationId,
            'budget_code'     => mb_substr($code, 0, 40),
            'name'            => mb_substr($name, 0, 150),
            'fiscal_year'     => $fy,
            'start_date'      => trim((string) ($data['start_date'] ?? '')) ?: sprintf('%04d-01-01', $fy),
            'end_date'        => trim((string) ($data['end_date'] ?? '')) ?: sprintf('%04d-12-31', $fy),
            'department_id'   => $deptId,
            'cost_centre_id'  => $ccId,
            'currency_code'   => strtoupper(trim((string) ($data['currency_code'] ?? 'USD'))) ?: 'USD',
            'total_allocated' => $allocated,
            'status'          => 'approved',
            'approved_by'     => $actorId,
            'approved_at'     => $now,
            'created_by'      => $actorId,
            'created_at'      => $now,
        ]);
        $budgetId = (int) $this->db->insertID();
        $this->db->table('budget_lines')->insert([
            'organization_id'       => $organizationId,
            'budget_id'             => $budgetId,
            'account_id'            => $accountId,
            'department_id'         => $deptId,
            'cost_centre_id'        => $ccId,
            'allocated_amount'      => $allocated,
            'committed_amount'      => 0,
            'spent_amount'          => 0,
            'warning_threshold_pct' => max(1, min(100, (int) ($data['warning_threshold_pct'] ?? 80))),
            'block_overrun'         => array_key_exists('block_overrun', $data) ? (! empty($data['block_overrun']) ? 1 : 0) : 1,
            'created_at'            => $now,
        ]);
        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            return false;
        }

        $this->audit($organizationId, $actorId, 'budget_created', 'budget', $budgetId, null, ['code' => $code, 'allocated' => $allocated]);

        return $budgetId;
    }

    public function verifyBudget(int $organizationId, string $date, ?int $departmentId, ?int $costCentreId, ?int $accountId, float $amount): array
    {
        $result = [
            'has_budget' => false,
            'within'     => true,
            'blocked'    => false,
            'allocated'  => 0.0,
            'committed'  => 0.0,
            'spent'      => 0.0,
            'available'  => 0.0,
            'note'       => 'No active budget restriction configured.',
        ];

        if (! $this->db->tableExists('budgets') || ! $this->db->tableExists('budget_lines')) {
            return $result;
        }

        $builder = $this->db->table('budget_lines AS bl')
            ->select('bl.*, b.budget_code, b.name AS budget_name')
            ->join('budgets AS b', 'b.budget_id = bl.budget_id')
            ->where('b.organization_id', $organizationId)
            ->where('b.status', 'approved')
            ->where('b.start_date <=', $date)
            ->where('b.end_date >=', $date);

        if ($costCentreId !== null && $costCentreId > 0) {
            $builder->where('bl.cost_centre_id', $costCentreId);
        } elseif ($departmentId !== null && $departmentId > 0) {
            $builder->where('bl.department_id', $departmentId);
        } else {
            return $result;
        }

        if ($accountId !== null && $accountId > 0) {
            $builder->groupStart()
                ->where('bl.account_id', $accountId)
                ->orWhere('bl.account_id IS NULL', null, false)
            ->groupEnd();
        }

        $line = $builder->orderBy('bl.account_id IS NULL', 'ASC', false)->get()->getRowArray();
        if ($line === null) {
            return $result;
        }

        $allocated = (float) $line['allocated_amount'];
        $committed = (float) $line['committed_amount'];
        $spent     = (float) $line['spent_amount'];
        $available = round($allocated - $committed - $spent, 4);
        $within    = ($amount <= $available + 0.001);
        $blocked   = ! $within && ! empty($line['block_overrun']);

        return [
            'has_budget'     => true,
            'budget_line_id' => (int) $line['budget_line_id'],
            'budget_code'    => $line['budget_code'],
            'within'         => $within,
            'blocked'        => $blocked,
            'allocated'      => $allocated,
            'committed'      => $committed,
            'spent'          => $spent,
            'available'      => $available,
            'note'           => sprintf('%s: Available %s vs requested %s', $line['budget_code'], number_format($available, 2), number_format($amount, 2)),
        ];
    }

    public function getDepartmentalExpenditure(int $organizationId, string $startDate, string $endDate): array
    {
        if (! $this->db->tableExists('departments')) {
            return [];
        }

        $depts = $this->db->table('departments')->where('organization_id', $organizationId)->orderBy('name', 'ASC')->get()->getResultArray();
        $rows = [];
        foreach ($depts as $dept) {
            $deptId = (int) $dept['department_id'];
            $exp = $this->db->table('expenses')
                ->selectSum('amount', 'total_exp')
                ->where('deleted', 0)
                ->where('organization_id', $organizationId)
                ->where('department_id', $deptId)
                ->where('DATE(date) >=', $startDate)
                ->where('DATE(date) <=', $endDate)
                ->get()
                ->getRowArray();

            $glExp = 0.0;
            if ($this->db->fieldExists('department_id', 'journal_entry_lines')) {
                $glRow = $this->db->table('journal_entry_lines AS jel')
                    ->select('IFNULL(SUM(jel.base_debit - jel.base_credit), 0) AS gl_net', false)
                    ->join('journal_entries AS je', 'je.journal_entry_id = jel.journal_entry_id')
                    ->join('chart_of_accounts AS coa', 'coa.account_id = jel.account_id')
                    ->where('je.status', 'posted')
                    ->where('jel.department_id', $deptId)
                    ->where('coa.account_type', 'expense')
                    ->where('je.entry_date >=', $startDate)
                    ->where('je.entry_date <=', $endDate)
                    ->get()
                    ->getRowArray();
                $glExp = (float) ($glRow['gl_net'] ?? 0);
            }

            $rows[] = [
                'department_id'   => $deptId,
                'department_name' => $dept['name'],
                'expense_total'   => round((float) ($exp['total_exp'] ?? 0), 2),
                'gl_expenditure'  => round($glExp, 2),
            ];
        }

        return $rows;
    }

    public function getCashBankAccounts(int $organizationId): array
    {
        if (! $this->db->tableExists('cash_bank_accounts')) {
            return [];
        }

        $this->ensureDefaultCashBankAccounts($organizationId);

        return $this->db->table('cash_bank_accounts AS cba')
            ->select('cba.*, coa.account_code AS gl_code, coa.account_name AS gl_name, p.first_name AS cust_first, p.last_name AS cust_last')
            ->join('chart_of_accounts AS coa', 'coa.account_id = cba.gl_account_id', 'left')
            ->join('people AS p', 'p.person_id = cba.custodian_id', 'left')
            ->where('cba.organization_id', $organizationId)
            ->orderBy('cba.account_type', 'ASC')
            ->orderBy('cba.account_code', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function saveCashBankAccount(int $organizationId, int $actorId, array $data): int|false
    {
        if (! $this->db->tableExists('cash_bank_accounts')) {
            return false;
        }

        $code = strtoupper(trim((string) ($data['account_code'] ?? '')));
        $name = trim((string) ($data['account_name'] ?? ''));
        $type = trim((string) ($data['account_type'] ?? 'bank'));
        $opening = round((float) ($data['opening_balance'] ?? 0), 4);
        if ($code === '' || $name === '' || ! in_array($type, ['bank', 'cash', 'petty_cash', 'mobile_money'], true)) {
            return false;
        }

        $glId = ! empty($data['gl_account_id']) ? (int) $data['gl_account_id'] : match ($type) {
            'petty_cash' => $this->posting->ensureAccount($organizationId, '1020', 'Petty Cash Imprest Fund', 'asset', 'debit', 'petty_cash'),
            'cash'       => $this->posting->ensureAccount($organizationId, '1000', 'Cash on Hand', 'asset', 'debit', 'cash'),
            default      => $this->posting->ensureAccount($organizationId, '1010', 'Bank & Digital Accounts', 'asset', 'debit', 'bank'),
        };

        $now = date('Y-m-d H:i:s');
        $inserted = $this->db->table('cash_bank_accounts')->insert([
            'organization_id' => $organizationId,
            'account_code'    => mb_substr($code, 0, 30),
            'account_name'    => mb_substr($name, 0, 150),
            'account_type'    => $type,
            'gl_account_id'   => $glId,
            'bank_name'       => trim((string) ($data['bank_name'] ?? '')) ?: null,
            'account_number'  => trim((string) ($data['account_number'] ?? '')) ?: null,
            'iban_swift'      => trim((string) ($data['iban_swift'] ?? '')) ?: null,
            'currency_code'   => strtoupper(trim((string) ($data['currency_code'] ?? 'USD'))) ?: 'USD',
            'opening_balance' => $opening,
            'current_balance' => $opening,
            'custodian_id'    => ! empty($data['custodian_id']) ? (int) $data['custodian_id'] : null,
            'imprest_limit'   => isset($data['imprest_limit']) && $data['imprest_limit'] !== '' ? (float) $data['imprest_limit'] : null,
            'is_active'       => 1,
            'created_at'      => $now,
        ]);

        if (! $inserted) {
            return false;
        }
        $id = (int) $this->db->insertID();
        $this->audit($organizationId, $actorId, 'cash_bank_account_created', 'cash_bank_account', $id, null, ['code' => $code, 'type' => $type]);

        return $id;
    }

    public function postInternalTransfer(int $organizationId, int $fromCashAccountId, int $toCashAccountId, float $amount, string $date, string $reference, int $actorId): int
    {
        if ($fromCashAccountId === $toCashAccountId || $amount <= 0) {
            return -1;
        }

        $from = $this->db->table('cash_bank_accounts')->where('organization_id', $organizationId)->where('cash_account_id', $fromCashAccountId)->get()->getRowArray();
        $to   = $this->db->table('cash_bank_accounts')->where('organization_id', $organizationId)->where('cash_account_id', $toCashAccountId)->get()->getRowArray();
        if ($from === null || $to === null || empty($from['gl_account_id']) || empty($to['gl_account_id'])) {
            return -1;
        }

        $jeId = $this->posting->postBalancedJournal([
            'organization_id' => $organizationId,
            'entry_date'      => $date,
            'description'     => 'Treasury Transfer: ' . $from['account_name'] . ' -> ' . $to['account_name'],
            'reference'       => $reference !== '' ? $reference : ('TRF-' . date('YmdHis')),
            'entry_type'      => 'standard',
            'source_type'     => 'bank_transfer',
            'source_id'       => $fromCashAccountId,
            'created_by'      => $actorId,
            'lines'           => [
                ['account_id' => (int) $to['gl_account_id'], 'debit' => $amount, 'credit' => 0, 'memo' => 'Transfer in from ' . $from['account_code']],
                ['account_id' => (int) $from['gl_account_id'], 'debit' => 0, 'credit' => $amount, 'memo' => 'Transfer out to ' . $to['account_code']],
            ],
        ]);

        if ($jeId > 0) {
            $this->posting->adjustCashBankBalance($fromCashAccountId, -$amount);
            $this->posting->adjustCashBankBalance($toCashAccountId, $amount);
            $this->audit($organizationId, $actorId, 'internal_funds_transfer', 'journal_entry', $jeId, null, ['amount' => $amount]);
        }

        return $jeId;
    }

    public function createBankReconciliation(int $organizationId, int $cashAccountId, string $statementDate, string $reference, float $endingBalance, int $actorId): int|false
    {
        if (! $this->db->tableExists('bank_reconciliations') || $endingBalance === 0.0 && $reference === '') {
            return false;
        }

        $ca = $this->db->table('cash_bank_accounts')->where('organization_id', $organizationId)->where('cash_account_id', $cashAccountId)->get()->getRowArray();
        if ($ca === null) {
            return false;
        }

        $bookBalance = round((float) $ca['current_balance'], 4);
        $inserted = $this->db->table('bank_reconciliations')->insert([
            'organization_id'          => $organizationId,
            'cash_account_id'          => $cashAccountId,
            'statement_reference'      => $reference !== '' ? mb_substr($reference, 0, 64) : ('STMT-' . str_replace('-', '', $statementDate)),
            'statement_date'           => $statementDate,
            'opening_balance'          => (float) $ca['opening_balance'],
            'statement_ending_balance' => round($endingBalance, 4),
            'book_balance'             => $bookBalance,
            'cleared_balance'          => 0,
            'variance'                 => round($endingBalance - $bookBalance, 4),
            'status'                   => 'in_progress',
            'created_at'               => date('Y-m-d H:i:s'),
        ]);

        return $inserted ? (int) $this->db->insertID() : false;
    }

    public function addBankStatementLine(int $organizationId, int $reconciliationId, array $data): int|false
    {
        if (! $this->db->tableExists('bank_statement_lines')) {
            return false;
        }

        $recon = $this->db->table('bank_reconciliations')->where('organization_id', $organizationId)->where('reconciliation_id', $reconciliationId)->get()->getRowArray();
        if ($recon === null || $recon['status'] === 'approved') {
            return false;
        }

        $deposit = round(max(0.0, (float) ($data['deposit_amount'] ?? 0)), 4);
        $withdrawal = round(max(0.0, (float) ($data['withdrawal_amount'] ?? 0)), 4);
        $desc = trim((string) ($data['description'] ?? ''));
        if ($desc === '' || ($deposit <= 0 && $withdrawal <= 0)) {
            return false;
        }

        $inserted = $this->db->table('bank_statement_lines')->insert([
            'organization_id'   => $organizationId,
            'reconciliation_id' => $reconciliationId,
            'cash_account_id'   => (int) $recon['cash_account_id'],
            'txn_date'          => trim((string) ($data['txn_date'] ?? '')) ?: $recon['statement_date'],
            'reference'         => trim((string) ($data['reference'] ?? '')) ?: null,
            'description'       => mb_substr($desc, 0, 255),
            'deposit_amount'    => $deposit,
            'withdrawal_amount' => $withdrawal,
            'match_status'      => 'unmatched',
            'created_at'        => date('Y-m-d H:i:s'),
        ]);

        return $inserted ? (int) $this->db->insertID() : false;
    }

    public function matchStatementLine(int $organizationId, int $statementLineId, int $journalEntryId, int $actorId): bool
    {
        $line = $this->db->table('bank_statement_lines')->where('organization_id', $organizationId)->where('statement_line_id', $statementLineId)->get()->getRowArray();
        $je   = $this->db->table('journal_entries')->where('journal_entry_id', $journalEntryId)->where('status', 'posted')->get()->getRowArray();
        if ($line === null || $je === null) {
            return false;
        }

        $this->db->table('bank_statement_lines')->where('statement_line_id', $statementLineId)->update([
            'matched_journal_entry_id' => $journalEntryId,
            'match_status'             => 'matched',
            'matched_by'               => $actorId,
            'matched_at'               => date('Y-m-d H:i:s'),
        ]);

        $this->recalculateReconciliation((int) $line['reconciliation_id']);

        return true;
    }

    public function finalizeBankReconciliation(int $organizationId, int $reconciliationId, int $actorId): bool
    {
        $recon = $this->db->table('bank_reconciliations')->where('organization_id', $organizationId)->where('reconciliation_id', $reconciliationId)->get()->getRowArray();
        if ($recon === null) {
            return false;
        }

        $this->recalculateReconciliation($reconciliationId);
        $updatedRecon = $this->db->table('bank_reconciliations')->where('reconciliation_id', $reconciliationId)->get()->getRowArray();

        $this->db->table('bank_reconciliations')->where('reconciliation_id', $reconciliationId)->update([
            'status'        => abs((float) $updatedRecon['variance']) <= 0.01 ? 'approved' : 'reconciled',
            'reconciled_by' => $actorId,
            'reconciled_at' => date('Y-m-d H:i:s'),
            'approved_by'   => abs((float) $updatedRecon['variance']) <= 0.01 ? $actorId : null,
            'approved_at'   => abs((float) $updatedRecon['variance']) <= 0.01 ? date('Y-m-d H:i:s') : null,
        ]);

        $this->audit($organizationId, $actorId, 'bank_reconciliation_finalized', 'bank_reconciliation', $reconciliationId, null, ['variance' => $updatedRecon['variance']]);

        return true;
    }

    public function getBankReconciliations(int $organizationId): array
    {
        if (! $this->db->tableExists('bank_reconciliations')) {
            return [];
        }

        $rows = $this->db->table('bank_reconciliations AS r')
            ->select('r.*, c.account_code, c.account_name, c.bank_name')
            ->join('cash_bank_accounts AS c', 'c.cash_account_id = r.cash_account_id', 'left')
            ->where('r.organization_id', $organizationId)
            ->orderBy('r.statement_date', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($rows as &$r) {
            $r['lines'] = $this->db->table('bank_statement_lines AS bsl')
                ->select('bsl.*, je.entry_number')
                ->join('journal_entries AS je', 'je.journal_entry_id = bsl.matched_journal_entry_id', 'left')
                ->where('bsl.reconciliation_id', (int) $r['reconciliation_id'])
                ->orderBy('bsl.txn_date', 'ASC')
                ->get()
                ->getResultArray();
        }
        unset($r);

        return $rows;
    }

    public function getPettyCashVouchers(int $organizationId): array
    {
        if (! $this->db->tableExists('petty_cash_vouchers')) {
            return [];
        }

        return $this->db->table('petty_cash_vouchers AS v')
            ->select('v.*, c.account_name AS fund_name, d.name AS department_name, cc.code AS cost_centre_code, rp.first_name AS req_first, rp.last_name AS req_last')
            ->join('cash_bank_accounts AS c', 'c.cash_account_id = v.cash_account_id', 'left')
            ->join('departments AS d', 'd.department_id = v.department_id', 'left')
            ->join('cost_centres AS cc', 'cc.cost_centre_id = v.cost_centre_id', 'left')
            ->join('people AS rp', 'rp.person_id = v.requested_by', 'left')
            ->where('v.organization_id', $organizationId)
            ->orderBy('v.voucher_id', 'DESC')
            ->get()
            ->getResultArray();
    }

    public function createPettyCashVoucher(int $organizationId, int $actorId, array $data): int|false
    {
        if (! $this->db->tableExists('petty_cash_vouchers')) {
            return false;
        }

        $cashAccountId = (int) ($data['cash_account_id'] ?? 0);
        $amount = round((float) ($data['amount'] ?? 0), 4);
        $payee = trim((string) ($data['payee_name'] ?? ''));
        $purpose = trim((string) ($data['purpose'] ?? ''));
        $type = trim((string) ($data['voucher_type'] ?? 'disbursement'));
        if ($cashAccountId < 1 || $amount <= 0 || $payee === '' || $purpose === '' || ! in_array($type, ['disbursement', 'replenishment'], true)) {
            return false;
        }

        $number = 'PCV-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
        $inserted = $this->db->table('petty_cash_vouchers')->insert([
            'organization_id'    => $organizationId,
            'voucher_number'     => $number,
            'cash_account_id'    => $cashAccountId,
            'voucher_type'       => $type,
            'voucher_date'       => trim((string) ($data['voucher_date'] ?? '')) ?: date('Y-m-d'),
            'payee_name'         => mb_substr($payee, 0, 150),
            'department_id'      => ! empty($data['department_id']) ? (int) $data['department_id'] : null,
            'cost_centre_id'     => ! empty($data['cost_centre_id']) ? (int) $data['cost_centre_id'] : null,
            'expense_account_id' => ! empty($data['expense_account_id']) ? (int) $data['expense_account_id'] : null,
            'amount'             => $amount,
            'purpose'            => mb_substr($purpose, 0, 255),
            'receipt_reference'  => trim((string) ($data['receipt_reference'] ?? '')) ?: null,
            'status'             => 'pending_approval',
            'requested_by'       => $actorId,
            'created_at'         => date('Y-m-d H:i:s'),
        ]);

        return $inserted ? (int) $this->db->insertID() : false;
    }

    public function approveAndDisbursePettyCash(int $organizationId, int $voucherId, int $approverId): array
    {
        if (! $this->db->tableExists('petty_cash_vouchers')) {
            return ['success' => false, 'message' => 'Petty cash module unavailable.'];
        }

        $voucher = $this->db->table('petty_cash_vouchers')->where('organization_id', $organizationId)->where('voucher_id', $voucherId)->get()->getRowArray();
        if ($voucher === null || $voucher['status'] !== 'pending_approval') {
            return ['success' => false, 'message' => 'Voucher not pending approval.'];
        }
        if ((int) $voucher['requested_by'] === $approverId) {
            return ['success' => false, 'message' => 'Segregation of duties: requester cannot approve own petty cash voucher.'];
        }

        $amount = round((float) $voucher['amount'], 4);
        if ($voucher['voucher_type'] === 'disbursement') {
            $budgetCheck = $this->verifyBudget(
                $organizationId,
                $voucher['voucher_date'],
                ! empty($voucher['department_id']) ? (int) $voucher['department_id'] : null,
                ! empty($voucher['cost_centre_id']) ? (int) $voucher['cost_centre_id'] : null,
                ! empty($voucher['expense_account_id']) ? (int) $voucher['expense_account_id'] : null,
                $amount,
            );
            if ($budgetCheck['blocked']) {
                return ['success' => false, 'message' => 'Budget exceeded: ' . $budgetCheck['note']];
            }
        }

        $fund = $this->db->table('cash_bank_accounts')->where('cash_account_id', (int) $voucher['cash_account_id'])->get()->getRowArray();
        $fundGlId = ! empty($fund['gl_account_id'])
            ? (int) $fund['gl_account_id']
            : $this->posting->ensureAccount($organizationId, '1020', 'Petty Cash Imprest Fund', 'asset', 'debit', 'petty_cash');

        if ($voucher['voucher_type'] === 'replenishment') {
            $bankGlId = $this->posting->ensureAccount($organizationId, '1010', 'Bank & Digital Accounts', 'asset', 'debit', 'bank');
            $lines = [
                ['account_id' => $fundGlId, 'debit' => $amount, 'credit' => 0, 'memo' => 'Petty cash replenishment ' . $voucher['voucher_number']],
                ['account_id' => $bankGlId, 'debit' => 0, 'credit' => $amount, 'memo' => 'Imprest funding ' . $voucher['voucher_number']],
            ];
            $balanceDelta = $amount;
        } else {
            $expGlId = ! empty($voucher['expense_account_id'])
                ? (int) $voucher['expense_account_id']
                : $this->posting->ensureAccount($organizationId, '6000', 'Operating Expenses', 'expense', 'debit');
            $lines = [
                [
                    'account_id'     => $expGlId,
                    'debit'          => $amount,
                    'credit'         => 0,
                    'memo'           => $voucher['purpose'],
                    'department_id'  => $voucher['department_id'],
                    'cost_centre_id' => $voucher['cost_centre_id'],
                ],
                ['account_id' => $fundGlId, 'debit' => 0, 'credit' => $amount, 'memo' => 'Petty cash payout ' . $voucher['voucher_number']],
            ];
            $balanceDelta = -$amount;
        }

        $jeId = $this->posting->postBalancedJournal([
            'organization_id' => $organizationId,
            'entry_date'      => $voucher['voucher_date'],
            'description'     => 'Petty Cash ' . $voucher['voucher_number'] . ' (' . $voucher['payee_name'] . ')',
            'reference'       => $voucher['voucher_number'],
            'entry_type'      => 'auto_expense',
            'source_type'     => 'petty_cash',
            'source_id'       => $voucherId,
            'department_id'   => $voucher['department_id'],
            'cost_centre_id'  => $voucher['cost_centre_id'],
            'created_by'      => $approverId,
            'lines'           => $lines,
        ]);

        if ($jeId < 1) {
            return ['success' => false, 'message' => 'Failed to post petty cash journal entry (check period lock).'];
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('petty_cash_vouchers')->where('voucher_id', $voucherId)->update([
            'status'           => 'disbursed',
            'approved_by'      => $approverId,
            'approved_at'      => $now,
            'disbursed_by'     => $approverId,
            'disbursed_at'     => $now,
            'journal_entry_id' => $jeId,
        ]);

        $this->posting->adjustCashBankBalance((int) $voucher['cash_account_id'], $balanceDelta);
        if ($voucher['voucher_type'] === 'disbursement') {
            $this->posting->recordBudgetSpend(
                $organizationId,
                $voucher['voucher_date'],
                ! empty($voucher['department_id']) ? (int) $voucher['department_id'] : null,
                ! empty($voucher['cost_centre_id']) ? (int) $voucher['cost_centre_id'] : null,
                ! empty($voucher['expense_account_id']) ? (int) $voucher['expense_account_id'] : null,
                $amount,
            );
        }

        $this->audit($organizationId, $approverId, 'petty_cash_disbursed', 'petty_cash_voucher', $voucherId, null, ['journal_entry_id' => $jeId, 'amount' => $amount]);

        return ['success' => true, 'journal_entry_id' => $jeId];
    }

    public function saveSpendingLimitPolicy(int $organizationId, int $actorId, array $data): int|false
    {
        if (! $this->db->tableExists('spending_limit_policies')) {
            return false;
        }

        $name = trim((string) ($data['name'] ?? ''));
        $singleLimit = max(0.0, (float) ($data['single_txn_limit'] ?? 0));
        if ($name === '' || $singleLimit <= 0) {
            return false;
        }

        $inserted = $this->db->table('spending_limit_policies')->insert([
            'organization_id'         => $organizationId,
            'name'                    => mb_substr($name, 0, 150),
            'scope_type'              => trim((string) ($data['scope_type'] ?? 'global')) ?: 'global',
            'department_id'           => ! empty($data['department_id']) ? (int) $data['department_id'] : null,
            'cost_centre_id'          => ! empty($data['cost_centre_id']) ? (int) $data['cost_centre_id'] : null,
            'transaction_type'        => trim((string) ($data['transaction_type'] ?? 'all')) ?: 'all',
            'single_txn_limit'        => round($singleLimit, 4),
            'daily_limit'             => isset($data['daily_limit']) && $data['daily_limit'] !== '' ? round((float) $data['daily_limit'], 4) : null,
            'monthly_limit'           => isset($data['monthly_limit']) && $data['monthly_limit'] !== '' ? round((float) $data['monthly_limit'], 4) : null,
            'requires_approval_above' => round((float) ($data['requires_approval_above'] ?? $singleLimit), 4),
            'approver_employee_id'    => ! empty($data['approver_employee_id']) ? (int) $data['approver_employee_id'] : null,
            'is_active'               => 1,
            'created_by'              => $actorId,
            'created_at'              => date('Y-m-d H:i:s'),
        ]);

        if (! $inserted) {
            return false;
        }
        $id = (int) $this->db->insertID();
        $this->audit($organizationId, $actorId, 'spending_limit_created', 'spending_limit_policy', $id, null, ['name' => $name, 'single_txn_limit' => $singleLimit]);

        return $id;
    }

    public function evaluateSpendingLimit(int $organizationId, string $txnType, ?int $departmentId, float $amount): array
    {
        if (! $this->db->tableExists('spending_limit_policies')) {
            return ['within' => true, 'requires_approval' => false, 'note' => 'No spending limits active.'];
        }

        $builder = $this->db->table('spending_limit_policies')
            ->where('organization_id', $organizationId)
            ->where('is_active', 1)
            ->groupStart()
                ->where('transaction_type', $txnType)
                ->orWhere('transaction_type', 'all')
            ->groupEnd();

        if ($departmentId !== null && $departmentId > 0) {
            $builder->groupStart()
                ->where('department_id', $departmentId)
                ->orWhere('department_id IS NULL', null, false)
            ->groupEnd();
        } else {
            $builder->where('department_id IS NULL', null, false);
        }

        $policies = $builder->orderBy('single_txn_limit', 'ASC')->get()->getResultArray();
        if ($policies === []) {
            return ['within' => true, 'requires_approval' => false, 'note' => 'No spending limits active.'];
        }

        foreach ($policies as $pol) {
            $single = (float) $pol['single_txn_limit'];
            $threshold = (float) $pol['requires_approval_above'];
            if ($amount > $single) {
                return [
                    'within'            => false,
                    'requires_approval' => true,
                    'policy_name'       => $pol['name'],
                    'note'              => sprintf('Exceeds "%s" single limit (%s)', $pol['name'], number_format($single, 2)),
                ];
            }
            if ($threshold > 0 && $amount > $threshold) {
                return [
                    'within'            => true,
                    'requires_approval' => true,
                    'policy_name'       => $pol['name'],
                    'note'              => sprintf('Requires authorization under "%s" (> %s)', $pol['name'], number_format($threshold, 2)),
                ];
            }
        }

        return ['within' => true, 'requires_approval' => false, 'note' => 'Within spending policy limit.'];
    }

    public function requestPaymentAuthorization(int $organizationId, int $actorId, array $data): array
    {
        if (! $this->db->tableExists('payment_authorizations')) {
            return ['success' => false, 'message' => 'Payment authorizations unavailable.'];
        }

        $amount = round((float) ($data['amount'] ?? 0), 4);
        $desc = trim((string) ($data['description'] ?? ''));
        if ($amount <= 0 || $desc === '') {
            return ['success' => false, 'message' => 'Positive amount and description are required.'];
        }

        $deptId = ! empty($data['department_id']) ? (int) $data['department_id'] : null;
        $ccId = ! empty($data['cost_centre_id']) ? (int) $data['cost_centre_id'] : null;
        $accId = ! empty($data['account_id']) ? (int) $data['account_id'] : null;
        $sourceType = trim((string) ($data['source_type'] ?? 'manual_disbursement')) ?: 'manual_disbursement';

        $budgetCheck = $this->verifyBudget($organizationId, date('Y-m-d'), $deptId, $ccId, $accId, $amount);
        if ($budgetCheck['blocked']) {
            return ['success' => false, 'message' => 'Payment blocked by budget control: ' . $budgetCheck['note']];
        }

        $limitCheck = $this->evaluateSpendingLimit($organizationId, 'ap_payment', $deptId, $amount);
        $now = date('Y-m-d H:i:s');
        $authNumber = 'PA-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));

        $this->db->table('payment_authorizations')->insert([
            'organization_id'    => $organizationId,
            'auth_number'        => $authNumber,
            'source_type'        => $sourceType,
            'source_id'          => ! empty($data['source_id']) ? (int) $data['source_id'] : null,
            'supplier_id'        => ! empty($data['supplier_id']) ? (int) $data['supplier_id'] : null,
            'customer_id'        => ! empty($data['customer_id']) ? (int) $data['customer_id'] : null,
            'department_id'      => $deptId,
            'cost_centre_id'     => $ccId,
            'account_id'         => $accId,
            'cash_account_id'    => ! empty($data['cash_account_id']) ? (int) $data['cash_account_id'] : null,
            'amount'             => $amount,
            'currency_code'      => strtoupper(trim((string) ($data['currency_code'] ?? 'USD'))) ?: 'USD',
            'payment_method'     => trim((string) ($data['payment_method'] ?? 'Bank Transfer')) ?: 'Bank Transfer',
            'description'        => mb_substr($desc, 0, 255),
            'budget_verified'    => $budgetCheck['has_budget'] ? 1 : 0,
            'budget_check_note'  => $budgetCheck['note'],
            'limit_check_passed' => $limitCheck['within'] ? 1 : 0,
            'limit_check_note'   => $limitCheck['note'],
            'status'             => 'pending_approval',
            'requested_by'       => $actorId,
            'requested_at'       => $now,
            'created_at'         => $now,
        ]);

        $authId = (int) $this->db->insertID();
        $this->audit($organizationId, $actorId, 'payment_authorization_requested', 'payment_authorization', $authId, null, [
            'auth_number' => $authNumber,
            'amount'      => $amount,
        ]);

        return ['success' => true, 'authorization_id' => $authId, 'auth_number' => $authNumber];
    }

    public function decidePaymentAuthorization(int $organizationId, int $authorizationId, string $decision, int $approverId, ?string $reason = null): array
    {
        $auth = $this->db->table('payment_authorizations')
            ->where('organization_id', $organizationId)
            ->where('authorization_id', $authorizationId)
            ->get()
            ->getRowArray();
        if ($auth === null || $auth['status'] !== 'pending_approval') {
            return ['success' => false, 'message' => 'Authorization not pending.'];
        }
        if ((int) $auth['requested_by'] === $approverId) {
            return ['success' => false, 'message' => 'Segregation of duties: requester cannot approve their own payment authorization.'];
        }

        $now = date('Y-m-d H:i:s');
        if ($decision === 'rejected') {
            $this->db->table('payment_authorizations')->where('authorization_id', $authorizationId)->update([
                'status'           => 'rejected',
                'approved_by'      => $approverId,
                'approved_at'      => $now,
                'rejection_reason' => trim((string) $reason) ?: 'Rejected by financial controller',
            ]);
            $this->audit($organizationId, $approverId, 'payment_authorization_rejected', 'payment_authorization', $authorizationId, null, ['reason' => $reason]);

            return ['success' => true];
        }

        $this->db->table('payment_authorizations')->where('authorization_id', $authorizationId)->update([
            'status'      => 'approved',
            'approved_by' => $approverId,
            'approved_at' => $now,
        ]);
        $this->audit($organizationId, $approverId, 'payment_authorization_approved', 'payment_authorization', $authorizationId);

        return ['success' => true];
    }

    public function executePaymentAuthorization(int $organizationId, int $authorizationId, int $executorId): array
    {
        $auth = $this->db->table('payment_authorizations')
            ->where('organization_id', $organizationId)
            ->where('authorization_id', $authorizationId)
            ->get()
            ->getRowArray();
        if ($auth === null || $auth['status'] !== 'approved') {
            return ['success' => false, 'message' => 'Authorization must be approved before execution.'];
        }

        $amount = round((float) $auth['amount'], 4);
        $jeId = -1;

        if ($auth['source_type'] === 'po_invoice' && ! empty($auth['source_id'])) {
            $ok = model(PurchaseOrder::class)->addPayment(
                (int) $auth['source_id'],
                $amount,
                date('Y-m-d'),
                (string) $auth['payment_method'],
                (string) $auth['auth_number'],
                $executorId,
            );
            if (! $ok) {
                return ['success' => false, 'message' => 'Unable to apply authorized payment to supplier bill.'];
            }
            $latestJe = $this->db->table('journal_entries')->orderBy('journal_entry_id', 'DESC')->get(1)->getRowArray();
            $jeId = (int) ($latestJe['journal_entry_id'] ?? -1);
        } elseif ($auth['source_type'] === 'ap_schedule' && ! empty($auth['source_id']) && $this->db->tableExists('supplier_payment_schedules')) {
            $schedule = $this->db->table('supplier_payment_schedules')->where('schedule_id', (int) $auth['source_id'])->get()->getRowArray();
            if ($schedule !== null && ! empty($schedule['po_invoice_id'])) {
                $ok = model(PurchaseOrder::class)->addPayment(
                    (int) $schedule['po_invoice_id'],
                    $amount,
                    date('Y-m-d'),
                    (string) $auth['payment_method'],
                    (string) $auth['auth_number'],
                    $executorId,
                );
                if ($ok) {
                    $latestJe = $this->db->table('journal_entries')->orderBy('journal_entry_id', 'DESC')->get(1)->getRowArray();
                    $jeId = (int) ($latestJe['journal_entry_id'] ?? -1);
                    $this->db->table('supplier_payment_schedules')->where('schedule_id', (int) $schedule['schedule_id'])->update([
                        'status'           => 'paid',
                        'authorized_by'    => $auth['approved_by'],
                        'authorized_at'    => $auth['approved_at'],
                        'paid_at'          => date('Y-m-d H:i:s'),
                        'journal_entry_id' => $jeId > 0 ? $jeId : null,
                    ]);
                }
            }
        } elseif ($auth['source_type'] === 'expense' && ! empty($auth['source_id'])) {
            $expenseId = (int) $auth['source_id'];
            $this->db->table('expenses')->where('expense_id', $expenseId)->update(['approval_status' => 'approved']);
            $jeId = $this->posting->postExpense($expenseId, $executorId);
        }

        if ($jeId < 1) {
            $debitId = ! empty($auth['account_id'])
                ? (int) $auth['account_id']
                : (! empty($auth['supplier_id'])
                    ? $this->posting->ensureAccount($organizationId, '2000', 'Accounts Payable', 'liability', 'credit', 'ap')
                    : $this->posting->ensureAccount($organizationId, '6000', 'Operating Expenses', 'expense', 'debit'));

            $bankGlId = $this->posting->ensureAccount($organizationId, '1010', 'Bank & Digital Accounts', 'asset', 'debit', 'bank');
            if (! empty($auth['cash_account_id'])) {
                $ca = $this->db->table('cash_bank_accounts')->where('cash_account_id', (int) $auth['cash_account_id'])->get()->getRowArray();
                if (! empty($ca['gl_account_id'])) {
                    $bankGlId = (int) $ca['gl_account_id'];
                }
            }

            $jeId = $this->posting->postBalancedJournal([
                'organization_id' => $organizationId,
                'entry_date'      => date('Y-m-d'),
                'description'     => 'Authorized Payment ' . $auth['auth_number'] . ' — ' . $auth['description'],
                'reference'       => $auth['auth_number'],
                'entry_type'      => 'auto_ap',
                'source_type'     => 'payment_authorization',
                'source_id'       => $authorizationId,
                'department_id'   => $auth['department_id'],
                'cost_centre_id'  => $auth['cost_centre_id'],
                'created_by'      => $executorId,
                'lines'           => [
                    [
                        'account_id'     => $debitId,
                        'debit'          => $amount,
                        'credit'         => 0,
                        'memo'           => $auth['description'],
                        'party_type'     => ! empty($auth['supplier_id']) ? 'supplier' : null,
                        'party_id'       => ! empty($auth['supplier_id']) ? (int) $auth['supplier_id'] : null,
                        'department_id'  => $auth['department_id'],
                        'cost_centre_id' => $auth['cost_centre_id'],
                    ],
                    ['account_id' => $bankGlId, 'debit' => 0, 'credit' => $amount, 'memo' => 'Disbursement ' . $auth['auth_number']],
                ],
            ]);
            if ($jeId > 0 && ! empty($auth['cash_account_id'])) {
                $this->posting->adjustCashBankBalance((int) $auth['cash_account_id'], -$amount);
            }
        }

        if ($jeId < 1) {
            return ['success' => false, 'message' => 'Failed to post payment to General Ledger.'];
        }

        $this->db->table('payment_authorizations')->where('authorization_id', $authorizationId)->update([
            'status'           => 'executed',
            'executed_by'      => $executorId,
            'executed_at'      => date('Y-m-d H:i:s'),
            'journal_entry_id' => $jeId,
        ]);
        $this->audit($organizationId, $executorId, 'payment_authorization_executed', 'payment_authorization', $authorizationId, null, ['journal_entry_id' => $jeId]);

        return ['success' => true, 'journal_entry_id' => $jeId];
    }

    public function getCustomerStatement(int $organizationId, int $customerId, string $startDate, string $endDate): ?array
    {
        $customer = $this->db->table('customers AS c')
            ->select('c.*, p.first_name, p.last_name, p.email, p.phone_number, p.address_1')
            ->join('people AS p', 'p.person_id = c.person_id')
            ->where('c.person_id', $customerId)
            ->where('c.deleted', 0)
            ->get()
            ->getRowArray();

        if ($customer === null) {
            return null;
        }

        $txns = [];
        $openingBalance = 0.0;

        $salesRows = $this->db->table('sales')
            ->where('customer_id', $customerId)
            ->where('sale_status', COMPLETED)
            ->orderBy('sale_time', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($salesRows as $s) {
            $sDate = substr((string) $s['sale_time'], 0, 10);
            $inv = $this->computeSaleAmounts((int) $s['sale_id']);
            $netCharge = $inv['due'];
            if ($netCharge <= 0.001 && $inv['total'] > 0) {
                $txns_candidate = [
                    'date'        => $sDate,
                    'reference'   => $s['invoice_number'] ?: ('SALE-' . $s['sale_id']),
                    'type'        => 'Sales Invoice',
                    'debit'       => $inv['total'],
                    'credit'      => $inv['paid'],
                    'description' => 'Invoice ' . ($s['invoice_number'] ?: ('#' . $s['sale_id'])),
                ];
            } else {
                $txns_candidate = [
                    'date'        => $sDate,
                    'reference'   => $s['invoice_number'] ?: ('SALE-' . $s['sale_id']),
                    'type'        => 'Sales Invoice',
                    'debit'       => $inv['total'],
                    'credit'      => $inv['paid'],
                    'description' => 'Credit/Partial Invoice ' . ($s['invoice_number'] ?: ('#' . $s['sale_id'])),
                ];
            }

            if ($sDate < $startDate) {
                $openingBalance += ($txns_candidate['debit'] - $txns_candidate['credit']);
            } elseif ($sDate <= $endDate) {
                $txns[] = $txns_candidate;
            }
        }

        if ($this->db->tableExists('payment_receipts')) {
            $receipts = $this->db->table('payment_receipts')
                ->where('customer_id', $customerId)
                ->where('status', 'confirmed')
                ->orderBy('payment_date', 'ASC')
                ->get()
                ->getResultArray();
            foreach ($receipts as $rc) {
                $rDate = substr((string) $rc['payment_date'], 0, 10);
                $amt = (float) $rc['payment_amount'];
                if ($rDate < $startDate) {
                    $openingBalance -= $amt;
                } elseif ($rDate <= $endDate) {
                    $txns[] = [
                        'date'        => $rDate,
                        'reference'   => $rc['receipt_number'],
                        'type'        => 'Payment Receipt',
                        'debit'       => 0.0,
                        'credit'      => $amt,
                        'description' => ($rc['payment_method'] ?? 'Payment') . ' ' . ($rc['transaction_reference'] ?? ''),
                    ];
                }
            }
        }

        if ($this->db->tableExists('credit_notes')) {
            $cns = $this->db->table('credit_notes')
                ->where('customer_id', $customerId)
                ->whereIn('status', ['issued', 'applied', 'settled'])
                ->where('deleted', 0)
                ->get()
                ->getResultArray();
            foreach ($cns as $cn) {
                $cDate = substr((string) $cn['credit_date'], 0, 10);
                $amt = (float) $cn['total'];
                if ($cDate < $startDate) {
                    $openingBalance -= $amt;
                } elseif ($cDate <= $endDate) {
                    $txns[] = [
                        'date'        => $cDate,
                        'reference'   => $cn['credit_note_number'],
                        'type'        => 'Credit Note',
                        'debit'       => 0.0,
                        'credit'      => $amt,
                        'description' => $cn['reason'] ?? 'Credit Note',
                    ];
                }
            }
        }

        usort($txns, static fn (array $a, array $b): int => strcmp($a['date'], $b['date']));
        $running = round($openingBalance, 2);
        foreach ($txns as &$t) {
            $running = round($running + (float) $t['debit'] - (float) $t['credit'], 2);
            $t['balance'] = $running;
        }
        unset($t);

        return [
            'customer'        => $customer,
            'start_date'      => $startDate,
            'end_date'        => $endDate,
            'opening_balance' => round($openingBalance, 2),
            'transactions'    => $txns,
            'closing_balance' => $running,
        ];
    }

    public function getReceivablesDetail(int $organizationId, string $asOfDate): array
    {
        $prefix = $this->db->getPrefix();
        $customers = $this->db->table('customers AS c')
            ->select('c.person_id, c.company_name, c.credit_limit, c.credit_terms_days, p.first_name, p.last_name, p.email, p.phone_number')
            ->join('people AS p', 'p.person_id = c.person_id')
            ->where('c.deleted', 0)
            ->orderBy('p.first_name', 'ASC')
            ->get()
            ->getResultArray();

        $dueRows = $this->db->query("
            SELECT
                s.sale_id,
                s.customer_id,
                s.invoice_number,
                DATE(s.sale_time) AS doc_date,
                DATEDIFF(?, DATE(s.sale_time)) AS age_days,
                SUM(sp.payment_amount) AS due_amount
            FROM {$prefix}sales_payments sp
            JOIN {$prefix}sales s ON s.sale_id = sp.sale_id
            WHERE sp.payment_type = 'Due'
              AND s.sale_status = 0
              AND DATE(s.sale_time) <= ?
            GROUP BY s.sale_id, s.customer_id, s.invoice_number, DATE(s.sale_time)
            HAVING due_amount > 0
        ", [$asOfDate, $asOfDate])->getResultArray();

        $byCustomer = [];
        foreach ($dueRows as $row) {
            $cid = (int) ($row['customer_id'] ?? 0);
            $byCustomer[$cid][] = $row;
        }

        $result = [];
        foreach ($customers as $c) {
            $cid = (int) $c['person_id'];
            $terms = max(0, (int) ($c['credit_terms_days'] ?? 30));
            $buckets = ['current' => 0.0, '1_30' => 0.0, '31_60' => 0.0, '61_90' => 0.0, 'over_90' => 0.0, 'total' => 0.0];
            foreach ($byCustomer[$cid] ?? [] as $inv) {
                $amt = (float) $inv['due_amount'];
                $pastDue = ((int) $inv['age_days']) - $terms;
                if ($pastDue <= 0) {
                    $buckets['current'] += $amt;
                } elseif ($pastDue <= 30) {
                    $buckets['1_30'] += $amt;
                } elseif ($pastDue <= 60) {
                    $buckets['31_60'] += $amt;
                } elseif ($pastDue <= 90) {
                    $buckets['61_90'] += $amt;
                } else {
                    $buckets['over_90'] += $amt;
                }
                $buckets['total'] += $amt;
            }
            $limit = $c['credit_limit'] !== null ? (float) $c['credit_limit'] : null;
            $result[] = [
                'person_id'         => $cid,
                'name'              => trim(($c['first_name'] ?? '') . ' ' . ($c['last_name'] ?? '')),
                'company_name'      => $c['company_name'] ?? '',
                'credit_terms_days' => $terms,
                'credit_limit'      => $limit,
                'over_limit'        => $limit !== null && $buckets['total'] > $limit,
                'aging'             => $buckets,
                'open_invoices'     => $byCustomer[$cid] ?? [],
            ];
        }

        return $result;
    }

    public function getPayablesDetail(int $organizationId, string $asOfDate): array
    {
        $bills = $this->db->table('purchase_order_invoices AS poi')
            ->select('poi.*, po.order_number, s.company_name, p.first_name, p.last_name')
            ->join('purchase_orders AS po', 'po.purchase_order_id = poi.purchase_order_id', 'left')
            ->join('suppliers AS s', 's.person_id = poi.supplier_id', 'left')
            ->join('people AS p', 'p.person_id = poi.supplier_id', 'left')
            ->where('poi.invoice_date <=', $asOfDate)
            ->orderBy('poi.invoice_date', 'DESC')
            ->get()
            ->getResultArray();

        $supplierAging = [];
        $todayTs = strtotime($asOfDate);

        foreach ($bills as &$bill) {
            $outstanding = round(max(0.0, (float) $bill['invoice_amount'] - (float) $bill['paid_amount']), 4);
            $bill['outstanding'] = $outstanding;
            $dueDate = ! empty($bill['due_date']) ? $bill['due_date'] : date('Y-m-d', strtotime($bill['invoice_date'] . ' +30 days'));
            $bill['due_date_effective'] = $dueDate;
            $pastDue = (int) floor(($todayTs - strtotime($dueDate)) / 86400);
            $bill['days_past_due'] = max(0, $pastDue);

            if ($outstanding > 0.001) {
                $sid = (int) $bill['supplier_id'];
                if (! isset($supplierAging[$sid])) {
                    $supplierAging[$sid] = [
                        'supplier_id'   => $sid,
                        'supplier_name' => $bill['company_name'] ?: trim(($bill['first_name'] ?? '') . ' ' . ($bill['last_name'] ?? '')),
                        'current'       => 0.0,
                        '1_30'          => 0.0,
                        '31_60'         => 0.0,
                        '61_90'         => 0.0,
                        'over_90'       => 0.0,
                        'total'         => 0.0,
                    ];
                }
                if ($pastDue <= 0) {
                    $supplierAging[$sid]['current'] += $outstanding;
                } elseif ($pastDue <= 30) {
                    $supplierAging[$sid]['1_30'] += $outstanding;
                } elseif ($pastDue <= 60) {
                    $supplierAging[$sid]['31_60'] += $outstanding;
                } elseif ($pastDue <= 90) {
                    $supplierAging[$sid]['61_90'] += $outstanding;
                } else {
                    $supplierAging[$sid]['over_90'] += $outstanding;
                }
                $supplierAging[$sid]['total'] += $outstanding;
            }
        }
        unset($bill);

        $schedules = $this->db->tableExists('supplier_payment_schedules')
            ? $this->db->table('supplier_payment_schedules AS sps')
                ->select('sps.*, s.company_name, poi.invoice_number, poi.payment_status')
                ->join('suppliers AS s', 's.person_id = sps.supplier_id', 'left')
                ->join('purchase_order_invoices AS poi', 'poi.invoice_id = sps.po_invoice_id', 'left')
                ->where('sps.organization_id', $organizationId)
                ->orderBy('sps.due_date', 'ASC')
                ->get()
                ->getResultArray()
            : [];

        return [
            'bills'          => $bills,
            'supplier_aging' => array_values($supplierAging),
            'schedules'      => $schedules,
        ];
    }

    public function getFinancialAuditTrail(int $organizationId, int $limit = 100): array
    {
        if (! $this->db->tableExists('audit_logs')) {
            return [];
        }

        $financeEntities = [
            'journal_entry', 'chart_of_account', 'accounting_period', 'budget', 'cost_centre',
            'cash_bank_account', 'bank_reconciliation', 'petty_cash_voucher',
            'spending_limit_policy', 'payment_authorization', 'customer_credit', 'fx_revaluation',
        ];

        return $this->db->table('audit_logs AS a')
            ->select('a.*, p.first_name, p.last_name')
            ->join('people AS p', 'p.person_id = a.actor_id', 'left')
            ->where('a.organization_id', $organizationId)
            ->whereIn('a.entity_type', $financeEntities)
            ->orderBy('a.audit_id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    private function ensureDefaultCashBankAccounts(int $organizationId): void
    {
        $count = $this->db->table('cash_bank_accounts')->where('organization_id', $organizationId)->countAllResults();
        if ($count > 0) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $cashGl = $this->posting->ensureAccount($organizationId, '1000', 'Cash on Hand', 'asset', 'debit', 'cash');
        $bankGl = $this->posting->ensureAccount($organizationId, '1010', 'Bank & Digital Accounts', 'asset', 'debit', 'bank');
        $pettyGl = $this->posting->ensureAccount($organizationId, '1020', 'Petty Cash Imprest Fund', 'asset', 'debit', 'petty_cash');

        $this->db->table('cash_bank_accounts')->ignore(true)->insertBatch([
            ['organization_id' => $organizationId, 'account_code' => 'CASH-MAIN', 'account_name' => 'Main Register Cash Till', 'account_type' => 'cash', 'gl_account_id' => $cashGl, 'bank_name' => null, 'currency_code' => 'USD', 'opening_balance' => 0, 'current_balance' => 0, 'imprest_limit' => null, 'is_default' => 1, 'is_active' => 1, 'created_at' => $now],
            ['organization_id' => $organizationId, 'account_code' => 'BANK-OPS', 'account_name' => 'Primary Operating Bank Account', 'account_type' => 'bank', 'gl_account_id' => $bankGl, 'bank_name' => 'Commercial Bank', 'currency_code' => 'USD', 'opening_balance' => 0, 'current_balance' => 0, 'imprest_limit' => null, 'is_default' => 1, 'is_active' => 1, 'created_at' => $now],
            ['organization_id' => $organizationId, 'account_code' => 'PETTY-HQ', 'account_name' => 'HQ Petty Cash Float', 'account_type' => 'petty_cash', 'gl_account_id' => $pettyGl, 'bank_name' => null, 'currency_code' => 'USD', 'opening_balance' => 0, 'current_balance' => 0, 'imprest_limit' => 500, 'is_default' => 0, 'is_active' => 1, 'created_at' => $now],
        ]);
    }

    private function recalculateReconciliation(int $reconciliationId): void
    {
        $recon = $this->db->table('bank_reconciliations')->where('reconciliation_id', $reconciliationId)->get()->getRowArray();
        if ($recon === null) {
            return;
        }

        $matchedRows = $this->db->table('bank_statement_lines')
            ->where('reconciliation_id', $reconciliationId)
            ->where('match_status', 'matched')
            ->get()
            ->getResultArray();

        $netMatched = 0.0;
        foreach ($matchedRows as $m) {
            $netMatched += ((float) $m['deposit_amount'] - (float) $m['withdrawal_amount']);
        }

        $clearedBalance = round((float) $recon['opening_balance'] + $netMatched, 4);
        $variance = round((float) $recon['statement_ending_balance'] - $clearedBalance, 4);

        $this->db->table('bank_reconciliations')->where('reconciliation_id', $reconciliationId)->update([
            'cleared_balance' => $clearedBalance,
            'variance'        => $variance,
        ]);
    }

    private function computeSaleAmounts(int $saleId): array
    {
        $items = $this->db->table('sales_items')->where('sale_id', $saleId)->get()->getResultArray();
        $sub = 0.0;
        foreach ($items as $it) {
            $q = (float) $it['quantity_purchased'];
            $p = (float) $it['item_unit_price'];
            $d = (float) $it['discount'];
            $sub += (int) $it['discount_type'] === PERCENT ? ($q * $p * (1 - $d / 100)) : ($q * ($p - $d));
        }
        $taxRow = $this->db->table('sales_taxes')->selectSum('sale_tax_amount', 't')->where('sale_id', $saleId)->get()->getRowArray();
        $total = round($sub + (float) ($taxRow['t'] ?? 0), 2);

        $payments = $this->db->table('sales_payments')->where('sale_id', $saleId)->get()->getResultArray();
        $paid = 0.0;
        $due = 0.0;
        foreach ($payments as $p) {
            $amt = (float) $p['payment_amount'] - (float) ($p['cash_refund'] ?? 0);
            if (strtolower((string) $p['payment_type']) === 'due') {
                $due += $amt;
            } else {
                $paid += $amt;
            }
        }

        return ['total' => $total, 'paid' => round($paid, 2), 'due' => round($due, 2)];
    }

    private function audit(int $organizationId, int $actorId, string $action, string $entityType, int $entityId, ?array $before = null, ?array $after = null): void
    {
        if (! $this->db->tableExists('audit_logs')) {
            return;
        }

        model(AuditLog::class)->record($organizationId, $actorId, $action, $entityType, $entityId, $before, $after);
    }
}
