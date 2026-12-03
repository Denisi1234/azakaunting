<?php

namespace App\Controllers;

use App\Libraries\AccountingPostingService;
use App\Libraries\AccountingWorkspaceService;
use App\Libraries\EnterpriseDocumentBuilder;
use App\Libraries\FinanceControlService;
use App\Libraries\TenantContext;
use App\Models\AccountingModel;
use App\Models\BankRule;
use App\Models\Currency;
use App\Models\Expense;
use App\Models\Item;
use App\Models\Receiving;
use App\Models\RecurringSchedule;
use App\Models\Sale;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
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
    private AccountingWorkspaceService $workspaceService;

    public function __construct()
    {
        parent::__construct('reports');

        $this->sale             = model(Sale::class);
        $this->expense          = model(Expense::class);
        $this->item             = model(Item::class);
        $this->receiving        = model(Receiving::class);
        $this->accountingModel  = model(AccountingModel::class);
        $this->financeControl   = new FinanceControlService();
        $this->postingService   = new AccountingPostingService();
        $this->workspaceService = new AccountingWorkspaceService();
        $this->config           = config(OSPOS::class)->settings;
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
        $lockDate = $this->accountingModel->getLockDate();
        $overview = $this->workspaceService->getOverviewData($this->orgId(), $lockDate);

        return view('accounting/overview', $this->baseViewData('overview', [
            'kpis'           => $overview['kpis'],
            'journals'       => $overview['journals'],
            'periodLabel'    => $overview['period_label'],
            'currencySymbol' => (string) ($this->config['currency_symbol'] ?? ''),
        ]));
    }

    public function getInvoices(): string
    {
        $status  = trim((string) ($this->request->getGet('status') ?? 'all'));
        $search  = trim((string) ($this->request->getGet('q') ?? ''));
        $page    = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage = 25;

        $listing = $this->workspaceService->listCustomerInvoices(
            $this->orgId(),
            $status,
            $search,
            $page,
            $perPage,
        );

        return view('accounting/invoices', $this->baseViewData('invoices', [
            'activeStatus'   => $status,
            'searchQuery'    => $search,
            'invoices'       => $listing['invoices'],
            'totalInvoices'  => $listing['total'],
            'sumUntaxed'     => $listing['sum_untaxed'],
            'sumTotal'       => $listing['sum_total'],
            'sumDue'         => $listing['sum_due'],
            'counts'         => $listing['counts'],
            'page'           => $listing['page'],
            'perPage'        => $listing['per_page'],
            'currencySymbol' => (string) ($this->config['currency_symbol'] ?? ''),
        ]));
    }

    public function postRegisterInvoicePayment(int $saleId): RedirectResponse
    {
        $amount      = (float) ($this->request->getPost('payment_amount') ?? 0);
        $paymentType = trim((string) ($this->request->getPost('payment_type') ?? 'Cash'));
        $reference   = trim((string) ($this->request->getPost('reference_code') ?? ''));

        if ($amount <= 0) {
            return redirect()->to('accounting/invoices')->with('error', 'Please enter a valid payment amount greater than zero.');
        }

        $ok = $this->workspaceService->registerInvoicePayment($saleId, $amount, $paymentType, $reference, $this->actorId());

        if (! $ok) {
            return redirect()->to('accounting/invoices')->with('error', 'Could not register payment for this invoice.');
        }

        return redirect()->to('accounting/invoices')->with('success', 'Payment registered successfully.');
    }

    public function getBills(): string
    {
        $search  = trim((string) ($this->request->getGet('q') ?? ''));
        $page    = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage = 25;

        $listing = $this->workspaceService->listVendorBills(
            $this->orgId(),
            $search,
            $page,
            $perPage,
        );

        return view('accounting/bills', $this->baseViewData('bills', [
            'searchQuery'    => $search,
            'bills'          => $listing['bills'],
            'totalBills'     => $listing['total'],
            'sumTotal'       => $listing['sum_total'],
            'page'           => $listing['page'],
            'perPage'        => $listing['per_page'],
            'currencySymbol' => (string) ($this->config['currency_symbol'] ?? ''),
        ]));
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
                    WHEN si.discount_type = 0 THEN (si.quantity_purchased * si.item_unit_price * si.discount / 100)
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

        $this->postingService->syncUnpostedCompletedSales($orgId, $this->actorId(), $startDate, $endDate);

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
            'cost_centres'          => $this->financeControl->getCostCentres($orgId),
            'departments'           => $departments,
            'filter_cost_centre_id' => $costCentreId,
            'filter_department_id'  => $departmentId,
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

        $taxIncluded = ! empty($this->config['tax_included']);
        $taxSql      = $taxIncluded
            ? '0'
            : "COALESCE((SELECT SUM(st.sale_tax_amount) FROM {$prefix}sales_taxes st WHERE st.sale_id = s.sale_id), 0)";
        $arRow = $db->query("
            SELECT IFNULL(SUM(GREATEST(0, inv.invoice_total - inv.paid_amount)), 0) AS total_due
            FROM (
                SELECT
                    s.sale_id,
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
                  AND DATE(s.sale_time) <= ?{$salesFilter}
            ) AS inv
            WHERE (inv.invoice_total - inv.paid_amount) > 0.01
        ", [$asOfDate])->getRowArray();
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

        $this->postingService->syncUnpostedCompletedSales($orgId, $this->actorId(), null, $asOfDate);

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

        $this->postingService->syncUnpostedCompletedSales($orgId, $this->actorId(), null, $endDate);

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
        $asOfDate = (string) ($this->request->getGet('end_date') ?: date('Y-m-d'));
        $this->postingService->syncUnpostedCompletedSales($this->orgId(), $this->actorId(), null, $asOfDate);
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
        $periodId  = (int) $this->request->getPost('period_id', FILTER_SANITIZE_NUMBER_INT);
        $closeToRe = $this->request->getPost('close_to_retained_earnings') === '1';
        $result    = $this->financeControl->closeAccountingPeriod($this->orgId(), $periodId, $this->actorId(), $closeToRe);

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
            'as_of_date'      => $asOfDate,
            'ar'              => $this->financeControl->getReceivablesDetail($orgId, $asOfDate),
            'aging'           => $this->accountingModel->getAgingSummary($asOfDate),
            'payment_methods' => $this->getNonDuePaymentMethods(),
        ]));
    }

    public function postRecordReceivablePayment(): RedirectResponse
    {
        $orgId         = $this->orgId();
        $saleId        = (int) $this->request->getPost('sale_id', FILTER_SANITIZE_NUMBER_INT);
        $customerId    = (int) $this->request->getPost('customer_id', FILTER_SANITIZE_NUMBER_INT);
        $rawAmount     = (string) ($this->request->getPost('payment_amount') ?? '');
        $parsedAmount  = parse_decimals($rawAmount);
        $amount        = $parsedAmount !== false ? round((float) $parsedAmount, 2) : 0.0;
        $paymentType   = trim((string) ($this->request->getPost('payment_type', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: 'Cash'));
        $paymentDate   = trim((string) ($this->request->getPost('payment_date', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: date('Y-m-d')));
        $referenceCode = trim((string) ($this->request->getPost('reference_code', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''));
        $redirectTo    = (string) ($this->request->getPost('redirect_to') ?? '');

        $targetUrl = ($redirectTo === 'customer_statement' && $customerId > 0)
            ? 'accounting/customerStatement/' . $customerId
            : 'accounting/accountsReceivable';

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $paymentDate)) {
            $paymentDate = date('Y-m-d');
        }

        if ($saleId < 1 || $amount <= 0 || $paymentType === '' || str_contains(strtolower($paymentType), 'due')) {
            $this->session->setFlashdata('error', 'Select an open invoice, a valid payment method, and a positive payment amount.');

            return redirect()->to($targetUrl);
        }

        $db        = Database::connect();
        $saleQuery = $db->table('sales')->where('sale_id', $saleId)->where('sale_status', COMPLETED);
        if ($db->fieldExists('organization_id', 'sales')) {
            $saleQuery->where('organization_id', $orgId);
        }
        $sale = $saleQuery->get()->getRowArray();

        if ($sale === null) {
            $this->session->setFlashdata('error', 'Invoice not found or not eligible for payment.');

            return redirect()->to($targetUrl);
        }

        $balanceInfo = $this->computeInvoiceBalance($saleId);
        if ($balanceInfo['balance_due'] <= 0.01) {
            $this->session->setFlashdata('error', 'This invoice is already paid in full.');

            return redirect()->to($targetUrl);
        }

        if ($amount > $balanceInfo['balance_due'] + 0.01) {
            $this->session->setFlashdata('error', 'Payment amount cannot exceed the open balance of ' . to_currency($balanceInfo['balance_due']) . '.');

            return redirect()->to($targetUrl);
        }

        $actorId = $this->actorId();
        $db->table('sales_payments')->insert([
            'sale_id'         => $saleId,
            'payment_type'    => mb_substr($paymentType, 0, 40),
            'payment_amount'  => $amount,
            'cash_refund'     => 0,
            'cash_adjustment' => CASH_ADJUSTMENT_FALSE,
            'employee_id'     => $actorId,
            'payment_time'    => $paymentDate . ' ' . date('H:i:s'),
            'reference_code'  => mb_substr($referenceCode, 0, 40),
        ]);
        $paymentId = (int) $db->insertID();

        $this->postingService->postInvoicePayment($saleId, $paymentId, $amount, $paymentType, $actorId, $paymentDate);

        $remaining  = max(0.0, round($balanceInfo['balance_due'] - $amount, 2));
        $invoiceRef = (string) ($sale['invoice_number'] ?: ('#' . $saleId));
        $this->session->setFlashdata(
            'success',
            sprintf(
                'Payment of %s (%s) recorded for %s. Remaining balance: %s.',
                to_currency($amount),
                $paymentType,
                $invoiceRef,
                to_currency($remaining),
            ),
        );

        return redirect()->to($targetUrl);
    }

    private function getNonDuePaymentMethods(): array
    {
        $methods = ['Cash', 'Bank Transfer', 'Mobile Money', 'Credit Card', 'Debit Card', 'Check'];
        if (function_exists('get_payment_options')) {
            foreach (array_values(get_payment_options()) as $option) {
                $option = trim((string) $option);
                if ($option === '' || str_contains(strtolower($option), 'due')) {
                    continue;
                }
                if (! in_array($option, $methods, true)) {
                    $methods[] = $option;
                }
            }
        }

        return array_combine($methods, $methods);
    }

    private function computeInvoiceBalance(int $saleId): array
    {
        $db          = Database::connect();
        $prefix      = $db->getPrefix();
        $taxIncluded = ! empty($this->config['tax_included']);

        $itemsRow = $db->query("
            SELECT COALESCE(SUM(
                CASE WHEN si.discount_type = 0
                    THEN si.quantity_purchased * si.item_unit_price * (1 - si.discount / 100)
                    ELSE si.quantity_purchased * (si.item_unit_price - si.discount)
                END
            ), 0) AS subtotal
            FROM {$prefix}sales_items si
            WHERE si.sale_id = ?
        ", [$saleId])->getRowArray();

        $taxTotal = 0.0;
        if (! $taxIncluded) {
            $taxRow   = $db->table('sales_taxes')->selectSum('sale_tax_amount', 'total_tax')->where('sale_id', $saleId)->get()->getRowArray();
            $taxTotal = (float) ($taxRow['total_tax'] ?? 0);
        }

        $paidRow = $db->query("
            SELECT COALESCE(SUM(sp.payment_amount - COALESCE(sp.cash_refund, 0)), 0) AS paid_amount
            FROM {$prefix}sales_payments sp
            WHERE sp.sale_id = ?
              AND COALESCE(sp.cash_adjustment, 0) = 0
              AND LOWER(TRIM(sp.payment_type)) NOT LIKE '%due%'
        ", [$saleId])->getRowArray();

        $invoiceTotal = round((float) ($itemsRow['subtotal'] ?? 0) + $taxTotal, 2);
        $paidAmount   = round((float) ($paidRow['paid_amount'] ?? 0), 2);
        $balanceDue   = max(0.0, round($invoiceTotal - $paidAmount, 2));

        return [
            'invoice_total' => $invoiceTotal,
            'paid_amount'   => $paidAmount,
            'balance_due'   => $balanceDue,
        ];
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

        return view('accounting/customer_statement_doc', [
            'start_date' => $startDate,
            'end_date'   => $endDate,
            'statement'  => $statement,
            'config'     => $this->config,
        ]);
    }

    public function getCustomerStatementPdf(int $customerId): ResponseInterface
    {
        $orgId     = $this->orgId();
        $startDate = (string) ($this->request->getGet('start_date') ?: date('Y-01-01'));
        $endDate   = (string) ($this->request->getGet('end_date') ?: date('Y-m-d'));

        $statement = $this->financeControl->getCustomerStatement($orgId, $customerId, $startDate, $endDate);
        if ($statement === null) {
            throw PageNotFoundException::forPageNotFound('Customer statement not found.');
        }

        $doc = EnterpriseDocumentBuilder::fromCustomerStatement($statement, $startDate, $endDate, $this->config);

        helper('dompdf');
        $html     = view('partial/doc_templates/pdf_enterprise', ['doc' => $doc]);
        $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) (($doc['number'] ?? '') ?: 'customer-statement-' . $customerId)) . '.pdf';

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
            ->setBody((string) create_pdf($html));
    }

    public function postUpdateCustomerCredit(int $customerId): RedirectResponse
    {
        $creditLimitRaw = trim((string) $this->request->getPost('credit_limit', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $termsDays      = max(0, (int) $this->request->getPost('credit_terms_days', FILTER_SANITIZE_NUMBER_INT));
        $creditLimit    = $creditLimitRaw === '' ? null : round((float) $creditLimitRaw, 2);

        $db      = Database::connect();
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
        $orgId      = $this->orgId();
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
            'start_date'   => $startDate,
            'end_date'     => $endDate,
            'cost_centres' => $this->financeControl->getCostCentres($orgId),
            'budgets'      => $this->financeControl->getBudgets($orgId),
            'dept_spend'   => $this->financeControl->getDepartmentalExpenditure($orgId, $startDate, $endDate),
            'accounts'     => $this->accountingModel->getAccounts(),
            'departments'  => $db->tableExists('departments')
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
            'exchange_rate'   => round($rate, 6),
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

        $accounts    = $this->accountingModel->getAccounts();
        $taxAccounts = array_values(array_filter(
            $accounts,
            static fn (array $acct): bool => in_array((string) $acct['account_code'], ['2100', '2110'], true),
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

    public function getAccountGroups(): string
    {
        $db    = Database::connect();
        $orgId = $this->orgId();

        if ($db->tableExists('accounting_account_groups') && $db->table('accounting_account_groups')->where('organization_id', $orgId)->countAllResults() === 0) {
            $now = date('Y-m-d H:i:s');
            $db->table('accounting_account_groups')->insertBatch([
                ['organization_id' => $orgId, 'account_type' => 'asset', 'class_name' => 'Current Assets', 'group_name' => 'Cash & Bank', 'code_prefix' => '1000', 'description' => 'Cash tills, bank accounts, petty cash', 'is_active' => 1, 'created_at' => $now],
                ['organization_id' => $orgId, 'account_type' => 'asset', 'class_name' => 'Current Assets', 'group_name' => 'Accounts Receivable & Inventory', 'code_prefix' => '1200', 'description' => 'Customer balances and stock', 'is_active' => 1, 'created_at' => $now],
                ['organization_id' => $orgId, 'account_type' => 'liability', 'class_name' => 'Current Liabilities', 'group_name' => 'Accounts Payable & Tax', 'code_prefix' => '2000', 'description' => 'Supplier bills and VAT/tax payable', 'is_active' => 1, 'created_at' => $now],
                ['organization_id' => $orgId, 'account_type' => 'equity', 'class_name' => 'Owner Equity', 'group_name' => 'Capital & Retained Earnings', 'code_prefix' => '3000', 'description' => 'Owner capital and accumulated profit', 'is_active' => 1, 'created_at' => $now],
                ['organization_id' => $orgId, 'account_type' => 'revenue', 'class_name' => 'Operating Revenue', 'group_name' => 'Sales & Service Income', 'code_prefix' => '4000', 'description' => 'POS, invoice, and project revenue', 'is_active' => 1, 'created_at' => $now],
                ['organization_id' => $orgId, 'account_type' => 'expense', 'class_name' => 'Operating Expenses', 'group_name' => 'COGS, Payroll & Overheads', 'code_prefix' => '5000', 'description' => 'Cost of goods, salaries, rent, utilities', 'is_active' => 1, 'created_at' => $now],
            ]);
        }

        $groups = $db->tableExists('accounting_account_groups')
            ? $db->table('accounting_account_groups')->where('organization_id', $orgId)->orderBy('code_prefix', 'ASC')->get()->getResultArray()
            : [];

        return view('accounting/manage', $this->baseViewData('account_groups', [
            'account_groups' => $groups,
        ]));
    }

    public function postSaveAccountGroup(): RedirectResponse
    {
        $db        = Database::connect();
        $orgId     = $this->orgId();
        $className = trim((string) $this->request->getPost('class_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $groupName = trim((string) $this->request->getPost('group_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS));

        if ($className === '' || $groupName === '') {
            $this->session->setFlashdata('error', 'Class name and group name are required.');

            return redirect()->to('accounting/accountGroups');
        }

        $db->table('accounting_account_groups')->insert([
            'organization_id' => $orgId,
            'account_type'    => (string) ($this->request->getPost('account_type') ?: 'asset'),
            'class_name'      => $className,
            'group_name'      => $groupName,
            'code_prefix'     => trim((string) $this->request->getPost('code_prefix', FILTER_SANITIZE_FULL_SPECIAL_CHARS)) ?: null,
            'description'     => trim((string) $this->request->getPost('description', FILTER_SANITIZE_FULL_SPECIAL_CHARS)) ?: null,
            'is_active'       => 1,
            'created_at'      => date('Y-m-d H:i:s'),
        ]);
        $this->session->setFlashdata('success', 'Account class/group saved.');

        return redirect()->to('accounting/accountGroups');
    }

    public function postDeleteAccountGroup(): RedirectResponse
    {
        $groupId = (int) $this->request->getPost('group_id');
        if ($groupId > 0) {
            Database::connect()->table('accounting_account_groups')->where('group_id', $groupId)->where('organization_id', $this->orgId())->delete();
            $this->session->setFlashdata('success', 'Account group deleted.');
        }

        return redirect()->to('accounting/accountGroups');
    }

    public function getAccountingSettings(): string
    {
        $db    = Database::connect();
        $orgId = $this->orgId();

        if ($db->tableExists('accounting_resource_settings') && $db->table('accounting_resource_settings')->where('organization_id', $orgId)->countAllResults() === 0) {
            $now       = date('Y-m-d H:i:s');
            $resources = [
                ['sales_revenue', 'Sales Revenue'],
                ['cogs', 'Cost of Goods Sold (COGS)'],
                ['inventory', 'Inventory Asset'],
                ['accounts_receivable', 'Accounts Receivable (AR)'],
                ['accounts_payable', 'Accounts Payable (AP)'],
                ['cash_on_hand', 'Cash on Hand'],
                ['bank_account', 'Primary Bank Account'],
                ['tax_payable', 'Sales Tax / VAT Payable'],
                ['payroll_expense', 'Payroll & Salaries Expense'],
                ['general_expenses', 'General Operating Expenses'],
            ];
            $batch = [];

            foreach ($resources as [$key, $label]) {
                $batch[] = [
                    'organization_id'     => $orgId,
                    'resource_key'        => $key,
                    'resource_label'      => $label,
                    'default_account_id'  => null,
                    'optional_account_id' => null,
                    'updated_at'          => $now,
                ];
            }
            $db->table('accounting_resource_settings')->ignore(true)->insertBatch($batch);
        }

        $settings = $db->tableExists('accounting_resource_settings')
            ? $db->table('accounting_resource_settings')->where('organization_id', $orgId)->orderBy('setting_id', 'ASC')->get()->getResultArray()
            : [];
        $coa = $db->tableExists('chart_of_accounts')
            ? $db->table('chart_of_accounts')->orderBy('account_code', 'ASC')->get()->getResultArray()
            : [];

        return view('accounting/manage', $this->baseViewData('accounting_settings', [
            'resource_settings' => $settings,
            'coa_accounts'      => $coa,
        ]));
    }

    public function postSaveAccountingSetting(): RedirectResponse
    {
        $settingId = (int) $this->request->getPost('setting_id');
        if ($settingId > 0) {
            $defId = (int) $this->request->getPost('default_account_id');
            $optId = (int) $this->request->getPost('optional_account_id');
            Database::connect()->table('accounting_resource_settings')
                ->where('setting_id', $settingId)
                ->where('organization_id', $this->orgId())
                ->update([
                    'default_account_id'  => $defId > 0 ? $defId : null,
                    'optional_account_id' => $optId > 0 ? $optId : null,
                    'updated_at'          => date('Y-m-d H:i:s'),
                ]);
            $this->session->setFlashdata('success', 'Accounting resource mapping saved.');
        }

        return redirect()->to('accounting/accountingSettings');
    }

    public function getRenewalAlerts(): string
    {
        $db     = Database::connect();
        $orgId  = $this->orgId();
        $alerts = [];
        if ($db->tableExists('accounting_renewal_alerts')) {
            $alerts = $db->table('accounting_renewal_alerts AS ara')
                ->select('ara.*, coa.account_code, coa.account_name')
                ->join('chart_of_accounts AS coa', 'coa.account_id = ara.account_id', 'left')
                ->where('ara.organization_id', $orgId)
                ->orderBy('ara.expiry_date', 'ASC')
                ->get()
                ->getResultArray();
        }
        $coa = $db->tableExists('chart_of_accounts')
            ? $db->table('chart_of_accounts')->orderBy('account_code', 'ASC')->get()->getResultArray()
            : [];

        return view('accounting/manage', $this->baseViewData('renewal_alerts', [
            'renewal_alerts' => $alerts,
            'coa_accounts'   => $coa,
        ]));
    }

    public function postSaveRenewalAlert(): RedirectResponse
    {
        $accountId = (int) $this->request->getPost('account_id');
        $title     = trim((string) $this->request->getPost('renewal_title', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $expiry    = (string) $this->request->getPost('expiry_date');

        if ($accountId <= 0 || $title === '' || $expiry === '') {
            $this->session->setFlashdata('error', 'Account, title, and expiry date are required.');

            return redirect()->to('accounting/renewalAlerts');
        }

        Database::connect()->table('accounting_renewal_alerts')->insert([
            'organization_id'   => $this->orgId(),
            'account_id'        => $accountId,
            'renewal_title'     => $title,
            'expiry_date'       => $expiry,
            'alert_days_before' => max(1, (int) ($this->request->getPost('alert_days_before') ?: 30)),
            'status'            => 'active',
            'notes'             => trim((string) $this->request->getPost('notes', FILTER_SANITIZE_FULL_SPECIAL_CHARS)) ?: null,
            'created_at'        => date('Y-m-d H:i:s'),
        ]);
        $this->session->setFlashdata('success', 'Account renewal alert saved.');

        return redirect()->to('accounting/renewalAlerts');
    }

    public function postMarkRenewalDone(): RedirectResponse
    {
        $alertId = (int) $this->request->getPost('alert_id');
        if ($alertId > 0) {
            Database::connect()->table('accounting_renewal_alerts')
                ->where('alert_id', $alertId)
                ->where('organization_id', $this->orgId())
                ->update(['status' => 'renewed']);
            $this->session->setFlashdata('success', 'Renewal marked as completed.');
        }

        return redirect()->to('accounting/renewalAlerts');
    }

    public function getJournalTypes(): string
    {
        $db    = Database::connect();
        $orgId = $this->orgId();

        if ($db->tableExists('accounting_journal_types') && $db->table('accounting_journal_types')->where('organization_id', $orgId)->countAllResults() === 0) {
            $now = date('Y-m-d H:i:s');
            $db->table('accounting_journal_types')->ignore(true)->insertBatch([
                ['organization_id' => $orgId, 'type_code' => 'SALES_INV', 'type_name' => 'Sales Invoice Posting', 'default_debit_account_id' => null, 'default_credit_account_id' => null, 'description' => 'Standard customer invoice journal', 'is_active' => 1, 'created_at' => $now],
                ['organization_id' => $orgId, 'type_code' => 'CASH_SALE', 'type_name' => 'POS Cash Sale', 'default_debit_account_id' => null, 'default_credit_account_id' => null, 'description' => 'Direct cash register sale', 'is_active' => 1, 'created_at' => $now],
                ['organization_id' => $orgId, 'type_code' => 'EXP_VOUCH', 'type_name' => 'Expense Voucher', 'default_debit_account_id' => null, 'default_credit_account_id' => null, 'description' => 'Operating expense posting', 'is_active' => 1, 'created_at' => $now],
                ['organization_id' => $orgId, 'type_code' => 'SUPP_BILL', 'type_name' => 'Supplier Purchase / Bill', 'default_debit_account_id' => null, 'default_credit_account_id' => null, 'description' => 'Inventory / receiving supplier bill', 'is_active' => 1, 'created_at' => $now],
                ['organization_id' => $orgId, 'type_code' => 'PAYROLL', 'type_name' => 'Payroll Run', 'default_debit_account_id' => null, 'default_credit_account_id' => null, 'description' => 'Monthly salary & statutory deductions', 'is_active' => 1, 'created_at' => $now],
                ['organization_id' => $orgId, 'type_code' => 'ADJ_JE', 'type_name' => 'Manual Adjustment', 'default_debit_account_id' => null, 'default_credit_account_id' => null, 'description' => 'Period-end or correcting journal entry', 'is_active' => 1, 'created_at' => $now],
            ]);
        }

        $types = [];
        if ($db->tableExists('accounting_journal_types')) {
            $types = $db->table('accounting_journal_types AS ajt')
                ->select('ajt.*, d.account_code AS debit_code, d.account_name AS debit_name, c.account_code AS credit_code, c.account_name AS credit_name')
                ->join('chart_of_accounts AS d', 'd.account_id = ajt.default_debit_account_id', 'left')
                ->join('chart_of_accounts AS c', 'c.account_id = ajt.default_credit_account_id', 'left')
                ->where('ajt.organization_id', $orgId)
                ->orderBy('ajt.type_code', 'ASC')
                ->get()
                ->getResultArray();
        }
        $coa = $db->tableExists('chart_of_accounts')
            ? $db->table('chart_of_accounts')->orderBy('account_code', 'ASC')->get()->getResultArray()
            : [];

        return view('accounting/manage', $this->baseViewData('journal_types', [
            'journal_types' => $types,
            'coa_accounts'  => $coa,
        ]));
    }

    public function postSaveJournalType(): RedirectResponse
    {
        $code = strtoupper(trim((string) $this->request->getPost('type_code', FILTER_SANITIZE_FULL_SPECIAL_CHARS)));
        $name = trim((string) $this->request->getPost('type_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS));

        if ($code === '' || $name === '') {
            $this->session->setFlashdata('error', 'Type code and name are required.');

            return redirect()->to('accounting/journalTypes');
        }

        $debitId  = (int) $this->request->getPost('default_debit_account_id');
        $creditId = (int) $this->request->getPost('default_credit_account_id');

        Database::connect()->table('accounting_journal_types')->insert([
            'organization_id'           => $this->orgId(),
            'type_code'                 => $code,
            'type_name'                 => $name,
            'default_debit_account_id'  => $debitId > 0 ? $debitId : null,
            'default_credit_account_id' => $creditId > 0 ? $creditId : null,
            'description'               => trim((string) $this->request->getPost('description', FILTER_SANITIZE_FULL_SPECIAL_CHARS)) ?: null,
            'is_active'                 => 1,
            'created_at'                => date('Y-m-d H:i:s'),
        ]);
        $this->session->setFlashdata('success', 'Journal transaction type saved.');

        return redirect()->to('accounting/journalTypes');
    }

    public function postDeleteJournalType(): RedirectResponse
    {
        $typeId = (int) $this->request->getPost('type_id');
        if ($typeId > 0) {
            Database::connect()->table('accounting_journal_types')->where('type_id', $typeId)->where('organization_id', $this->orgId())->delete();
            $this->session->setFlashdata('success', 'Journal transaction type deleted.');
        }

        return redirect()->to('accounting/journalTypes');
    }

    public function postSaveBankRule(): RedirectResponse
    {
        $ruleName  = trim((string) $this->request->getPost('rule_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $matchVal  = trim((string) $this->request->getPost('match_value', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $matchOp   = trim((string) $this->request->getPost('match_operator', FILTER_SANITIZE_FULL_SPECIAL_CHARS)) ?: 'contains';
        $txType    = trim((string) $this->request->getPost('tx_type', FILTER_SANITIZE_FULL_SPECIAL_CHARS)) ?: 'spend';
        $accountId = (int) $this->request->getPost('target_account_id');
        $priority  = (int) ($this->request->getPost('priority') ?: 10);

        if ($ruleName === '' || $matchVal === '') {
            $this->session->setFlashdata('error', 'Rule name and match value are required.');

            return redirect()->to('accounting/bankReconciliation');
        }

        model(BankRule::class)->insert([
            'company_id'        => $this->orgId(),
            'rule_name'         => $ruleName,
            'match_field'       => 'description',
            'match_operator'    => $matchOp,
            'match_value'       => $matchVal,
            'target_account_id' => $accountId > 0 ? $accountId : null,
            'tx_type'           => $txType,
            'priority'          => $priority,
            'is_active'         => 1,
            'created_at'        => date('Y-m-d H:i:s'),
        ]);

        $this->session->setFlashdata('success', 'Bank rule saved.');

        return redirect()->to('accounting/bankReconciliation');
    }

    public function postDeleteBankRule(int $ruleId): RedirectResponse
    {
        if ($ruleId > 0) {
            model(BankRule::class)
                ->where('rule_id', $ruleId)
                ->where('company_id', $this->orgId())
                ->delete();
            $this->session->setFlashdata('success', 'Bank rule deleted.');
        }

        return redirect()->to('accounting/bankReconciliation');
    }

    public function postSaveRecurringSchedule(): RedirectResponse
    {
        $docType     = trim((string) $this->request->getPost('doc_type', FILTER_SANITIZE_FULL_SPECIAL_CHARS)) ?: 'invoice';
        $templateId  = (int) $this->request->getPost('template_id');
        $frequency   = trim((string) $this->request->getPost('frequency', FILTER_SANITIZE_FULL_SPECIAL_CHARS)) ?: 'monthly';
        $nextRunDate = trim((string) $this->request->getPost('next_run_date', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $endDate     = trim((string) $this->request->getPost('end_date', FILTER_SANITIZE_FULL_SPECIAL_CHARS));

        if ($templateId <= 0 || $nextRunDate === '') {
            $this->session->setFlashdata('error', 'Template ID and next run date are required.');

            return redirect()->to('accounting/accountsReceivable');
        }

        model(RecurringSchedule::class)->insert([
            'company_id'    => $this->orgId(),
            'doc_type'      => $docType,
            'template_id'   => $templateId,
            'frequency'     => $frequency,
            'next_run_date' => $nextRunDate,
            'end_date'      => $endDate !== '' ? $endDate : null,
            'status'        => 'active',
            'created_at'    => date('Y-m-d H:i:s'),
        ]);

        $this->session->setFlashdata('success', 'Recurring schedule created.');

        return redirect()->to('accounting/accountsReceivable');
    }

    public function postToggleRecurringSchedule(int $scheduleId): RedirectResponse
    {
        $model    = model(RecurringSchedule::class);
        $schedule = $model->where('schedule_id', $scheduleId)->where('company_id', $this->orgId())->first();

        if ($schedule) {
            $newStatus = ($schedule['status'] ?? 'active') === 'active' ? 'paused' : 'active';
            $model->update($scheduleId, ['status' => $newStatus]);
            $this->session->setFlashdata('success', 'Recurring schedule updated to ' . $newStatus . '.');
        }

        return redirect()->to('accounting/accountsReceivable');
    }
}
