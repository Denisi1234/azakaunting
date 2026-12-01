<?php

namespace App\Libraries;

use App\Models\AccountingModel;
use App\Models\AuditLog;
use CodeIgniter\Database\BaseConnection;
use Config\Database;
use Throwable;

class AccountingPostingService
{
    private BaseConnection $db;
    private ?string $lastError = null;
    private array $lastResult  = [];

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    public function getLastResult(): array
    {
        return $this->lastResult;
    }

    private function fail(string $code, string $message): int
    {
        $this->lastError  = $message;
        $this->lastResult = ['success' => false, 'code' => $code, 'message' => $message];
        log_message('warning', '[AccountingPostingService] {code}: {message}', ['code' => $code, 'message' => $message]);

        return -1;
    }

    public function isLedgerReady(): bool
    {
        return $this->db->tableExists('chart_of_accounts')
            && $this->db->tableExists('journal_entries')
            && $this->db->tableExists('journal_entry_lines');
    }

    public function resolveResourceAccount(
        int $organizationId,
        string $resourceKey,
        string $fallbackCode,
        string $fallbackName,
        string $type,
        string $normalBalance,
        string $subType = '',
    ): int {
        if ($this->db->tableExists('accounting_resource_settings')) {
            $mapped = $this->db->table('accounting_resource_settings')
                ->select('default_account_id')
                ->where('organization_id', $organizationId)
                ->where('resource_key', $resourceKey)
                ->get()
                ->getRowArray();
            if (! empty($mapped['default_account_id'])) {
                return (int) $mapped['default_account_id'];
            }
        }

        return $this->ensureAccount($organizationId, $fallbackCode, $fallbackName, $type, $normalBalance, $subType);
    }

    public function reverseSourceEntry(int $organizationId, string $sourceType, int $sourceId, int $employeeId, string $reason = 'Voided transaction'): int
    {
        if ($sourceId < 1 || ! $this->isLedgerReady()) {
            return -1;
        }

        $origId = $this->findBySource($organizationId, $sourceType, $sourceId);
        if ($origId < 1) {
            return -1;
        }

        $alreadyReversed = $this->findBySource($organizationId, $sourceType . '_reversal', $sourceId);
        if ($alreadyReversed > 0) {
            return $alreadyReversed;
        }

        $origLines = $this->db->table('journal_entry_lines')
            ->where('journal_entry_id', $origId)
            ->get()
            ->getResultArray();
        if ($origLines === []) {
            return -1;
        }

        $revLines = [];

        foreach ($origLines as $line) {
            $revLines[] = [
                'account_id'  => (int) $line['account_id'],
                'debit'       => round((float) ($line['credit'] ?? 0), 4),
                'credit'      => round((float) ($line['debit'] ?? 0), 4),
                'description' => 'Reversal: ' . ($line['description'] ?? $reason),
            ];
        }

        return $this->postEntry(
            $organizationId,
            date('Y-m-d'),
            $sourceType . '_reversal',
            $sourceId,
            'Reversal (' . $reason . ') for ' . $sourceType . ' #' . $sourceId,
            $revLines,
            $employeeId,
        );
    }

    public function postCompletedSale(int $saleId, int $employeeId, int $excludePaymentId = 0): int
    {
        $this->lastError  = null;
        $this->lastResult = [];

        if ($saleId < 1 || ! $this->isLedgerReady()) {
            return $this->fail('ledger_not_ready', 'Invalid sale ID or ledger tables are not ready.');
        }

        $sale = $this->db->table('sales')->where('sale_id', $saleId)->get()->getRowArray();
        if ($sale === null || (int) $sale['sale_status'] !== COMPLETED) {
            return $this->fail('sale_not_completed', "Sale #{$saleId} not found or not in COMPLETED status.");
        }

        $orgId    = (int) ($sale['organization_id'] ?? TenantContext::getOrganizationId());
        $existing = $this->findBySource($orgId, 'sale', $saleId);
        if ($existing > 0) {
            $this->lastResult = ['success' => true, 'code' => 'already_posted', 'journal_entry_id' => $existing];

            return $existing;
        }

        $items = $this->db->table('sales_items AS si')
            ->select('si.*, i.stock_type')
            ->join('items AS i', 'i.item_id = si.item_id', 'left')
            ->where('si.sale_id', $saleId)
            ->get()
            ->getResultArray();
        if ($items === []) {
            return $this->fail('empty_sale_items', "Sale #{$saleId} has no line items to post.");
        }

        $netSales  = 0.0;
        $cogsTotal = 0.0;

        foreach ($items as $item) {
            $qty     = (float) $item['quantity_purchased'];
            $price   = (float) $item['item_unit_price'];
            $disc    = (float) $item['discount'];
            $lineNet = (int) $item['discount_type'] === PERCENT
                ? ($qty * $price * (1 - $disc / 100))
                : ($qty * ($price - $disc));
            $netSales += $lineNet;
            if ((int) ($item['stock_type'] ?? HAS_STOCK) === HAS_STOCK) {
                $cogsTotal += $qty * (float) ($item['item_cost_price'] ?? 0);
            }
        }

        $taxRow = $this->db->table('sales_taxes')
            ->selectSum('sale_tax_amount', 'total_tax')
            ->where('sale_id', $saleId)
            ->get()
            ->getRowArray();
        $taxTotal   = round((float) ($taxRow['total_tax'] ?? 0), 4);
        $netSales   = round($netSales, 4);
        $grossTotal = round($netSales + $taxTotal, 4);
        if (abs($grossTotal) < 0.001) {
            return $this->fail('zero_gross_total', "Sale #{$saleId} has a zero gross total.");
        }

        $paymentsQuery = $this->db->table('sales_payments')->where('sale_id', $saleId);
        if ($excludePaymentId > 0) {
            $paymentsQuery->where('payment_id !=', $excludePaymentId);
        }
        $payments = $paymentsQuery->get()->getResultArray();
        $cashPaid = 0.0;
        $bankPaid = 0.0;
        $arDue    = 0.0;

        foreach ($payments as $pay) {
            $amt  = round((float) $pay['payment_amount'] - (float) ($pay['cash_refund'] ?? 0), 4);
            $type = strtolower(trim((string) $pay['payment_type']));
            if (str_contains($type, 'due')) {
                $arDue += $amt;
            } elseif (str_contains($type, 'cash')) {
                $cashPaid += $amt;
            } else {
                $bankPaid += $amt;
            }
        }

        $tendersSum = round($cashPaid + $bankPaid + $arDue, 4);
        if (abs($tendersSum) < 0.001) {
            $arDue = $grossTotal;
        } elseif (abs($grossTotal - $tendersSum) > 0.01) {
            $arDue = round($arDue + ($grossTotal - $tendersSum), 4);
        }

        $customerId = ! empty($sale['customer_id']) ? (int) $sale['customer_id'] : null;
        $isReturn   = ((int) ($sale['sale_type'] ?? 0) === SALE_TYPE_RETURN) || $grossTotal < 0;
        $ref        = (string) ($sale['invoice_number'] ?: ('SALE-' . $saleId));
        $entryDate  = substr((string) ($sale['sale_time'] ?? date('Y-m-d')), 0, 10);

        $cashId = $this->resolveResourceAccount($orgId, 'cash_on_hand', '1000', 'Cash on Hand', 'asset', 'debit', 'cash');
        $bankId = $this->resolveResourceAccount($orgId, 'bank_account', '1010', 'Bank & Digital Accounts', 'asset', 'debit', 'bank');
        $arId   = $this->resolveResourceAccount($orgId, 'accounts_receivable', '1100', 'Accounts Receivable', 'asset', 'debit', 'ar');
        $revId  = $isReturn
            ? $this->ensureAccount($orgId, '4100', 'Sales Returns & Allowances', 'revenue', 'debit')
            : $this->resolveResourceAccount($orgId, 'sales_revenue', '4000', 'Sales Revenue', 'revenue', 'credit');
        $taxId  = $this->resolveResourceAccount($orgId, 'tax_payable', '2100', 'Sales Tax Payable', 'liability', 'credit', 'tax');
        $cogsId = $this->resolveResourceAccount($orgId, 'cogs', '5000', 'Cost of Goods Sold', 'expense', 'debit');
        $invId  = $this->resolveResourceAccount($orgId, 'inventory', '1200', 'Merchandise Inventory', 'asset', 'debit', 'inventory');

        $lines   = [];
        $absCash = abs($cashPaid);
        $absBank = abs($bankPaid);
        $absAr   = abs($arDue);
        $absNet  = abs($netSales);
        $absTax  = abs($taxTotal);

        if ($isReturn) {
            if ($absNet > 0.001) {
                $lines[] = ['account_id' => $revId, 'debit' => $absNet, 'credit' => 0, 'memo' => 'Sales return ' . $ref];
            }
            if ($absTax > 0.001) {
                $lines[] = ['account_id' => $taxId, 'debit' => $absTax, 'credit' => 0, 'memo' => 'Tax reversal ' . $ref];
            }
            if ($absCash > 0.001) {
                $lines[] = ['account_id' => $cashId, 'debit' => 0, 'credit' => $absCash, 'memo' => 'Cash refund ' . $ref];
            }
            if ($absBank > 0.001) {
                $lines[] = ['account_id' => $bankId, 'debit' => 0, 'credit' => $absBank, 'memo' => 'Bank refund ' . $ref];
            }
            if ($absAr > 0.001) {
                $lines[] = ['account_id' => $arId, 'debit' => 0, 'credit' => $absAr, 'memo' => 'AR credit ' . $ref, 'party_type' => 'customer', 'party_id' => $customerId];
            }
            $absCogs = abs(round($cogsTotal, 4));
            if ($absCogs > 0.001) {
                $lines[] = ['account_id' => $invId, 'debit' => $absCogs, 'credit' => 0, 'memo' => 'Returned inventory ' . $ref];
                $lines[] = ['account_id' => $cogsId, 'debit' => 0, 'credit' => $absCogs, 'memo' => 'COGS reversal ' . $ref];
            }
        } else {
            if ($cashPaid > 0.001) {
                $lines[] = ['account_id' => $cashId, 'debit' => $cashPaid, 'credit' => 0, 'memo' => 'Cash receipt ' . $ref];
            } elseif ($cashPaid < -0.001) {
                $lines[] = ['account_id' => $cashId, 'debit' => 0, 'credit' => abs($cashPaid), 'memo' => 'Cash change/refund ' . $ref];
            }
            if ($bankPaid > 0.001) {
                $lines[] = ['account_id' => $bankId, 'debit' => $bankPaid, 'credit' => 0, 'memo' => 'Bank/Card receipt ' . $ref];
            }
            if ($arDue > 0.001) {
                $lines[] = ['account_id' => $arId, 'debit' => $arDue, 'credit' => 0, 'memo' => 'AR receivable ' . $ref, 'party_type' => 'customer', 'party_id' => $customerId];
            } elseif ($arDue < -0.001) {
                $lines[] = ['account_id' => $arId, 'debit' => 0, 'credit' => abs($arDue), 'memo' => 'AR reduction ' . $ref, 'party_type' => 'customer', 'party_id' => $customerId];
            }
            if ($absNet > 0.001) {
                $lines[] = ['account_id' => $revId, 'debit' => 0, 'credit' => $absNet, 'memo' => 'Sales revenue ' . $ref];
            }
            if ($taxTotal > 0.001) {
                $lines[] = ['account_id' => $taxId, 'debit' => 0, 'credit' => $taxTotal, 'memo' => 'Output tax ' . $ref];
            }
            $absCogs = round($cogsTotal, 4);
            if ($absCogs > 0.001) {
                $lines[] = ['account_id' => $cogsId, 'debit' => $absCogs, 'credit' => 0, 'memo' => 'COGS ' . $ref];
                $lines[] = ['account_id' => $invId, 'debit' => 0, 'credit' => $absCogs, 'memo' => 'Inventory issue ' . $ref];
            }
        }

        return $this->postBalancedJournal([
            'organization_id' => $orgId,
            'entry_date'      => $entryDate,
            'description'     => ($isReturn ? 'Sales Return ' : 'Sales Invoice ') . $ref,
            'reference'       => $ref,
            'entry_type'      => 'auto_pos',
            'source_type'     => 'sale',
            'source_id'       => $saleId,
            'currency_code'   => $this->resolveSaleCurrency($sale),
            'created_by'      => $employeeId,
            'lines'           => $lines,
        ]);
    }

