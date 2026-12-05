<?php

namespace App\Models;

use App\Libraries\AccountingPostingService;
use App\Libraries\TenantContext;
use App\Models\Traits\TenantScopedTrait;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;
use Config\OSPOS;

/**
 * PaymentReceipt model
 */
class PaymentReceipt extends Model
{
    use TenantScopedTrait;

    protected $table            = 'payment_receipts';
    protected $primaryKey       = 'receipt_id';
    protected $useAutoIncrement = true;
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'receipt_number',
        'customer_id',
        'payment_date',
        'invoice_reference',
        'payment_amount',
        'payment_method',
        'transaction_reference',
        'received_by',
        'deposit_account',
        'description',
        'attachment',
        'status',
        'reversal_receipt_id',
        'refund_receipt_id',
        'created_at',
        'updated_at',
        'created_by',
        'updated_by',
        'deleted',
    ];

    public function __construct()
    {
        parent::__construct();
        helper(['text', 'form']);
    }

    /**
     * Get receipt info
     */
    public function get_info(int $receipt_id): ?object
    {
        $builder = $this->workspaceReceipts();
        $builder->select(
            'payment_receipts.*, '
            . 'customer.first_name AS customer_first_name, customer.last_name AS customer_last_name, '
            . 'customer.email AS email, customer.phone_number AS phone_number, customer.address_1 AS address_1, '
            . 'receivedBy.first_name AS received_by_first_name, receivedBy.last_name AS received_by_last_name, '
            . 'createdBy.first_name AS created_by_first_name, createdBy.last_name AS created_by_last_name',
        );
        $builder->join('people AS customer', 'payment_receipts.customer_id = customer.person_id', 'LEFT');
        $builder->join('people AS receivedBy', 'payment_receipts.received_by = receivedBy.person_id', 'LEFT');
        $builder->join('people AS createdBy', 'payment_receipts.created_by = createdBy.person_id', 'LEFT');
        $builder->where('payment_receipts.receipt_id', $receipt_id);

        $result = $builder->get()->getRow();

        if ($result) {
            $result->customer_name    = trim(($result->customer_first_name ?? '') . ' ' . ($result->customer_last_name ?? ''));
            $result->received_by_name = trim(($result->received_by_first_name ?? '') . ' ' . ($result->received_by_last_name ?? ''));
            $result->created_by_name  = trim(($result->created_by_first_name ?? '') . ' ' . ($result->created_by_last_name ?? ''));
        }

        return $result;
    }

    /**
     * Search receipts
     */
    public function search(string $search): array
    {
        $config   = config(OSPOS::class)->settings;
        $decimals = totals_decimals();

        $builder = $this->workspaceReceipts('pr');
        $builder->select('pr.receipt_id, pr.receipt_number, pr.customer_id, pr.payment_date, pr.payment_amount, pr.payment_method, pr.status, pr.invoice_reference');
        $builder->join('people AS customer', 'pr.customer_id = customer.person_id', 'LEFT');

        $builder->groupStart();
        $builder->like('customer.last_name', $search);
        $builder->orLike('customer.first_name', $search);
        $builder->orLike('CONCAT(customer.first_name, " ", customer.last_name)', $search);
        $builder->orLike('pr.receipt_number', $search);
        $builder->orLike('pr.invoice_reference', $search);
        $builder->orLike('pr.transaction_reference', $search);
        $builder->groupEnd();

        $builder->orderBy('pr.payment_date', 'DESC');
        $builder->orderBy('pr.receipt_id', 'DESC');

        return $builder->get()->getResultArray();
    }

    public function generate_unique_receipt_number(): string
    {
        $year = date('Y');

        return model(DocumentSequence::class)->nextNumber('receipt', 0, $year, 'RC-' . $year . '-', 3);
    }

    /**
     * Save receipt information
     */
    public function save_value(array $receipt_data): int
    {
        if (! model(Customer::class)->exists((int) ($receipt_data['customer_id'] ?? 0))) {
            return -1;
        }

        $isUpdate = isset($receipt_data['receipt_id']) && (int) $receipt_data['receipt_id'] > 0;
        $now      = date('Y-m-d H:i:s');

        $receipt_data['payment_date'] ??= date('Y-m-d');
        $receipt_data['deposit_account'] ??= '';
        $receipt_data['status'] ??= 'confirmed';
        $receipt_data['updated_at'] = $now;

        $this->db->transStart();

        $builder = $this->db->table('payment_receipts');

        if ($isUpdate) {
            $receiptId = (int) $receipt_data['receipt_id'];
            $existing = $this->workspaceReceipts()->where('receipt_id', $receiptId)->get()->getRowArray();
            if ($existing === null || ! $this->workspaceReceipts()->where('receipt_id', $receiptId)->update($receipt_data)) {
                $this->db->transRollback();

                return -1;
            }
            $receiptNumber = (string) ($receipt_data['receipt_number'] ?? $existing['receipt_number'] ?? ('RC-' . $receiptId));
        } else {
            unset($receipt_data['receipt_id']);
            $receipt_data['created_at'] ??= $now;
            $receipt_data['created_by'] ??= (int) ($receipt_data['received_by'] ?? 1);
            if (empty($receipt_data['receipt_number'])) {
                $receipt_data['receipt_number'] = $this->generate_unique_receipt_number();
            }
            $receiptNumber = (string) $receipt_data['receipt_number'];
            $success       = $builder->insert($receipt_data);
            if ($success === false) {
                $this->db->transRollback();

                return -1;
            }
            $receiptId = (int) $this->db->insertID();
        }

        $linkedSaleId = null;
        if (($receipt_data['status'] ?? 'confirmed') === 'confirmed' && ! empty($receipt_data['invoice_reference'])) {
            $linkedSaleId = $this->applyReceiptToInvoice(
                (string) $receipt_data['invoice_reference'],
                (float) ($receipt_data['payment_amount'] ?? 0),
                (string) ($receipt_data['payment_method'] ?? 'Cash'),
                (string) $receipt_data['payment_date'],
                (int) ($receipt_data['received_by'] ?? 1),
                $receiptNumber,
                (int) $receipt_data['customer_id'],
            );
        }

        $this->db->transComplete();

        if (! $this->db->transStatus() || $receiptId < 1) {
            return -1;
        }

        if (($receipt_data['status'] ?? 'confirmed') === 'confirmed') {
            $postingService = new AccountingPostingService($this->db);
            $actorId        = (int) ($receipt_data['received_by'] ?? 1);
            if ($linkedSaleId !== null && $linkedSaleId > 0) {
                $postingService->postCompletedSale($linkedSaleId, $actorId);
            }
            $postingService->postPaymentReceipt($receiptId, $actorId);
        }

        return $receiptId;
    }

    private function applyReceiptToInvoice(
        string $invoiceReference,
        float $paymentAmount,
        string $paymentMethod,
        string $paymentDate,
        int $receivedBy,
        string $receiptNumber,
        int $customerId,
    ): ?int {
        $invoiceReference = trim($invoiceReference);
        if ($invoiceReference === '' || $paymentAmount <= 0) {
            return null;
        }

        $sales = $this->db->table('sales')->where('customer_id', $customerId);
        if ($this->hasTenantColumn('sales')) {
            $sales->where('organization_id', TenantContext::getOrganizationId());
        }
        $sale = $sales
            ->where('invoice_number', $invoiceReference)
            ->where('sale_status', COMPLETED)
            ->orderBy('sale_id', 'DESC')
            ->get(1)
            ->getRowArray();

        if ($sale === null) {
            return null;
        }

        $saleId   = (int) $sale['sale_id'];
        $refCode  = mb_substr($receiptNumber, 0, 40);
        $existing = $this->db->table('sales_payments')
            ->where('sale_id', $saleId)
            ->where('reference_code', $refCode)
            ->countAllResults();

        if ($existing === 0) {
            $this->db->table('sales_payments')->insert([
                'sale_id'         => $saleId,
                'payment_type'    => mb_substr($paymentMethod, 0, 40),
                'payment_amount'  => round($paymentAmount, 2),
                'cash_refund'     => 0,
                'cash_adjustment' => CASH_ADJUSTMENT_FALSE,
                'employee_id'     => $receivedBy,
                'payment_time'    => substr($paymentDate, 0, 10) . ' ' . date('H:i:s'),
                'reference_code'  => $refCode,
            ]);
        }

        return $saleId;
    }

    /**
     * Get receipts for dashboard
     */
    public function get_dashboard_data(): array
    {
        $today        = date('Y-m-d');
        $currentMonth = date('Y-m-01');

        $config   = config(OSPOS::class)->settings;
        $decimals = totals_decimals();

        $sql = 'SELECT ' .
            'SUM(CASE WHEN DATE(payment_date) = ? THEN payment_amount ELSE 0 END) AS today_collections,' .
            'SUM(CASE WHEN DATE(payment_date) >= ? AND DATE(payment_date) < DATE_ADD(?, INTERVAL 1 MONTH) THEN payment_amount ELSE 0 END) AS month_collections,' .
            'SUM(CASE WHEN payment_method = ? AND DATE(payment_date) = ? THEN payment_amount ELSE 0 END) AS today_cash,' .
            'SUM(CASE WHEN payment_method = ? AND DATE(payment_date) = ? THEN payment_amount ELSE 0 END) AS today_bank,' .
            'SUM(CASE WHEN payment_method = ? AND DATE(payment_date) = ? THEN payment_amount ELSE 0 END) AS today_mobile,' .
            'COUNT(CASE WHEN status = ? THEN 1 ELSE NULL END) AS draft_count,' .
            'COUNT(CASE WHEN status = ? THEN 1 ELSE NULL END) AS confirmed_count,' .
            'COUNT(CASE WHEN status = ? THEN 1 ELSE NULL END) AS reversed_count,' .
            'COUNT(CASE WHEN status = ? THEN 1 ELSE NULL END) AS refunded_count,' .
            'COUNT(CASE WHEN created_by = ? AND DATE(created_at) = ? THEN 1 ELSE NULL END) AS today_collections_by_user,' .
            'SUM(CASE WHEN status = ? AND DATE(created_at) = ? THEN payment_amount ELSE 0 END) AS today_refunds,' .
            'SUM(CASE WHEN status != ? AND DATE(created_at) = ? THEN payment_amount ELSE 0 END) AS today_collections_excluding_refunds,' .
            'SUM(CASE WHEN DATE(payment_date) = ? AND status != ? AND status != ? THEN payment_amount ELSE 0 END) AS today_unallocated,' .
            'SUM(CASE WHEN status = ? AND DATE(created_at) = ? THEN payment_amount ELSE 0 END) AS today_refunded_amount'
            . ' FROM (' . $this->workspaceReceipts()->where('deleted', 0)->getCompiledSelect() . ') AS receipt_totals';

        $result = $this->db->query($sql, [
            $today, $currentMonth, $currentMonth,
            $config['lang']['Sales.cash'], $today,
            $config['lang']['Sales.bank_transfer'], $today,
            $config['lang']['Payments.mobile_money'], $today,
            $config['lang']['Payments.draft'], $config['lang']['Payments.confirmed'],
            $config['lang']['Payments.reversed'], $config['lang']['Payments.refunded'],
            $config['lang']['Payments.received_by'], $today,
            $config['lang']['Payments.refunded'], $today,
            $config['lang']['Payments.unallocated'], $today,
            $config['lang']['Payments.refunded'], $today,
        ])->getRow();

        return (array) $result;
    }

    /**
     * Get receipts list for index view
     */
    public function get_receipts_list(array $filters): array
    {
        $config   = config(OSPOS::class)->settings;
        $decimals = totals_decimals();

        $builder = $this->workspaceReceipts('pr');
        $builder->select('pr.receipt_id, pr.receipt_number, pr.customer_id, pr.payment_date, pr.payment_amount, pr.payment_method, pr.status, pr.invoice_reference, pr.transaction_reference, TRIM(CONCAT(COALESCE(customer.first_name, ""), " ", COALESCE(customer.last_name, ""))) AS customer_name', false);
        $builder->join('people AS customer', 'pr.customer_id = customer.person_id', 'LEFT');
        $builder->where('pr.deleted', 0);

        if (! empty($filters['start_date']) && ! empty($filters['end_date'])) {
            $where = 'pr.payment_date BETWEEN ' . $this->db->escape($filters['start_date']) . ' AND ' . $this->db->escape($filters['end_date']);
            $builder->where($where);
        }

        if (! empty($filters['customer_id'])) {
            $builder->where('pr.customer_id', $filters['customer_id']);
        }

        if (! empty($filters['status'])) {
            $builder->where('pr.status', $filters['status']);
        }

        $builder->orderBy('pr.payment_date', 'DESC');
        $builder->orderBy('pr.receipt_id', 'DESC');

        return $builder->get()->getResultArray();
    }

    /**
     * Get receipts by date for dashboard
     */
    public function get_receipts_by_date(string $date): array
    {
        $builder = $this->workspaceReceipts();
        $builder->where('DATE(payment_date)', $date);
        $builder->orderBy('payment_date', 'DESC');

        return $builder->get()->getResultArray();
    }

    /**
     * Get receipt actions
     */
    public function get_receipt_actions(int $receiptId): array
    {
        $builder = $this->workspaceReceipts();
        $builder->where('receipt_id', $receiptId);

        $receipt = $builder->get()->getRow();
        if ($receipt === null) {
            return [];
        }

        $actions = ['view', 'print', 'download_pdf', 'email', 'allocate_payment'];

        if ($receipt->status === 'draft') {
            $actions = array_merge($actions, ['edit', 'delete', 'refund', 'reverse']);
        } elseif ($receipt->status === 'confirmed') {
            $actions = array_merge($actions, ['allocate_payment', 'refund', 'reverse']);
        }

        return $actions;
    }

    private function workspaceReceipts(string $alias = 'payment_receipts'): BaseBuilder
    {
        $builder = $this->db->table($alias === 'payment_receipts' ? 'payment_receipts' : "payment_receipts AS {$alias}");
        if ($this->hasTenantColumn('employees')) {
            $builder->whereIn($alias . '.created_by', $this->db->table('employees')
                ->select('person_id')->where('organization_id', TenantContext::getOrganizationId()));
        }
        if ($this->hasTenantColumn('customers')) {
            $builder->whereIn($alias . '.customer_id', $this->db->table('customers')
                ->select('person_id')->where('organization_id', TenantContext::getOrganizationId()));
        }

        return $builder;
    }
}
