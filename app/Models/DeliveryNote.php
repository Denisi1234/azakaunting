<?php

namespace App\Models;

use App\Libraries\TenantContext;
use App\Models\Traits\TenantScopedTrait;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;
use Config\OSPOS;
use Exception;

/**
 * DeliveryNote model
 */
class DeliveryNote extends Model
{
    use TenantScopedTrait;

    protected $table            = 'delivery_notes';
    protected $primaryKey       = 'delivery_note_id';
    protected $useAutoIncrement = true;
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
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
        'deleted',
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
        $builder = $this->workspaceNotes();
        $builder->select('delivery_notes.*');
        $builder->select('customer.first_name AS customer_first_name, customer.last_name AS customer_last_name');
        $builder->join('people AS customer', 'delivery_notes.customer_id = customer.person_id', 'left');
        $builder->select('supplier.first_name AS supplier_first_name, supplier.last_name AS supplier_last_name');
        $builder->join('people AS supplier', 'delivery_notes.supplier_id = supplier.person_id', 'left');
        $builder->select('deliveryPerson.first_name AS deliveryPerson_first_name, deliveryPerson.last_name AS deliveryPerson_last_name');
        $builder->join('people AS deliveryPerson', 'delivery_notes.delivery_person_id = deliveryPerson.person_id', 'left');
        $builder->select('createdBy.first_name AS createdBy_first_name, createdBy.last_name AS createdBy_last_name');
        $builder->join('people AS createdBy', 'delivery_notes.created_by = createdBy.person_id', 'left');
        $builder->select('warehouse.location_name AS warehouse_name');
        $builder->join('stock_locations AS warehouse', 'delivery_notes.warehouse_id = warehouse.location_id', 'left');
        $builder->where('delivery_notes.delivery_note_id', $deliveryNoteId);

        $result = $builder->get()->getRow();
        if ($result === null) {
            return null;
        }

        $result->customer_name = trim(($result->customer_first_name ?? '') . ' ' . ($result->customer_last_name ?? ''));
        $result->supplier_name = trim(($result->supplier_first_name ?? '') . ' ' . ($result->supplier_last_name ?? ''));
        $result->delivery_person_name = trim(($result->deliveryPerson_first_name ?? '') . ' ' . ($result->deliveryPerson_last_name ?? ''));
        $result->created_by_name = trim(($result->createdBy_first_name ?? '') . ' ' . ($result->createdBy_last_name ?? ''));
        $result->sales_order_number = $result->original_sales_order_number;
        $result->invoice_number = $result->original_invoice_number;
        $result->quotation_number = $result->original_quotation_number;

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

        $result     = $builder->get()->getRow();
        $nextNumber = (int) $result->next_number;