    public function reverseSalePosting(int $saleId, int $employeeId, string $reason = 'Sale cancelled/deleted'): int
    {
        $sale       = $this->db->table('sales')->where('sale_id', $saleId)->get()->getRowArray();
        $orgId      = (int) ($sale['organization_id'] ?? TenantContext::getOrganizationId());
        $originalId = $this->findBySource($orgId, 'sale', $saleId);
        if ($originalId < 1) {
            return -1;
        }

        return $this->reverseEntry($orgId, $originalId, $employeeId, $reason);
    }

    public function postInvoicePayment(
        int $saleId,
        int $paymentId,
        float $amount,
        string $paymentType,
        int $employeeId,
        ?string $paymentDate = null,
    ): int {
        $this->lastError  = null;
        $this->lastResult = [];

        $amount = round($amount, 4);
        if ($saleId < 1 || $amount <= 0 || ! $this->isLedgerReady()) {
            return $this->fail('invalid_invoice_payment', 'Invalid invoice payment parameters or ledger tables are not ready.');
        }

        if (str_contains(strtolower(trim($paymentType)), 'due')) {
            return -1;
        }

        $sale = $this->db->table('sales')->where('sale_id', $saleId)->get()->getRowArray();
        if ($sale === null || (int) $sale['sale_status'] !== COMPLETED) {
            return $this->fail('sale_not_completed', "Sale #{$saleId} not found or not completed.");
        }

        $orgId = (int) ($sale['organization_id'] ?? TenantContext::getOrganizationId());

        if ($this->findBySource($orgId, 'sale', $saleId) < 1) {
            $this->postCompletedSale($saleId, $employeeId, $paymentId);
        }

        if ($paymentId > 0) {
            $existing = $this->findBySource($orgId, 'invoice_payment', $paymentId);
            if ($existing > 0) {
                $this->lastResult = ['success' => true, 'code' => 'already_posted', 'journal_entry_id' => $existing];

                return $existing;
            }
        }

        $isCash    = str_contains(strtolower($paymentType), 'cash');
        $drAccount = $isCash
            ? $this->resolveResourceAccount($orgId, 'cash_on_hand', '1000', 'Cash on Hand', 'asset', 'debit', 'cash')
            : $this->resolveResourceAccount($orgId, 'bank_account', '1010', 'Bank & Digital Accounts', 'asset', 'debit', 'bank');
        $arAccount  = $this->resolveResourceAccount($orgId, 'accounts_receivable', '1100', 'Accounts Receivable', 'asset', 'debit', 'ar');
        $customerId = ! empty($sale['customer_id']) ? (int) $sale['customer_id'] : null;
        $invoiceRef = (string) ($sale['invoice_number'] ?: ('SALE-' . $saleId));
        $entryDate  = $paymentDate !== null && trim($paymentDate) !== ''
            ? substr(trim($paymentDate), 0, 10)
            : date('Y-m-d');

        return $this->postBalancedJournal([
            'organization_id' => $orgId,
            'entry_date'      => $entryDate,
            'description'     => sprintf('Invoice Payment (%s) for %s', $paymentType, $invoiceRef),
            'reference'       => $invoiceRef,
            'entry_type'      => 'auto_ar',
            'source_type'     => 'invoice_payment',
            'source_id'       => $paymentId > 0 ? $paymentId : $saleId,
            'currency_code'   => $this->resolveSaleCurrency($sale),
            'created_by'      => $employeeId,
            'lines'           => [
                [
                    'account_id' => $drAccount,
                    'debit'      => $amount,
                    'credit'     => 0,
                    'memo'       => sprintf('Payment collected (%s) for %s', $paymentType, $invoiceRef),
                ],
                [
                    'account_id' => $arAccount,
                    'debit'      => 0,
                    'credit'     => $amount,
                    'memo'       => sprintf('AR settlement for %s', $invoiceRef),
                    'party_type' => 'customer',
                    'party_id'   => $customerId,
                ],
            ],
        ]);
    }

