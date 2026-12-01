<?php

namespace App\Models;

use App\Libraries\AccountingPostingService;
use App\Libraries\TenantContext;
use CodeIgniter\Model;
use Config\OSPOS;
use DateTimeImmutable;

class AccountingModel extends Model
{
    public const ACCOUNT_TYPES   = ['asset', 'liability', 'equity', 'revenue', 'expense'];
    public const NORMAL_BALANCES = ['debit', 'credit'];

    protected $table            = 'chart_of_accounts';
    protected $primaryKey       = 'account_id';
    protected $useAutoIncrement = true;
    protected $allowedFields    = [
        'organization_id',
        'parent_account_id',
        'account_code',
        'account_name',
        'account_type',
        'sub_type',
        'normal_balance',
        'opening_balance',
        'currency_code',
        'description',
        'is_control_account',
        'cost_centre_required',
        'is_active',
        'is_system',
        'deleted',
        'created_at',
    ];

    public function getLockDate(): ?string
    {
        $row = $this->db->table('app_config')->where('key', 'accounting_lock_date')->get()->getRow();
        $val = trim((string) ($row->value ?? ''));

        return $this->isValidDate($val) ? $val : null;
    }

    public function setLockDate(?string $lockDate): bool
    {
        $normalized = $lockDate === null || trim($lockDate) === '' ? '' : trim($lockDate);
        if ($normalized !== '' && ! $this->isValidDate($normalized)) {
            return false;
        }

        $exists = $this->db->table('app_config')->where('key', 'accounting_lock_date')->countAllResults() > 0;
        if ($exists) {
            return $this->db->table('app_config')->where('key', 'accounting_lock_date')->update(['value' => $normalized]);
        }

        return (bool) $this->db->table('app_config')->insert(['key' => 'accounting_lock_date', 'value' => $normalized]);
    }

    public function isDateLocked(string $date): bool
    {
        if (! $this->isValidDate($date)) {
            return false;
        }

        $lockDate = $this->getLockDate();
        if ($lockDate !== null && $date <= $lockDate) {
            return true;
        }

        if ($this->db->tableExists('accounting_periods')) {
            $closedPeriod = $this->db->table('accounting_periods')
                ->where('organization_id', TenantContext::currentOrganizationId())
                ->whereIn('status', ['closed', 'locked'])
                ->where('start_date <=', $date)
                ->where('end_date >=', $date)
                ->countAllResults();

            if ($closedPeriod > 0) {
                return true;
            }
        }

        return false;
    }

    public function getAccounts(): array
    {
        $accounts = $this->db->table('chart_of_accounts')
            ->where('deleted', 0)
            ->orderBy('account_code', 'asc')
            ->get()
            ->getResultArray();

        $totalsRows = $this->db->table('journal_entry_lines AS jel')
            ->select('jel.account_id, SUM(jel.debit * COALESCE(je.exchange_rate, 1)) AS total_debit, SUM(jel.credit * COALESCE(je.exchange_rate, 1)) AS total_credit', false)
            ->join('journal_entries AS je', 'je.journal_entry_id = jel.journal_entry_id')
            ->where('je.status', 'posted')
            ->groupBy('jel.account_id')
            ->get()
            ->getResultArray();

        $totalsByAccount = [];

        foreach ($totalsRows as $row) {
            $totalsByAccount[(int) $row['account_id']] = [
                'debit'  => (float) ($row['total_debit'] ?? 0),
                'credit' => (float) ($row['total_credit'] ?? 0),
            ];
        }

        foreach ($accounts as &$account) {
            $accountId      = (int) $account['account_id'];
            $debit          = $totalsByAccount[$accountId]['debit'] ?? 0.0;
            $credit         = $totalsByAccount[$accountId]['credit'] ?? 0.0;
            $openingBalance = (float) $account['opening_balance'];

            $netMovement = $account['normal_balance'] === 'credit'
                ? ($credit - $debit)
                : ($debit - $credit);

            $account['total_debit']     = round($debit, 4);
            $account['total_credit']    = round($credit, 4);
            $account['current_balance'] = round($openingBalance + $netMovement, 4);
        }
        unset($account);

        return $accounts;
    }

    public function saveAccount(array $data, ?int $accountId = null): int
    {
        $code        = trim((string) ($data['account_code'] ?? ''));
        $name        = trim((string) ($data['account_name'] ?? ''));
        $type        = strtolower(trim((string) ($data['account_type'] ?? '')));
        $currency    = strtoupper(trim((string) ($data['currency_code'] ?? 'USD')));
        $description = trim((string) ($data['description'] ?? ''));
        $opening     = (float) ($data['opening_balance'] ?? 0);

        if ($code === '' || mb_strlen($code) > 20 || $name === '' || mb_strlen($name) > 150
                         || ! in_array($type, self::ACCOUNT_TYPES, true) || ! is_finite($opening)) {
            return -1;
        }

        $normalBalance = strtolower(trim((string) ($data['normal_balance'] ?? '')));
        if (! in_array($normalBalance, self::NORMAL_BALANCES, true)) {
            $normalBalance = in_array($type, ['liability', 'equity', 'revenue'], true) ? 'credit' : 'debit';
        }

        $duplicateBuilder = $this->db->table('chart_of_accounts')->where('account_code', $code);
        if ($accountId !== null && $accountId > 0) {
            $duplicateBuilder->where('account_id !=', $accountId);
        }
        if ($duplicateBuilder->countAllResults() > 0) {
            return -1;
        }

        $row = [
            'account_code'    => $code,
            'account_name'    => $name,
            'account_type'    => $type,
            'normal_balance'  => $normalBalance,
            'opening_balance' => round($opening, 4),
            'currency_code'   => $currency !== '' ? mb_substr($currency, 0, 3) : 'USD',
            'description'     => $description !== '' ? mb_substr($description, 0, 255) : null,
        ];

        if ($accountId !== null && $accountId > 0) {
            $updated = $this->db->table('chart_of_accounts')->where('account_id', $accountId)->update($row);

            return $updated ? $accountId : -1;
        }

        $row['is_system']  = 0;
        $row['deleted']    = 0;
        $row['created_at'] = date('Y-m-d H:i:s');

        $inserted = $this->db->table('chart_of_accounts')->insert($row);

        return $inserted ? (int) $this->db->insertID() : -1;
    }

