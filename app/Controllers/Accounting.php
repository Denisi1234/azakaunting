<?php

namespace App\Controllers;

use App\Libraries\AccountingPostingService;
use App\Libraries\FinanceControlService;
use App\Libraries\TenantContext;
use App\Models\AccountingModel;
use App\Models\Currency;
use App\Models\Expense;
use App\Models\Item;
use App\Models\Receiving;
use App\Models\Sale;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use Config\Database;
use Config\OSPOS;

class Accounting extends Secure_Controller
{
    private array $config;
    private Sale $sale;
    private Expense $expense;
    private Item $item;
    private Receiving $receiving;
    private AccountingModel $accountingModel;
    private FinanceControlService $financeControl;
    private AccountingPostingService $postingService;

    public function __construct()
    {
        parent::__construct('reports');

        $this->sale            = model(Sale::class);
        $this->expense         = model(Expense::class);
        $this->item            = model(Item::class);
        $this->receiving       = model(Receiving::class);
        $this->accountingModel = model(AccountingModel::class);
        $this->financeControl  = new FinanceControlService();
        $this->postingService  = new AccountingPostingService();
        $this->config          = config(OSPOS::class)->settings;
    }

    private function orgId(): int
    {
        return TenantContext::currentOrganizationId();
    }

    private function actorId(): int
    {
        return (int) ($this->session->get('person_id') ?? 1);
    }

    private function baseViewData(string $activeTab, array $extra = []): array
    {
        return array_merge([
            'active_tab' => $activeTab,
            'lock_date'  => $this->accountingModel->getLockDate(),
            'success'    => $this->session->getFlashdata('success'),
            'error'      => $this->session->getFlashdata('error'),
            'config'     => $this->config,
        ], $extra);
    }

    public function getIndex(): string
    {
        return $this->getProfitLoss();
    }