    public function syncUnpostedCompletedSales(
        int $organizationId,
        int $employeeId,
        ?string $startDate = null,
        ?string $endDate = null,
    ): int {
        if (! $this->isLedgerReady() || ! $this->db->fieldExists('source_type', 'journal_entries')) {
            return 0;
        }

        $prefix      = $this->db->getPrefix();
        $hasSalesOrg = $this->db->fieldExists('organization_id', 'sales');
        $hasJeOrg    = $this->db->fieldExists('organization_id', 'journal_entries');

        $params = [COMPLETED];
        $where  = ['s.sale_status = ?'];

        if ($hasSalesOrg) {
            $where[]  = 's.organization_id = ?';
            $params[] = $organizationId;
        }
        if ($startDate !== null && trim($startDate) !== '') {
            $where[]  = 'DATE(s.sale_time) >= ?';
            $params[] = substr(trim($startDate), 0, 10);
        }
        if ($endDate !== null && trim($endDate) !== '') {
            $where[]  = 'DATE(s.sale_time) <= ?';
            $params[] = substr(trim($endDate), 0, 10);
        }

        $jeOrgClause = '';
        if ($hasJeOrg) {
            $jeOrgClause = ' AND je.organization_id = ?';
            $params[]    = $organizationId;
        }

        $sql = "SELECT s.sale_id
            FROM {$prefix}sales s
            WHERE " . implode(' AND ', $where) . "
              AND NOT EXISTS (
                  SELECT 1
                  FROM {$prefix}journal_entries je
                  WHERE je.source_type = 'sale'
                    AND je.source_id = s.sale_id
                    AND je.status = 'posted'{$jeOrgClause}
              )
            ORDER BY s.sale_id ASC";

        $rows   = $this->db->query($sql, $params)->getResultArray();
        $posted = 0;

        foreach ($rows as $row) {
            $jeId = $this->postCompletedSale((int) $row['sale_id'], $employeeId);
            if ($jeId > 0) {
                $posted++;
            }
        }

        return $posted;
    }

    public function postPaymentReceipt(int $receiptId, int $employeeId): int
    {
        if ($receiptId < 1 || ! $this->isLedgerReady() || ! $this->db->tableExists('payment_receipts')) {
            return -1;
        }

        $receipt = $this->db->table('payment_receipts')->where('receipt_id', $receiptId)->get()->getRowArray();
        if ($receipt === null || ($receipt['status'] ?? '') !== 'confirmed') {
            return -1;
        }

        $orgId    = TenantContext::getOrganizationId();
        $existing = $this->findBySource($orgId, 'payment_receipt', $receiptId);
        if ($existing > 0) {
            return $existing;
        }

        $amount = round((float) ($receipt['payment_amount'] ?? 0), 4);
        if ($amount <= 0) {
            return -1;
        }

        $method     = strtolower((string) ($receipt['payment_method'] ?? ''));
        $isCash     = str_contains($method, 'cash');
        $cashBankId = $isCash
            ? $this->resolveResourceAccount($orgId, 'cash_on_hand', '1000', 'Cash on Hand', 'asset', 'debit', 'cash')
            : $this->resolveResourceAccount($orgId, 'bank_account', '1010', 'Bank & Digital Accounts', 'asset', 'debit', 'bank');
        $arId       = $this->resolveResourceAccount($orgId, 'accounts_receivable', '1100', 'Accounts Receivable', 'asset', 'debit', 'ar');
        $ref        = (string) ($receipt['receipt_number'] ?: ('RC-' . $receiptId));
        $customerId = ! empty($receipt['customer_id']) ? (int) $receipt['customer_id'] : null;

        return $this->postBalancedJournal([
            'organization_id' => $orgId,
            'entry_date'      => substr((string) ($receipt['payment_date'] ?: date('Y-m-d')), 0, 10),
            'description'     => 'Customer Payment Receipt ' . $ref,
            'reference'       => $ref,
            'entry_type'      => 'auto_ar',
            'source_type'     => 'payment_receipt',
            'source_id'       => $receiptId,
            'created_by'      => $employeeId,
            'lines'           => [
                ['account_id' => $cashBankId, 'debit' => $amount, 'credit' => 0, 'memo' => 'Payment collected ' . $ref],
                ['account_id' => $arId, 'debit' => 0, 'credit' => $amount, 'memo' => 'Customer balance settled ' . $ref, 'party_type' => 'customer', 'party_id' => $customerId],
            ],
        ]);
    }

    public function postCreditNoteIssued(int $creditNoteId, int $employeeId): int
    {
        if ($creditNoteId < 1 || ! $this->isLedgerReady() || ! $this->db->tableExists('credit_notes')) {
            return -1;
        }

        $note = $this->db->table('credit_notes')->where('credit_note_id', $creditNoteId)->get()->getRowArray();
        if ($note === null || ($note['status'] ?? '') !== 'issued') {
            return -1;
        }

        $orgId    = TenantContext::getOrganizationId();
        $existing = $this->findBySource($orgId, 'credit_note', $creditNoteId);
        if ($existing > 0) {
            return $existing;
        }

        $total = round((float) ($note['total'] ?? 0), 4);
        $tax   = round((float) ($note['tax_total'] ?? 0), 4);
        $sub   = round(max(0.0, $total - $tax), 4);
        if ($total <= 0) {
            return -1;
        }

        $retId      = $this->ensureAccount($orgId, '4100', 'Sales Returns & Allowances', 'revenue', 'debit');
        $taxId      = $this->ensureAccount($orgId, '2100', 'Sales Tax Payable', 'liability', 'credit', 'tax');
        $arId       = $this->ensureAccount($orgId, '1100', 'Accounts Receivable', 'asset', 'debit', 'ar');
        $ref        = (string) ($note['credit_note_number'] ?: ('CN-' . $creditNoteId));
        $customerId = ! empty($note['customer_id']) ? (int) $note['customer_id'] : null;

        $lines = [
            ['account_id' => $retId, 'debit' => $sub > 0 ? $sub : $total, 'credit' => 0, 'memo' => 'Credit note ' . $ref],
        ];
        if ($tax > 0.001 && $sub > 0) {
            $lines[] = ['account_id' => $taxId, 'debit' => $tax, 'credit' => 0, 'memo' => 'Output tax credit ' . $ref];
        }
        $lines[] = ['account_id' => $arId, 'debit' => 0, 'credit' => $total, 'memo' => 'Customer credit ' . $ref, 'party_type' => 'customer', 'party_id' => $customerId];

        if ((int) ($note['restock'] ?? 0) === 1) {
            $restockRow = $this->db->table('credit_note_items AS cni')
                ->select('SUM(cni.quantity * i.cost_price) AS restock_cost')
                ->join('items AS i', 'i.item_id = cni.item_id', 'left')
                ->where('cni.credit_note_id', $creditNoteId)
                ->get()
                ->getRowArray();
            $restockCost = round((float) ($restockRow['restock_cost'] ?? 0), 4);
            if ($restockCost > 0.001) {
                $invId   = $this->ensureAccount($orgId, '1200', 'Merchandise Inventory', 'asset', 'debit', 'inventory');
                $cogsId  = $this->ensureAccount($orgId, '5000', 'Cost of Goods Sold', 'expense', 'debit');
                $lines[] = ['account_id' => $invId, 'debit' => $restockCost, 'credit' => 0, 'memo' => 'Credit note restock ' . $ref];
                $lines[] = ['account_id' => $cogsId, 'debit' => 0, 'credit' => $restockCost, 'memo' => 'COGS reversal ' . $ref];
            }
        }

        return $this->postBalancedJournal([
            'organization_id' => $orgId,
            'entry_date'      => substr((string) ($note['credit_date'] ?: date('Y-m-d')), 0, 10),
            'description'     => 'Credit Note Issued ' . $ref,
            'reference'       => $ref,
            'entry_type'      => 'auto_ar',
            'source_type'     => 'credit_note',
            'source_id'       => $creditNoteId,
            'created_by'      => $employeeId,
            'lines'           => $lines,
        ]);
    }

