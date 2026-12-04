<?php

declare(strict_types=1);

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use Config\Database;

class AccountingWorkspaceService
{
    public const STATUS_COMPLETED = 0;
    public const STATUS_SUSPENDED = 1;
    public const STATUS_CANCELED  = 2;

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    /**
     * @return array{
     *     kpis: list<array<string, mixed>>,
     *     journals: list<array<string, mixed>>,
     *     period_label: string
     * }
     */
    public function getOverviewData(int $orgId, ?string $lockDate = null): array
    {
        $prefix    = $this->db->getPrefix();
        $sinceDate = date('Y-m-d', strtotime('-29 days'));

        $salesOrgSql = $this->db->fieldExists('organization_id', 'sales') ? ' AND s.organization_id = ?' : '';
        $salesDelSql = $this->db->fieldExists('deleted', 'sales') ? ' AND s.deleted = 0' : '';
        $salesParams = $salesOrgSql !== '' ? [$sinceDate, $orgId] : [$sinceDate];

        $invRow = $this->db->query("
            SELECT
                COUNT(DISTINCT s.sale_id) AS inv_count,
                IFNULL(SUM(si.quantity_purchased * si.item_unit_price * (1 - CASE WHEN si.discount_type = 0 THEN si.discount / 100 ELSE 0 END)), 0) AS inv_total
            FROM {$prefix}sales s
            LEFT JOIN {$prefix}sales_items si ON si.sale_id = s.sale_id
            WHERE s.sale_status = 0{$salesDelSql}
              AND DATE(s.sale_time) >= ?{$salesOrgSql}
        ", $salesParams)->getRowArray() ?? [];

        $invoiced30d = (float) ($invRow['inv_total'] ?? 0.0);
        $invoicedCnt = (int) ($invRow['inv_count'] ?? 0);

        $expOrgSql = $this->db->fieldExists('organization_id', 'expenses') ? ' AND e.organization_id = ?' : '';
        $expParams = $expOrgSql !== '' ? [$sinceDate, $orgId] : [$sinceDate];

        $expRow = $this->db->query("
            SELECT IFNULL(SUM(e.amount), 0) AS exp_total, COUNT(*) AS exp_count
            FROM {$prefix}expenses e
            WHERE e.deleted = 0
              AND DATE(e.date) >= ?{$expOrgSql}
        ", $expParams)->getRowArray() ?? [];

        $expenses30d = (float) ($expRow['exp_total'] ?? 0.0);

        $arSummary = $this->computeReceivablesSummary($orgId);
        $apSummary = $this->computePayablesSummary($orgId);
        $cashBank  = $this->computeCashAndBankBalance();
        $jeStats   = $this->computeJournalEntryStats();

        $kpis = [
            [
                'id'    => 'invoices',
                'label' => 'Invoices (30d)',
                'value' => $invoiced30d,
                'meta'  => $invoicedCnt . ' posted',
                'tone'  => 'plum',
                'url'   => 'accounting/invoices',
            ],
            [
                'id'    => 'expenses',
                'label' => 'Expenses (30d)',
                'value' => $expenses30d,
                'meta'  => (int) ($expRow['exp_count'] ?? 0) . ' entries',
                'tone'  => 'amber',
                'url'   => 'expenses',
            ],
            [
                'id'    => 'cash',
                'label' => 'Cash & Bank',
                'value' => $cashBank,
                'meta'  => 'Active liquidity',
                'tone'  => 'emerald',
                'url'   => 'accounting/cashBank',
            ],
            [
                'id'    => 'receivable',
                'label' => 'Receivable',
                'value' => $arSummary['open_amount'],
                'meta'  => $arSummary['open_count'] . ' unpaid',
                'tone'  => 'teal',
                'url'   => 'accounting/invoices?status=not_paid',
            ],
            [
                'id'    => 'payable',
                'label' => 'Payable',
                'value' => $apSummary['open_amount'],
                'meta'  => $apSummary['bill_count'] . ' bills',
                'tone'  => 'rose',
                'url'   => 'accounting/bills',
            ],
        ];

        $journals = [
            [
                'id'             => 'sales_journal',
                'title'          => 'Customer Invoices',
                'subtitle'       => 'Sales & Billing Journal',
                'accent'         => 'plum',
                'primary_label'  => 'New Invoice',
                'primary_url'    => 'sales/order/new',
                'secondary_text' => 'View Invoices',
                'secondary_url'  => 'accounting/invoices',
                'metrics'        => [
                    ['label' => 'To Validate / Draft', 'value' => (string) $arSummary['draft_count'], 'url' => 'accounting/invoices?status=draft'],
                    ['label' => 'Unpaid Invoices', 'value' => (string) $arSummary['open_count'], 'url' => 'accounting/invoices?status=not_paid'],
                ],
                'amount_label' => 'Amount Due',
                'amount_value' => $arSummary['open_amount'],
            ],
            [
                'id'             => 'purchase_journal',
                'title'          => 'Vendor Bills',
                'subtitle'       => 'Purchases & AP Journal',
                'accent'         => 'teal',
                'primary_label'  => 'New Bill',
                'primary_url'    => 'receivings',
                'secondary_text' => 'View Bills',
                'secondary_url'  => 'accounting/bills',
                'metrics'        => [
                    ['label' => 'Bills (30d)', 'value' => (string) $apSummary['bill_count'], 'url' => 'accounting/bills'],
                    ['label' => 'AP Schedules', 'value' => 'Manage', 'url' => 'accounting/accountsPayable'],
                ],
                'amount_label' => 'Total Billed (30d)',
                'amount_value' => $apSummary['open_amount'],
            ],
            [
                'id'             => 'bank_journal',
                'title'          => 'Cash & Bank',
                'subtitle'       => 'Treasury & Reconciliation',
                'accent'         => 'emerald',
                'primary_label'  => 'Reconcile',
                'primary_url'    => 'accounting/bankReconciliation',
                'secondary_text' => 'Cash & Bank',
                'secondary_url'  => 'accounting/cashBank',
                'metrics'        => [
                    ['label' => 'Petty Cash', 'value' => 'Ledger', 'url' => 'accounting/pettyCash'],
                    ['label' => 'Multi-Currency', 'value' => 'FX Rates', 'url' => 'accounting/multiCurrency'],
                ],
                'amount_label' => 'Ledger Balance',
                'amount_value' => $cashBank,
            ],
            [
                'id'             => 'pos_journal',
                'title'          => 'Point of Sale',
                'subtitle'       => 'POS Register & Sessions',
                'accent'         => 'blue',
                'primary_label'  => 'Open POS',
                'primary_url'    => 'sales_terminal/dashboard',
                'secondary_text' => 'Sales Orders',
                'secondary_url'  => 'sales/orders',
                'metrics'        => [
                    ['label' => 'Posted Sales (30d)', 'value' => (string) $invoicedCnt, 'url' => 'accounting/invoices'],
                    ['label' => 'Cashups', 'value' => 'Closings', 'url' => 'cashups'],
                ],
                'amount_label' => 'Sales Volume (30d)',
                'amount_value' => $invoiced30d,
            ],
            [
                'id'             => 'gl_journal',
                'title'          => 'Journal Entries',
                'subtitle'       => 'General Ledger & COA',
                'accent'         => 'amber',
                'primary_label'  => 'Manage Journal',
                'primary_url'    => 'accounting/journalEntries',
                'secondary_text' => 'Chart of Accounts',
                'secondary_url'  => 'accounting/chartOfAccounts',
                'metrics'        => [
                    ['label' => 'Posted Entries', 'value' => (string) $jeStats['posted'], 'url' => 'accounting/journalEntries'],
                    ['label' => 'Draft Entries', 'value' => (string) $jeStats['draft'], 'url' => 'accounting/journalEntries'],
                ],
                'amount_label' => 'General Ledger',
                'amount_value' => null,
            ],
            [
                'id'             => 'statements_journal',
                'title'          => 'Statements & Tax',
                'subtitle'       => 'Financial Reporting & Close',
                'accent'         => 'slate',
                'primary_label'  => 'Profit & Loss',
                'primary_url'    => 'accounting/profitLoss',
                'secondary_text' => 'Balance Sheet',
                'secondary_url'  => 'accounting/balanceSheet',
                'metrics'        => [
                    ['label' => 'Trial Balance', 'value' => 'Report', 'url' => 'accounting/trialBalance'],
                    ['label' => 'Period Lock', 'value' => $lockDate !== null && $lockDate !== '' ? $lockDate : 'Open', 'url' => 'accounting/periods'],
                ],
                'amount_label' => 'Cash Flow',
                'amount_value' => null,
            ],
        ];

        return [
            'kpis'         => $kpis,
            'journals'     => $journals,
            'period_label' => 'Last 30 days',
        ];
    }

    /**
     * @return array{
     *     invoices: list<array<string, mixed>>,
     *     total: int,
     *     sum_untaxed: float,
     *     sum_total: float,
     *     sum_due: float,
     *     counts: array<string, int>,
     *     page: int,
     *     per_page: int
     * }
     */
    public function listCustomerInvoices(
        int $orgId,
        string $status = '',
        string $search = '',
        int $page = 1,
        int $perPage = 25,
    ): array {
        $prefix      = $this->db->getPrefix();
        $hasSalesOrg = $this->db->fieldExists('organization_id', 'sales');
        $hasDeleted  = $this->db->fieldExists('deleted', 'sales');
        $delSql      = $hasDeleted ? ' AND s.deleted = 0' : '';
        $params      = [];
        $where       = ['1 = 1'];

        if ($hasDeleted) {
            $where[] = 's.deleted = 0';
        }

        if ($hasSalesOrg) {
            $where[]  = 's.organization_id = ?';
            $params[] = $orgId;
        }

        if ($search !== '') {
            $like     = '%' . $search . '%';
            $where[]  = "(s.invoice_number LIKE ? OR CONCAT('INV/', s.sale_id) LIKE ? OR CONCAT(COALESCE(cp.first_name, ''), ' ', COALESCE(cp.last_name, '')) LIKE ? OR c.company_name LIKE ?)";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $whereSql = implode(' AND ', $where);

        $rows = $this->db->query("
            SELECT
                s.sale_id,
                s.sale_time,
                s.sale_status,
                s.invoice_number,
                s.customer_id,
                s.comment,
                COALESCE(NULLIF(TRIM(c.company_name), ''), TRIM(CONCAT(COALESCE(cp.first_name, ''), ' ', COALESCE(cp.last_name, ''))), 'Walk-in Customer') AS customer_name,
                IFNULL(li.untaxed_total, 0) AS untaxed_total,
                IFNULL(tx.tax_total, 0) AS tax_total,
                IFNULL(pay.paid_total, 0) AS paid_total
            FROM {$prefix}sales s
            LEFT JOIN {$prefix}customers c ON c.person_id = s.customer_id
            LEFT JOIN {$prefix}people cp ON cp.person_id = s.customer_id
            LEFT JOIN (
                SELECT
                    sale_id,
                    SUM(
                        (quantity_purchased * item_unit_price) -
                        CASE
                            WHEN discount_type = 0 THEN (quantity_purchased * item_unit_price * discount / 100)
                            ELSE (quantity_purchased * discount)
                        END
                    ) AS untaxed_total
                FROM {$prefix}sales_items
                GROUP BY sale_id
            ) li ON li.sale_id = s.sale_id
            LEFT JOIN (
                SELECT sale_id, SUM(sale_tax_amount) AS tax_total
                FROM {$prefix}sales_taxes
                GROUP BY sale_id
            ) tx ON tx.sale_id = s.sale_id
            LEFT JOIN (
                SELECT sale_id, SUM(payment_amount - IFNULL(cash_refund, 0)) AS paid_total
                FROM {$prefix}sales_payments
                GROUP BY sale_id
            ) pay ON pay.sale_id = s.sale_id
            WHERE {$whereSql}
            ORDER BY s.sale_time DESC, s.sale_id DESC
            LIMIT 500
        ", $params)->getResultArray();

        $counts = [
            'all'      => 0,
            'draft'    => 0,
            'not_paid' => 0,
            'partial'  => 0,
            'paid'     => 0,
        ];

        $filtered   = [];
        $sumUntaxed = 0.0;
        $sumTotal   = 0.0;
        $sumDue     = 0.0;

        foreach ($rows as $row) {
            $normalized = self::normalizeInvoiceRow($row);
            $counts['all']++;
            $key = $normalized['payment_state'];
            if (isset($counts[$key])) {
                $counts[$key]++;
            }

            if ($status !== '' && $status !== 'all' && $normalized['payment_state'] !== $status) {
                continue;
            }

            $filtered[] = $normalized;
            $sumUntaxed += $normalized['untaxed'];
            $sumTotal += $normalized['total'];
            $sumDue += $normalized['amount_due'];
        }

        $total  = count($filtered);
        $page   = max(1, $page);
        $offset = ($page - 1) * $perPage;
        $paged  = array_slice($filtered, $offset, $perPage);

        return [
            'invoices'    => $paged,
            'total'       => $total,
            'sum_untaxed' => round($sumUntaxed, 2),
            'sum_total'   => round($sumTotal, 2),
            'sum_due'     => round($sumDue, 2),
            'counts'      => $counts,
            'page'        => $page,
            'per_page'    => $perPage,
        ];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function normalizeInvoiceRow(array $row): array
    {
        $saleId     = (int) ($row['sale_id'] ?? 0);
        $saleStatus = (int) ($row['sale_status'] ?? self::STATUS_COMPLETED);
        $invoiceNo  = trim((string) ($row['invoice_number'] ?? ''));
        $untaxed    = round((float) ($row['untaxed_total'] ?? 0.0), 2);
        $tax        = round((float) ($row['tax_total'] ?? 0.0), 2);
        $total      = round($untaxed + $tax, 2);
        $paid       = round((float) ($row['paid_total'] ?? 0.0), 2);
        $due        = round(max(0.0, $total - $paid), 2);
        $saleTime   = (string) ($row['sale_time'] ?? '');
        $invoiceDt  = $saleTime !== '' ? substr($saleTime, 0, 10) : date('Y-m-d');
        $dueDt      = date('Y-m-d', strtotime($invoiceDt . ' +14 days'));

        $reference = $invoiceNo !== ''
            ? $invoiceNo
            : ($saleStatus === self::STATUS_SUSPENDED
                ? 'DRAFT/' . str_pad((string) $saleId, 5, '0', STR_PAD_LEFT)
                : 'INV/' . substr($invoiceDt, 0, 4) . '/' . str_pad((string) $saleId, 5, '0', STR_PAD_LEFT));

        if ($saleStatus === self::STATUS_CANCELED) {
            $state      = 'canceled';
            $stateLabel = 'Cancelled';
            $stateTone  = 'danger';
            $due        = 0.0;
        } elseif ($saleStatus === self::STATUS_SUSPENDED) {
            $state      = 'draft';
            $stateLabel = 'Draft';
            $stateTone  = 'info';
        } elseif ($total > 0 && $due <= 0.01) {
            $state      = 'paid';
            $stateLabel = 'Paid';
            $stateTone  = 'success';
            $due        = 0.0;
        } elseif ($paid > 0.01 && $due > 0.01) {
            $state      = 'partial';
            $stateLabel = 'Partially Paid';
            $stateTone  = 'warning';
        } else {
            $state      = 'not_paid';
            $stateLabel = 'Not Paid';
            $stateTone  = 'danger';
        }

        return [
            'sale_id'       => $saleId,
            'reference'     => $reference,
            'invoice_date'  => $invoiceDt,
            'due_date'      => $dueDt,
            'customer_id'   => isset($row['customer_id']) ? (int) $row['customer_id'] : null,
            'customer_name' => trim((string) ($row['customer_name'] ?? '')) ?: 'Walk-in Customer',
            'untaxed'       => $untaxed,
            'tax'           => $tax,
            'total'         => $total,
            'paid'          => $paid,
            'amount_due'    => $due,
            'payment_state' => $state,
            'state_label'   => $stateLabel,
            'state_tone'    => $stateTone,
        ];
    }

    /**
     * @return array{
     *     bills: list<array<string, mixed>>,
     *     total: int,
     *     sum_total: float,
     *     page: int,
     *     per_page: int
     * }
     */
    public function listVendorBills(
        int $orgId,
        string $search = '',
        int $page = 1,
        int $perPage = 25,
    ): array {
        if (! $this->db->tableExists('receivings')) {
            return ['bills' => [], 'total' => 0, 'sum_total' => 0.0, 'page' => 1, 'per_page' => $perPage];
        }

        $prefix    = $this->db->getPrefix();
        $hasRecOrg = $this->db->fieldExists('organization_id', 'receivings');
        $params    = [];
        $where     = ['1 = 1'];

        if ($hasRecOrg) {
            $where[]  = 'r.organization_id = ?';
            $params[] = $orgId;
        }

        if ($search !== '') {
            $like     = '%' . $search . '%';
            $where[]  = "(r.reference LIKE ? OR s.company_name LIKE ? OR CONCAT(COALESCE(sp.first_name, ''), ' ', COALESCE(sp.last_name, '')) LIKE ?)";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $whereSql = implode(' AND ', $where);

        $rows = $this->db->query("
            SELECT
                r.receiving_id,
                r.receiving_time,
                r.reference,
                r.payment_type,
                r.supplier_id,
                COALESCE(NULLIF(TRIM(s.company_name), ''), TRIM(CONCAT(COALESCE(sp.first_name, ''), ' ', COALESCE(sp.last_name, ''))), 'Direct Vendor') AS supplier_name,
                IFNULL(ri.bill_total, 0) AS bill_total
            FROM {$prefix}receivings r
            LEFT JOIN {$prefix}suppliers s ON s.person_id = r.supplier_id
            LEFT JOIN {$prefix}people sp ON sp.person_id = r.supplier_id
            LEFT JOIN (
                SELECT
                    receiving_id,
                    SUM(
                        (quantity_purchased * item_unit_price) -
                        CASE
                            WHEN discount_type = 0 THEN (quantity_purchased * item_unit_price * discount / 100)
                            ELSE (quantity_purchased * discount)
                        END
                    ) AS bill_total
                FROM {$prefix}receivings_items
                GROUP BY receiving_id
            ) ri ON ri.receiving_id = r.receiving_id
            WHERE {$whereSql}
            ORDER BY r.receiving_time DESC, r.receiving_id DESC
            LIMIT 300
        ", $params)->getResultArray();

        $bills    = [];
        $sumTotal = 0.0;

        foreach ($rows as $row) {
            $normalized = self::normalizeBillRow($row);
            $bills[]    = $normalized;
            $sumTotal += $normalized['total'];
        }

        $total  = count($bills);
        $page   = max(1, $page);
        $offset = ($page - 1) * $perPage;
        $paged  = array_slice($bills, $offset, $perPage);

        return [
            'bills'     => $paged,
            'total'     => $total,
            'sum_total' => round($sumTotal, 2),
            'page'      => $page,
            'per_page'  => $perPage,
        ];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function normalizeBillRow(array $row): array
    {
        $recId       = (int) ($row['receiving_id'] ?? 0);
        $recTime     = (string) ($row['receiving_time'] ?? '');
        $billDate    = $recTime !== '' ? substr($recTime, 0, 10) : date('Y-m-d');
        $rawRef      = trim((string) ($row['reference'] ?? ''));
        $reference   = $rawRef !== '' ? $rawRef : ('BILL/' . substr($billDate, 0, 4) . '/' . str_pad((string) $recId, 5, '0', STR_PAD_LEFT));
        $paymentType = trim((string) ($row['payment_type'] ?? ''));
        $total       = round((float) ($row['bill_total'] ?? 0.0), 2);
        $isPaid      = $paymentType !== '' && stripos($paymentType, 'credit') === false && stripos($paymentType, 'due') === false;

        return [
            'receiving_id'  => $recId,
            'reference'     => $reference,
            'bill_date'     => $billDate,
            'supplier_name' => trim((string) ($row['supplier_name'] ?? '')) ?: 'Direct Vendor',
            'payment_type'  => $paymentType !== '' ? $paymentType : 'Account Payable',
            'total'         => $total,
            'state_label'   => $isPaid ? 'Paid' : 'Posted',
            'state_tone'    => $isPaid ? 'success' : 'warning',
        ];
    }

    public function registerInvoicePayment(int $saleId, float $amount, string $paymentType, string $reference = '', int $employeeId = 1): bool
    {
        if ($saleId <= 0 || $amount <= 0) {
            return false;
        }

        $sale = $this->db->table('sales')->where('sale_id', $saleId)->get()->getRowArray();
        if ($sale === null) {
            return false;
        }

        $data = [
            'sale_id'        => $saleId,
            'payment_type'   => $paymentType !== '' ? $paymentType : 'Cash',
            'payment_amount' => round($amount, 2),
            'cash_refund'    => 0,
            'employee_id'    => $employeeId,
            'payment_time'   => date('Y-m-d H:i:s'),
        ];

        if ($this->db->fieldExists('reference_code', 'sales_payments')) {
            $data['reference_code'] = $reference;
        }

        return (bool) $this->db->table('sales_payments')->insert($data);
    }

    /**
     * @return array{open_amount: float, open_count: int, draft_count: int}
     */
    private function computeReceivablesSummary(int $orgId): array
    {
        $list = $this->listCustomerInvoices($orgId, 'all', '', 1, 500);

        $openAmount = 0.0;
        $openCount  = 0;

        foreach ($list['invoices'] as $inv) {
            if (in_array($inv['payment_state'], ['not_paid', 'partial'], true)) {
                $openAmount += (float) $inv['amount_due'];
                $openCount++;
            }
        }

        return [
            'open_amount' => round($openAmount, 2),
            'open_count'  => $openCount,
            'draft_count' => (int) ($list['counts']['draft'] ?? 0),
        ];
    }

    /**
     * @return array{open_amount: float, bill_count: int}
     */
    private function computePayablesSummary(int $orgId): array
    {
        if (! $this->db->tableExists('receivings')) {
            return ['open_amount' => 0.0, 'bill_count' => 0];
        }

        $prefix    = $this->db->getPrefix();
        $sinceDate = date('Y-m-d', strtotime('-29 days'));
        $orgSql    = $this->db->fieldExists('organization_id', 'receivings') ? ' AND r.organization_id = ?' : '';
        $params    = $orgSql !== '' ? [$sinceDate, $orgId] : [$sinceDate];

        $row = $this->db->query("
            SELECT
                COUNT(DISTINCT r.receiving_id) AS bill_count,
                IFNULL(SUM(ri.quantity_purchased * ri.item_unit_price), 0) AS total_amount
            FROM {$prefix}receivings r
            LEFT JOIN {$prefix}receivings_items ri ON ri.receiving_id = r.receiving_id
            WHERE DATE(r.receiving_time) >= ?{$orgSql}
        ", $params)->getRowArray() ?? [];

        return [
            'open_amount' => round((float) ($row['total_amount'] ?? 0.0), 2),
            'bill_count'  => (int) ($row['bill_count'] ?? 0),
        ];
    }

    private function computeCashAndBankBalance(): float
    {
        if (! $this->db->tableExists('chart_of_accounts')) {
            return 0.0;
        }

        $prefix = $this->db->getPrefix();
        $row    = $this->db->query("
            SELECT
                IFNULL(SUM(coa.opening_balance), 0) +
                IFNULL(SUM(CASE WHEN jel.account_id IS NOT NULL THEN (jel.debit - jel.credit) ELSE 0 END), 0) AS balance
            FROM {$prefix}chart_of_accounts coa
            LEFT JOIN {$prefix}journal_entry_lines jel ON jel.account_id = coa.account_id
            LEFT JOIN {$prefix}journal_entries je ON je.journal_entry_id = jel.journal_entry_id AND je.status = 'posted'
            WHERE coa.deleted = 0
              AND coa.account_type = 'asset'
              AND (LOWER(coa.account_name) LIKE '%cash%' OR LOWER(coa.account_name) LIKE '%bank%' OR coa.account_code LIKE '10%')
        ")->getRowArray() ?? [];

        return round((float) ($row['balance'] ?? 0.0), 2);
    }

    /**
     * @return array{posted: int, draft: int}
     */
    private function computeJournalEntryStats(): array
    {
        if (! $this->db->tableExists('journal_entries')) {
            return ['posted' => 0, 'draft' => 0];
        }

        $posted = (int) $this->db->table('journal_entries')->where('status', 'posted')->countAllResults();
        $draft  = (int) $this->db->table('journal_entries')->where('status', 'draft')->countAllResults();

        return ['posted' => $posted, 'draft' => $draft];
    }
}