        return 'DN-' . $year . '-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Generate unique delivery note number
     */
    public function generate_unique_delivery_note_number(): string
    {
        $year        = date('Y');
        $maxAttempts = 10;
        $attempts    = 0;

        while ($attempts < $maxAttempts) {
            $deliveryNoteNumber = $this->get_next_delivery_note_number($year);

            $builder = $this->workspaceNotes();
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
        $customerId = (int) ($deliveryNoteData['customer_id'] ?? 0);
        if ($customerId > 0 && ! model(Customer::class)->exists($customerId)) {
            return -1;
        }
        $warehouseId = (int) ($deliveryNoteData['warehouse_id'] ?? 0);
        $deliveryPersonId = (int) ($deliveryNoteData['delivery_person_id'] ?? 0);
        if (($warehouseId > 0 && ! model(Stock_location::class)->is_allowed_location($warehouseId, 'sales'))
            || ($deliveryPersonId > 0 && ! model(Employee::class)->exists($deliveryPersonId))
        ) {
            return -1;
        }

        $this->db->transStart();

        $deliveryNoteData['created_at'] = date('Y-m-d H:i:s');
        $deliveryNoteData['delivery_date'] ??= date('Y-m-d');

        // Auto-calculate remaining quantity
        if (isset($deliveryNoteData['ordered_quantity'], $deliveryNoteData['delivered_quantity'])) {
            $deliveryNoteData['remaining_quantity'] = $deliveryNoteData['ordered_quantity'] - $deliveryNoteData['delivered_quantity'];
        }

        $builder = $this->workspaceNotes();

        if (isset($deliveryNoteData['delivery_note_id']) && $deliveryNoteData['delivery_note_id'] !== NEW_ENTRY) {
            $noteId = (int) $deliveryNoteData['delivery_note_id'];
            if (! $this->existsInWorkspace($noteId)) {
                $this->db->transRollback();

                return -1;
            }
            unset($deliveryNoteData['created_by'], $deliveryNoteData['created_at'], $deliveryNoteData['delivery_note_id']);
            $builder->where('delivery_note_id', $noteId)->update($deliveryNoteData);
        } else {
            if (! isset($deliveryNoteData['delivery_note_number'])) {
                $deliveryNoteData['delivery_note_number'] = $this->generate_unique_delivery_note_number();
            }
            unset($deliveryNoteData['delivery_note_id']);
            $success = $this->db->table('delivery_notes')->insert($deliveryNoteData);
            if ($success === false) {
                $this->db->transRollback();

                return -1;
            }
            $noteId = (int) $this->db->insertID();
        }

        // Update inventory if delivery note is being dispatched
        if (isset($deliveryNoteData['status']) && $deliveryNoteData['status'] === 'dispatched') {
            $this->update_inventory($noteId, $deliveryNoteData);
        }

        $this->db->transComplete();

        return $this->db->transStatus() ? $noteId : -1;
    }

    /**
     * Update inventory when goods are dispatched
     */
    private function update_inventory(int $deliveryNoteId, array $deliveryNoteData): void
    {
        $item         = model(Item::class);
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
        $config   = config(OSPOS::class)->settings;
        $decimals = totals_decimals();

        $builder = $this->workspaceNotes('dn');
        $builder->select('dn.delivery_note_id, dn.delivery_note_number, dn.customer_id, dn.supplier_id, dn.original_sales_order_number, dn.original_invoice_number, dn.original_quotation_number, dn.delivery_date, dn.delivered_quantity, dn.remaining_quantity, dn.status, dn.delivery_person_id');
        $builder->join('people AS customer', 'dn.customer_id = customer.person_id', 'LEFT');
        $builder->join('people AS supplier', 'dn.supplier_id = supplier.person_id', 'LEFT');

        if (! empty($filters['start_date']) && ! empty($filters['end_date'])) {
            $where = 'dn.delivery_date BETWEEN ' . $this->db->escape($filters['start_date']) . ' AND ' . $this->db->escape($filters['end_date']);
            $builder->where($where);
        }

        if (! empty($filters['customer_id'])) {
            $builder->where('dn.customer_id', $filters['customer_id']);
        }

        if (! empty($filters['supplier_id'])) {
            $builder->where('dn.supplier_id', $filters['supplier_id']);
        }

        if (! empty($filters['status'])) {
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
        $builder = $this->workspaceNotes();
        $builder->where('delivery_note_id', $deliveryNoteId);

        $deliveryNote = $builder->get()->getRow();
        if ($deliveryNote === null) {
            return [];
        }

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
        if (! $this->existsInWorkspace($deliveryNoteId)) {
            return false;
        }

        $this->db->transStart();

        $builder = $this->workspaceNotes();
        $builder->where('delivery_note_id', $deliveryNoteId);
        $builder->set('status', 'dispatched');
        $builder->set('updated_by', $dispatchPersonId);
        $builder->set('updated_at', date('Y-m-d H:i:s'));

        $success = $builder->update();

        if ($success) {
            // Update inventory
            $note = $this->workspaceNotes()->where('delivery_note_id', $deliveryNoteId)->get()->getRowArray();
            $this->update_inventory($deliveryNoteId, $note ?? []);
        }

        $this->db->transComplete();

        return $this->db->transStatus() && $success;
    }

    /**
     * Confirm delivery completion
     */
    public function confirm_delivery(int $deliveryNoteId, int $receiverId, string $confirmation, ?string $rejectionReason = null): bool
    {
        if (! $this->existsInWorkspace($deliveryNoteId)) {
            return false;
        }

        $this->db->transStart();

        $builder = $this->workspaceNotes();
        $builder->where('delivery_note_id', $deliveryNoteId);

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
        if (! $this->existsInWorkspace($deliveryNoteId)) {
            return false;
        }

        $this->db->transStart();

        $builder = $this->workspaceNotes();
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
        if (! $this->existsInWorkspace($deliveryNoteId)) {
            return false;
        }

        $this->db->transStart();

        $builder = $this->workspaceNotes();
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
        $config   = config(OSPOS::class)->settings;
        $decimals = totals_decimals();

        $builder = $this->workspaceNotes('dn');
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
        $today        = date('Y-m-d');
        $currentMonth = date('Y-m-01');

        $config   = config(OSPOS::class)->settings;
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
            'COUNT(*) AS total_delivery_notes'
            . ' FROM (' . $this->workspaceNotes()->where('deleted', 0)->getCompiledSelect() . ') AS note_totals';

        $result = $this->db->query($sql, [
            $today, $currentMonth, $currentMonth, $today,
            $today, $today, $today, $today,
        ])->getRow();

        return (array) $result;
    }
    public function existsInWorkspace(int $noteId): bool
    {
        return $this->workspaceNotes()->where('delivery_note_id', $noteId)->countAllResults() === 1;
    }

    private function workspaceNotes(string $alias = 'delivery_notes'): BaseBuilder
    {
        $builder = $this->db->table($alias === 'delivery_notes' ? 'delivery_notes' : "delivery_notes AS {$alias}");
        $organizationId = TenantContext::getOrganizationId();
        if ($this->hasTenantColumn('employees')) {
            $builder->whereIn($alias . '.created_by', $this->db->table('employees')
                ->select('person_id')->where('organization_id', $organizationId));
        }
        if ($this->hasTenantColumn('customers')) {
            $builder->groupStart()->where($alias . '.customer_id', null)->orWhere($alias . '.customer_id', 0)
                ->orWhereIn($alias . '.customer_id', $this->db->table('customers')
                    ->select('person_id')->where('organization_id', $organizationId))->groupEnd();
        }

        return $builder;
    }
}