    public function postCreditNoteRefund(int $creditNoteId, float $amount, ?string $method, int $employeeId): int
    {
        if ($creditNoteId < 1 || $amount <= 0 || ! $this->isLedgerReady()) {
            return -1;
        }

        $note = $this->db->table('credit_notes')->where('credit_note_id', $creditNoteId)->get()->getRowArray();
        if ($note === null) {
            return -1;
        }

        $orgId       = TenantContext::getOrganizationId();
        $refundCount = $this->db->table('credit_note_refunds')->where('credit_note_id', $creditNoteId)->countAllResults();
        $sourceKey   = 'credit_note_refund_' . max(1, $refundCount);
        $isCash      = str_contains(strtolower((string) $method), 'cash');
        $cashBankId  = $this->ensureAccount($orgId, $isCash ? '1000' : '1010', $isCash ? 'Cash on Hand' : 'Bank & Digital Accounts', 'asset', 'debit', $isCash ? 'cash' : 'bank');
        $arId        = $this->ensureAccount($orgId, '1100', 'Accounts Receivable', 'asset', 'debit', 'ar');
        $ref         = (string) ($note['credit_note_number'] ?: ('CN-' . $creditNoteId));
        $customerId  = ! empty($note['customer_id']) ? (int) $note['customer_id'] : null;

        return $this->postBalancedJournal([
            'organization_id' => $orgId,
            'entry_date'      => date('Y-m-d'),
            'description'     => 'Credit Note Cash/Bank Refund ' . $ref,
            'reference'       => $ref,
            'entry_type'      => 'auto_ar',
            'source_type'     => $sourceKey,
            'source_id'       => $creditNoteId,
            'created_by'      => $employeeId,
            'lines'           => [
                ['account_id' => $arId, 'debit' => round($amount, 4), 'credit' => 0, 'memo' => 'Refund clearing ' . $ref, 'party_type' => 'customer', 'party_id' => $customerId],
                ['account_id' => $cashBankId, 'debit' => 0, 'credit' => round($amount, 4), 'memo' => 'Refund payout ' . $ref],
            ],
        ]);
    }

    public function postReceiving(int $receivingId, int $employeeId): int
    {
        if ($receivingId < 1 || ! $this->isLedgerReady()) {
            return -1;
        }

        $recv = $this->db->table('receivings')->where('receiving_id', $receivingId)->get()->getRowArray();
        if ($recv === null) {
            return -1;
        }

        $orgId    = (int) ($recv['organization_id'] ?? TenantContext::getOrganizationId());
        $existing = $this->findBySource($orgId, 'receiving', $receivingId);
        if ($existing > 0) {
            return $existing;
        }

        $items     = $this->db->table('receivings_items')->where('receiving_id', $receivingId)->get()->getResultArray();
        $totalCost = 0.0;

        foreach ($items as $item) {
            $qty       = (float) $item['quantity_purchased'];
            $mult      = (float) ($item['receiving_quantity'] ?: 1);
            $price     = (float) $item['item_unit_price'];
            $disc      = (float) $item['discount'];
            $lineTotal = (int) $item['discount_type'] === PERCENT
                ? ($qty * $mult * $price * (1 - $disc / 100))
                : ($qty * $mult * ($price - $disc));
            $totalCost += $lineTotal;
        }

        $totalCost = round($totalCost, 4);
        if (abs($totalCost) < 0.001) {
            return -1;
        }

        $hasPo      = ! empty($recv['purchase_order_id']);
        $payType    = strtolower(trim((string) ($recv['payment_type'] ?? '')));
        $supplierId = ! empty($recv['supplier_id']) ? (int) $recv['supplier_id'] : null;
        $ref        = (string) ($recv['reference'] ?: ('RECV-' . $receivingId));

        $invId = $this->ensureAccount($orgId, '1200', 'Merchandise Inventory', 'asset', 'debit', 'inventory');
        if ($hasPo) {
            $creditId  = $this->ensureAccount($orgId, '1210', 'Goods Received Not Invoiced (GRNI)', 'liability', 'credit');
            $partyType = null;
            $partyId   = null;
        } elseif ($payType !== '' && ! str_contains($payType, 'due')) {
            $isCash    = str_contains($payType, 'cash');
            $creditId  = $this->ensureAccount($orgId, $isCash ? '1000' : '1010', $isCash ? 'Cash on Hand' : 'Bank & Digital Accounts', 'asset', 'debit', $isCash ? 'cash' : 'bank');
            $partyType = null;
            $partyId   = null;
        } else {
            $creditId  = $this->ensureAccount($orgId, '2000', 'Accounts Payable', 'liability', 'credit', 'ap');
            $partyType = 'supplier';
            $partyId   = $supplierId;
        }

        $absAmt = abs($totalCost);
        $lines  = $totalCost > 0
            ? [
                ['account_id' => $invId, 'debit' => $absAmt, 'credit' => 0, 'memo' => 'Inventory received ' . $ref],
                ['account_id' => $creditId, 'debit' => 0, 'credit' => $absAmt, 'memo' => 'Stock receipt ' . $ref, 'party_type' => $partyType, 'party_id' => $partyId],
            ]
            : [
                ['account_id' => $creditId, 'debit' => $absAmt, 'credit' => 0, 'memo' => 'Purchase return ' . $ref, 'party_type' => $partyType, 'party_id' => $partyId],
                ['account_id' => $invId, 'debit' => 0, 'credit' => $absAmt, 'memo' => 'Inventory returned ' . $ref],
            ];

        return $this->postBalancedJournal([
            'organization_id' => $orgId,
            'entry_date'      => substr((string) ($recv['receiving_time'] ?: date('Y-m-d')), 0, 10),
            'description'     => 'Procurement Goods Receiving ' . $ref,
            'reference'       => $ref,
            'entry_type'      => 'auto_inventory',
            'source_type'     => 'receiving',
            'source_id'       => $receivingId,
            'created_by'      => $employeeId,
            'lines'           => $lines,
        ]);
    }

    public function reverseReceivingPosting(int $receivingId, int $employeeId, string $reason = 'Receiving deleted'): int
    {
        $orgId      = TenantContext::getOrganizationId();
        $originalId = $this->findBySource($orgId, 'receiving', $receivingId);
        if ($originalId < 1) {
            return -1;
        }

        return $this->reverseEntry($orgId, $originalId, $employeeId, $reason);
    }