    public function createJournalEntry(
        string $entryDate,
        string $description,
        array $lines,
        int $employeeId,
        ?string $reference = null,
        string $currencyCode = 'USD',
        float $exchangeRate = 1.0,
    ): int {
        $description = trim($description);
        if (! $this->isValidDate($entryDate) || $this->isDateLocked($entryDate) || $description === ''
                                             || count($lines) < 2 || ! is_finite($exchangeRate) || $exchangeRate <= 0) {
            return -1;
        }

        $normalizedLines = [];
        $totalDebit      = 0.0;
        $totalCredit     = 0.0;

        foreach ($lines as $line) {
            $accountId = (int) ($line['account_id'] ?? 0);
            $debit     = round((float) ($line['debit'] ?? 0), 4);
            $credit    = round((float) ($line['credit'] ?? 0), 4);
            $memo      = trim((string) ($line['memo'] ?? ''));

            if ($accountId < 1 || $debit < 0 || $credit < 0 || ($debit === 0.0 && $credit === 0.0) || ($debit > 0 && $credit > 0)) {
                return -1;
            }

            $accountExists = $this->db->table('chart_of_accounts')
                ->where('account_id', $accountId)
                ->where('deleted', 0)
                ->countAllResults() === 1;
            if (! $accountExists) {
                return -1;
            }

            $totalDebit += $debit;
            $totalCredit += $credit;

            $normalizedLines[] = [
                'account_id'     => $accountId,
                'debit'          => $debit,
                'credit'         => $credit,
                'memo'           => $memo !== '' ? mb_substr($memo, 0, 255) : null,
                'department_id'  => isset($line['department_id']) && (int) $line['department_id'] > 0 ? (int) $line['department_id'] : null,
                'cost_centre_id' => isset($line['cost_centre_id']) && (int) $line['cost_centre_id'] > 0 ? (int) $line['cost_centre_id'] : null,
            ];
        }

        if ($totalDebit <= 0 || abs($totalDebit - $totalCredit) > 0.001) {
            return -1;
        }

        $hasEnterpriseCols = $this->db->fieldExists('organization_id', 'journal_entries');
        $hasLineExtCols    = $this->db->fieldExists('base_debit', 'journal_entry_lines');
        $organizationId    = TenantContext::currentOrganizationId();
        $rate              = round($exchangeRate, 6);
        $now               = date('Y-m-d H:i:s');

        $entryInsert = [
            'entry_number'  => 'JE-TMP-' . uniqid(),
            'entry_date'    => $entryDate,
            'reference'     => $reference !== null && trim($reference) !== '' ? mb_substr(trim($reference), 0, 64) : null,
            'description'   => mb_substr($description, 0, 255),
            'status'        => 'posted',
            'currency_code' => strtoupper(mb_substr(trim($currencyCode) ?: 'USD', 0, 3)),
            'exchange_rate' => $rate,
            'created_by'    => $employeeId > 0 ? $employeeId : null,
            'created_at'    => $now,
        ];

        if ($hasEnterpriseCols) {
            $periodRow = $this->db->tableExists('accounting_periods')
                ? $this->db->table('accounting_periods')
                    ->where('organization_id', $organizationId)
                    ->where('start_date <=', $entryDate)
                    ->where('end_date >=', $entryDate)
                    ->get()
                    ->getRow()
                : null;

            $entryInsert['organization_id'] = $organizationId;
            $entryInsert['period_id']       = $periodRow !== null ? (int) $periodRow->period_id : null;
            $entryInsert['entry_type']      = 'manual';
            $entryInsert['is_auto_posted']  = 0;
            $entryInsert['posted_at']       = $now;
        }

        $this->db->transStart();
        $this->db->table('journal_entries')->insert($entryInsert);
        $entryId     = (int) $this->db->insertID();
        $entryNumber = 'JE-' . str_pad((string) $entryId, 6, '0', STR_PAD_LEFT);
        $this->db->table('journal_entries')->where('journal_entry_id', $entryId)->update(['entry_number' => $entryNumber]);

        foreach ($normalizedLines as $line) {
            $insertLine = [
                'journal_entry_id' => $entryId,
                'account_id'       => $line['account_id'],
                'debit'            => $line['debit'],
                'credit'           => $line['credit'],
                'memo'             => $line['memo'],
            ];
            if ($hasLineExtCols) {
                $insertLine['organization_id'] = $organizationId;
                $insertLine['base_debit']      = round($line['debit'] * $rate, 4);
                $insertLine['base_credit']     = round($line['credit'] * $rate, 4);
                $insertLine['department_id']   = $line['department_id'];
                $insertLine['cost_centre_id']  = $line['cost_centre_id'];
            }
            $this->db->table('journal_entry_lines')->insert($insertLine);
        }

        $this->db->transComplete();

        return $this->db->transStatus() ? $entryId : -1;
    }

    public function getJournalEntries(?string $startDate = null, ?string $endDate = null): array
    {
        $builder = $this->db->table('journal_entries AS je')
            ->select('je.*, people.first_name, people.last_name')
            ->join('people', 'people.person_id = je.created_by', 'left')
            ->orderBy('je.entry_date', 'desc')
            ->orderBy('je.journal_entry_id', 'desc');

        if ($startDate !== null && $this->isValidDate($startDate)) {
            $builder->where('je.entry_date >=', $startDate);
        }
        if ($endDate !== null && $this->isValidDate($endDate)) {
            $builder->where('je.entry_date <=', $endDate);
        }

        $entries = $builder->get()->getResultArray();

        foreach ($entries as &$entry) {
            $lines = $this->db->table('journal_entry_lines AS jel')
                ->select('jel.*, coa.account_code, coa.account_name, coa.account_type')
                ->join('chart_of_accounts AS coa', 'coa.account_id = jel.account_id')
                ->where('jel.journal_entry_id', (int) $entry['journal_entry_id'])
                ->orderBy('jel.line_id', 'asc')
                ->get()
                ->getResultArray();

            $totalDebit  = 0.0;
            $totalCredit = 0.0;

            foreach ($lines as $line) {
                $totalDebit += (float) $line['debit'];
                $totalCredit += (float) $line['credit'];
            }

            $entry['lines']        = $lines;
            $entry['total_debit']  = round($totalDebit, 4);
            $entry['total_credit'] = round($totalCredit, 4);
        }
        unset($entry);

        return $entries;
    }

