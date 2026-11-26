<?php

namespace App\Models;

use App\Libraries\AccountingPostingService;
use CodeIgniter\Database\ResultInterface;
use CodeIgniter\Model;
use Config\OSPOS;
use DateTimeImmutable;
use Exception;

/**
 * DebitNote model
 */
class DebitNote extends Model
{
    protected $table = 'debit_notes';
    protected $primaryKey = 'debit_note_id';
    protected $useAutoIncrement = true;
    protected $useSoftDeletes = false;
    protected $allowedFields = [
        'debit_note_number',
        'customer_id',
        'supplier_id',
        'original_invoice_id',
        'original_invoice_number',
        'debit_note_date',
        'approval_date',
        'reason_code',
        'description',
        'adjustment_reason',
        'additional_charge',
        'quantity',
        'unit_price',
        'tax_amount',
        'tax_type',
        'supporting_documents',
        'approval_details',
        'approver_id',
        'status',
        'created_at',
        'updated_at',
        'created_by',
        'updated_by',
        'deleted'
    ];

    public function __construct()
    {
        parent::__construct();
        helper(['text', 'form']);
    }

    /**
     * Get debit note info
     */
    public function get_info(int $debitNoteId): ?object
    {
        $builder = $this->db->table('debit_notes');
        $builder->join('people AS customer', 'debit_notes.customer_id = customer.person_id', 'LEFT');
        $builder->join('people AS supplier', 'debit_notes.supplier_id = supplier.person_id', 'LEFT');
        $builder->join('people AS approver', 'debit_notes.approver_id = approver.person_id', 'LEFT');
        $builder->join('people AS createdBy', 'debit_notes.created_by = createdBy.person_id', 'LEFT');
        $builder->where('debit_notes.debit_note_id', $debitNoteId);

        $result = $builder->get()->getRow();

        if ($result) {
            $result->customer_name = $result->customer->first_name && $result->customer->last_name ? $result->customer->first_name . ' ' . $result->customer->last_name : '';
            $result->supplier_name = $result->supplier->first_name && $result->supplier->last_name ? $result->supplier->first_name . ' ' . $result->supplier->last_name : '';
            $result->approver_name = $result->approver->first_name && $result->approver->last_name ? $result->approver->first_name . ' ' . $result->approver->last_name : '';
            $result->created_by_name = $result->createdBy->first_name && $result->createdBy->last_name ? $result->createdBy->first_name . ' ' . $result->createdBy->last_name : '';
        }

        return $result;
    }