    public function postPurchaseOrderInvoice(int $poInvoiceId, int $employeeId): int
    {
        if ($poInvoiceId < 1 || ! $this->isLedgerReady() || ! $this->db->tableExists('purchase_order_invoices')) {
            return -1;
        }

        $inv = $this->db->table('purchase_order_invoices')->where('invoice_id', $poInvoiceId)->get()->getRowArray();
        if ($inv === null) {
            return -1;
        }

        $orgId    = (int) ($inv['organization_id'] ?? TenantContext::getOrganizationId());
        $existing = $this->findBySource($orgId, 'po_invoice', $poInvoiceId);
        if ($existing > 0) {
            return $existing;
        }

        $amount = round((float) ($inv['invoice_amount'] ?? 0), 4);
        if ($amount <= 0) {
            return -1;
        }

        $apId              = $this->ensureAccount($orgId, '2000', 'Accounts Payable', 'liability', 'credit', 'ap');
        $hasGrniReceivings = $this->db->table('receivings')
            ->where('purchase_order_id', (int) $inv['purchase_order_id'])
            ->countAllResults() > 0;

        $ref        = (string) ($inv['invoice_number'] ?: ('POINV-' . $poInvoiceId));
        $supplierId = (int) ($inv['supplier_id'] ?? 0);
        $lines      = [];

        if ($hasGrniReceivings) {
            $grniId        = $this->ensureAccount($orgId, '1210', 'Goods Received Not Invoiced (GRNI)', 'liability', 'credit');
            $receivedValue = round((float) ($inv['received_value'] ?? $amount), 4);
            $variance      = round($amount - $receivedValue, 4);
            $lines[]       = ['account_id' => $grniId, 'debit' => $receivedValue > 0 ? $receivedValue : $amount, 'credit' => 0, 'memo' => 'Clear GRNI ' . $ref];
            if (abs($variance) > 0.001 && $receivedValue > 0) {
                $varId = $this->ensureAccount($orgId, '5200', 'Purchase Price Variance', 'expense', 'debit');
                if ($variance > 0) {
                    $lines[] = ['account_id' => $varId, 'debit' => $variance, 'credit' => 0, 'memo' => 'Invoice variance ' . $ref];
                } else {
                    $lines[] = ['account_id' => $varId, 'debit' => 0, 'credit' => abs($variance), 'memo' => 'Favourable variance ' . $ref];
                }
            }
        } else {
            $invAccId = $this->ensureAccount($orgId, '1200', 'Merchandise Inventory', 'asset', 'debit', 'inventory');
            $lines[]  = ['account_id' => $invAccId, 'debit' => $amount, 'credit' => 0, 'memo' => 'Supplier bill ' . $ref];
        }

        $lines[] = ['account_id' => $apId, 'debit' => 0, 'credit' => $amount, 'memo' => 'AP bill ' . $ref, 'party_type' => 'supplier', 'party_id' => $supplierId];

        $jeId = $this->postBalancedJournal([
            'organization_id' => $orgId,
            'entry_date'      => substr((string) ($inv['invoice_date'] ?: date('Y-m-d')), 0, 10),
            'description'     => 'Supplier Invoice ' . $ref,
            'reference'       => $ref,
            'entry_type'      => 'auto_ap',
            'source_type'     => 'po_invoice',
            'source_id'       => $poInvoiceId,
            'currency_code'   => (string) ($inv['currency_code'] ?? 'USD'),
            'exchange_rate'   => (float) ($inv['exchange_rate'] ?? 1.0),
            'created_by'      => $employeeId,
            'lines'           => $lines,
        ]);

        if ($jeId > 0 && $this->db->fieldExists('journal_entry_id', 'purchase_order_invoices')) {
            $this->db->table('purchase_order_invoices')->where('invoice_id', $poInvoiceId)->update(['journal_entry_id' => $jeId]);
        }

        $this->ensureSupplierPaymentSchedule($orgId, $inv, $employeeId);

        return $jeId;
    }

    public function postPurchaseOrderPayment(int $paymentId, int $invoiceId, float $amount, string $paymentDate, ?string $method, int $employeeId, ?int $cashAccountId = null): int
    {
        if ($paymentId < 1 || $amount <= 0 || ! $this->isLedgerReady()) {
            return -1;
        }

        $inv = $this->db->table('purchase_order_invoices')->where('invoice_id', $invoiceId)->get()->getRowArray();
        if ($inv === null) {
            return -1;
        }

        $orgId    = (int) ($inv['organization_id'] ?? TenantContext::getOrganizationId());
        $existing = $this->findBySource($orgId, 'po_payment', $paymentId);
        if ($existing > 0) {
            return $existing;
        }

        $glAccountId = $this->resolveCashBankGlAccountId($orgId, $cashAccountId, $method);
        $apId        = $this->ensureAccount($orgId, '2000', 'Accounts Payable', 'liability', 'credit', 'ap');
        $ref         = (string) ($inv['invoice_number'] ?: ('POINV-' . $invoiceId));
        $supplierId  = (int) ($inv['supplier_id'] ?? 0);

        $jeId = $this->postBalancedJournal([
            'organization_id' => $orgId,
            'entry_date'      => substr($paymentDate, 0, 10),
            'description'     => 'Supplier Payment ' . $ref,
            'reference'       => $ref,
            'entry_type'      => 'auto_ap',
            'source_type'     => 'po_payment',
            'source_id'       => $paymentId,
            'created_by'      => $employeeId,
            'lines'           => [
                ['account_id' => $apId, 'debit' => round($amount, 4), 'credit' => 0, 'memo' => 'AP settlement ' . $ref, 'party_type' => 'supplier', 'party_id' => $supplierId],
                ['account_id' => $glAccountId, 'debit' => 0, 'credit' => round($amount, 4), 'memo' => 'Supplier payout ' . $ref],
            ],
        ]);

        if ($jeId > 0 && $cashAccountId !== null) {
            $this->adjustCashBankBalance($cashAccountId, -$amount);
        }

        return $jeId;
    }

    public function postExpense(int $expenseId, int $employeeId): int
    {
        if ($expenseId < 1 || ! $this->isLedgerReady() || ! $this->db->tableExists('expenses')) {
            return -1;
        }

        $expense = $this->db->table('expenses')->where('expense_id', $expenseId)->get()->getRowArray();
        if ($expense === null || ! empty($expense['deleted'])) {
            return -1;
        }
        if (isset($expense['approval_status']) && $expense['approval_status'] === 'pending_approval') {
            return -1;
        }

        $orgId    = (int) ($expense['organization_id'] ?? TenantContext::getOrganizationId());
        $existing = $this->findBySource($orgId, 'expense', $expenseId);
        if ($existing > 0) {
            return $existing;
        }

        $netAmount = round((float) ($expense['amount'] ?? 0), 4);
        $taxAmount = round((float) ($expense['tax_amount'] ?? 0), 4);
        $total     = round($netAmount + $taxAmount, 4);
        if ($total <= 0) {
            return -1;
        }

        $expAccId   = $this->ensureAccount($orgId, '6000', 'Operating Expenses', 'expense', 'debit');
        $payType    = strtolower(trim((string) ($expense['payment_type'] ?? '')));
        $supplierId = ! empty($expense['supplier_id']) ? (int) $expense['supplier_id'] : null;
        $cashAccId  = ! empty($expense['cash_account_id']) ? (int) $expense['cash_account_id'] : null;

        if (str_contains($payType, 'due') && $supplierId !== null) {
            $creditId  = $this->ensureAccount($orgId, '2000', 'Accounts Payable', 'liability', 'credit', 'ap');
            $partyType = 'supplier';
            $partyId   = $supplierId;
        } else {
            $creditId  = $this->resolveCashBankGlAccountId($orgId, $cashAccId, $payType);
            $partyType = null;
            $partyId   = null;
        }

        $deptId = ! empty($expense['department_id']) ? (int) $expense['department_id'] : null;
        $ccId   = ! empty($expense['cost_centre_id']) ? (int) $expense['cost_centre_id'] : null;
        $ref    = 'EXP-' . $expenseId;

        $lines = [
            [
                'account_id'     => $expAccId,
                'debit'          => $netAmount > 0 ? $netAmount : $total,
                'credit'         => 0,
                'memo'           => mb_substr((string) ($expense['description'] ?? $ref), 0, 200),
                'department_id'  => $deptId,
                'cost_centre_id' => $ccId,
            ],
        ];
        if ($taxAmount > 0.001 && $netAmount > 0) {
            $inputTaxId = $this->ensureAccount($orgId, '2110', 'Input VAT / Recoverable Tax', 'asset', 'debit');
            $lines[]    = ['account_id' => $inputTaxId, 'debit' => $taxAmount, 'credit' => 0, 'memo' => 'Input tax ' . $ref];
        }
        $lines[] = ['account_id' => $creditId, 'debit' => 0, 'credit' => $total, 'memo' => 'Expense settlement ' . $ref, 'party_type' => $partyType, 'party_id' => $partyId];

        $jeId = $this->postBalancedJournal([
            'organization_id' => $orgId,
            'entry_date'      => substr((string) ($expense['date'] ?: date('Y-m-d')), 0, 10),
            'description'     => 'Expense ' . $ref . ': ' . mb_substr((string) ($expense['description'] ?? ''), 0, 120),
            'reference'       => $ref,
            'entry_type'      => 'auto_expense',
            'source_type'     => 'expense',
            'source_id'       => $expenseId,
            'department_id'   => $deptId,
            'cost_centre_id'  => $ccId,
            'created_by'      => $employeeId,
            'lines'           => $lines,
        ]);

        if ($jeId > 0) {
            if ($this->db->fieldExists('journal_entry_id', 'expenses')) {
                $this->db->table('expenses')->where('expense_id', $expenseId)->update(['journal_entry_id' => $jeId]);
            }
            if ($cashAccId !== null && $partyType === null) {
                $this->adjustCashBankBalance($cashAccId, -$total);
            }
            $this->recordBudgetSpend($orgId, substr((string) ($expense['date'] ?: date('Y-m-d')), 0, 10), $deptId, $ccId, $expAccId, $total);
        }

        return $jeId;
    }