    public function getTrialBalance(?string $asOfDate = null): array
    {
        $asOfDate = $asOfDate !== null && $this->isValidDate($asOfDate) ? $asOfDate : date('Y-m-d');

        $accounts = $this->db->table('chart_of_accounts')
            ->where('deleted', 0)
            ->orderBy('account_code', 'asc')
            ->get()
            ->getResultArray();

        $totalsRows = $this->db->table('journal_entry_lines AS jel')
            ->select('jel.account_id, SUM(jel.debit * COALESCE(je.exchange_rate, 1)) AS total_debit, SUM(jel.credit * COALESCE(je.exchange_rate, 1)) AS total_credit', false)
            ->join('journal_entries AS je', 'je.journal_entry_id = jel.journal_entry_id')
            ->where('je.status', 'posted')
            ->where('je.entry_date <=', $asOfDate)
            ->groupBy('jel.account_id')
            ->get()
            ->getResultArray();

        $totalsByAccount = [];

        foreach ($totalsRows as $row) {
            $totalsByAccount[(int) $row['account_id']] = [
                'debit'  => (float) ($row['total_debit'] ?? 0),
                'credit' => (float) ($row['total_credit'] ?? 0),
            ];
        }

        $rows        = [];
        $grandDebit  = 0.0;
        $grandCredit = 0.0;

        foreach ($accounts as $account) {
            $accountId = (int) $account['account_id'];
            $opening   = (float) $account['opening_balance'];
            $debit     = $totalsByAccount[$accountId]['debit'] ?? 0.0;
            $credit    = $totalsByAccount[$accountId]['credit'] ?? 0.0;

            if ($account['normal_balance'] === 'credit') {
                $credit += $opening;
            } else {
                $debit += $opening;
            }

            $net         = round($debit - $credit, 4);
            $debitCol    = $net > 0 ? $net : 0.0;
            $creditCol   = $net < 0 ? abs($net) : 0.0;
            $grandDebit  = round($grandDebit + $debitCol, 4);
            $grandCredit = round($grandCredit + $creditCol, 4);

            $rows[] = [
                'account_id'     => $accountId,
                'account_code'   => $account['account_code'],
                'account_name'   => $account['account_name'],
                'account_type'   => $account['account_type'],
                'debit_balance'  => $debitCol,
                'credit_balance' => $creditCol,
            ];
        }

        return [
            'as_of_date'   => $asOfDate,
            'rows'         => $rows,
            'total_debit'  => $grandDebit,
            'total_credit' => $grandCredit,
            'is_balanced'  => abs($grandDebit - $grandCredit) <= 0.001,
        ];
    }