    /**
     * Get debit note number for the current year
     */
    public function get_next_debit_note_number(string $year = ''): string
    {
        $year = $year === '' ? date('Y') : $year;

        $builder = $this->db->table('debit_notes');
        $builder->select('COUNT(debit_note_id) + 1 AS next_number');
        $builder->where('debit_note_number LIKE', 'DBN-' . $year . '-%');

        $result = $builder->get()->getRow();
        $nextNumber = (int)$result->next_number;

        return 'DBN-' . $year . '-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Generate unique debit note number
     */
    public function generate_unique_debit_note_number(): string
    {
        $year = date('Y');
        $maxAttempts = 10;
        $attempts = 0;

        while ($attempts < $maxAttempts) {
            $debitNoteNumber = $this->get_next_debit_note_number($year);

            $builder = $this->db->table('debit_notes');
            $builder->where('debit_note_number', $debitNoteNumber);

            if ($builder->get()->getNumRows() === 0) {
                return $debitNoteNumber;
            }

            $attempts++;
        }

        throw new Exception('Unable to generate unique debit note number after ' . $maxAttempts . ' attempts');
    }

    /**
     * Save debit note information
     */
    public function save_value(array $debitNoteData): int
    {
        $config = config(OSPOS::class)->settings;

        $this->db->transStart();

        $debitNoteData['created_at'] = date('Y-m-d H:i:s');
        $debitNoteData['debit_note_date'] = $debitNoteData['debit_note_date'] ?? date('Y-m-d');

        // Auto-calculate tax and total if not provided
        if (isset($debitNoteData['unit_price']) && isset($debitNoteData['quantity'])) {
            $subtotal = $debitNoteData['unit_price'] * $debitNoteData['quantity'];
            $debitNoteData['additional_charge'] = $subtotal;
        }

        if (isset($debitNoteData['tax_amount'])) {
            // Tax is already set
        }

        $builder = $this->db->table('debit_notes');

        if (isset($debitNoteData['debit_note_id']) && $debitNoteData['debit_note_id'] !== NEW_ENTRY) {
            $builder->where('debit_note_id', $debitNoteData['debit_note_id']);
            $builder->update($debitNoteData);
        } else {
            if (!isset($debitNoteData['debit_note_number'])) {
                $debitNoteData['debit_note_number'] = $this->generate_unique_debit_note_number();
            }
            $success = $builder->insert($debitNoteData);
            if ($success === false) {
                $this->db->transRollback();
                return -1;
            }
        }

        $this->db->transComplete();

        return $this->db->transStatus() ? ($debitNoteData['debit_note_id'] ?? $this->db->insertID()) : -1;
    }

    /**
     * Get debit notes list for index view
     */
    public function get_debit_notes_list(array $filters): array
    {
        $config = config(OSPOS::class)->settings;
        $decimals = totals_decimals();

        $builder = $this->db->table('debit_notes AS dn');
        $builder->select('dn.debit_note_id, dn.debit_note_number, dn.customer_id, dn.supplier_id, dn.original_invoice_number, dn.debit_note_date, dn.additional_charge, dn.tax_amount, dn.status, dn.reason_code');
        $builder->join('people AS customer', 'dn.customer_id = customer.person_id', 'LEFT');
        $builder->join('people AS supplier', 'dn.supplier_id = supplier.person_id', 'LEFT');

        if (!empty($filters['start_date']) && !empty($filters['end_date'])) {
            $where = 'dn.debit_note_date BETWEEN ' . $this->db->escape($filters['start_date']) . ' AND ' . $this->db->escape($filters['end_date']);
            $builder->where($where);
        }

        if (!empty($filters['customer_id'])) {
            $builder->where('dn.customer_id', $filters['customer_id']);
        }

        if (!empty($filters['supplier_id'])) {
            $builder->where('dn.supplier_id', $filters['supplier_id']);
        }

        if (!empty($filters['status'])) {
            $builder->where('dn.status', $filters['status']);
        }

        $builder->orderBy('dn.debit_note_date', 'DESC');
        $builder->orderBy('dn.debit_note_id', 'DESC');

        return $builder->get()->getResultArray();
    }

    /**
     * Get debit note workflow actions
     */
    public function get_debit_note_actions(int $debitNoteId): array
    {
        $builder = $this->db->table('debit_notes');
        $builder->where('debit_note_id', $debitNoteId);

        $debitNote = $builder->get()->getRow();

        $actions = ['view', 'print', 'download_pdf', 'email', 'edit'];

        if ($debitNote->status === 'draft') {
            $actions = array_merge($actions, ['approve', 'reject', 'edit']);
        } elseif ($debitNote->status === 'pending_approval') {
            $actions = array_merge($actions, ['approve', 'reject']);
        } elseif ($debitNote->status === 'approved') {
            $actions = array_merge($actions, ['issue', 'edit']);
        } elseif ($debitNote->status === 'issued') {
            $actions = array_merge($actions, ['settle', 'cancel']);
        }

        return $actions;
    }

    /**
     * Approve debit note
     */
    public function approve_debit_note(int $debitNoteId, int $approverId, string $approvalDetails): bool
    {
        $this->db->transStart();

        $builder = $this->db->table('debit_notes');
        $builder->where('debit_note_id', $debitNoteId);
        $builder->set('status', 'pending_approval');
        $builder->set('approver_id', $approverId);
        $builder->set('approval_details', $approvalDetails);
        $builder->set('approval_date', date('Y-m-d H:i:s'));
        $builder->set('updated_by', $approverId);
        $builder->set('updated_at', date('Y-m-d H:i:s'));

        $success = $builder->update();

        $this->db->transComplete();

        return $this->db->transStatus() && $success;
    }

    /**
     * Issue debit note
     */
    public function issue_debit_note(int $debitNoteId, int $issuerId): bool
    {
        $this->db->transStart();

        $builder = $this->db->table('debit_notes');
        $builder->where('debit_note_id', $debitNoteId);
        $builder->set('status', 'issued');
        $builder->set('updated_by', $issuerId);
        $builder->set('updated_at', date('Y-m-d H:i:s'));

        $success = $builder->update();

        $this->db->transComplete();

        $committed = $this->db->transStatus() && $success;
        if ($committed) {
            (new AccountingPostingService($this->db))->postDebitNoteIssued($debitNoteId, $issuerId);
        }

        return $committed;
    }

    /**
     * Settle debit note
     */
    public function settle_debit_note(int $debitNoteId, int $settlerId): bool
    {
        $this->db->transStart();

        $builder = $this->db->table('debit_notes');
        $builder->where('debit_note_id', $debitNoteId);
        $builder->set('status', 'settled');
        $builder->set('updated_by', $settlerId);
        $builder->set('updated_at', date('Y-m-d H:i:s'));

        $success = $builder->update();

        $this->db->transComplete();

        return $this->db->transStatus() && $success;
    }

    /**
     * Cancel debit note
     */
    public function cancel_debit_note(int $debitNoteId, int $cancelerId, string $reason): bool
    {
        $this->db->transStart();

        $builder = $this->db->table('debit_notes');
        $builder->where('debit_note_id', $debitNoteId);
        $builder->set('status', 'cancelled');
        $builder->set('updated_by', $cancelerId);
        $builder->set('updated_at', date('Y-m-d H:i:s'));
        $builder->set('approval_details', $reason);

        $success = $builder->update();

        $this->db->transComplete();

        return $this->db->transStatus() && $success;
    }

    /**
     * Search debit notes
     */
    public function search(string $search): array
    {
        $config = config(OSPOS::class)->settings;
        $decimals = totals_decimals();

        $builder = $this->db->table('debit_notes AS dn');
        $builder->select('dn.debit_note_id, dn.debit_note_number, dn.customer_id, dn.supplier_id, dn.original_invoice_number, dn.debit_note_date, dn.additional_charge, dn.tax_amount, dn.status, dn.reason_code');
        $builder->join('people AS customer', 'dn.customer_id = customer.person_id', 'LEFT');
        $builder->join('people AS supplier', 'dn.supplier_id = supplier.person_id', 'LEFT');

        $builder->groupStart();
        $builder->like('customer.last_name', $search);
        $builder->orLike('customer.first_name', $search);
        $builder->orLike('CONCAT(customer.first_name, " ", customer.last_name)', $search);
        $builder->orLike('dn.debit_note_number', $search);
        $builder->orLike('dn.original_invoice_number', $search);
        $builder->orLike('dn.reason_code', $search);
        $builder->orLike('dn.adjustment_reason', $search);
        $builder->groupEnd();

        $builder->orderBy('dn.debit_note_date', 'DESC');
        $builder->orderBy('dn.debit_note_id', 'DESC');

        return $builder->get()->getResultArray();
    }
}