    public function reverseExpensePosting(int $expenseId, int $employeeId): int
    {
        $orgId      = TenantContext::getOrganizationId();
        $originalId = $this->findBySource($orgId, 'expense', $expenseId);
        if ($originalId < 1) {
            return -1;
        }

        return $this->reverseEntry($orgId, $originalId, $employeeId, 'Expense deleted #' . $expenseId);
    }

    public function postInventoryAdjustment(int $itemId, float $quantityDelta, int $employeeId, string $comment = ''): int
    {
        if ($itemId < 1 || abs($quantityDelta) < 0.0001 || ! $this->isLedgerReady()) {
            return -1;
        }

        $item = $this->db->table('items')->where('item_id', $itemId)->get()->getRowArray();
        if ($item === null || (int) ($item['stock_type'] ?? HAS_STOCK) !== HAS_STOCK) {
            return -1;
        }

        $value = round(abs($quantityDelta) * (float) ($item['cost_price'] ?? 0), 4);
        if ($value <= 0) {
            return -1;
        }

        $orgId = (int) ($item['organization_id'] ?? TenantContext::getOrganizationId());
        $invId = $this->ensureAccount($orgId, '1200', 'Merchandise Inventory', 'asset', 'debit', 'inventory');
        $adjId = $this->ensureAccount($orgId, '5100', 'Inventory Adjustments & Shrinkage', 'expense', 'debit');
        $ref   = 'INVADJ-' . $itemId . '-' . time();
        $memo  = trim($comment) !== '' ? trim($comment) : ('Stock adjustment: ' . ($item['name'] ?? ('Item #' . $itemId)));

        $lines = $quantityDelta > 0
            ? [
                ['account_id' => $invId, 'debit' => $value, 'credit' => 0, 'memo' => $memo],
                ['account_id' => $adjId, 'debit' => 0, 'credit' => $value, 'memo' => 'Inventory gain ' . $memo],
            ]
            : [
                ['account_id' => $adjId, 'debit' => $value, 'credit' => 0, 'memo' => 'Inventory loss/shrinkage ' . $memo],
                ['account_id' => $invId, 'debit' => 0, 'credit' => $value, 'memo' => $memo],
            ];

        return $this->postBalancedJournal([
            'organization_id' => $orgId,
            'entry_date'      => date('Y-m-d'),
            'description'     => mb_substr($memo, 0, 200),
            'reference'       => $ref,
            'entry_type'      => 'auto_inventory',
            'source_type'     => 'inventory_adjustment',
            'source_id'       => $itemId,
            'created_by'      => $employeeId,
            'lines'           => $lines,
        ]);
    }

    public function postPayrollRun(int $runId, float $totalNet, int $employeeId, string $periodLabel): int
    {
        if ($runId < 1 || $totalNet <= 0 || ! $this->isLedgerReady()) {
            return -1;
        }

        $orgId    = TenantContext::getOrganizationId();
        $existing = $this->findBySource($orgId, 'payroll_run', $runId);
        if ($existing > 0) {
            return $existing;
        }

        $payExpId = $this->ensureAccount($orgId, '6200', 'Salaries & Payroll Expense', 'expense', 'debit');
        $bankId   = $this->ensureAccount($orgId, '1010', 'Bank & Digital Accounts', 'asset', 'debit', 'bank');
        $ref      = 'PAY-' . $runId;

        return $this->postBalancedJournal([
            'organization_id' => $orgId,
            'entry_date'      => date('Y-m-d'),
            'description'     => 'Payroll Run #' . $runId . ' (' . $periodLabel . ')',
            'reference'       => $ref,
            'entry_type'      => 'auto_payroll',
            'source_type'     => 'payroll_run',
            'source_id'       => $runId,
            'created_by'      => $employeeId,
            'lines'           => [
                ['account_id' => $payExpId, 'debit' => round($totalNet, 4), 'credit' => 0, 'memo' => 'Net salaries ' . $periodLabel],
                ['account_id' => $bankId, 'debit' => 0, 'credit' => round($totalNet, 4), 'memo' => 'Payroll disbursement ' . $ref],
            ],
        ]);
    }

    public function postDebitNoteIssued(int $debitNoteId, int $employeeId): int
    {
        if ($debitNoteId < 1 || ! $this->isLedgerReady() || ! $this->db->tableExists('debit_notes')) {
            return -1;
        }

        $dn = $this->db->table('debit_notes')->where('debit_note_id', $debitNoteId)->get()->getRowArray();
        if ($dn === null || ! in_array($dn['status'] ?? '', ['issued', 'settled'], true)) {
            return -1;
        }

        $orgId    = TenantContext::getOrganizationId();
        $existing = $this->findBySource($orgId, 'debit_note', $debitNoteId);
        if ($existing > 0) {
            return $existing;
        }

        $charge = round((float) ($dn['additional_charge'] ?? 0), 4);
        $tax    = round((float) ($dn['tax_amount'] ?? 0), 4);
        $total  = round($charge + $tax, 4);
        if ($total <= 0) {
            return -1;
        }

        $ref = (string) ($dn['debit_note_number'] ?: ('DN-' . $debitNoteId));
        if (! empty($dn['supplier_id'])) {
            $apId  = $this->ensureAccount($orgId, '2000', 'Accounts Payable', 'liability', 'credit', 'ap');
            $varId = $this->ensureAccount($orgId, '5200', 'Purchase Price Variance', 'expense', 'debit');
            $lines = [
                ['account_id' => $apId, 'debit' => $total, 'credit' => 0, 'memo' => 'Supplier debit note ' . $ref, 'party_type' => 'supplier', 'party_id' => (int) $dn['supplier_id']],
                ['account_id' => $varId, 'debit' => 0, 'credit' => $total, 'memo' => 'Supplier recovery ' . $ref],
            ];
        } else {
            $arId  = $this->ensureAccount($orgId, '1100', 'Accounts Receivable', 'asset', 'debit', 'ar');
            $revId = $this->ensureAccount($orgId, '4000', 'Sales Revenue', 'revenue', 'credit');
            $lines = [
                ['account_id' => $arId, 'debit' => $total, 'credit' => 0, 'memo' => 'Customer debit charge ' . $ref, 'party_type' => 'customer', 'party_id' => ! empty($dn['customer_id']) ? (int) $dn['customer_id'] : null],
                ['account_id' => $revId, 'debit' => 0, 'credit' => $charge > 0 ? $charge : $total, 'memo' => 'Debit note charge ' . $ref],
            ];
            if ($tax > 0.001 && $charge > 0) {
                $taxId   = $this->ensureAccount($orgId, '2100', 'Sales Tax Payable', 'liability', 'credit', 'tax');
                $lines[] = ['account_id' => $taxId, 'debit' => 0, 'credit' => $tax, 'memo' => 'Output tax ' . $ref];
            }
        }

        return $this->postBalancedJournal([
            'organization_id' => $orgId,
            'entry_date'      => substr((string) ($dn['debit_note_date'] ?: date('Y-m-d')), 0, 10),
            'description'     => 'Debit Note ' . $ref,
            'reference'       => $ref,
            'entry_type'      => ! empty($dn['supplier_id']) ? 'auto_ap' : 'auto_ar',
            'source_type'     => 'debit_note',
            'source_id'       => $debitNoteId,
            'created_by'      => $employeeId,
            'lines'           => $lines,
        ]);
    }