    public function getCashFlowStatement(string $startDate, string $endDate): array
    {
        $prefix = $this->db->getPrefix();

        $salesCashRow = $this->db->query("
            SELECT IFNULL(SUM(sp.payment_amount - COALESCE(sp.cash_refund, 0)), 0) AS cash_in
            FROM {$prefix}sales_payments sp
            JOIN {$prefix}sales s ON s.sale_id = sp.sale_id
            WHERE s.sale_status = 0
              AND COALESCE(sp.cash_adjustment, 0) = 0
              AND LOWER(TRIM(sp.payment_type)) NOT LIKE '%due%'
              AND DATE(COALESCE(sp.payment_time, s.sale_time)) BETWEEN ? AND ?
        ", [$startDate, $endDate])->getRowArray();
        $receiptsFromCustomers = (float) ($salesCashRow['cash_in'] ?? 0);

        $paymentReceiptsRow = $this->db->query("
            SELECT IFNULL(SUM(pr.payment_amount), 0) AS receipt_in
            FROM {$prefix}payment_receipts pr
            WHERE pr.status = 'confirmed'
              AND pr.payment_date BETWEEN ? AND ?
              AND NOT EXISTS (
                  SELECT 1
                  FROM {$prefix}sales_payments sp
                  WHERE pr.receipt_number IS NOT NULL
                    AND pr.receipt_number != ''
                    AND sp.reference_code COLLATE utf8mb4_general_ci = pr.receipt_number COLLATE utf8mb4_general_ci
              )
        ", [$startDate, $endDate])->getRowArray();
        $receiptsFromCustomers += (float) ($paymentReceiptsRow['receipt_in'] ?? 0);

        $expensesRow = $this->db->query("
            SELECT IFNULL(SUM(amount + tax_amount), 0) AS cash_out
            FROM {$prefix}expenses
            WHERE deleted = 0
              AND DATE(date) BETWEEN ? AND ?
        ", [$startDate, $endDate])->getRowArray();
        $operatingExpensesPaid = (float) ($expensesRow['cash_out'] ?? 0);

        $poPaymentsRow = $this->db->query("
            SELECT IFNULL(SUM(amount), 0) AS po_out
            FROM {$prefix}purchase_order_invoice_payments
            WHERE payment_date BETWEEN ? AND ?
        ", [$startDate, $endDate])->getRowArray();
        $supplierPayments = (float) ($poPaymentsRow['po_out'] ?? 0);

        $netOperatingCashFlow = round($receiptsFromCustomers - $operatingExpensesPaid - $supplierPayments, 4);

        $fixedAssetsRow = $this->db->query("
            SELECT IFNULL(SUM(purchase_cost), 0) AS asset_purchases
            FROM {$prefix}fixed_assets
            WHERE deleted = 0
              AND purchase_date BETWEEN ? AND ?
        ", [$startDate, $endDate])->getRowArray();
        $assetPurchases       = (float) ($fixedAssetsRow['asset_purchases'] ?? 0);
        $netInvestingCashFlow = round(-$assetPurchases, 4);

        $equityJournalsRow = $this->db->query("
            SELECT IFNULL(SUM((jel.credit - jel.debit) * COALESCE(je.exchange_rate, 1)), 0) AS equity_flow
            FROM {$prefix}journal_entry_lines jel
            JOIN {$prefix}journal_entries je ON je.journal_entry_id = jel.journal_entry_id
            JOIN {$prefix}chart_of_accounts coa ON coa.account_id = jel.account_id
            WHERE je.status = 'posted'
              AND coa.account_type = 'equity'
              AND je.entry_date BETWEEN ? AND ?
        ", [$startDate, $endDate])->getRowArray();
        $netFinancingCashFlow = round((float) ($equityJournalsRow['equity_flow'] ?? 0), 4);

        $netCashChange = round($netOperatingCashFlow + $netInvestingCashFlow + $netFinancingCashFlow, 4);

        return [
            'start_date'              => $startDate,
            'end_date'                => $endDate,
            'receipts_from_customers' => round($receiptsFromCustomers, 4),
            'operating_expenses_paid' => round($operatingExpensesPaid, 4),
            'supplier_payments'       => round($supplierPayments, 4),
            'net_operating_cash_flow' => $netOperatingCashFlow,
            'fixed_asset_purchases'   => round($assetPurchases, 4),
            'net_investing_cash_flow' => $netInvestingCashFlow,
            'net_financing_cash_flow' => $netFinancingCashFlow,
            'net_cash_change'         => $netCashChange,
        ];
    }

    public function getFixedAssets(): array
    {
        $assets = $this->db->table('fixed_assets')
            ->where('deleted', 0)
            ->orderBy('purchase_date', 'desc')
            ->orderBy('asset_id', 'desc')
            ->get()
            ->getResultArray();

        foreach ($assets as &$asset) {
            $cost                          = (float) $asset['purchase_cost'];
            $salvage                       = (float) $asset['salvage_value'];
            $accumulated                   = (float) $asset['accumulated_depreciation'];
            $months                        = max(1, (int) $asset['useful_life_months']);
            $depreciableBase               = max(0.0, $cost - $salvage);
            $asset['monthly_depreciation'] = round($depreciableBase / $months, 4);
            $asset['book_value']           = round(max($salvage, $cost - $accumulated), 4);
        }
        unset($asset);

        return $assets;
    }

    public function saveFixedAsset(array $data, int $employeeId): int
    {
        $assetName        = trim((string) ($data['asset_name'] ?? ''));
        $assetCode        = trim((string) ($data['asset_code'] ?? ''));
        $category         = trim((string) ($data['category'] ?? ''));
        $purchaseDate     = trim((string) ($data['purchase_date'] ?? ''));
        $purchaseCost     = (float) ($data['purchase_cost'] ?? 0);
        $salvageValue     = (float) ($data['salvage_value'] ?? 0);
        $usefulLifeMonths = (int) ($data['useful_life_months'] ?? 36);
        $method           = strtolower(trim((string) ($data['depreciation_method'] ?? 'straight_line')));
        $notes            = trim((string) ($data['notes'] ?? ''));

        if ($assetName === '' || ! $this->isValidDate($purchaseDate) || $this->isDateLocked($purchaseDate)
                              || ! is_finite($purchaseCost) || $purchaseCost <= 0
                              || ! is_finite($salvageValue) || $salvageValue < 0 || $salvageValue >= $purchaseCost
                              || $usefulLifeMonths < 1 || ! in_array($method, ['straight_line', 'declining_balance'], true)) {
            return -1;
        }

        $tempCode = $assetCode !== '' ? mb_substr($assetCode, 0, 32) : 'FA-TMP-' . uniqid();
        $inserted = $this->db->table('fixed_assets')->insert([
            'asset_code'               => $tempCode,
            'asset_name'               => mb_substr($assetName, 0, 150),
            'category'                 => $category !== '' ? mb_substr($category, 0, 64) : null,
            'purchase_date'            => $purchaseDate,
            'purchase_cost'            => round($purchaseCost, 4),
            'salvage_value'            => round($salvageValue, 4),
            'useful_life_months'       => $usefulLifeMonths,
            'depreciation_method'      => $method,
            'accumulated_depreciation' => 0,
            'status'                   => 'active',
            'notes'                    => $notes !== '' ? $notes : null,
            'created_by'               => $employeeId > 0 ? $employeeId : null,
            'created_at'               => date('Y-m-d H:i:s'),
            'deleted'                  => 0,
        ]);

        if (! $inserted) {
            return -1;
        }

        $assetId = (int) $this->db->insertID();
        if ($assetCode === '') {
            $this->db->table('fixed_assets')->where('asset_id', $assetId)->update([
                'asset_code' => 'FA-' . str_pad((string) $assetId, 5, '0', STR_PAD_LEFT),
            ]);
        }

        return $assetId;
    }

    public function runDepreciation(int $assetId, string $asOfDate, int $employeeId): float
    {
        if (! $this->isValidDate($asOfDate) || $this->isDateLocked($asOfDate)) {
            return 0.0;
        }

        $asset = $this->db->table('fixed_assets')
            ->where('asset_id', $assetId)
            ->where('deleted', 0)
            ->get()
            ->getRow();
        if ($asset === null || $asset->status !== 'active') {
            return 0.0;
        }

        $startDateStr = ! empty($asset->last_depreciation_date) ? $asset->last_depreciation_date : $asset->purchase_date;
        if ($asOfDate <= $startDateStr) {
            return 0.0;
        }

        $startDate     = new DateTimeImmutable($startDateStr);
        $endDate       = new DateTimeImmutable($asOfDate);
        $diff          = $startDate->diff($endDate);
        $elapsedMonths = ($diff->y * 12) + $diff->m + ($diff->d >= 15 ? 1 : 0);
        if ($elapsedMonths < 1) {
            return 0.0;
        }

        $cost            = (float) $asset->purchase_cost;
        $salvage         = (float) $asset->salvage_value;
        $accumulated     = (float) $asset->accumulated_depreciation;
        $remainingDepr   = max(0.0, ($cost - $salvage) - $accumulated);
        $usefulLife      = max(1, (int) $asset->useful_life_months);
        $depreciableBase = max(0.0, $cost - $salvage);

        if ($remainingDepr <= 0.0001) {
            return 0.0;
        }

        if ($asset->depreciation_method === 'declining_balance') {
            $monthlyRate = (2.0 / $usefulLife);
            $bookValue   = max($salvage, $cost - $accumulated);
            $rawDepr     = $bookValue * $monthlyRate * $elapsedMonths;
        } else {
            $monthlyDepr = $depreciableBase / $usefulLife;
            $rawDepr     = $monthlyDepr * $elapsedMonths;
        }

        $depreciationAmount = round(min($remainingDepr, $rawDepr), 4);
        if ($depreciationAmount <= 0) {
            return 0.0;
        }

        $newAccumulated = round($accumulated + $depreciationAmount, 4);
        $newStatus      = ($newAccumulated >= $depreciableBase - 0.001) ? 'fully_depreciated' : 'active';

        $this->db->transStart();
        $this->db->table('fixed_assets')->where('asset_id', $assetId)->update([
            'accumulated_depreciation' => $newAccumulated,
            'last_depreciation_date'   => $asOfDate,
            'status'                   => $newStatus,
        ]);

        $deprExpenseAcc = $this->db->table('chart_of_accounts')->where('account_code', '6100')->get()->getRow();
        $accumDeprAcc   = $this->db->table('chart_of_accounts')->where('account_code', '1510')->get()->getRow();
        if ($deprExpenseAcc !== null && $accumDeprAcc !== null) {
            $this->createJournalEntry(
                $asOfDate,
                'Depreciation for ' . $asset->asset_code . ' (' . $asset->asset_name . ')',
                [
                    ['account_id' => (int) $deprExpenseAcc->account_id, 'debit' => $depreciationAmount, 'credit' => 0, 'memo' => 'Depreciation expense'],
                    ['account_id' => (int) $accumDeprAcc->account_id, 'debit' => 0, 'credit' => $depreciationAmount, 'memo' => 'Accumulated depreciation'],
                ],
                $employeeId,
                $asset->asset_code,
            );
        }

        $this->db->transComplete();

        return $this->db->transStatus() ? $depreciationAmount : 0.0;
    }

    public function getAgingSummary(string $asOfDate): array
    {
        $asOfDate    = $this->isValidDate($asOfDate) ? $asOfDate : date('Y-m-d');
        $prefix      = $this->db->getPrefix();
        $hasSalesOrg = $this->db->fieldExists('organization_id', 'sales');
        $taxIncluded = ! empty(config(OSPOS::class)->settings['tax_included']);
        $taxSql      = $taxIncluded
            ? '0'
            : "COALESCE((SELECT SUM(st.sale_tax_amount) FROM {$prefix}sales_taxes st WHERE st.sale_id = s.sale_id), 0)";

        $arParams = [$asOfDate, $asOfDate];
        $arOrgSql = '';
        if ($hasSalesOrg) {
            $arOrgSql   = ' AND s.organization_id = ?';
            $arParams[] = TenantContext::currentOrganizationId();
        }

        $arRows = $this->db->query("
            SELECT
                inv.sale_id,
                inv.doc_date,
                inv.days_past,
                GREATEST(0, ROUND(inv.invoice_total - inv.paid_amount, 2)) AS balance
            FROM (
                SELECT
                    s.sale_id,
                    DATE(s.sale_time) AS doc_date,
                    DATEDIFF(?, DATE(s.sale_time)) AS days_past,
                    ROUND(
                        COALESCE((
                            SELECT SUM(
                                CASE WHEN si.discount_type = 0
                                    THEN si.quantity_purchased * si.item_unit_price * (1 - si.discount / 100)
                                    ELSE si.quantity_purchased * (si.item_unit_price - si.discount)
                                END
                            ) FROM {$prefix}sales_items si WHERE si.sale_id = s.sale_id
                        ), 0)
                        + {$taxSql},
                        2
                    ) AS invoice_total,
                    ROUND(
                        COALESCE((
                            SELECT SUM(sp.payment_amount - COALESCE(sp.cash_refund, 0))
                            FROM {$prefix}sales_payments sp
                            WHERE sp.sale_id = s.sale_id
                              AND COALESCE(sp.cash_adjustment, 0) = 0
                              AND LOWER(TRIM(sp.payment_type)) NOT LIKE '%due%'
                        ), 0),
                        2
                    ) AS paid_amount
                FROM {$prefix}sales s
                WHERE s.sale_status = 0
                  AND COALESCE(s.sale_type, 0) != 4
                  AND DATE(s.sale_time) <= ?{$arOrgSql}
            ) AS inv
            WHERE (inv.invoice_total - inv.paid_amount) > 0.01
        ", $arParams)->getResultArray();

        $apRows = $this->db->query("
            SELECT
                invoice_id,
                invoice_date AS doc_date,
                DATEDIFF(?, invoice_date) AS days_past,
                (invoice_amount - paid_amount) AS balance
            FROM {$prefix}purchase_order_invoices
            WHERE payment_status != 'paid'
              AND invoice_date <= ?
              AND (invoice_amount - paid_amount) > 0
        ", [$asOfDate, $asOfDate])->getResultArray();

        return [
            'as_of_date' => $asOfDate,
            'ar_buckets' => $this->bucketize($arRows),
            'ap_buckets' => $this->bucketize($apRows),
        ];
    }

    public function get1099Report(int $taxYear): array
    {
        $startDate = sprintf('%04d-01-01', $taxYear);
        $endDate   = sprintf('%04d-12-31', $taxYear);
        $prefix    = $this->db->getPrefix();

        $thresholdRow = $this->db->table('app_config')->where('key', 'tax_1099_threshold')->get()->getRow();
        $threshold    = (float) ($thresholdRow->value ?? 600.0);

        $suppliers = $this->db->query("
            SELECT
                s.person_id,
                s.company_name,
                s.tax_id,
                s.is_1099_eligible,
                s.w9_status,
                s.tax_classification,
                s.form_1099_type,
                s.portal_token,
                p.first_name,
                p.last_name,
                p.email,
                IFNULL((
                    SELECT SUM(e.amount)
                    FROM {$prefix}expenses e
                    WHERE e.supplier_id = s.person_id
                      AND e.deleted = 0
                      AND DATE(e.date) BETWEEN ? AND ?
                ), 0) AS expense_payments,
                IFNULL((
                    SELECT SUM(pop.amount)
                    FROM {$prefix}purchase_order_invoice_payments pop
                    JOIN {$prefix}purchase_order_invoices poi ON poi.invoice_id = pop.invoice_id
                    WHERE poi.supplier_id = s.person_id
                      AND pop.payment_date BETWEEN ? AND ?
                ), 0) AS po_payments
            FROM {$prefix}suppliers s
            JOIN {$prefix}people p ON p.person_id = s.person_id
            WHERE s.deleted = 0
            ORDER BY s.company_name ASC
        ", [$startDate, $endDate, $startDate, $endDate])->getResultArray();

        foreach ($suppliers as &$supplier) {
            $totalPaid                    = round((float) $supplier['expense_payments'] + (float) $supplier['po_payments'], 4);
            $supplier['total_paid']       = $totalPaid;
            $supplier['requires_1099']    = (int) $supplier['is_1099_eligible'] === 1 && $totalPaid >= $threshold;
            $supplier['filing_ready']     = (int) $supplier['is_1099_eligible'] === 1 && $supplier['w9_status'] === 'verified' && ! empty($supplier['tax_id']);
            $supplier['threshold_amount'] = $threshold;
        }
        unset($supplier);

        return $suppliers;
    }

    public function updateSupplierTaxProfile(
        int $supplierId,
        bool $is1099Eligible,
        string $w9Status,
        ?string $taxId,
        ?string $taxClassification,
        string $form1099Type = '1099-NEC',
    ): bool {
        if ($supplierId < 1 || ! in_array($w9Status, ['missing', 'received', 'verified'], true)
                            || ! in_array($form1099Type, ['1099-NEC', '1099-MISC'], true)) {
            return false;
        }

        $supplier = $this->db->table('suppliers')->where('person_id', $supplierId)->get()->getRow();
        if ($supplier === null) {
            return false;
        }

        $token = ! empty($supplier->portal_token) ? $supplier->portal_token : bin2hex(random_bytes(16));

        $update = [
            'is_1099_eligible'   => $is1099Eligible ? 1 : 0,
            'w9_status'          => $w9Status,
            'tax_classification' => $taxClassification !== null && trim($taxClassification) !== '' ? mb_substr(trim($taxClassification), 0, 40) : null,
            'form_1099_type'     => $form1099Type,
            'portal_token'       => $token,
        ];
        if ($taxId !== null) {
            $update['tax_id'] = mb_substr(trim($taxId), 0, 32);
        }

        return (bool) $this->db->table('suppliers')->where('person_id', $supplierId)->update($update);
    }

    public function getGeneralLedger(
        int $organizationId,
        ?int $accountId,
        string $startDate,
        string $endDate,
        ?int $costCentreId = null,
    ): array {
        $startDate = $this->isValidDate($startDate) ? $startDate : date('Y-m-01');
        $endDate   = $this->isValidDate($endDate) ? $endDate : date('Y-m-d');

        $account = $accountId !== null && $accountId > 0
            ? $this->db->table('chart_of_accounts')->where('account_id', $accountId)->where('deleted', 0)->get()->getRowArray()
            : null;

        $hasOrgCol        = $this->db->fieldExists('organization_id', 'journal_entries');
        $hasCostCentreCol = $this->db->fieldExists('cost_centre_id', 'journal_entry_lines');
        $hasSourceCols    = $this->db->fieldExists('source_type', 'journal_entries');

        $openingBalance = $account !== null ? (float) ($account['opening_balance'] ?? 0) : 0.0;
        if ($account !== null) {
            $priorBuilder = $this->db->table('journal_entry_lines AS jel')
                ->select('IFNULL(SUM(jel.debit * COALESCE(je.exchange_rate, 1)), 0) AS sum_debit, IFNULL(SUM(jel.credit * COALESCE(je.exchange_rate, 1)), 0) AS sum_credit', false)
                ->join('journal_entries AS je', 'je.journal_entry_id = jel.journal_entry_id')
                ->where('je.status', 'posted')
                ->where('jel.account_id', (int) $account['account_id'])
                ->where('je.entry_date <', $startDate);

            if ($hasOrgCol) {
                $priorBuilder->where('je.organization_id', $organizationId);
            }
            if ($costCentreId !== null && $costCentreId > 0 && $hasCostCentreCol) {
                $priorBuilder->where('jel.cost_centre_id', $costCentreId);
            }

            $prior = $priorBuilder->get()->getRowArray();
            $pDr   = (float) ($prior['sum_debit'] ?? 0);
            $pCr   = (float) ($prior['sum_credit'] ?? 0);
            $openingBalance += $account['normal_balance'] === 'credit' ? ($pCr - $pDr) : ($pDr - $pCr);
        }

        $select = 'jel.line_id, jel.account_id, jel.debit, jel.credit, jel.memo, je.journal_entry_id, je.entry_number, je.entry_date, je.reference, je.description, je.currency_code, je.exchange_rate, coa.account_code, coa.account_name, coa.account_type, coa.normal_balance';
        if ($hasSourceCols) {
            $select .= ', je.entry_type, je.source_type, je.source_id, je.reversed_by_entry_id';
        }
        if ($hasCostCentreCol) {
            $select .= ', cc.code AS cost_centre_code, cc.name AS cost_centre_name';
        }

        $builder = $this->db->table('journal_entry_lines AS jel')
            ->select($select)
            ->join('journal_entries AS je', 'je.journal_entry_id = jel.journal_entry_id')
            ->join('chart_of_accounts AS coa', 'coa.account_id = jel.account_id');

        if ($hasCostCentreCol && $this->db->tableExists('cost_centres')) {
            $builder->join('cost_centres AS cc', 'cc.cost_centre_id = jel.cost_centre_id', 'left');
        }

        $builder->where('je.status', 'posted')
            ->where('je.entry_date >=', $startDate)
            ->where('je.entry_date <=', $endDate);

        if ($hasOrgCol) {
            $builder->where('je.organization_id', $organizationId);
        }
        if ($account !== null) {
            $builder->where('jel.account_id', (int) $account['account_id']);
        }
        if ($costCentreId !== null && $costCentreId > 0 && $hasCostCentreCol) {
            $builder->where('jel.cost_centre_id', $costCentreId);
        }

        $rows = $builder
            ->orderBy('je.entry_date', 'asc')
            ->orderBy('je.journal_entry_id', 'asc')
            ->orderBy('jel.line_id', 'asc')
            ->get()
            ->getResultArray();

        $running      = round($openingBalance, 4);
        $periodDebit  = 0.0;
        $periodCredit = 0.0;

        foreach ($rows as &$row) {
            $rate         = max(0.000001, (float) ($row['exchange_rate'] ?? 1.0));
            $dr           = round((float) $row['debit'] * $rate, 4);
            $cr           = round((float) $row['credit'] * $rate, 4);
            $periodDebit  = round($periodDebit + $dr, 4);
            $periodCredit = round($periodCredit + $cr, 4);

            $normal  = $account !== null ? $account['normal_balance'] : $row['normal_balance'];
            $delta   = $normal === 'credit' ? ($cr - $dr) : ($dr - $cr);
            $running = round($running + $delta, 4);

            $row['base_debit']      = $dr;
            $row['base_credit']     = $cr;
            $row['running_balance'] = $running;
        }
        unset($row);

        return [
            'account'         => $account,
            'start_date'      => $startDate,
            'end_date'        => $endDate,
            'opening_balance' => round($openingBalance, 4),
            'period_debit'    => $periodDebit,
            'period_credit'   => $periodCredit,
            'closing_balance' => $running,
            'entries'         => $rows,
        ];
    }

    public function getLedgerProfitLoss(
        int $organizationId,
        string $startDate,
        string $endDate,
        ?int $costCentreId = null,
        ?int $departmentId = null,
    ): array {
        $startDate = $this->isValidDate($startDate) ? $startDate : date('Y-m-01');
        $endDate   = $this->isValidDate($endDate) ? $endDate : date('Y-m-d');

        $hasOrgCol      = $this->db->fieldExists('organization_id', 'journal_entries');
        $hasLineDimCols = $this->db->fieldExists('cost_centre_id', 'journal_entry_lines');
        $hasEntryType   = $this->db->fieldExists('entry_type', 'journal_entries');

        $builder = $this->db->table('journal_entry_lines AS jel')
            ->select('coa.account_id, coa.account_code, coa.account_name, coa.account_type, IFNULL(SUM(jel.debit * COALESCE(je.exchange_rate, 1)), 0) AS total_debit, IFNULL(SUM(jel.credit * COALESCE(je.exchange_rate, 1)), 0) AS total_credit', false)
            ->join('journal_entries AS je', 'je.journal_entry_id = jel.journal_entry_id')
            ->join('chart_of_accounts AS coa', 'coa.account_id = jel.account_id')
            ->where('je.status', 'posted')
            ->whereIn('coa.account_type', ['revenue', 'expense'])
            ->where('je.entry_date >=', $startDate)
            ->where('je.entry_date <=', $endDate);

        if ($hasOrgCol) {
            $builder->where('je.organization_id', $organizationId);
        }
        if ($hasEntryType) {
            $builder->where('je.entry_type !=', 'closing');
        }
        if ($hasLineDimCols) {
            if ($costCentreId !== null && $costCentreId > 0) {
                $builder->where('jel.cost_centre_id', $costCentreId);
            }
            if ($departmentId !== null && $departmentId > 0) {
                $builder->where('jel.department_id', $departmentId);
            }
        }

        $rows = $builder
            ->groupBy('coa.account_id, coa.account_code, coa.account_name, coa.account_type')
            ->orderBy('coa.account_code', 'asc')
            ->get()
            ->getResultArray();

        $revenueLines  = [];
        $cogsLines     = [];
        $expenseLines  = [];
        $totalRevenue  = 0.0;
        $totalCogs     = 0.0;
        $totalExpenses = 0.0;

        foreach ($rows as $row) {
            $debit  = (float) ($row['total_debit'] ?? 0);
            $credit = (float) ($row['total_credit'] ?? 0);

            if ($row['account_type'] === 'revenue') {
                $amount         = round($credit - $debit, 4);
                $totalRevenue   = round($totalRevenue + $amount, 4);
                $revenueLines[] = [
                    'account_id'   => (int) $row['account_id'],
                    'account_code' => $row['account_code'],
                    'account_name' => $row['account_name'],
                    'amount'       => $amount,
                ];
            } else {
                $amount = round($debit - $credit, 4);
                $code   = (string) $row['account_code'];
                $entry  = [
                    'account_id'   => (int) $row['account_id'],
                    'account_code' => $code,
                    'account_name' => $row['account_name'],
                    'amount'       => $amount,
                ];

                if (str_starts_with($code, '5')) {
                    $totalCogs   = round($totalCogs + $amount, 4);
                    $cogsLines[] = $entry;
                } else {
                    $totalExpenses  = round($totalExpenses + $amount, 4);
                    $expenseLines[] = $entry;
                }
            }
        }

        $grossProfit = round($totalRevenue - $totalCogs, 4);
        $netProfit   = round($grossProfit - $totalExpenses, 4);

        return [
            'start_date'     => $startDate,
            'end_date'       => $endDate,
            'revenue_lines'  => $revenueLines,
            'cogs_lines'     => $cogsLines,
            'expense_lines'  => $expenseLines,
            'total_revenue'  => $totalRevenue,
            'total_cogs'     => $totalCogs,
            'gross_profit'   => $grossProfit,
            'total_expenses' => $totalExpenses,
            'net_profit'     => $netProfit,
        ];
    }

    public function getLedgerBalanceSheet(int $organizationId, string $asOfDate): array
    {
        $asOfDate  = $this->isValidDate($asOfDate) ? $asOfDate : date('Y-m-d');
        $hasOrgCol = $this->db->fieldExists('organization_id', 'chart_of_accounts');

        $coaBuilder = $this->db->table('chart_of_accounts')
            ->where('deleted', 0)
            ->whereIn('account_type', ['asset', 'liability', 'equity'])
            ->orderBy('account_code', 'asc');
        if ($hasOrgCol) {
            $coaBuilder->where('organization_id', $organizationId);
        }
        $accounts = $coaBuilder->get()->getResultArray();

        $jeBuilder = $this->db->table('journal_entry_lines AS jel')
            ->select('jel.account_id, IFNULL(SUM(jel.debit * COALESCE(je.exchange_rate, 1)), 0) AS total_debit, IFNULL(SUM(jel.credit * COALESCE(je.exchange_rate, 1)), 0) AS total_credit', false)
            ->join('journal_entries AS je', 'je.journal_entry_id = jel.journal_entry_id')
            ->where('je.status', 'posted')
            ->where('je.entry_date <=', $asOfDate);
        if ($this->db->fieldExists('organization_id', 'journal_entries')) {
            $jeBuilder->where('je.organization_id', $organizationId);
        }
        $totalsRows = $jeBuilder->groupBy('jel.account_id')->get()->getResultArray();

        $totals = [];

        foreach ($totalsRows as $row) {
            $totals[(int) $row['account_id']] = [
                'debit'  => (float) ($row['total_debit'] ?? 0),
                'credit' => (float) ($row['total_credit'] ?? 0),
            ];
        }

        $assets      = [];
        $liabilities = [];
        $equity      = [];
        $totalAssets = 0.0;
        $totalLiab   = 0.0;
        $totalEquity = 0.0;

        foreach ($accounts as $account) {
            $id      = (int) $account['account_id'];
            $opening = (float) $account['opening_balance'];
            $dr      = $totals[$id]['debit'] ?? 0.0;
            $cr      = $totals[$id]['credit'] ?? 0.0;
            $balance = $account['normal_balance'] === 'credit'
                ? round($opening + $cr - $dr, 4)
                : round($opening + $dr - $cr, 4);

            $line = [
                'account_id'   => $id,
                'account_code' => $account['account_code'],
                'account_name' => $account['account_name'],
                'balance'      => $balance,
            ];

            if ($account['account_type'] === 'asset') {
                $totalAssets = round($totalAssets + $balance, 4);
                $assets[]    = $line;
            } elseif ($account['account_type'] === 'liability') {
                $totalLiab     = round($totalLiab + $balance, 4);
                $liabilities[] = $line;
            } else {
                $totalEquity = round($totalEquity + $balance, 4);
                $equity[]    = $line;
            }
        }

        $allTimePl          = $this->getLedgerProfitLoss($organizationId, '1970-01-01', $asOfDate);
        $currentNetEarnings = (float) $allTimePl['net_profit'];

        // Subtract unclosed revenue/expense closing entries already absorbed into 3000 via prior closes
        if ($this->db->fieldExists('entry_type', 'journal_entries')) {
            $closedPl = $this->db->table('journal_entry_lines AS jel')
                ->select('IFNULL(SUM((jel.debit - jel.credit) * COALESCE(je.exchange_rate, 1)), 0) AS closed_delta', false)
                ->join('journal_entries AS je', 'je.journal_entry_id = jel.journal_entry_id')
                ->join('chart_of_accounts AS coa', 'coa.account_id = jel.account_id')
                ->where('je.organization_id', $organizationId)
                ->where('je.status', 'posted')
                ->where('je.entry_type', 'closing')
                ->where('je.entry_date <=', $asOfDate)
                ->whereIn('coa.account_type', ['revenue', 'expense'])
                ->get()
                ->getRowArray();
            $currentNetEarnings = round($currentNetEarnings - (float) ($closedPl['closed_delta'] ?? 0), 4);
        }

        $totalEquityWithEarnings = round($totalEquity + $currentNetEarnings, 4);
        $totalLiabAndEquity      = round($totalLiab + $totalEquityWithEarnings, 4);

        return [
            'as_of_date'               => $asOfDate,
            'assets'                   => $assets,
            'liabilities'              => $liabilities,
            'equity'                   => $equity,
            'current_net_earnings'     => $currentNetEarnings,
            'total_assets'             => $totalAssets,
            'total_liabilities'        => $totalLiab,
            'total_equity'             => $totalEquityWithEarnings,
            'total_liabilities_equity' => $totalLiabAndEquity,
            'is_balanced'              => abs($totalAssets - $totalLiabAndEquity) <= 0.05,
        ];
    }

    public function runFxRevaluation(int $organizationId, string $asOfDate, int $employeeId): array
    {
        $asOfDate = $this->isValidDate($asOfDate) ? $asOfDate : date('Y-m-d');
        if (! $this->db->tableExists('currencies') || ! $this->db->tableExists('cash_bank_accounts')) {
            return ['revalued' => 0, 'net_gain_loss' => 0.0, 'journal_entry_id' => -1];
        }

        $rates = [];

        foreach ($this->db->table('currencies')->where('deleted', 0)->get()->getResultArray() as $cur) {
            $rates[strtoupper((string) $cur['code'])] = max(0.000001, (float) $cur['exchange_rate']);
        }

        $defaultRow = $this->db->table('currencies')->where('is_default', 1)->where('deleted', 0)->get()->getRowArray();
        $baseCode   = strtoupper((string) ($defaultRow['code'] ?? 'USD'));

        $postingService = new AccountingPostingService($this->db);
        $fxGainId       = $postingService->ensureAccount($organizationId, '4200', 'Foreign Exchange Gain', 'revenue', 'credit', 'other_income');
        $fxLossId       = $postingService->ensureAccount($organizationId, '6400', 'Foreign Exchange Loss', 'expense', 'debit', 'other_expense');

        $cashAccounts = $this->db->table('cash_bank_accounts')
            ->where('organization_id', $organizationId)
            ->where('is_active', 1)
            ->get()
            ->getResultArray();

        $lines       = [];
        $netGainLoss = 0.0;
        $revalued    = 0;

        foreach ($cashAccounts as $acct) {
            $curr = strtoupper((string) $acct['currency_code']);
            if ($curr === $baseCode || ! isset($rates[$curr])) {
                continue;
            }

            $glAccountId = (int) ($acct['gl_account_id'] ?? 0);
            if ($glAccountId < 1) {
                continue;
            }

            $glRow = $this->db->table('journal_entry_lines AS jel')
                ->select('IFNULL(SUM((jel.debit - jel.credit) * COALESCE(je.exchange_rate, 1)), 0) AS book_base', false)
                ->join('journal_entries AS je', 'je.journal_entry_id = jel.journal_entry_id')
                ->where('je.organization_id', $organizationId)
                ->where('je.status', 'posted')
                ->where('je.entry_date <=', $asOfDate)
                ->where('jel.account_id', $glAccountId)
                ->get()
                ->getRowArray();

            $bookBase   = round((float) ($glRow['book_base'] ?? 0), 4);
            $foreignBal = round((float) $acct['current_balance'], 4);
            $revalBase  = round($foreignBal * $rates[$curr], 4);
            $diff       = round($revalBase - $bookBase, 4);

            if (abs($diff) < 0.01) {
                continue;
            }

            $revalued++;
            $netGainLoss = round($netGainLoss + $diff, 4);

            if ($diff > 0) {
                $lines[] = ['account_id' => $glAccountId, 'debit' => $diff, 'credit' => 0.0, 'memo' => "FX reval {$acct['account_name']} ({$curr})"];
                $lines[] = ['account_id' => $fxGainId, 'debit' => 0.0, 'credit' => $diff, 'memo' => "Unrealized FX gain ({$curr})"];
            } else {
                $abs     = abs($diff);
                $lines[] = ['account_id' => $fxLossId, 'debit' => $abs, 'credit' => 0.0, 'memo' => "Unrealized FX loss ({$curr})"];
                $lines[] = ['account_id' => $glAccountId, 'debit' => 0.0, 'credit' => $abs, 'memo' => "FX reval {$acct['account_name']} ({$curr})"];
            }
        }

        if ($lines === []) {
            return ['revalued' => 0, 'net_gain_loss' => 0.0, 'journal_entry_id' => 0];
        }

        $jeId = $postingService->postBalancedJournal([
            'organization_id' => $organizationId,
            'entry_date'      => $asOfDate,
            'entry_type'      => 'fx_revaluation',
            'source_type'     => 'fx_revaluation',
            'source_id'       => null,
            'reference'       => 'FX-REV-' . $asOfDate,
            'description'     => 'Multi-currency FX revaluation as of ' . $asOfDate,
            'currency_code'   => $baseCode,
            'exchange_rate'   => 1.0,
            'created_by'      => $employeeId,
            'is_auto_posted'  => true,
            'lines'           => $lines,
        ]);

        return [
            'revalued'         => $revalued,
            'net_gain_loss'    => $netGainLoss,
            'journal_entry_id' => $jeId,
        ];
    }

    private function bucketize(array $rows): array
    {
        $buckets = [
            'current' => 0.0,
            '1_30'    => 0.0,
            '31_60'   => 0.0,
            '61_90'   => 0.0,
            'over_90' => 0.0,
            'total'   => 0.0,
        ];

        foreach ($rows as $row) {
            $days    = (int) ($row['days_past'] ?? 0);
            $balance = round((float) ($row['balance'] ?? 0), 4);
            if ($balance <= 0) {
                continue;
            }

            if ($days <= 0) {
                $buckets['current'] = round($buckets['current'] + $balance, 4);
            } elseif ($days <= 30) {
                $buckets['1_30'] = round($buckets['1_30'] + $balance, 4);
            } elseif ($days <= 60) {
                $buckets['31_60'] = round($buckets['31_60'] + $balance, 4);
            } elseif ($days <= 90) {
                $buckets['61_90'] = round($buckets['61_90'] + $balance, 4);
            } else {
                $buckets['over_90'] = round($buckets['over_90'] + $balance, 4);
            }

            $buckets['total'] = round($buckets['total'] + $balance, 4);
        }

        return $buckets;
    }

    private function isValidDate(string $date): bool
    {
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $dt !== false && $dt->format('Y-m-d') === $date;
    }
}
