<?php

namespace App\Models;

use CodeIgniter\Database\ResultInterface;
use CodeIgniter\Model;
use Config\OSPOS;
use DateTimeImmutable;
use Exception;

/**
 * DeliveryNote model
 */
class DeliveryNote extends Model
{
    protected $table = 'delivery_notes';
    protected $primaryKey = 'delivery_note_id';
    protected $useAutoIncrement = true;
    protected $useSoftDeletes = false;
    protected $allowedFields = [
        'delivery_note_number',
        'customer_id',
        'supplier_id',
        'sales_order_id',
        'original_sales_order_number',
        'invoice_id',
        'original_invoice_number',
        'quotation_id',
        'original_quotation_number',
        'delivery_date',
        'warehouse_id',
        'delivery_address',
        'delivery_person_id',
        'transport_details',
        'ordered_quantity',
        'delivered_quantity',
        'remaining_quantity',
        'batch_number',
        'serial_numbers',
        'delivery_notes',
        'status',
        'expected_delivery_date',
        'actual_delivery_date',
        'delivery_person_signature',
        'receiver_name',
        'receiver_phone',
        'proof_of_delivery',
        'delivery_confirmation',
        'delivery_discrepancies',
        'damage_report',
        'delivery_rejection_reason',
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
     * Get delivery note info
     */
    public function get_info(int $deliveryNoteId): ?object
    {
        $builder = $this->db->table('delivery_notes');
        $builder->join('people AS customer', 'delivery_notes.customer_id = customer.person_id', 'LEFT');
        $builder->join('people AS supplier', 'delivery_notes.supplier_id = supplier.person_id', 'LEFT');
        $builder->join('people AS salesOrder', 'delivery_notes.sales_order_id = salesOrder.person_id', 'LEFT');
        $builder->join('people AS invoice', 'delivery_notes.invoice_id = invoice.person_id', 'LEFT');
        $builder->join('people AS quotation', 'delivery_notes.quotation_id = quotation.person_id', 'LEFT');
        $builder->join('people AS warehouse', 'delivery_notes.warehouse_id = warehouse.person_id', 'LEFT');
        $builder->join('people AS deliveryPerson', 'delivery_notes.delivery_person_id = deliveryPerson.person_id', 'LEFT');
        $builder->join('people AS createdBy', 'delivery_notes.created_by = createdBy.person_id', 'LEFT');
        $builder->where('delivery_notes.delivery_note_id', $deliveryNoteId);

        $result = $builder->get()->getRow();

        if ($result) {
            $result->customer_name = $result->customer->first_name && $result->customer->last_name ? $result->customer->first_name . ' ' . $result->customer->last_name : '';
            $result->supplier_name = $result->supplier->first_name && $result->supplier->last_name ? $result->supplier->first_name . ' ' . $result->supplier->last_name : '';
            $result->sales_order_number = $result->salesOrder->sale_id ?? $result->original_sales_order_number;
            $result->invoice_number = $result->invoice->invoice_number ?? $result->original_invoice_number;
            $result->quotation_number = $result->quotation->quote_number ?? $result->original_quotation_number;
            $result->warehouse_name = $result->warehouse->location_name ?? '';
            $result->delivery_person_name = $result->deliveryPerson->first_name && $result->deliveryPerson->last_name ? $result->deliveryPerson->first_name . ' ' . $result->deliveryPerson->last_name : '';
            $result->created_by_name = $result->createdBy->first_name && $result->createdBy->last_name ? $result->createdBy->first_name . ' ' . $result->createdBy->last_name : '';
        }

        return $result;
    }

    /**
     * Get delivery note number for the current year
     */
    public function get_next_delivery_note_number(string $year = ''): string
    {
        $year = $year === '' ? date('Y') : $year;

        $builder = $this->db->table('delivery_notes');
        $builder->select('COUNT(delivery_note_id) + 1 AS next_number');
        $builder->where('delivery_note_number LIKE', 'DN-' . $year . '-%');

        $result = $builder->get()->getRow();
        $nextNumber = (int)$result->next_number;

        return 'DN-' . $year . '-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Generate unique delivery note number
     */
    public function generate_unique_delivery_note_number(): string
    {
        $year = date('Y');
        $maxAttempts = 10;
        $attempts = 0;

        while ($attempts < $maxAttempts) {
            $deliveryNoteNumber = $this->get_next_delivery_note_number($year);

            $builder = $this->db->table('delivery_notes');
            $builder->where('delivery_note_number', $deliveryNoteNumber);

            if ($builder->get()->getNumRows() === 0) {
                return $deliveryNoteNumber;
            }

            $attempts++;
        }

        throw new Exception('Unable to generate unique delivery note number after ' . $maxAttempts . ' attempts');
    }

    /**
     * Save delivery note information
     */
    public function save_value(array $deliveryNoteData): int
    {
        $config = config(OSPOS::class)->settings;

        $this->db->transStart();

        $deliveryNoteData['created_at'] = date('Y-m-d H:i:s');
        $deliveryNoteData['delivery_date'] = $deliveryNoteData['delivery_date'] ?? date('Y-m-d');

        // Auto-calculate remaining quantity
        if (isset($deliveryNoteData['ordered_quantity']) && isset($deliveryNoteData['delivered_quantity'])) {
            $deliveryNoteData['remaining_quantity'] = $deliveryNoteData['ordered_quantity'] - $deliveryNoteData['delivered_quantity'];
        }

        $builder = $this->db->table('delivery_notes');

        if (isset($deliveryNoteData['delivery_note_id']) && $deliveryNoteData['delivery_note_id'] !== NEW_ENTRY) {
            $builder->where('delivery_note_id', $deliveryNoteData['delivery_note_id']);
            $builder->update($deliveryNoteData);
        } else {
            if (!isset($deliveryNoteData['delivery_note_number'])) {
                $deliveryNoteData['delivery_note_number'] = $this->generate_unique_delivery_note_number();
            }
            $success = $builder->insert($deliveryNoteData);
            if ($success === false) {
                $this->db->transRollback();
                return -1;
            }
        }

        // Update inventory if delivery note is being dispatched
        if (isset($deliveryNoteData['status']) && $deliveryNoteData['status'] === 'dispatched') {
            $this->update_inventory($deliveryNoteData['delivery_note_id'], $deliveryNoteData);
        }

        $this->db->transComplete();

        return $this->db->transStatus() ? ($deliveryNoteData['delivery_note_id'] ?? $this->db->insertID()) : -1;
    }

    /**
     * Update inventory when goods are dispatched
     */
    private function update_inventory(int $deliveryNoteId, array $deliveryNoteData): void
    {
        $item = model(Item::class);
        $itemQuantity = model(Item_quantity::class);

        // For each product in the delivery note, update inventory
        // This would require additional fields in the delivery_notes table or a separate items table
        // For now, we'll just update the inventory count for the warehouse

        $sql = 'UPDATE item_quantities SET quantity = quantity - ? WHERE item_id = ? AND location_id = ?';

        // Note: In a real implementation, you would need to iterate through the items in the delivery note
        // and call $itemQuantity->changeQuantity() for each item
    }

    /**
     * Get delivery notes list for index view
     */
    public function get_delivery_notes_list(array $filters): array
    {
        $config = config(OSPOS::class)->settings;
        $decimals = totals_decimals();

        $builder = $this->db->table('delivery_notes AS dn');
        $builder->select('dn.delivery_note_id, dn.delivery_note_number, dn.customer_id, dn.supplier_id, dn.original_sales_order_number, dn.original_invoice_number, dn.original_quotation_number, dn.delivery_date, dn.delivered_quantity, dn.remaining_quantity, dn.status, dn.delivery_person_id');
        $builder->join('people AS customer', 'dn.customer_id = customer.person_id', 'LEFT');
        $builder->join('people AS supplier', 'dn.supplier_id = supplier.person_id', 'LEFT');

        if (!empty($filters['start_date']) && !empty($filters['end_date'])) {
            $where = 'dn.delivery_date BETWEEN ' . $this->db->escape($filters['start_date']) . ' AND ' . $this->db->escape($filters['end_date']);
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

        $builder->orderBy('dn.delivery_date', 'DESC');
        $builder->orderBy('dn.delivery_note_id', 'DESC');

        return $builder->get()->getResultArray();
    }

    /**
     * Get delivery note workflow actions
     */
    public function get_delivery_note_actions(int $deliveryNoteId): array
    {
        $builder = $this->db->table('delivery_notes');
        $builder->where('delivery_note_id', $deliveryNoteId);

        $deliveryNote = $builder->get()->getRow();

        $actions = ['view', 'print', 'download_pdf', 'email', 'edit'];

        if ($deliveryNote->status === 'draft') {
            $actions = array_merge($actions, ['prepare', 'edit']);
        } elseif ($deliveryNote->status === 'being_prepared') {
            $actions = array_merge($actions, ['prepare_for_dispatch', 'edit']);
        } elseif ($deliveryNote->status === 'ready_for_dispatch') {
            $actions = array_merge($actions, ['dispatch', 'edit']);
        } elseif ($deliveryNote->status === 'prepared') {
            $actions = array_merge($actions, ['dispatch', 'edit']);
        } elseif ($deliveryNote->status === 'dispatched') {
            $actions = array_merge($actions, ['confirm_delivery', 'edit']);
        } elseif ($deliveryNote->status === 'in_transit') {
            $actions = array_merge($actions, ['confirm_delivery', 'edit']);
        } elseif ($deliveryNote->status === 'delivered') {
            $actions = array_merge($actions, ['settle', 'edit']);
        } elseif ($deliveryNote->status === 'partially_delivered') {
            $actions = array_merge($actions, ['confirm_delivery', 'add_additional_items', 'edit']);
        } elseif ($deliveryNote->status === 'failed' || $deliveryNote->status === 'returned') {
            $actions = array_merge($actions, ['record_return', 'edit']);
        }

        return $actions;
    }

    /**
     * Dispatch delivery note (reduce inventory)
     */
    public function dispatch_delivery_note(int $deliveryNoteId, int $dispatchPersonId): bool
    {
        $this->db->transStart();

        $builder = $this->db->table('delivery_notes');
        $builder->where('delivery_note_id', $deliveryNoteId);
        $builder->set('status', 'dispatched');
        $builder->set('updated_by', $dispatchPersonId);
        $builder->set('updated_at', date('Y-m-d H:i:s'));

        $success = $builder->update();

        if ($success) {
            // Update inventory
            $this->update_inventory($deliveryNoteId, $builder->get()->getRow());
        }

        $this->db->transComplete();

        return $this->db->transStatus() && $success;
    }

    /**
     * Confirm delivery completion
     */
    public function confirm_delivery(int $deliveryNoteId, int $receiverId, string $confirmation, ?string $rejectionReason = null): bool
    {
        $this->db->transStart();

        $builder = $this->db->table('delivery_notes');
        $builder->where('delivery_note_id', $deliveryNoteId);

        $deliveryNote = $builder->get()->getRow();

        if ($rejectionReason) {
            // Delivery rejected
            $builder->set('status', 'failed');
            $builder->set('delivery_rejection_reason', $rejectionReason);
        } else {
            // Delivery completed
            $builder->set('status', 'delivered');
            $builder->set('actual_delivery_date', date('Y-m-d H:i:s'));
            $builder->set('receiver_name', $receiverId); // Note: $receiverId should be the receiver's person_id
            $builder->set('delivery_confirmation', $confirmation);
        }

        $builder->set('updated_by', $receiverId);
        $builder->set('updated_at', date('Y-m-d H:i:s'));

        $success = $builder->update();

        $this->db->transComplete();

        return $this->db->transStatus() && $success;
    }

    /**
     * Settle delivery note
     */
    public function settle_delivery_note(int $deliveryNoteId, int $settlerId): bool
    {
        $this->db->transStart();

        $builder = $this->db->table('delivery_notes');
        $builder->where('delivery_note_id', $deliveryNoteId);
        $builder->set('status', 'settled');
        $builder->set('updated_by', $settlerId);
        $builder->set('updated_at', date('Y-m-d H:i:s'));

        $success = $builder->update();

        $this->db->transComplete();

        return $this->db->transStatus() && $success;
    }

    /**
     * Record delivery return
     */
    public function record_return(int $deliveryNoteId, int $returnPersonId, string $reason): bool
    {
        $this->db->transStart();

        $builder = $this->db->table('delivery_notes');
        $builder->where('delivery_note_id', $deliveryNoteId);
        $builder->set('status', 'returned');
        $builder->set('delivery_rejection_reason', $reason);
        $builder->set('updated_by', $returnPersonId);
        $builder->set('updated_at', date('Y-m-d H:i:s'));

        $success = $builder->update();

        // Restore inventory
        $this->restore_inventory($deliveryNoteId);

        $this->db->transComplete();

        return $this->db->transStatus() && $success;
    }

    /**
     * Restore inventory when goods are returned
     */
    private function restore_inventory(int $deliveryNoteId): void
    {
        // Restore inventory based on the delivered quantities
        // This would require accessing the delivery note items
    }

    /**
     * Search delivery notes
     */
    public function search(string $search): array
    {
        $config = config(OSPOS::class)->settings;
        $decimals = totals_decimals();

        $builder = $this->db->table('delivery_notes AS dn');
        $builder->select('dn.delivery_note_id, dn.delivery_note_number, dn.customer_id, dn.supplier_id, dn.original_sales_order_number, dn.original_invoice_number, dn.original_quotation_number, dn.delivery_date, dn.delivered_quantity, dn.remaining_quantity, dn.status');
        $builder->join('people AS customer', 'dn.customer_id = customer.person_id', 'LEFT');
        $builder->join('people AS supplier', 'dn.supplier_id = supplier.person_id', 'LEFT');

        $builder->groupStart();
        $builder->like('customer.last_name', $search);
        $builder->orLike('customer.first_name', $search);
        $builder->orLike('CONCAT(customer.first_name, " ", customer.last_name)', $search);
        $builder->orLike('dn.delivery_note_number', $search);
        $builder->orLike('dn.original_sales_order_number', $search);
        $builder->orLike('dn.original_invoice_number', $search);
        $builder->orLike('dn.original_quotation_number', $search);
        $builder->groupEnd();

        $builder->orderBy('dn.delivery_date', 'DESC');
        $builder->orderBy('dn.delivery_note_id', 'DESC');

        return $builder->get()->getResultArray();
    }

    /**
     * Get dashboard data
     */
    public function get_dashboard_data(): array
    {
        $today = date('Y-m-d');
        $currentMonth = date('Y-m-01');

        $config = config(OSPOS::class)->settings;
        $decimals = totals_decimals();

        $sql = 'SELECT ' .
            'COUNT(CASE WHEN status = "draft" THEN 1 ELSE NULL END) AS draft_count,' .
            'COUNT(CASE WHEN status = "being_prepared" THEN 1 ELSE NULL END) AS being_prepared_count,' .
            'COUNT(CASE WHEN status = "ready_for_dispatch" OR status = "prepared" THEN 1 ELSE NULL END) AS ready_for_dispatch_count,' .
            'COUNT(CASE WHEN status = "dispatched" OR status = "in_transit" THEN 1 ELSE NULL END) AS in_transit_count,' .
            'COUNT(CASE WHEN status = "delivered" THEN 1 ELSE NULL END) AS delivered_count,' .
            'COUNT(CASE WHEN status = "partially_delivered" THEN 1 ELSE NULL END) AS partially_delivered_count,' .
            'COUNT(CASE WHEN status = "failed" OR status = "returned" THEN 1 ELSE NULL END) AS failed_returned_count,' .
            'SUM(CASE WHEN status IN ("dispatched", "in_transit", "delivered", "partially_delivered") THEN 1 ELSE 0 END) AS total_in_process,' .
            'SUM(CASE WHEN DATE(delivery_date) = ? THEN 1 ELSE 0 END) AS today_deliveries,' .
            'SUM(CASE WHEN DATE(delivery_date) >= ? AND DATE(delivery_date) < DATE_ADD(?, INTERVAL 1 MONTH) THEN 1 ELSE 0 END) AS this_month_deliveries,' .
            'SUM(CASE WHEN status = "dispatched" AND DATE(delivery_date) = ? THEN 1 ELSE 0 END) AS today_dispatched,' .
            'SUM(CASE WHEN status = "delivered" AND DATE(delivery_date) = ? THEN 1 ELSE 0 END) AS today_delivered,' .
            'SUM(CASE WHEN status = "partially_delivered" AND DATE(delivery_date) = ? THEN 1 ELSE 0 END) AS today_partially_delivered,' .
            'SUM(CASE WHEN status = "failed" OR status = "returned" AND DATE(delivery_date) = ? THEN 1 ELSE 0 END) AS today_failed_returned,' .
            'COUNT(*) AS total_delivery_notes';

        $result = $this->db->query($sql, [
            $today, $currentMonth, $currentMonth, $today,
            $today, $today, $today, $today,
        ])->getRow();

        return (array)$result;
    }
}