    public function postBalancedJournal(array $payload): int
    {
        if (! $this->isLedgerReady()) {
            return -1;
        }

        $orgId        = (int) ($payload['organization_id'] ?? TenantContext::getOrganizationId());
        $entryDate    = (string) ($payload['entry_date'] ?? date('Y-m-d'));
        $description  = trim((string) ($payload['description'] ?? ''));
        $lines        = is_array($payload['lines'] ?? null) ? $payload['lines'] : [];
        $currencyCode = strtoupper(mb_substr(trim((string) ($payload['currency_code'] ?? 'USD')) ?: 'USD', 0, 3));
        $exchangeRate = (float) ($payload['exchange_rate'] ?? 1.0);
        if ($exchangeRate <= 0) {
            $exchangeRate = 1.0;
        }

        if ($description === '' || count($lines) < 2) {
            return -1;
        }

        $accountingModel = new AccountingModel($this->db);
        if (empty($payload['ignore_lock']) && ($accountingModel->isDateLocked($entryDate) || $this->isAccountingPeriodClosed($orgId, $entryDate))) {
            return -1;
        }

        $totalDebit  = 0.0;
        $totalCredit = 0.0;
        $cleanLines  = [];

        foreach ($lines as $line) {
            $accountId = (int) ($line['account_id'] ?? 0);
            $debit     = round((float) ($line['debit'] ?? 0), 4);
            $credit    = round((float) ($line['credit'] ?? 0), 4);
            if ($accountId < 1 || ($debit <= 0 && $credit <= 0)) {
                continue;
            }
            $totalDebit += $debit;
            $totalCredit += $credit;
            $cleanLines[] = [
                'account_id'      => $accountId,
                'debit'           => $debit,
                'credit'          => $credit,
                'base_debit'      => round($debit * $exchangeRate, 4),
                'base_credit'     => round($credit * $exchangeRate, 4),
                'memo'            => ! empty($line['memo']) ? mb_substr((string) $line['memo'], 0, 255) : null,
                'party_type'      => $line['party_type'] ?? null,
                'party_id'        => ! empty($line['party_id']) ? (int) $line['party_id'] : null,
                'department_id'   => $line['department_id'] ?? ($payload['department_id'] ?? null),
                'cost_centre_id'  => $line['cost_centre_id'] ?? ($payload['cost_centre_id'] ?? null),
                'organization_id' => $orgId,
            ];
        }

        if (count($cleanLines) < 2 || $totalDebit <= 0 || abs($totalDebit - $totalCredit) > 0.01) {
            return -1;
        }

        $periodId   = $this->resolvePeriodId($orgId, $entryDate);
        $now        = date('Y-m-d H:i:s');
        $tempNumber = 'JE-TMP-' . uniqid('', true);

        $header = [
            'entry_number'  => mb_substr($tempNumber, 0, 32),
            'entry_date'    => $entryDate,
            'reference'     => ! empty($payload['reference']) ? mb_substr((string) $payload['reference'], 0, 64) : null,
            'description'   => mb_substr($description, 0, 255),
            'status'        => (string) ($payload['status'] ?? 'posted'),
            'currency_code' => $currencyCode,
            'exchange_rate' => round($exchangeRate, 6),
            'created_by'    => ! empty($payload['created_by']) ? (int) $payload['created_by'] : null,
            'created_at'    => $now,
        ];

        $ext = [
            'organization_id'      => $orgId,
            'period_id'            => $periodId,
            'entry_type'           => (string) ($payload['entry_type'] ?? 'standard'),
            'source_type'          => $payload['source_type'] ?? null,
            'source_id'            => ! empty($payload['source_id']) ? (int) $payload['source_id'] : null,
            'department_id'        => ! empty($payload['department_id']) ? (int) $payload['department_id'] : null,
            'cost_centre_id'       => ! empty($payload['cost_centre_id']) ? (int) $payload['cost_centre_id'] : null,
            'is_auto_posted'       => str_starts_with((string) ($payload['entry_type'] ?? ''), 'auto_') ? 1 : 0,
            'reversal_of_entry_id' => ! empty($payload['reversal_of_entry_id']) ? (int) $payload['reversal_of_entry_id'] : null,
            'reversal_reason'      => $payload['reversal_reason'] ?? null,
            'posted_at'            => ($header['status'] === 'posted') ? $now : null,
        ];

        foreach ($ext as $col => $val) {
            if ($this->db->fieldExists($col, 'journal_entries')) {
                $header[$col] = $val;
            }
        }

        $this->db->table('journal_entries')->insert($header);
        $entryId = (int) $this->db->insertID();
        if ($entryId < 1) {
            return -1;
        }

        $entryNumber = 'JE-' . str_pad((string) $entryId, 6, '0', STR_PAD_LEFT);
        $this->db->table('journal_entries')->where('journal_entry_id', $entryId)->update(['entry_number' => $entryNumber]);

        foreach ($cleanLines as $line) {
            $row = [
                'journal_entry_id' => $entryId,
                'account_id'       => $line['account_id'],
                'debit'            => $line['debit'],
                'credit'           => $line['credit'],
                'memo'             => $line['memo'],
            ];

            foreach (['organization_id', 'cost_centre_id', 'department_id', 'party_type', 'party_id', 'base_debit', 'base_credit'] as $col) {
                if ($this->db->fieldExists($col, 'journal_entry_lines')) {
                    $row[$col] = $line[$col];
                }
            }
            $this->db->table('journal_entry_lines')->insert($row);
        }

        return $entryId;
    }

    public function reverseEntry(int $organizationId, int $journalEntryId, int $employeeId, string $reason, ?string $reversalDate = null): int
    {
        $reason = trim($reason);
        if ($journalEntryId < 1 || $reason === '' || ! $this->isLedgerReady()) {
            return -1;
        }

        $original = $this->db->table('journal_entries')->where('journal_entry_id', $journalEntryId)->get()->getRowArray();
        if ($original === null || ($original['status'] ?? '') !== 'posted') {
            return -1;
        }
        if (! empty($original['reversed_by_entry_id'])) {
            return (int) $original['reversed_by_entry_id'];
        }

        $origLines = $this->db->table('journal_entry_lines')->where('journal_entry_id', $journalEntryId)->get()->getResultArray();
        if ($origLines === []) {
            return -1;
        }

        $revLines = [];

        foreach ($origLines as $ol) {
            $revLines[] = [
                'account_id'     => (int) $ol['account_id'],
                'debit'          => (float) $ol['credit'],
                'credit'         => (float) $ol['debit'],
                'memo'           => 'REV ' . ($original['entry_number'] ?? ('#' . $journalEntryId)) . ': ' . mb_substr((string) ($ol['memo'] ?? ''), 0, 150),
                'party_type'     => $ol['party_type'] ?? null,
                'party_id'       => ! empty($ol['party_id']) ? (int) $ol['party_id'] : null,
                'department_id'  => $ol['department_id'] ?? null,
                'cost_centre_id' => $ol['cost_centre_id'] ?? null,
            ];
        }

        $revDate = $reversalDate ?: date('Y-m-d');
        $revId   = $this->postBalancedJournal([
            'organization_id'      => $organizationId,
            'entry_date'           => $revDate,
            'description'          => 'Reversal of ' . ($original['entry_number'] ?? ('#' . $journalEntryId)) . ' (' . $reason . ')',
            'reference'            => 'REV-' . ($original['entry_number'] ?? $journalEntryId),
            'entry_type'           => 'reversal',
            'source_type'          => 'reversal',
            'source_id'            => $journalEntryId,
            'currency_code'        => (string) ($original['currency_code'] ?? 'USD'),
            'exchange_rate'        => (float) ($original['exchange_rate'] ?? 1.0),
            'reversal_of_entry_id' => $journalEntryId,
            'reversal_reason'      => mb_substr($reason, 0, 255),
            'created_by'           => $employeeId,
            'lines'                => $revLines,
        ]);

        if ($revId > 0 && $this->db->fieldExists('reversed_by_entry_id', 'journal_entries')) {
            $this->db->table('journal_entries')->where('journal_entry_id', $journalEntryId)->update([
                'reversed_by_entry_id' => $revId,
                'reversal_reason'      => mb_substr($reason, 0, 255),
            ]);
        }

        if ($revId > 0 && $this->db->tableExists('audit_logs')) {
            model(AuditLog::class)->record($organizationId, $employeeId, 'journal_entry_reversed', 'journal_entry', $journalEntryId, ['reversed_by' => $revId], ['reason' => $reason]);
        }

        return $revId;
    }

