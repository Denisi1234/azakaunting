<?php

namespace App\Models;

use App\Libraries\AccountingPostingService;
use CodeIgniter\Model;
use Config\OSPOS;

/**
 * PaymentReceipt model
 */
class PaymentReceipt extends Model
{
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
        $builder = $this->db->table('payment_receipts');
        $builder->join('people AS customer', 'payment_receipts.customer_id = customer.person_id', 'LEFT');
        $builder->join('people AS receivedBy', 'payment_receipts.received_by = receivedBy.person_id', 'LEFT');
        $builder->join('people AS createdBy', 'payment_receipts.created_by = createdBy.person_id', 'LEFT');
        $builder->where('payment_receipts.receipt_id', $receipt_id);

        $result = $builder->get()->getRow();

        if ($result) {
            $result->customer_name    = $result->first_name && $result->last_name ? $result->first_name . ' ' . $result->last_name : '';
            $result->received_by_name = $result->receivedBy->first_name && $result->receivedBy->last_name ? $result->receivedBy->first_name . ' ' . $result->receivedBy->last_name : '';
            $result->created_by_name  = $result->createdBy->first_name && $result->createdBy->last_name ? $result->createdBy->first_name . ' ' . $result->createdBy->last_name : '';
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

        $builder = $this->db->table('payment_receipts AS pr');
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
        $config = config(OSPOS::class)->settings;

        $this->db->transStart();

        $receipt_data['created_at'] = date('Y-m-d H:i:s');
        $receipt_data['payment_date'] ??= date('Y-m-d');

        $builder = $this->db->table('payment_receipts');

        if (isset($receipt_data['receipt_id']) && $receipt_data['receipt_id'] !== NEW_ENTRY) {
            $builder->where('receipt_id', $receipt_data['receipt_id']);
            $builder->update($receipt_data);
        } else {
            if (! isset($receipt_data['receipt_number'])) {
                $receipt_data['receipt_number'] = $this->generate_unique_receipt_number();
            }
            $success = $builder->insert($receipt_data);
            if ($success === false) {
                $this->db->transRollback();

                return -1;
            }
        }

        $receiptId = (int) ($receipt_data['receipt_id'] ?? $this->db->insertID());

        if (isset($receipt_data['invoice_reference']) && ! empty($receipt_data['invoice_reference'])) {
            $this->update_invoice_balance($receipt_data['invoice_reference'], $receipt_data['payment_amount']);
        }

        $this->db->transComplete();

        if (! $this->db->transStatus() || $receiptId < 1) {
            return -1;
        }

        if (($receipt_data['status'] ?? 'confirmed') === 'confirmed') {
            (new AccountingPostingService($this->db))->postPaymentReceipt(
                $receiptId,
                (int) ($receipt_data['received_by'] ?? 1),
            );
        }

        return $receiptId;
    }

    /**
     * Update invoice balance after receipt creation
     */
    private function update_invoice_balance(string $invoiceReference, float $paymentAmount): void
    {
        $config = config(OSPOS::class)->settings;

        $lockSuffix = $this->db->DBDriver === 'MySQLi' ? ' FOR UPDATE' : '';

        $sql = 'SELECT sale_id, ROUND(SUM(sale_payment_amount - cash_refund), ' . $config['currency_decimals'] . ') AS amount_due ' .
            'FROM ' . $this->db->prefixTable('sales_payments') .
            'WHERE sale_id IN (SELECT sale_id FROM ' . $this->db->prefixTable('sales') .
            'WHERE invoice_number = ? ' . $lockSuffix . ') ' .
            'GROUP BY sale_id';

        $payments = $this->db->query($sql, [$invoiceReference])->getResultArray();

        foreach ($payments as $payment) {
            $newBalance = max(0, $payment['amount_due'] - $paymentAmount);
            $this->db->query('UPDATE ' . $this->db->prefixTable('sales') . ' SET balance = ? WHERE sale_id = ?', [$newBalance, $payment['sale_id']]);
            $paymentAmount = max(0, $paymentAmount - $payment['amount_due']);
        }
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
            'SUM(CASE WHEN status = ? AND DATE(created_at) = ? THEN payment_amount ELSE 0 END) AS today_refunded_amount';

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

        $builder = $this->db->table('payment_receipts AS pr');
        $builder->select('pr.receipt_id, pr.receipt_number, pr.customer_id, pr.payment_date, pr.payment_amount, pr.payment_method, pr.status, pr.invoice_reference, pr.transaction_reference');
        $builder->join('people AS customer', 'pr.customer_id = customer.person_id', 'LEFT');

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
        $builder = $this->db->table('payment_receipts');
        $builder->where('DATE(payment_date)', $date);
        $builder->orderBy('payment_date', 'DESC');

        return $builder->get()->getResultArray();
    }

    /**
     * Get receipt actions
     */
    public function get_receipt_actions(int $receiptId): array
    {
        $builder = $this->db->table('payment_receipts');
        $builder->where('receipt_id', $receiptId);

        $receipt = $builder->get()->getRow();

        $actions = ['view', 'print', 'download_pdf', 'email', 'allocate_payment'];

        if ($receipt->status === 'draft') {
            $actions = array_merge($actions, ['edit', 'delete', 'refund', 'reverse']);
        } elseif ($receipt->status === 'confirmed') {
            $actions = array_merge($actions, ['allocate_payment', 'refund', 'reverse']);
        }

        return $actions;
    }
}