    public function getProfitLoss(): string
    {
        $orgId        = $this->orgId();
        $startDate    = (string) ($this->request->getGet('start_date') ?: date('Y-m-01'));
        $endDate      = (string) ($this->request->getGet('end_date') ?: date('Y-m-d'));
        $costCentreId = (int) ($this->request->getGet('cost_centre_id', FILTER_SANITIZE_NUMBER_INT) ?: 0);
        $departmentId = (int) ($this->request->getGet('department_id', FILTER_SANITIZE_NUMBER_INT) ?: 0);

        $db          = Database::connect();
        $prefix      = $db->getPrefix();
        $hasSalesOrg = $db->fieldExists('organization_id', 'sales');
        $hasExpOrg   = $db->fieldExists('organization_id', 'expenses');

        $salesParams = [$startDate, $endDate];
        $salesOrgSql = '';
        if ($hasSalesOrg) {
            $salesOrgSql   = ' AND s.organization_id = ?';
            $salesParams[] = $orgId;
        }

        $salesRow = $db->query("
            SELECT
                COUNT(DISTINCT s.sale_id) AS total_sales_count,
                IFNULL(SUM(si.quantity_purchased * si.item_unit_price), 0) AS gross_sales,
                IFNULL(SUM(CASE
                    WHEN si.discount_type = 1 THEN (si.quantity_purchased * si.item_unit_price * si.discount / 100)
                    ELSE (si.quantity_purchased * si.discount)
                END), 0) AS total_discount,
                IFNULL(SUM(si.quantity_purchased * si.item_cost_price), 0) AS cogs
            FROM {$prefix}sales s
            JOIN {$prefix}sales_items si ON s.sale_id = si.sale_id
            WHERE s.sale_status = 0
              AND DATE(s.sale_time) BETWEEN ? AND ?{$salesOrgSql}
        ", $salesParams)->getRowArray();

        $grossSales  = (float) ($salesRow['gross_sales'] ?? 0);
        $discounts   = (float) ($salesRow['total_discount'] ?? 0);
        $netSales    = $grossSales - $discounts;
        $cogs        = (float) ($salesRow['cogs'] ?? 0);
        $grossProfit = $netSales - $cogs;

        $taxRow = $db->query("
            SELECT IFNULL(SUM(st.sale_tax_amount), 0) AS total_tax
            FROM {$prefix}sales s
            JOIN {$prefix}sales_taxes st ON s.sale_id = st.sale_id
            WHERE s.sale_status = 0
              AND DATE(s.sale_time) BETWEEN ? AND ?{$salesOrgSql}
        ", $salesParams)->getRowArray();
        $totalTax = (float) ($taxRow['total_tax'] ?? 0);

        $expParams = [$startDate, $endDate];
        $expOrgSql = '';
        if ($hasExpOrg) {
            $expOrgSql   = ' AND e.organization_id = ?';
            $expParams[] = $orgId;
        }

        $expenseRows = $db->query("
            SELECT
                ec.category_name,
                IFNULL(SUM(e.amount), 0) AS category_total
            FROM {$prefix}expenses e
            LEFT JOIN {$prefix}expense_categories ec ON e.expense_category_id = ec.expense_category_id
            WHERE e.deleted = 0
              AND DATE(e.date) BETWEEN ? AND ?{$expOrgSql}
            GROUP BY ec.category_name
            ORDER BY category_total DESC
        ", $expParams)->getResultArray();

        $totalExpenses = 0.0;
        foreach ($expenseRows as $exp) {
            $totalExpenses += (float) $exp['category_total'];
        }

        $netOperatingProfit = $grossProfit - $totalExpenses;

        $departments = $db->tableExists('departments')
            ? $db->table('departments')->where('organization_id', $orgId)->orderBy('name', 'asc')->get()->getResultArray()
            : [];

        return view('accounting/manage', $this->baseViewData('profit_loss', [
            'start_date'           => $startDate,
            'end_date'             => $endDate,
            'gross_sales'          => $grossSales,
            'discounts'            => $discounts,
            'net_sales'            => $netSales,
            'cogs'                 => $cogs,
            'gross_profit'         => $grossProfit,
            'total_tax'            => $totalTax,
            'expense_rows'         => $expenseRows,
            'total_expenses'       => $totalExpenses,
            'net_operating_profit' => $netOperatingProfit,
            'ledger_pl'            => $this->accountingModel->getLedgerProfitLoss(
                $orgId,
                $startDate,
                $endDate,
                $costCentreId > 0 ? $costCentreId : null,
                $departmentId > 0 ? $departmentId : null,
            ),
            'cost_centres'         => $this->financeControl->getCostCentres($orgId),
            'departments'          => $departments,
            'filter_cost_centre_id' => $costCentreId,
            'filter_department_id' => $departmentId,
        ]));
    }

    public function getBalanceSheet(): string
    {
        $orgId    = $this->orgId();
        $asOfDate = (string) ($this->request->getGet('end_date') ?: date('Y-m-d'));

        $db          = Database::connect();
        $prefix      = $db->getPrefix();
        $hasSalesOrg = $db->fieldExists('organization_id', 'sales');
        $hasExpOrg   = $db->fieldExists('organization_id', 'expenses');

        $salesFilter = $hasSalesOrg ? ' AND s.organization_id = ' . $orgId : '';
        $expFilter   = $hasExpOrg ? ' AND organization_id = ' . $orgId : '';

        $cashRow = $db->query("
            SELECT IFNULL(SUM(sp.payment_amount - sp.cash_refund), 0) AS total_cash
            FROM {$prefix}sales_payments sp
            JOIN {$prefix}sales s ON sp.sale_id = s.sale_id
            WHERE sp.payment_type = 'Cash'{$salesFilter}
        ")->getRowArray();
        $cashOnHand = (float) ($cashRow['total_cash'] ?? 0);

        $bankRow = $db->query("
            SELECT sp.payment_type, IFNULL(SUM(sp.payment_amount), 0) AS amount
            FROM {$prefix}sales_payments sp
            JOIN {$prefix}sales s ON sp.sale_id = s.sale_id
            WHERE sp.payment_type IN ('Bank Transfer', 'Debit Card', 'Credit Card', 'Wallet'){$salesFilter}
            GROUP BY sp.payment_type
        ")->getResultArray();

        $totalBankDigital = 0.0;
        foreach ($bankRow as $b) {
            $totalBankDigital += (float) $b['amount'];
        }

        $invRow = $db->query("
            SELECT IFNULL(SUM(iq.quantity * i.cost_price), 0) AS total_inventory_cost
            FROM {$prefix}item_quantities iq
            JOIN {$prefix}items i ON iq.item_id = i.item_id
            WHERE i.deleted = 0
        ")->getRowArray();
        $totalInventoryCost = (float) ($invRow['total_inventory_cost'] ?? 0);

        $arRow = $db->query("
            SELECT IFNULL(SUM(sp.payment_amount), 0) AS total_due
            FROM {$prefix}sales_payments sp
            JOIN {$prefix}sales s ON sp.sale_id = s.sale_id
            WHERE sp.payment_type = 'Due'{$salesFilter}
        ")->getRowArray();
        $accountsReceivable = (float) ($arRow['total_due'] ?? 0);

        $fixedAssetsRow = $db->query("
            SELECT IFNULL(SUM(purchase_cost - accumulated_depreciation), 0) AS net_fixed_assets
            FROM {$prefix}fixed_assets
            WHERE deleted = 0
        ")->getRowArray();
        $netFixedAssets = (float) ($fixedAssetsRow['net_fixed_assets'] ?? 0);

        $totalAssets = $cashOnHand + $totalBankDigital + $totalInventoryCost + $accountsReceivable + $netFixedAssets;

        $taxRow = $db->query("
            SELECT IFNULL(SUM(st.sale_tax_amount), 0) AS tax_payable
            FROM {$prefix}sales_taxes st
            JOIN {$prefix}sales s ON st.sale_id = s.sale_id
            WHERE 1=1{$salesFilter}
        ")->getRowArray();
        $taxPayable = (float) ($taxRow['tax_payable'] ?? 0);

        $apRow = $db->query("
            SELECT IFNULL(SUM(invoice_amount - paid_amount), 0) AS accounts_payable
            FROM {$prefix}purchase_order_invoices
            WHERE payment_status != 'paid'
        ")->getRowArray();
        $accountsPayable = max(0.0, (float) ($apRow['accounts_payable'] ?? 0));

        $totalLiabilities = $taxPayable + $accountsPayable;

        $allSalesRow = $db->query("
            SELECT IFNULL(SUM(si.quantity_purchased * (si.item_unit_price - si.item_cost_price)), 0) AS gross_profit
            FROM {$prefix}sales s
            JOIN {$prefix}sales_items si ON s.sale_id = si.sale_id
            WHERE s.sale_status = 0{$salesFilter}
        ")->getRowArray();
        $allTimeGrossProfit = (float) ($allSalesRow['gross_profit'] ?? 0);

        $allExpRow = $db->query("
            SELECT IFNULL(SUM(amount), 0) AS total_exp
            FROM {$prefix}expenses
            WHERE deleted = 0{$expFilter}
        ")->getRowArray();
        $allTimeExpenses = (float) ($allExpRow['total_exp'] ?? 0);

        $retainedEarnings = $allTimeGrossProfit - $allTimeExpenses;
        $ownerEquity      = $totalAssets - $totalLiabilities;

        return view('accounting/manage', $this->baseViewData('balance_sheet', [
            'as_of_date'          => $asOfDate,
            'cash_on_hand'        => $cashOnHand,
            'bank_rows'           => $bankRow,
            'total_bank_digital'  => $totalBankDigital,
            'inventory_valuation' => $totalInventoryCost,
            'accounts_receivable' => $accountsReceivable,
            'net_fixed_assets'    => $netFixedAssets,
            'total_assets'        => $totalAssets,
            'tax_payable'         => $taxPayable,
            'accounts_payable'    => $accountsPayable,
            'total_liabilities'   => $totalLiabilities,
            'retained_earnings'   => $retainedEarnings,
            'owner_equity'        => $ownerEquity,
            'total_equity_liab'   => $totalAssets,
            'aging'               => $this->accountingModel->getAgingSummary($asOfDate),
            'ledger_bs'           => $this->accountingModel->getLedgerBalanceSheet($orgId, $asOfDate),
        ]));
    }

    public function getGeneralLedger(): string
    {
        $orgId        = $this->orgId();
        $accountId    = (int) ($this->request->getGet('account_id', FILTER_SANITIZE_NUMBER_INT) ?: 0);
        $costCentreId = (int) ($this->request->getGet('cost_centre_id', FILTER_SANITIZE_NUMBER_INT) ?: 0);
        $startDate    = (string) ($this->request->getGet('start_date') ?: date('Y-m-01'));
        $endDate      = (string) ($this->request->getGet('end_date') ?: date('Y-m-d'));

        return view('accounting/manage', $this->baseViewData('general_ledger', [
            'start_date'            => $startDate,
            'end_date'              => $endDate,
            'selected_account_id'   => $accountId,
            'filter_cost_centre_id' => $costCentreId,
            'accounts'              => $this->accountingModel->getAccounts(),
            'cost_centres'          => $this->financeControl->getCostCentres($orgId),
            'gl'                    => $this->accountingModel->getGeneralLedger(
                $orgId,
                $accountId > 0 ? $accountId : null,
                $startDate,
                $endDate,
                $costCentreId > 0 ? $costCentreId : null,
            ),
        ]));
    }

    public function getChartOfAccounts(): string
    {
        return view('accounting/manage', $this->baseViewData('chart_of_accounts', [
            'accounts' => $this->accountingModel->getAccounts(),
        ]));
    }

    public function postSaveAccount(): RedirectResponse
    {
        $accountId = (int) $this->request->getPost('account_id', FILTER_SANITIZE_NUMBER_INT);
        $savedId   = $this->accountingModel->saveAccount($this->request->getPost(), $accountId > 0 ? $accountId : null);

        $this->session->setFlashdata(
            $savedId > 0 ? 'success' : 'error',
            $savedId > 0 ? 'Account saved successfully.' : 'Failed to save account.',
        );

        return redirect()->to('accounting/chartOfAccounts');
    }

    public function getJournalEntries(): string
    {
        $orgId     = $this->orgId();
        $startDate = (string) ($this->request->getGet('start_date') ?: date('Y-m-01'));
        $endDate   = (string) ($this->request->getGet('end_date') ?: date('Y-m-d'));

        $currencies = [];
        if (class_exists(Currency::class)) {
            $currencies = Database::connect()->table('currencies')->where('deleted', 0)->get()->getResultArray();
        }

        return view('accounting/manage', $this->baseViewData('journal_entries', [
            'start_date'      => $startDate,
            'end_date'        => $endDate,
            'accounts'        => $this->accountingModel->getAccounts(),
            'cost_centres'    => $this->financeControl->getCostCentres($orgId),
            'journal_entries' => $this->accountingModel->getJournalEntries($startDate, $endDate),
            'currencies'      => $currencies,
        ]));
    }

    public function postSaveJournalEntry(): RedirectResponse
    {
        $entryDate    = (string) $this->request->getPost('entry_date', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $reference    = (string) $this->request->getPost('reference', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $description  = (string) $this->request->getPost('description', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $currencyCode = (string) ($this->request->getPost('currency_code', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: 'USD');
        $exchangeRate = (float) ($this->request->getPost('exchange_rate', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION) ?: 1.0);
        $rawLines     = $this->request->getPost('lines');
        $lines        = is_array($rawLines) ? $rawLines : [];

        if ($this->accountingModel->isDateLocked($entryDate)) {
            $this->session->setFlashdata('error', 'Accounting period is locked or closed for ' . $entryDate);

            return redirect()->to('accounting/journalEntries');
        }

        $entryId = $this->accountingModel->createJournalEntry(
            $entryDate,
            $description,
            $lines,
            $this->actorId(),
            $reference,
            $currencyCode,
            $exchangeRate,
        );

        $this->session->setFlashdata(
            $entryId > 0 ? 'success' : 'error',
            $entryId > 0 ? 'Manual journal entry posted.' : 'Invalid journal entry: debits must equal credits.',
        );

        return redirect()->to('accounting/journalEntries');
    }

    public function postReverseJournal(int $journalEntryId): RedirectResponse
    {
        $reason       = trim((string) ($this->request->getPost('reversal_reason', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: 'Manual reversal'));
        $reversalDate = (string) ($this->request->getPost('reversal_date', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: date('Y-m-d'));

        $reversedId = $this->postingService->reverseEntry($this->orgId(), $journalEntryId, $this->actorId(), $reason, $reversalDate);

        $this->session->setFlashdata(
            $reversedId > 0 ? 'success' : 'error',
            $reversedId > 0 ? 'Reversal journal posted (JE #' . $reversedId . ').' : 'Could not reverse journal entry (already reversed or period locked).',
        );

        return redirect()->to('accounting/journalEntries');
    }

    public function getTrialBalance(): string
    {
        $asOfDate     = (string) ($this->request->getGet('end_date') ?: date('Y-m-d'));
        $trialBalance = $this->accountingModel->getTrialBalance($asOfDate);

        return view('accounting/manage', $this->baseViewData('trial_balance', [
            'as_of_date'    => $asOfDate,
            'trial_balance' => $trialBalance,
        ]));
    }

    public function getCashFlow(): string
    {
        $startDate = (string) ($this->request->getGet('start_date') ?: date('Y-m-01'));
        $endDate   = (string) ($this->request->getGet('end_date') ?: date('Y-m-d'));

        return view('accounting/manage', $this->baseViewData('cash_flow', [
            'start_date' => $startDate,
            'end_date'   => $endDate,
            'cash_flow'  => $this->accountingModel->getCashFlowStatement($startDate, $endDate),
        ]));
    }

    public function getPeriods(): string
    {
        $orgId = $this->orgId();

        return view('accounting/manage', $this->baseViewData('periods', [
            'periods'  => $this->financeControl->getAccountingPeriods($orgId),
            'accounts' => $this->accountingModel->getAccounts(),
        ]));
    }

    public function postSavePeriod(): RedirectResponse
    {
        $savedId = $this->financeControl->saveAccountingPeriod($this->orgId(), $this->request->getPost());
        $this->session->setFlashdata(
            $savedId !== false ? 'success' : 'error',
            $savedId !== false ? 'Accounting period saved.' : 'Failed to save period (check date overlap or name).',
        );

        return redirect()->to('accounting/periods');
    }

    public function postClosePeriod(): RedirectResponse
    {
        $periodId   = (int) $this->request->getPost('period_id', FILTER_SANITIZE_NUMBER_INT);
        $closeToRe  = $this->request->getPost('close_to_retained_earnings') === '1';
        $result     = $this->financeControl->closeAccountingPeriod($this->orgId(), $periodId, $this->actorId(), $closeToRe);

        $this->session->setFlashdata(
            ! empty($result['success']) ? 'success' : 'error',
            (string) ($result['message'] ?? 'Period closing failed.'),
        );

        return redirect()->to('accounting/periods');
    }

    public function postPostOpeningBalances(): RedirectResponse
    {
        $asOfDate = (string) ($this->request->getPost('as_of_date', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: date('Y-m-d'));
        $balances = $this->request->getPost('balances');
        $jeId     = $this->financeControl->postOpeningBalances(
            $this->orgId(),
            $asOfDate,
            is_array($balances) ? $balances : [],
            $this->actorId(),
        );

        $this->session->setFlashdata(
            $jeId > 0 ? 'success' : 'error',
            $jeId > 0 ? 'Opening balances updated and posted.' : 'No opening balance changes or invalid input.',
        );

        return redirect()->to('accounting/periods');
    }

    public function getAccountsReceivable(): string
    {
        $orgId    = $this->orgId();
        $asOfDate = (string) ($this->request->getGet('as_of_date') ?: date('Y-m-d'));

        return view('accounting/manage', $this->baseViewData('accounts_receivable', [
            'as_of_date' => $asOfDate,
            'ar'         => $this->financeControl->getReceivablesDetail($orgId, $asOfDate),
            'aging'      => $this->accountingModel->getAgingSummary($asOfDate),
        ]));
    }

    public function getCustomerStatement(int $customerId): string
    {
        $orgId     = $this->orgId();
        $startDate = (string) ($this->request->getGet('start_date') ?: date('Y-01-01'));
        $endDate   = (string) ($this->request->getGet('end_date') ?: date('Y-m-d'));

        $statement = $this->financeControl->getCustomerStatement($orgId, $customerId, $startDate, $endDate);
        if ($statement === null) {
            throw PageNotFoundException::forPageNotFound('Customer statement not found.');
        }

        return view('accounting/manage', $this->baseViewData('customer_statement', [
            'start_date' => $startDate,
            'end_date'   => $endDate,
            'statement'  => $statement,
        ]));
    }

    public function postUpdateCustomerCredit(int $customerId): RedirectResponse
    {
        $creditLimitRaw = trim((string) $this->request->getPost('credit_limit', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $termsDays      = max(0, (int) $this->request->getPost('credit_terms_days', FILTER_SANITIZE_NUMBER_INT));
        $creditLimit    = $creditLimitRaw === '' ? null : round((float) $creditLimitRaw, 2);

        $db = Database::connect();
        $updated = $db->table('customers')
            ->where('person_id', $customerId)
            ->update([
                'credit_limit'      => $creditLimit,
                'credit_terms_days' => $termsDays,
            ]);

        $this->session->setFlashdata(
            $updated ? 'success' : 'error',
            $updated ? 'Customer credit settings updated.' : 'Failed to update customer credit settings.',
        );

        return redirect()->to('accounting/accountsReceivable');
    }

    public function getAccountsPayable(): string
    {
        $orgId    = $this->orgId();
        $asOfDate = (string) ($this->request->getGet('as_of_date') ?: date('Y-m-d'));

        return view('accounting/manage', $this->baseViewData('accounts_payable', [
            'as_of_date'    => $asOfDate,
            'ap'            => $this->financeControl->getPayablesDetail($orgId, $asOfDate),
            'cash_accounts' => $this->financeControl->getCashBankAccounts($orgId),
        ]));
    }

    public function postScheduleSupplierPayment(): RedirectResponse
    {
        $orgId     = $this->orgId();
        $supplierId = (int) $this->request->getPost('supplier_id', FILTER_SANITIZE_NUMBER_INT);
        $invoiceId  = (int) $this->request->getPost('po_invoice_id', FILTER_SANITIZE_NUMBER_INT);
        $dueDate    = (string) ($this->request->getPost('scheduled_date', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: date('Y-m-d'));
        $amount     = round((float) $this->request->getPost('amount', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION), 4);
        $cashAcctId = (int) $this->request->getPost('cash_account_id', FILTER_SANITIZE_NUMBER_INT);
        $notes      = trim((string) $this->request->getPost('notes', FILTER_SANITIZE_FULL_SPECIAL_CHARS));

        if ($supplierId < 1 || $amount <= 0) {
            $this->session->setFlashdata('error', 'Supplier and positive payment amount are required.');

            return redirect()->to('accounting/accountsPayable');
        }

        $db  = Database::connect();
        $now = date('Y-m-d H:i:s');
        $db->table('supplier_payment_schedules')->insert([
            'organization_id' => $orgId,
            'supplier_id'     => $supplierId,
            'po_invoice_id'   => $invoiceId > 0 ? $invoiceId : null,
            'scheduled_date'  => date('Y-m-d'),
            'due_date'        => $dueDate,
            'amount_due'      => $amount,
            'currency_code'   => (string) ($this->request->getPost('currency_code', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: 'USD'),
            'status'          => 'scheduled',
            'cash_account_id' => $cashAcctId > 0 ? $cashAcctId : null,
            'notes'           => $notes !== '' ? mb_substr($notes, 0, 255) : null,
            'created_by'      => $this->actorId(),
            'created_at'      => $now,
        ]);
        $scheduleId = (int) $db->insertID();

        if ($this->request->getPost('submit_for_auth') === '1' && $scheduleId > 0) {
            $this->financeControl->requestPaymentAuthorization($orgId, $this->actorId(), [
                'source_type'     => $invoiceId > 0 ? 'po_invoice' : 'ap_schedule',
                'source_id'       => $invoiceId > 0 ? $invoiceId : $scheduleId,
                'supplier_id'     => $supplierId,
                'cash_account_id' => $cashAcctId > 0 ? $cashAcctId : null,
                'amount'          => $amount,
                'payment_method'  => 'Bank Transfer',
                'description'     => $notes ?: "Scheduled supplier payment #{$scheduleId}",
            ]);
            $db->table('supplier_payment_schedules')->where('schedule_id', $scheduleId)->update(['status' => 'authorized']);
        }

        $this->session->setFlashdata('success', 'Supplier payment scheduled.');

        return redirect()->to('accounting/accountsPayable');
    }

    public function getCashBank(): string
    {
        $orgId = $this->orgId();

        return view('accounting/manage', $this->baseViewData('cash_bank', [
            'cash_accounts' => $this->financeControl->getCashBankAccounts($orgId),
            'accounts'      => $this->accountingModel->getAccounts(),
            'currencies'    => Database::connect()->table('currencies')->where('deleted', 0)->get()->getResultArray(),
        ]));
    }

    public function postSaveCashAccount(): RedirectResponse
    {
        $saved = $this->financeControl->saveCashBankAccount($this->orgId(), $this->actorId(), $this->request->getPost());
        $this->session->setFlashdata(
            $saved !== false ? 'success' : 'error',
            $saved !== false ? 'Cash/Bank account saved.' : 'Failed to save Cash/Bank account.',
        );

        return redirect()->to('accounting/cashBank');
    }

    public function postInternalTransfer(): RedirectResponse
    {
        $fromId    = (int) $this->request->getPost('from_cash_account_id', FILTER_SANITIZE_NUMBER_INT);
        $toId      = (int) $this->request->getPost('to_cash_account_id', FILTER_SANITIZE_NUMBER_INT);
        $amount    = (float) $this->request->getPost('amount', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
        $date      = (string) ($this->request->getPost('transfer_date', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: date('Y-m-d'));
        $reference = (string) $this->request->getPost('reference', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

        $jeId = $this->financeControl->postInternalTransfer($this->orgId(), $fromId, $toId, $amount, $date, $reference, $this->actorId());
        $this->session->setFlashdata(
            $jeId > 0 ? 'success' : 'error',
            $jeId > 0 ? 'Internal bank transfer posted.' : 'Internal transfer failed (check accounts, balance, and amount).',
        );

        return redirect()->to('accounting/cashBank');
    }

    public function getBankReconciliation(): string
    {
        $orgId     = $this->orgId();
        $startDate = (string) ($this->request->getGet('start_date') ?: date('Y-m-01'));
        $endDate   = (string) ($this->request->getGet('end_date') ?: date('Y-m-d'));

        $db     = Database::connect();
        $prefix = $db->getPrefix();

        $rows = $db->query("
            SELECT
                s.sale_id,
                s.sale_time,
                s.invoice_number,
                CONCAT(p.first_name, ' ', p.last_name) AS customer_name,
                sp.payment_type,
                sp.payment_amount,
                sp.reference_code
            FROM {$prefix}sales_payments sp
            JOIN {$prefix}sales s ON sp.sale_id = s.sale_id
            LEFT JOIN {$prefix}people p ON s.customer_id = p.person_id
            WHERE sp.payment_type IN ('Bank Transfer', 'Debit Card', 'Credit Card', 'Wallet')
              AND DATE(s.sale_time) BETWEEN ? AND ?
            ORDER BY s.sale_time DESC
        ", [$startDate, $endDate])->getResultArray();

        $totalElectronic = 0.0;
        $totalWithRef    = 0.0;
        $totalPendingRef = 0.0;

        foreach ($rows as $r) {
            $amt = (float) $r['payment_amount'];
            $totalElectronic += $amt;
            if (! empty($r['reference_code'])) {
                $totalWithRef += $amt;
            } else {
                $totalPendingRef += $amt;
            }
        }

        return view('accounting/manage', $this->baseViewData('bank_reconciliation', [
            'start_date'        => $startDate,
            'end_date'          => $endDate,
            'transactions'      => $rows,
            'total_electronic'  => $totalElectronic,
            'total_with_ref'    => $totalWithRef,
            'total_pending_ref' => $totalPendingRef,
            'cash_accounts'     => $this->financeControl->getCashBankAccounts($orgId),
            'reconciliations'   => $this->financeControl->getBankReconciliations($orgId),
            'journal_entries'   => $this->accountingModel->getJournalEntries($startDate, $endDate),
        ]));
    }

    public function postCreateReconciliation(): RedirectResponse
    {
        $cashAccountId = (int) $this->request->getPost('cash_account_id', FILTER_SANITIZE_NUMBER_INT);
        $statementDate = (string) ($this->request->getPost('statement_date', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: date('Y-m-d'));
        $reference     = (string) $this->request->getPost('statement_reference', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $endingBalance = (float) $this->request->getPost('statement_ending_balance', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);

        $recId = $this->financeControl->createBankReconciliation(
            $this->orgId(),
            $cashAccountId,
            $statementDate,
            $reference,
            $endingBalance,
            $this->actorId(),
        );

        $this->session->setFlashdata(
            $recId !== false ? 'success' : 'error',
            $recId !== false ? 'Bank reconciliation session created.' : 'Failed to create bank reconciliation.',
        );

        return redirect()->to('accounting/bankReconciliation');
    }

    public function postAddStatementLine(int $reconciliationId): RedirectResponse
    {
        $lineId = $this->financeControl->addBankStatementLine($this->orgId(), $reconciliationId, $this->request->getPost());
        $this->session->setFlashdata(
            $lineId !== false ? 'success' : 'error',
            $lineId !== false ? 'Bank statement line added.' : 'Failed to add bank statement line.',
        );

        return redirect()->to('accounting/bankReconciliation');
    }

    public function postMatchStatementLine(int $statementLineId): RedirectResponse
    {
        $jeId = (int) $this->request->getPost('journal_entry_id', FILTER_SANITIZE_NUMBER_INT);
        $ok   = $this->financeControl->matchStatementLine($this->orgId(), $statementLineId, $jeId, $this->actorId());

        $this->session->setFlashdata(
            $ok ? 'success' : 'error',
            $ok ? 'Statement line matched to journal entry.' : 'Failed to match statement line.',
        );

        return redirect()->to('accounting/bankReconciliation');
    }

    public function postFinalizeReconciliation(int $reconciliationId): RedirectResponse
    {
        $ok = $this->financeControl->finalizeBankReconciliation($this->orgId(), $reconciliationId, $this->actorId());
        $this->session->setFlashdata(
            $ok ? 'success' : 'error',
            $ok ? 'Bank reconciliation finalized.' : 'Cannot finalize: ensure statement ending balance matches book balance.',
        );

        return redirect()->to('accounting/bankReconciliation');
    }

    public function getPettyCash(): string
    {
        $orgId = $this->orgId();

        return view('accounting/manage', $this->baseViewData('petty_cash', [
            'vouchers'      => $this->financeControl->getPettyCashVouchers($orgId),
            'cash_accounts' => $this->financeControl->getCashBankAccounts($orgId),
            'accounts'      => $this->accountingModel->getAccounts(),
            'cost_centres'  => $this->financeControl->getCostCentres($orgId),
        ]));
    }

    public function postCreatePettyCash(): RedirectResponse
    {
        $voucherId = $this->financeControl->createPettyCashVoucher($this->orgId(), $this->actorId(), $this->request->getPost());
        $this->session->setFlashdata(
            $voucherId !== false ? 'success' : 'error',
            $voucherId !== false ? 'Petty cash voucher submitted.' : 'Failed to create petty cash voucher.',
        );

        return redirect()->to('accounting/pettyCash');
    }

    public function postApprovePettyCash(int $voucherId): RedirectResponse
    {
        $result = $this->financeControl->approveAndDisbursePettyCash($this->orgId(), $voucherId, $this->actorId());
        $this->session->setFlashdata(
            ! empty($result['success']) ? 'success' : 'error',
            (string) ($result['message'] ?? 'Petty cash action failed.'),
        );

        return redirect()->to('accounting/pettyCash');
    }

    public function getBudgets(): string
    {
        $orgId     = $this->orgId();
        $startDate = (string) ($this->request->getGet('start_date') ?: date('Y-01-01'));
        $endDate   = (string) ($this->request->getGet('end_date') ?: date('Y-m-d'));
        $db        = Database::connect();

        return view('accounting/manage', $this->baseViewData('budgets', [
            'start_date'      => $startDate,
            'end_date'        => $endDate,
            'cost_centres'    => $this->financeControl->getCostCentres($orgId),
            'budgets'         => $this->financeControl->getBudgets($orgId),
            'dept_spend'      => $this->financeControl->getDepartmentalExpenditure($orgId, $startDate, $endDate),
            'accounts'        => $this->accountingModel->getAccounts(),
            'departments'     => $db->tableExists('departments')
                ? $db->table('departments')->where('organization_id', $orgId)->orderBy('name', 'asc')->get()->getResultArray()
                : [],
        ]));
    }

    public function postSaveCostCentre(): RedirectResponse
    {
        $id = $this->financeControl->saveCostCentre($this->orgId(), $this->actorId(), $this->request->getPost());
        $this->session->setFlashdata(
            $id !== false ? 'success' : 'error',
            $id !== false ? 'Cost centre saved.' : 'Failed to save cost centre (duplicate code or invalid fields).',
        );

        return redirect()->to('accounting/budgets');
    }

    public function postSaveBudget(): RedirectResponse
    {
        $id = $this->financeControl->createBudget($this->orgId(), $this->actorId(), $this->request->getPost());
        $this->session->setFlashdata(
            $id !== false ? 'success' : 'error',
            $id !== false ? 'Budget created.' : 'Failed to create budget (include at least one positive allocation line).',
        );

        return redirect()->to('accounting/budgets');
    }

    public function getMultiCurrency(): string
    {
        $orgId      = $this->orgId();
        $db         = Database::connect();
        $currencies = $db->tableExists('currencies')
            ? model(Currency::class)->get_all()->getResultArray()
            : [];

        return view('accounting/manage', $this->baseViewData('multi_currency', [
            'currencies'    => $currencies,
            'cash_accounts' => $this->financeControl->getCashBankAccounts($orgId),
        ]));
    }

    public function postSaveCurrencyRate(): RedirectResponse
    {
        $code   = strtoupper(trim((string) $this->request->getPost('code', FILTER_SANITIZE_FULL_SPECIAL_CHARS)));
        $name   = trim((string) $this->request->getPost('name', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $symbol = trim((string) $this->request->getPost('symbol', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $rate   = (float) $this->request->getPost('exchange_rate', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);

        if ($code === '' || strlen($code) !== 3 || $rate <= 0) {
            $this->session->setFlashdata('error', 'Valid 3-letter currency code and positive exchange rate required.');

            return redirect()->to('accounting/multiCurrency');
        }

        $db       = Database::connect();
        $existing = $db->table('currencies')->where('currency_code', $code)->get()->getRow();
        $payload  = [
            'currency_code'   => $code,
            'currency_name'   => $name !== '' ? $name : $code,
            'currency_symbol' => $symbol !== '' ? $symbol : $code,
            'exchange_rate' => round($rate, 6),
        ];

        if ($existing !== null) {
            $db->table('currencies')->where('currency_id', (int) $existing->currency_id)->update($payload);
        } else {
            $payload['is_default'] = 0;
            $payload['deleted']    = 0;
            $db->table('currencies')->insert($payload);
        }

        $this->session->setFlashdata('success', 'Currency rate saved.');

        return redirect()->to('accounting/multiCurrency');
    }

    public function postRunFxRevaluation(): RedirectResponse
    {
        $asOfDate = (string) ($this->request->getPost('as_of_date', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: date('Y-m-d'));
        $result   = $this->accountingModel->runFxRevaluation($this->orgId(), $asOfDate, $this->actorId());

        $this->session->setFlashdata(
            ($result['journal_entry_id'] ?? 0) > 0 ? 'success' : 'error',
            ($result['journal_entry_id'] ?? 0) > 0
                ? 'FX revaluation posted for ' . $result['revalued'] . ' accounts (JE #' . $result['journal_entry_id'] . ').'
                : 'No foreign-currency revaluation differences detected.',
        );

        return redirect()->to('accounting/multiCurrency');
    }

    public function getFixedAssets(): string
    {
        return view('accounting/manage', $this->baseViewData('fixed_assets', [
            'fixed_assets' => $this->accountingModel->getFixedAssets(),
        ]));
    }

    public function postSaveFixedAsset(): RedirectResponse
    {
        $assetId = $this->accountingModel->saveFixedAsset(
            $this->request->getPost(),
            $this->actorId(),
        );

        $this->session->setFlashdata(
            $assetId > 0 ? 'success' : 'error',
            $assetId > 0 ? 'Fixed asset registered.' : 'Failed to register fixed asset.',
        );

        return redirect()->to('accounting/fixedAssets');
    }

    public function postDepreciateAsset(int $assetId): RedirectResponse
    {
        $asOfDate = (string) ($this->request->getPost('as_of_date', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: date('Y-m-d'));
        $amount   = $this->accountingModel->runDepreciation($assetId, $asOfDate, $this->actorId());

        $this->session->setFlashdata(
            $amount > 0 ? 'success' : 'error',
            $amount > 0 ? 'Depreciation posted: ' . to_currency($amount) : 'No depreciation applicable for the selected date.',
        );

        return redirect()->to('accounting/fixedAssets');
    }

    public function getTaxCompliance(): string
    {
        $taxYear = (int) ($this->request->getGet('tax_year', FILTER_SANITIZE_NUMBER_INT) ?: date('Y'));
        $db      = Database::connect();

        $taxCodes = [];
        if ($db->tableExists('tax_codes')) {
            $tcBuilder = $db->table('tax_codes');
            if ($db->fieldExists('deleted', 'tax_codes')) {
                $tcBuilder->where('deleted', 0);
            }
            $taxCodes = $tcBuilder->get()->getResultArray();
        }

        $taxCategories = [];
        if ($db->tableExists('tax_categories')) {
            $tcatBuilder = $db->table('tax_categories');
            if ($db->fieldExists('deleted', 'tax_categories')) {
                $tcatBuilder->where('deleted', 0);
            }
            $taxCategories = $tcatBuilder->get()->getResultArray();
        }

        $accounts = $this->accountingModel->getAccounts();
        $taxAccounts = array_values(array_filter(
            $accounts,
            static fn(array $acct): bool => in_array((string) $acct['account_code'], ['2100', '2110'], true),
        ));

        return view('accounting/manage', $this->baseViewData('tax_compliance', [
            'tax_year'       => $taxYear,
            'vendors'        => $this->accountingModel->get1099Report($taxYear),
            'tax_codes'      => $taxCodes,
            'tax_categories' => $taxCategories,
            'tax_accounts'   => $taxAccounts,
        ]));
    }

    public function postSaveVendorTaxProfile(int $supplierId): RedirectResponse
    {
        $isEligible     = $this->request->getPost('is_1099_eligible') === '1';
        $w9Status       = (string) ($this->request->getPost('w9_status', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: 'missing');
        $taxId          = (string) $this->request->getPost('tax_id', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $classification = (string) $this->request->getPost('tax_classification', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $formType       = (string) ($this->request->getPost('form_1099_type', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: '1099-NEC');

        $saved = $this->accountingModel->updateSupplierTaxProfile(
            $supplierId,
            $isEligible,
            $w9Status,
            $taxId,
            $classification,
            $formType,
        );

        $this->session->setFlashdata(
            $saved ? 'success' : 'error',
            $saved ? '1099 / W-9 profile updated.' : 'Failed to update vendor tax profile.',
        );

        return redirect()->to('accounting/taxCompliance');
    }

    public function getControls(): string
    {
        $orgId = $this->orgId();
        $db    = Database::connect();

        $policies = $db->tableExists('spending_limit_policies')
            ? $db->table('spending_limit_policies')->where('organization_id', $orgId)->orderBy('policy_id', 'desc')->get()->getResultArray()
            : [];

        $authorizations = $db->tableExists('payment_authorizations')
            ? $db->table('payment_authorizations')->where('organization_id', $orgId)->orderBy('authorization_id', 'desc')->limit(100)->get()->getResultArray()
            : [];

        $departments = $db->tableExists('departments')
            ? $db->table('departments')->where('organization_id', $orgId)->orderBy('name', 'asc')->get()->getResultArray()
            : [];

        return view('accounting/manage', $this->baseViewData('controls', [
            'policies'       => $policies,
            'authorizations' => $authorizations,
            'cash_accounts'  => $this->financeControl->getCashBankAccounts($orgId),
            'departments'    => $departments,
            'cost_centres'   => $this->financeControl->getCostCentres($orgId),
            'audit_logs'     => $this->financeControl->getFinancialAuditTrail($orgId, 100),
        ]));
    }

    public function postSaveSpendingLimit(): RedirectResponse
    {
        $id = $this->financeControl->saveSpendingLimitPolicy($this->orgId(), $this->actorId(), $this->request->getPost());
        $this->session->setFlashdata(
            $id !== false ? 'success' : 'error',
            $id !== false ? 'Spending limit policy saved.' : 'Failed to save spending limit policy.',
        );

        return redirect()->to('accounting/controls');
    }

    public function postRequestPaymentAuthorization(): RedirectResponse
    {
        $result = $this->financeControl->requestPaymentAuthorization($this->orgId(), $this->actorId(), $this->request->getPost());
        $this->session->setFlashdata(
            ! empty($result['success']) ? 'success' : 'error',
            (string) ($result['message'] ?? 'Payment authorization request failed.'),
        );

        return redirect()->to('accounting/controls');
    }

    public function postDecidePaymentAuthorization(int $authorizationId): RedirectResponse
    {
        $decision = (string) $this->request->getPost('decision', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $reason   = trim((string) $this->request->getPost('reason', FILTER_SANITIZE_FULL_SPECIAL_CHARS));

        $result = $this->financeControl->decidePaymentAuthorization(
            $this->orgId(),
            $authorizationId,
            $decision,
            $this->actorId(),
            $reason !== '' ? $reason : null,
        );

        $this->session->setFlashdata(
            ! empty($result['success']) ? 'success' : 'error',
            (string) ($result['message'] ?? 'Decision failed.'),
        );

        return redirect()->to('accounting/controls');
    }

    public function postExecutePaymentAuthorization(int $authorizationId): RedirectResponse
    {
        $result = $this->financeControl->executePaymentAuthorization($this->orgId(), $authorizationId, $this->actorId());
        $this->session->setFlashdata(
            ! empty($result['success']) ? 'success' : 'error',
            (string) ($result['message'] ?? 'Execution failed.'),
        );

        return redirect()->to('accounting/controls');
    }

    public function postSetLockDate(): RedirectResponse
    {
        $lockDate = (string) $this->request->getPost('accounting_lock_date', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $saved    = $this->accountingModel->setLockDate($lockDate);

        $this->session->setFlashdata(
            $saved ? 'success' : 'error',
            $saved ? 'Accounting period lock date updated.' : 'Invalid lock date.',
        );

        return redirect()->back();
    }
}