    public function ensureAccount(int $organizationId, string $code, string $name, string $type, string $normalBalance, ?string $subType = null): int
    {
        $row = $this->db->table('chart_of_accounts')->where('account_code', $code)->get()->getRowArray();
        if ($row !== null) {
            return (int) $row['account_id'];
        }

        $insert = [
            'account_code'    => $code,
            'account_name'    => $name,
            'account_type'    => $type,
            'normal_balance'  => $normalBalance,
            'opening_balance' => 0,
            'currency_code'   => 'USD',
            'is_system'       => 1,
            'deleted'         => 0,
            'created_at'      => date('Y-m-d H:i:s'),
        ];
        if ($this->db->fieldExists('organization_id', 'chart_of_accounts')) {
            $insert['organization_id'] = $organizationId;
        }
        if ($subType !== null && $this->db->fieldExists('sub_type', 'chart_of_accounts')) {
            $insert['sub_type'] = $subType;
        }
        $this->db->table('chart_of_accounts')->insert($insert);

        return (int) $this->db->insertID();
    }

    public function adjustCashBankBalance(int $cashAccountId, float $delta): void
    {
        if ($cashAccountId < 1 || ! $this->db->tableExists('cash_bank_accounts')) {
            return;
        }

        $row = $this->db->table('cash_bank_accounts')->where('cash_account_id', $cashAccountId)->get()->getRowArray();
        if ($row !== null) {
            $this->db->table('cash_bank_accounts')->where('cash_account_id', $cashAccountId)->update([
                'current_balance' => round((float) $row['current_balance'] + $delta, 4),
                'updated_at'      => date('Y-m-d H:i:s'),
            ]);
        }
    }

    public function recordBudgetSpend(int $organizationId, string $date, ?int $departmentId, ?int $costCentreId, ?int $accountId, float $amount): void
    {
        if ($amount <= 0 || ! $this->db->tableExists('budgets') || ! $this->db->tableExists('budget_lines')) {
            return;
        }

        $lines = $this->db->table('budget_lines AS bl')
            ->select('bl.budget_line_id, bl.spent_amount')
            ->join('budgets AS b', 'b.budget_id = bl.budget_id')
            ->where('b.organization_id', $organizationId)
            ->where('b.status', 'approved')
            ->where('b.start_date <=', $date)
            ->where('b.end_date >=', $date)
            ->groupStart()
            ->where('bl.account_id', $accountId)
            ->orWhere('bl.account_id IS NULL', null, false)
            ->groupEnd()
            ->get()
            ->getResultArray();

        if ($lines !== []) {
            $line = $lines[0];
            $this->db->table('budget_lines')->where('budget_line_id', (int) $line['budget_line_id'])->update([
                'spent_amount' => round((float) $line['spent_amount'] + $amount, 4),
            ]);
        }
    }

    private function findBySource(int $organizationId, string $sourceType, int $sourceId): int
    {
        if (! $this->db->fieldExists('source_type', 'journal_entries')) {
            return -1;
        }

        $builder = $this->db->table('journal_entries')
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->where('status', 'posted');
        if ($this->db->fieldExists('organization_id', 'journal_entries')) {
            $builder->where('organization_id', $organizationId);
        }

        $row = $builder->get()->getRowArray();

        return $row !== null ? (int) $row['journal_entry_id'] : -1;
    }

    private function resolvePeriodId(int $organizationId, string $entryDate): ?int
    {
        if (! $this->db->tableExists('accounting_periods')) {
            return null;
        }

        $row = $this->db->table('accounting_periods')
            ->where('organization_id', $organizationId)
            ->where('start_date <=', $entryDate)
            ->where('end_date >=', $entryDate)
            ->get()
            ->getRowArray();

        return $row !== null ? (int) $row['period_id'] : null;
    }

    private function isAccountingPeriodClosed(int $organizationId, string $entryDate): bool
    {
        if (! $this->db->tableExists('accounting_periods')) {
            return false;
        }

        $row = $this->db->table('accounting_periods')
            ->where('organization_id', $organizationId)
            ->where('start_date <=', $entryDate)
            ->where('end_date >=', $entryDate)
            ->whereIn('status', ['closed', 'locked'])
            ->get()
            ->getRowArray();

        return $row !== null;
    }

    private function resolveSaleCurrency(array $sale): string
    {
        if (! empty($sale['currency_id']) && $this->db->tableExists('currencies')) {
            $cur = $this->db->table('currencies')->where('currency_id', (int) $sale['currency_id'])->get()->getRowArray();
            if (! empty($cur['currency_code'])) {
                return (string) $cur['currency_code'];
            }
        }

        return 'USD';
    }

    private function resolveCashBankGlAccountId(int $orgId, ?int $cashAccountId, ?string $method): int
    {
        if ($cashAccountId !== null && $cashAccountId > 0 && $this->db->tableExists('cash_bank_accounts')) {
            $ca = $this->db->table('cash_bank_accounts')->where('cash_account_id', $cashAccountId)->get()->getRowArray();
            if (! empty($ca['gl_account_id'])) {
                return (int) $ca['gl_account_id'];
            }
        }

        $m = strtolower((string) $method);
        if (str_contains($m, 'petty')) {
            return $this->ensureAccount($orgId, '1020', 'Petty Cash Imprest Fund', 'asset', 'debit', 'petty_cash');
        }
        if (str_contains($m, 'cash')) {
            return $this->ensureAccount($orgId, '1000', 'Cash on Hand', 'asset', 'debit', 'cash');
        }

        return $this->ensureAccount($orgId, '1010', 'Bank & Digital Accounts', 'asset', 'debit', 'bank');
    }

    private function ensureSupplierPaymentSchedule(int $orgId, array $invoice, int $employeeId): void
    {
        if (! $this->db->tableExists('supplier_payment_schedules')) {
            return;
        }

        $invoiceId = (int) $invoice['invoice_id'];
        $exists    = $this->db->table('supplier_payment_schedules')->where('po_invoice_id', $invoiceId)->countAllResults();
        if ($exists > 0) {
            return;
        }

        $invDate   = (string) ($invoice['invoice_date'] ?: date('Y-m-d'));
        $dueDate   = (string) (! empty($invoice['due_date']) ? $invoice['due_date'] : date('Y-m-d', strtotime($invDate . ' +30 days')));
        $amountDue = round((float) $invoice['invoice_amount'] - (float) ($invoice['paid_amount'] ?? 0), 4);
        if ($amountDue <= 0) {
            return;
        }

        try {
            $this->db->table('supplier_payment_schedules')->insert([
                'organization_id'   => $orgId,
                'purchase_order_id' => ! empty($invoice['purchase_order_id']) ? (int) $invoice['purchase_order_id'] : null,
                'po_invoice_id'     => $invoiceId,
                'supplier_id'       => (int) $invoice['supplier_id'],
                'scheduled_date'    => $dueDate,
                'due_date'          => $dueDate,
                'amount_due'        => $amountDue,
                'currency_code'     => (string) ($invoice['currency_code'] ?? 'USD'),
                'priority'          => 'normal',
                'status'            => 'scheduled',
                'created_by'        => $employeeId > 0 ? $employeeId : null,
                'created_at'        => date('Y-m-d H:i:s'),
            ]);
        } catch (Throwable) {
        }
    }
}
