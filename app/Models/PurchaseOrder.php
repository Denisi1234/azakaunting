<?php

namespace App\Models;

use App\Libraries\AccountingPostingService;
use CodeIgniter\Database\ResultInterface;
use CodeIgniter\Model;
use DateTimeImmutable;

class PurchaseOrder extends Model
{
    private const ACTIVE_STATUSES     = ['pending_approval', 'approved', 'sent_to_supplier', 'partially_received', 'fully_received'];
    private const RECEIVABLE_STATUSES = ['approved', 'sent_to_supplier', 'partially_received'];
    private const EDITABLE_STATUSES   = ['draft', 'rejected'];
    private const BUDGET_TOLERANCE    = 0.0001;
    private const MATCH_TOLERANCE     = 0.01;

    protected $table            = 'purchase_orders';
    protected $primaryKey       = 'purchase_order_id';
    protected $useAutoIncrement = true;
    protected $allowedFields    = [];

    public function getReplenishmentItems(int $organizationId, int $locationId): array
    {
        $incoming = $this->db->table('purchase_order_items AS lines')
            ->select('lines.item_id, SUM(GREATEST(lines.ordered_quantity - lines.received_quantity, 0)) AS incoming', false)
            ->join('purchase_orders AS orders', 'orders.purchase_order_id = lines.purchase_order_id')
            ->where('orders.location_id', $locationId)
            ->whereIn('orders.status', ['draft', 'pending_approval', 'approved', 'sent_to_supplier', 'partially_received'])
            ->groupBy('lines.item_id')
            ->getCompiledSelect();

        return $this->db->table('items AS items')
            ->select('items.item_id, items.name, items.item_number, items.supplier_id, items.cost_price, items.reorder_level')
            ->select('COALESCE(stock.quantity, 0) AS on_hand, COALESCE(planned.incoming, 0) AS incoming', false)
            ->join('item_quantities AS stock', 'stock.item_id = items.item_id AND stock.location_id = ' . $locationId, 'left')
            ->join('(' . $incoming . ') AS planned', 'planned.item_id = items.item_id', 'left', false)
            ->where('items.organization_id', $organizationId)
            ->where('items.deleted', 0)
            ->where('items.stock_type', 0)
            ->where('items.reorder_level >', 0)
            ->where('COALESCE(stock.quantity, 0) + COALESCE(planned.incoming, 0) < items.reorder_level', null, false)
            ->orderBy('items.name')
            ->get()->getResultArray();
    }

    public function createDraft(array $cart, int $supplierId, int $locationId, int $employeeId, ?string $comment, ?string $expectedDate, array $options = []): int
    {
        if ($cart === [] || $supplierId < 1 || $locationId < 1 || ! model(Supplier::class)->exists($supplierId)) {
            return -1;
        }

        $expectedDate = $this->normalizeDate($expectedDate);
        if ($expectedDate === false) {
            return -1;
        }

        $items = $this->normalizeCart($cart);
        if ($items === []) {
            return -1;
        }

        $shippingCost = $this->normalizeAmount($options['shipping_cost'] ?? 0);
        $tax          = $this->normalizeAmount($options['tax'] ?? 0);
        $discount     = $this->normalizeAmount($options['discount'] ?? 0);
        $discountType = (int) ($options['discount_type'] ?? 0) === PERCENT ? PERCENT : 0;
        if ($shippingCost === false || $tax === false || $discount === false) {
            return -1;
        }

        $subtotal = 0.0;

        foreach ($items as $item) {
            $subtotal += $item['total_cost'];
        }
        $total = $this->calculateTotal($subtotal, $discount, $discountType, $tax, $shippingCost);

        $this->db->transStart();
        $orderData = [
            'supplier_id'          => $supplierId,
            'supplier_reference'   => $this->normalizeText($options['supplier_reference'] ?? null, 64),
            'location_id'          => $locationId,
            'delivery_location_id' => $this->normalizeId($options['delivery_location_id'] ?? null) ?? $locationId,
            'created_by'           => $employeeId,
            'status'               => 'draft',
            'order_date'           => date('Y-m-d'),
            'expected_date'        => $expectedDate,
            'payment_terms'        => $this->normalizeText($options['payment_terms'] ?? null, 64),
            'shipping_cost'        => $shippingCost,
            'discount'             => $discount,
            'discount_type'        => $discountType,
            'tax'                  => $tax,
            'total'                => $total,
            'project_id'           => $this->normalizeId($options['project_id'] ?? null),
            'revision'             => 1,
            'comment'              => $this->normalizeText($comment, 65535),
            'created_at'           => date('Y-m-d H:i:s'),
        ];
        if (isset($options['enterprise_po_id'])) {
            $orderData['enterprise_po_id'] = (int) $options['enterprise_po_id'];
        }
        $inserted = $this->db->table('purchase_orders')->insert($orderData);
        if (! $inserted) {
            $this->db->transComplete();

            return -1;
        }
        $purchaseOrderId = (int) $this->db->insertID();
        $this->db->table('purchase_orders')->where('purchase_order_id', $purchaseOrderId)
            ->update(['order_number' => 'PO-' . str_pad((string) $purchaseOrderId, 8, '0', STR_PAD_LEFT)]);

        foreach ($items as $itemId => $item) {
            $unitCost = $item['ordered_quantity'] > 0 ? $item['total_cost'] / $item['ordered_quantity'] : 0.0;
            $this->db->table('purchase_order_items')->insert([
                'purchase_order_id' => $purchaseOrderId,
                'item_id'           => $itemId,
                'ordered_quantity'  => $item['ordered_quantity'],
                'received_quantity' => 0,
                'unit_cost'         => $unitCost,
                'discount'          => $item['discount'],
                'discount_type'     => $item['discount_type'],
                'tax'               => $item['tax'],
                'line_total'        => $item['total_cost'],
            ]);
        }

        $this->logEvent($purchaseOrderId, 'created', 'draft', null, $employeeId);
        $this->db->transComplete();

        return $this->db->transStatus() ? $purchaseOrderId : -1;
    }

    public function getAll(array $locationIds): ResultInterface
    {
        $builder = $this->db->table('purchase_orders AS purchase_orders')
            ->select('purchase_orders.*, suppliers.company_name, supplier_people.first_name AS supplier_first_name, supplier_people.last_name AS supplier_last_name, creator.first_name AS creator_first_name, creator.last_name AS creator_last_name, approver.first_name AS approver_first_name, approver.last_name AS approver_last_name, canceller.first_name AS canceller_first_name, canceller.last_name AS canceller_last_name, stock_locations.location_name, projects.project_name')
            ->join('suppliers', 'suppliers.person_id = purchase_orders.supplier_id', 'left')
            ->join('people AS supplier_people', 'supplier_people.person_id = purchase_orders.supplier_id', 'left')
            ->join('people AS creator', 'creator.person_id = purchase_orders.created_by')
            ->join('people AS approver', 'approver.person_id = purchase_orders.approved_by', 'left')
            ->join('people AS canceller', 'canceller.person_id = purchase_orders.cancelled_by', 'left')
            ->join('stock_locations', 'stock_locations.location_id = purchase_orders.location_id')
            ->join('projects', 'projects.project_id = purchase_orders.project_id', 'left')
            ->orderBy('purchase_orders.purchase_order_id', 'desc');

        if ($locationIds === []) {
            $builder->where('purchase_orders.location_id', 0);
        } else {
            $builder->whereIn('purchase_orders.location_id', $locationIds);
        }

        return $builder->get();
    }

    public function getOrder(int $purchaseOrderId): ?object
    {
        return $this->db->table('purchase_orders')->where('purchase_order_id', $purchaseOrderId)->get()->getRow();
    }

    public function getOrderDetails(int $purchaseOrderId): ?object
    {
        return $this->db->table('purchase_orders AS purchase_orders')
            ->select('purchase_orders.*, suppliers.company_name, people.first_name, people.last_name, people.email, people.address_1, people.city, people.zip, stock_locations.location_name, delivery.location_name AS delivery_location_name, projects.project_name, creator.first_name AS creator_first_name, creator.last_name AS creator_last_name, approver.first_name AS approver_first_name, approver.last_name AS approver_last_name, sender.first_name AS sender_first_name, sender.last_name AS sender_last_name, rejecter.first_name AS rejecter_first_name, rejecter.last_name AS rejecter_last_name, closer.first_name AS closer_first_name, closer.last_name AS closer_last_name')
            ->join('suppliers', 'suppliers.person_id = purchase_orders.supplier_id', 'left')
            ->join('people', 'people.person_id = purchase_orders.supplier_id', 'left')
            ->join('stock_locations', 'stock_locations.location_id = purchase_orders.location_id', 'left')
            ->join('stock_locations AS delivery', 'delivery.location_id = purchase_orders.delivery_location_id', 'left')
            ->join('projects', 'projects.project_id = purchase_orders.project_id', 'left')
            ->join('people AS creator', 'creator.person_id = purchase_orders.created_by', 'left')
            ->join('people AS approver', 'approver.person_id = purchase_orders.approved_by', 'left')
            ->join('people AS sender', 'sender.person_id = purchase_orders.sent_by', 'left')
            ->join('people AS rejecter', 'rejecter.person_id = purchase_orders.rejected_by', 'left')
            ->join('people AS closer', 'closer.person_id = purchase_orders.closed_by', 'left')
            ->where('purchase_orders.purchase_order_id', $purchaseOrderId)
            ->get()->getRow();
    }

    public function getItems(int $purchaseOrderId): array
    {
        return $this->db->table('purchase_order_items AS purchase_order_items')
            ->select('purchase_order_items.*, items.name, items.item_number')
            ->join('items', 'items.item_id = purchase_order_items.item_id')
            ->where('purchase_order_id', $purchaseOrderId)
            ->orderBy('items.name')
            ->get()->getResultArray();
    }

    public function getRevisions(int $purchaseOrderId): array
    {
        return $this->db->table('purchase_order_revisions AS revisions')
            ->select('revisions.*, people.first_name, people.last_name')
            ->join('people', 'people.person_id = revisions.created_by', 'left')
            ->where('revisions.purchase_order_id', $purchaseOrderId)
            ->orderBy('revisions.revision', 'desc')
            ->get()->getResultArray();
    }

    public function getQuotations(int $purchaseOrderId): array
    {
        return $this->db->table('purchase_order_quotations AS quotations')
            ->select('quotations.*, suppliers.company_name, people.first_name, people.last_name')
            ->join('suppliers', 'suppliers.person_id = quotations.supplier_id', 'left')
            ->join('people', 'people.person_id = quotations.supplier_id', 'left')
            ->where('quotations.purchase_order_id', $purchaseOrderId)
            ->orderBy('quotations.amount', 'asc')
            ->orderBy('quotations.quotation_id', 'asc')
            ->get()->getResultArray();
    }

    public function getQuotation(int $quotationId): ?object
    {
        return $this->db->table('purchase_order_quotations')->where('quotation_id', $quotationId)->get()->getRow();
    }

    public function getInvoice(int $invoiceId): ?object
    {
        return $this->db->table('purchase_order_invoices')->where('invoice_id', $invoiceId)->get()->getRow();
    }

    public function updateAttachment(int $purchaseOrderId, ?string $attachment): bool
    {
        return $this->db->table('purchase_orders')
            ->where('purchase_order_id', $purchaseOrderId)
            ->update(['attachment' => $attachment]);
    }

    public function getInvoices(int $purchaseOrderId): array
    {
        return $this->db->table('purchase_order_invoices')
            ->where('purchase_order_id', $purchaseOrderId)
            ->orderBy('invoice_date', 'desc')
            ->orderBy('invoice_id', 'desc')
            ->get()->getResultArray();
    }

    public function getPayments(int $invoiceId): array
    {
        return $this->db->table('purchase_order_invoice_payments AS payments')
            ->select('payments.*, people.first_name, people.last_name')
            ->join('people', 'people.person_id = payments.created_by', 'left')
            ->where('payments.invoice_id', $invoiceId)
            ->orderBy('payments.payment_date', 'desc')
            ->orderBy('payments.payment_id', 'desc')
            ->get()->getResultArray();
    }

    public function getReceivings(int $purchaseOrderId): array
    {
        return $this->db->table('receivings')
            ->where('purchase_order_id', $purchaseOrderId)
            ->orderBy('receiving_time', 'desc')
            ->get()->getResultArray();
    }

    public function getEvents(int $purchaseOrderId): array
    {
        return $this->db->table('purchase_order_events AS events')
            ->select('events.*, people.first_name, people.last_name')
            ->join('people', 'people.person_id = events.created_by', 'left')
            ->where('events.purchase_order_id', $purchaseOrderId)
            ->orderBy('events.event_id', 'desc')
            ->get()->getResultArray();
    }

    public function requiresDiscrepancyReason(int $purchaseOrderId, array $cart): bool
    {
        $receivedByItem = [];

        foreach ($cart as $item) {
            $itemId                  = (int) ($item['item_id'] ?? 0);
            $receivedByItem[$itemId] = ($receivedByItem[$itemId] ?? 0.0)
                + (float) ($item['quantity'] ?? 0) * (float) ($item['receiving_quantity'] ?? 1);
        }

        foreach ($this->getItems($purchaseOrderId) as $item) {
            $remaining = (float) $item['ordered_quantity'] - (float) $item['received_quantity'];
            if ($remaining > 0 && ($receivedByItem[(int) $item['item_id']] ?? 0.0) < $remaining) {
                return true;
            }
        }

        return false;
    }

    public function submitForApproval(int $purchaseOrderId, int $employeeId): bool
    {
        $updated = $this->db->table('purchase_orders')
            ->where('purchase_order_id', $purchaseOrderId)
            ->where('status', 'draft')
            ->update(['status' => 'pending_approval']);

        if (! $updated || $this->db->affectedRows() !== 1) {
            return false;
        }

        $this->logEvent($purchaseOrderId, 'submitted', 'pending_approval', null, $employeeId);

        return true;
    }

    public function approve(int $purchaseOrderId, int $approverId, string $reason, bool $overrideBudget = false): bool
    {
        $reason = trim($reason);
        if (mb_strlen($reason) < 5 || mb_strlen($reason) > 255) {
            return false;
        }

        $order = $this->getOrder($purchaseOrderId);
        if ($order === null || $order->status !== 'pending_approval' || (int) $order->created_by === $approverId) {
            return false;
        }

        $budget = $this->getProjectBudgetStatus($this->normalizeId($order->project_id), (float) $order->total, $purchaseOrderId);
        if ($budget['budget'] > 0 && ! $budget['within'] && ! $overrideBudget) {
            return false;
        }

        $updated = $this->db->table('purchase_orders')
            ->where('purchase_order_id', $purchaseOrderId)
            ->where('status', 'pending_approval')
            ->where('created_by !=', $approverId)
            ->update([
                'status'          => 'approved',
                'approved_by'     => $approverId,
                'approved_at'     => date('Y-m-d H:i:s'),
                'approval_reason' => $reason,
                'budget_checked'  => 1,
                'budget_amount'   => $budget['budget'] > 0 ? $budget['available'] : null,
            ]);

        if (! $updated || $this->db->affectedRows() !== 1) {
            return false;
        }

        $this->logEvent($purchaseOrderId, 'approved', 'approved', $reason, $approverId);

        return true;
    }

    public function reject(int $purchaseOrderId, int $employeeId, string $reason): bool
    {
        $reason = trim($reason);
        if (mb_strlen($reason) < 5 || mb_strlen($reason) > 255) {
            return false;
        }

        $updated = $this->db->table('purchase_orders')
            ->where('purchase_order_id', $purchaseOrderId)
            ->where('status', 'pending_approval')
            ->update([
                'status'           => 'rejected',
                'rejected_by'      => $employeeId,
                'rejected_at'      => date('Y-m-d H:i:s'),
                'rejection_reason' => $reason,
            ]);

        if (! $updated || $this->db->affectedRows() !== 1) {
            return false;
        }

        $this->logEvent($purchaseOrderId, 'rejected', 'rejected', $reason, $employeeId);

        return true;
    }

    public function sendToSupplier(int $purchaseOrderId, int $employeeId): bool
    {
        $updated = $this->db->table('purchase_orders')
            ->where('purchase_order_id', $purchaseOrderId)
            ->where('status', 'approved')
            ->update([
                'status'  => 'sent_to_supplier',
                'sent_by' => $employeeId,
                'sent_at' => date('Y-m-d H:i:s'),
            ]);

        if (! $updated || $this->db->affectedRows() !== 1) {
            return false;
        }

        $this->logEvent($purchaseOrderId, 'sent', 'sent_to_supplier', null, $employeeId);

        return true;
    }

    public function close(int $purchaseOrderId, int $employeeId): bool
    {
        $updated = $this->db->table('purchase_orders')
            ->where('purchase_order_id', $purchaseOrderId)
            ->whereIn('status', ['approved', 'sent_to_supplier', 'partially_received', 'fully_received'])
            ->update([
                'status'    => 'closed',
                'closed_by' => $employeeId,
                'closed_at' => date('Y-m-d H:i:s'),
            ]);

        if (! $updated || $this->db->affectedRows() !== 1) {
            return false;
        }

        $this->logEvent($purchaseOrderId, 'closed', 'closed', null, $employeeId);

        return true;
    }

    public function cancel(int $purchaseOrderId, int $employeeId, string $reason): bool
    {
        $reason = trim($reason);
        if (mb_strlen($reason) < 5 || mb_strlen($reason) > 255) {
            return false;
        }

        $receivedItems = $this->db->table('purchase_order_items')
            ->where('purchase_order_id', $purchaseOrderId)
            ->where('received_quantity >', 0)
            ->countAllResults();

        if ($receivedItems > 0) {
            return false;
        }

        $updated = $this->db->table('purchase_orders')
            ->where('purchase_order_id', $purchaseOrderId)
            ->whereIn('status', ['draft', 'pending_approval', 'approved', 'sent_to_supplier'])
            ->update([
                'status'              => 'cancelled',
                'cancelled_by'        => $employeeId,
                'cancelled_at'        => date('Y-m-d H:i:s'),
                'cancellation_reason' => $reason,
            ]);

        if (! $updated || $this->db->affectedRows() !== 1) {
            return false;
        }

        $this->logEvent($purchaseOrderId, 'cancelled', 'cancelled', $reason, $employeeId);

        return true;
    }

    public function allocateLandedCost(
        int $purchaseOrderId,
        float $shippingCost,
        float $customsDuty,
        float $insuranceCost,
        float $handlingCost,
        string $allocationMethod,
        int $employeeId,
        bool $updateItemCost = true,
    ): bool {
        $order            = $this->getOrder($purchaseOrderId);
        $allocationMethod = strtolower(trim($allocationMethod));

        if ($order === null || $order->status === 'cancelled'
                            || ! in_array($allocationMethod, ['value', 'quantity'], true)
                            || ! is_finite($shippingCost) || $shippingCost < 0
                            || ! is_finite($customsDuty) || $customsDuty < 0
                            || ! is_finite($insuranceCost) || $insuranceCost < 0
                            || ! is_finite($handlingCost) || $handlingCost < 0) {
            return false;
        }

        $items = $this->getItems($purchaseOrderId);
        if ($items === []) {
            return false;
        }

        $totalLandedCost = round($shippingCost + $customsDuty + $insuranceCost + $handlingCost, 4);
        $totalValue      = 0.0;
        $totalQuantity   = 0.0;

        foreach ($items as $item) {
            $qty = (float) $item['ordered_quantity'];
            $val = $qty * (float) $item['unit_cost'];
            $totalQuantity += $qty;
            $totalValue += $val;
        }

        if ($totalQuantity <= 0 || ($allocationMethod === 'value' && $totalValue <= 0)) {
            return false;
        }

        $this->db->transStart();

        foreach ($items as $item) {
            $qty      = (float) $item['ordered_quantity'];
            $unitCost = (float) $item['unit_cost'];
            $lineVal  = $qty * $unitCost;

            $share = $allocationMethod === 'value'
                ? ($lineVal / $totalValue)
                : ($qty / $totalQuantity);

            $allocated      = round($totalLandedCost * $share, 4);
            $landedUnitCost = $qty > 0 ? round($unitCost + ($allocated / $qty), 4) : $unitCost;

            $this->db->table('purchase_order_items')
                ->where('purchase_order_item_id', (int) $item['purchase_order_item_id'])
                ->update([
                    'allocated_landed_cost' => $allocated,
                    'landed_unit_cost'      => $landedUnitCost,
                ]);

            if ($updateItemCost && $qty > 0) {
                $this->db->table('items')
                    ->where('item_id', (int) $item['item_id'])
                    ->update(['cost_price' => $landedUnitCost]);
            }
        }

        $this->db->table('purchase_orders')
            ->where('purchase_order_id', $purchaseOrderId)
            ->update([
                'shipping_cost'      => round($shippingCost, 4),
                'customs_duty'       => round($customsDuty, 4),
                'insurance_cost'     => round($insuranceCost, 4),
                'handling_cost'      => round($handlingCost, 4),
                'landed_cost_method' => $allocationMethod,
                'landed_cost_at'     => date('Y-m-d H:i:s'),
            ]);

        $this->recalculateTotal($purchaseOrderId);
        $this->logEvent($purchaseOrderId, 'landed_cost_allocated', $order->status, $allocationMethod . ':' . $totalLandedCost, $employeeId);
        $this->db->transComplete();

        return $this->db->transStatus();
    }

    public function updateDraft(int $purchaseOrderId, array $data, array $items, int $employeeId, ?string $reason = null): bool
    {
        $order = $this->getOrder($purchaseOrderId);
        if ($order === null || ! in_array($order->status, self::EDITABLE_STATUSES, true)) {
            return false;
        }

        $expectedDate = array_key_exists('expected_date', $data) ? $this->normalizeDate($data['expected_date']) : $order->expected_date;
        if ($expectedDate === false) {
            return false;
        }

        $shippingCost = $this->normalizeAmount($data['shipping_cost'] ?? $order->shipping_cost);
        $tax          = $this->normalizeAmount($data['tax'] ?? $order->tax);
        $discount     = $this->normalizeAmount($data['discount'] ?? $order->discount);
        $discountType = (int) ($data['discount_type'] ?? $order->discount_type) === PERCENT ? PERCENT : 0;
        if ($shippingCost === false || $tax === false || $discount === false) {
            return false;
        }

        $this->db->transStart();
        $snapshot = ['order' => (array) $order, 'items' => $this->getItems($purchaseOrderId)];
        $this->db->table('purchase_order_revisions')->insert([
            'purchase_order_id' => $purchaseOrderId,
            'revision'          => (int) $order->revision,
            'snapshot'          => json_encode($snapshot, JSON_THROW_ON_ERROR),
            'reason'            => $this->normalizeText($reason, 255),
            'created_by'        => $employeeId,
            'created_at'        => date('Y-m-d H:i:s'),
        ]);

        $allowedItemIds = [];

        foreach ($this->getItems($purchaseOrderId) as $existingItem) {
            $allowedItemIds[(int) $existingItem['purchase_order_item_id']] = $existingItem;
        }

        foreach ($items as $itemRowId => $itemData) {
            $itemRowId = (int) $itemRowId;
            if (! isset($allowedItemIds[$itemRowId]) || ! is_array($itemData)) {
                continue;
            }
            $quantity         = $this->normalizeQuantity($itemData['ordered_quantity'] ?? null);
            $unitCost         = $this->normalizeAmount($itemData['unit_cost'] ?? null);
            $itemDiscount     = $this->normalizeAmount($itemData['discount'] ?? 0);
            $itemTax          = $this->normalizeAmount($itemData['tax'] ?? 0);
            $itemDiscountType = (int) ($itemData['discount_type'] ?? 0) === PERCENT ? PERCENT : 0;
            if ($quantity === false || $unitCost === false || $itemDiscount === false || $itemTax === false
                                    || $quantity < (float) $allowedItemIds[$itemRowId]['received_quantity']) {
                $this->db->transRollback();

                return false;
            }
            $this->db->table('purchase_order_items')
                ->where('purchase_order_item_id', $itemRowId)
                ->update([
                    'ordered_quantity' => $quantity,
                    'unit_cost'        => $unitCost,
                    'discount'         => $itemDiscount,
                    'discount_type'    => $itemDiscountType,
                    'tax'              => $itemTax,
                    'line_total'       => max(0.0, ($quantity * $unitCost) - $this->discountAmount($quantity * $unitCost, $itemDiscount, $itemDiscountType) + $itemTax),
                ]);
        }

        $this->db->table('purchase_orders')
            ->where('purchase_order_id', $purchaseOrderId)
            ->update([
                'supplier_reference'   => array_key_exists('supplier_reference', $data) ? $this->normalizeText($data['supplier_reference'], 64) : $order->supplier_reference,
                'payment_terms'        => array_key_exists('payment_terms', $data) ? $this->normalizeText($data['payment_terms'], 64) : $order->payment_terms,
                'delivery_location_id' => array_key_exists('delivery_location_id', $data) ? ($this->normalizeId($data['delivery_location_id']) ?? (int) $order->location_id) : $order->delivery_location_id,
                'expected_date'        => $expectedDate,
                'shipping_cost'        => $shippingCost,
                'tax'                  => $tax,
                'discount'             => $discount,
                'discount_type'        => $discountType,
                'project_id'           => array_key_exists('project_id', $data) ? $this->normalizeId($data['project_id']) : $order->project_id,
                'comment'              => array_key_exists('comment', $data) ? $this->normalizeText($data['comment'], 65535) : $order->comment,
                'status'               => $order->status === 'rejected' ? 'draft' : $order->status,
                'revision'             => (int) $order->revision + 1,
            ]);

        $subtotal = 0.0;

        foreach ($this->getItems($purchaseOrderId) as $item) {
            $subtotal += (float) $item['line_total'];
        }
        $this->db->table('purchase_orders')->where('purchase_order_id', $purchaseOrderId)
            ->update(['total' => $this->calculateTotal($subtotal, $discount, $discountType, $tax, $shippingCost)]);

        $this->logEvent($purchaseOrderId, 'revised', $order->status === 'rejected' ? 'draft' : $order->status, $this->normalizeText($reason, 255), $employeeId);
        $this->db->transComplete();

        return $this->db->transStatus();
    }

    public function addItem(int $purchaseOrderId, int $itemId, float $quantity, float $unitCost, int $employeeId): bool
    {
        $order = $this->getOrder($purchaseOrderId);
        if ($order === null || ! in_array($order->status, self::EDITABLE_STATUSES, true)
                            || $itemId < 1 || ! model(Item::class)->exists($itemId)
                            || ! is_finite($quantity) || $quantity <= 0 || $quantity > 1.0e14
                            || ! is_finite($unitCost) || $unitCost < 0 || $unitCost > 1.0e14) {
            return false;
        }

        $existing = $this->db->table('purchase_order_items')
            ->where('purchase_order_id', $purchaseOrderId)
            ->where('item_id', $itemId)
            ->get()->getRow();

        $this->db->transStart();
        if ($existing !== null) {
            $newQuantity = (float) $existing->ordered_quantity + $quantity;
            $lineTotal   = max(0.0, $newQuantity * $unitCost);
            $this->db->table('purchase_order_items')->where('purchase_order_item_id', $existing->purchase_order_item_id)
                ->update(['ordered_quantity' => $newQuantity, 'unit_cost' => $unitCost, 'line_total' => $lineTotal]);
        } else {
            $this->db->table('purchase_order_items')->insert([
                'purchase_order_id' => $purchaseOrderId,
                'item_id'           => $itemId,
                'ordered_quantity'  => $quantity,
                'received_quantity' => 0,
                'unit_cost'         => $unitCost,
                'line_total'        => max(0.0, $quantity * $unitCost),
            ]);
        }
        $this->recalculateTotal($purchaseOrderId);
        $this->logEvent($purchaseOrderId, 'item_added', $order->status, null, $employeeId);
        $this->db->transComplete();

        return $this->db->transStatus();
    }

    public function removeItem(int $purchaseOrderId, int $itemId, int $employeeId): bool
    {
        $order = $this->getOrder($purchaseOrderId);
        if ($order === null || ! in_array($order->status, self::EDITABLE_STATUSES, true)) {
            return false;
        }

        $item = $this->db->table('purchase_order_items')
            ->where('purchase_order_id', $purchaseOrderId)
            ->where('item_id', $itemId)
            ->get()->getRow();
        if ($item === null || (float) $item->received_quantity > 0) {
            return false;
        }

        $this->db->transStart();
        $this->db->table('purchase_order_items')->where('purchase_order_item_id', $item->purchase_order_item_id)->delete();
        $this->recalculateTotal($purchaseOrderId);
        $this->logEvent($purchaseOrderId, 'item_removed', $order->status, null, $employeeId);
        $this->db->transComplete();

        return $this->db->transStatus();
    }

    public function requestQuotation(int $purchaseOrderId, int $supplierId, int $employeeId, ?string $notes = null): int
    {
        $order = $this->getOrder($purchaseOrderId);
        if ($order === null || ! in_array($order->status, ['draft', 'pending_approval'], true)
                            || $supplierId < 1 || ! model(Supplier::class)->exists($supplierId)) {
            return -1;
        }

        $this->db->transStart();
        $this->db->table('purchase_order_quotations')->insert([
            'purchase_order_id' => $purchaseOrderId,
            'supplier_id'       => $supplierId,
            'status'            => 'requested',
            'notes'             => $this->normalizeText($notes, 65535),
            'created_by'        => $employeeId,
            'created_at'        => date('Y-m-d H:i:s'),
        ]);
        $quotationId = (int) $this->db->insertID();
        $this->db->table('purchase_orders')->where('purchase_order_id', $purchaseOrderId)
            ->update(['rfq_sent_at' => date('Y-m-d H:i:s')]);
        $this->logEvent($purchaseOrderId, 'rfq_sent', $order->status, null, $employeeId);
        $this->db->transComplete();

        return $this->db->transStatus() ? $quotationId : -1;
    }

    public function saveQuotation(int $quotationId, float $amount, ?string $supplierReference, ?string $validUntil, ?int $leadTimeDays, ?string $notes, int $employeeId): bool
    {
        $quotation = $this->db->table('purchase_order_quotations')->where('quotation_id', $quotationId)->get()->getRow();
        if ($quotation === null || ! in_array($quotation->status, ['requested', 'received'], true)
                                || ! is_finite($amount) || $amount < 0 || $amount > 1.0e14) {
            return false;
        }

        $normalizedValidUntil = $this->normalizeDate($validUntil);
        if ($normalizedValidUntil === false) {
            return false;
        }

        $updated = $this->db->table('purchase_order_quotations')
            ->where('quotation_id', $quotationId)
            ->update([
                'status'             => 'received',
                'amount'             => $amount,
                'supplier_reference' => $this->normalizeText($supplierReference, 64),
                'valid_until'        => $normalizedValidUntil,
                'lead_time_days'     => $leadTimeDays !== null && $leadTimeDays >= 0 ? $leadTimeDays : null,
                'notes'              => $this->normalizeText($notes, 65535),
                'received_at'        => date('Y-m-d H:i:s'),
            ]);

        if (! $updated) {
            return false;
        }

        $this->logEvent((int) $quotation->purchase_order_id, 'quotation_received', null, null, $employeeId);

        return true;
    }

    public function selectQuotation(int $quotationId, int $employeeId): bool
    {
        $quotation = $this->db->table('purchase_order_quotations')->where('quotation_id', $quotationId)->get()->getRow();
        if ($quotation === null || $quotation->status !== 'received') {
            return false;
        }

        $this->db->transStart();
        $this->db->table('purchase_order_quotations')
            ->where('purchase_order_id', $quotation->purchase_order_id)
            ->where('quotation_id !=', $quotationId)
            ->whereIn('status', ['received', 'requested'])
            ->update(['status' => 'rejected']);
        $this->db->table('purchase_order_quotations')->where('quotation_id', $quotationId)->update(['status' => 'selected']);
        $this->db->table('purchase_orders')
            ->where('purchase_order_id', $quotation->purchase_order_id)
            ->update(['supplier_id' => $quotation->supplier_id]);
        $this->logEvent((int) $quotation->purchase_order_id, 'quotation_selected', null, null, $employeeId);
        $this->db->transComplete();

        return $this->db->transStatus();
    }

    public function rejectQuotation(int $quotationId, int $employeeId): bool
    {
        $quotation = $this->db->table('purchase_order_quotations')->where('quotation_id', $quotationId)->get()->getRow();
        if ($quotation === null || ! in_array($quotation->status, ['requested', 'received'], true)) {
            return false;
        }

        $updated = $this->db->table('purchase_order_quotations')->where('quotation_id', $quotationId)->update(['status' => 'rejected']);
        if (! $updated) {
            return false;
        }

        $this->logEvent((int) $quotation->purchase_order_id, 'quotation_rejected', null, null, $employeeId);

        return true;
    }

    public function addInvoice(int $purchaseOrderId, int $supplierId, string $invoiceNumber, string $invoiceDate, float $amount, int $employeeId, ?string $notes = null): int
    {
        $order         = $this->getOrder($purchaseOrderId);
        $invoiceNumber = trim($invoiceNumber);
        $invoiceDate   = $this->normalizeDate($invoiceDate);
        if ($order === null || $supplierId < 1 || $invoiceNumber === '' || mb_strlen($invoiceNumber) > 64
                            || ! is_string($invoiceDate) || ! is_finite($amount) || $amount < 0 || $amount > 1.0e14) {
            return -1;
        }

        $duplicate = $this->db->table('purchase_order_invoices')
            ->where('purchase_order_id', $purchaseOrderId)
            ->where('invoice_number', $invoiceNumber)
            ->countAllResults();
        if ($duplicate > 0) {
            return -1;
        }

        $receivedValue = $this->getReceivedValue($purchaseOrderId);
        $variance      = round($amount - $receivedValue, 4);
        $matchStatus   = abs($variance) <= self::MATCH_TOLERANCE ? 'matched' : ($variance > 0 ? 'over' : 'under');

        $this->db->transStart();
        $this->db->table('purchase_order_invoices')->insert([
            'purchase_order_id' => $purchaseOrderId,
            'supplier_id'       => $supplierId,
            'invoice_number'    => $invoiceNumber,
            'invoice_date'      => $invoiceDate,
            'invoice_amount'    => $amount,
            'received_value'    => $receivedValue,
            'variance'          => $variance,
            'match_status'      => $matchStatus,
            'paid_amount'       => 0,
            'payment_status'    => 'unpaid',
            'notes'             => $this->normalizeText($notes, 65535),
            'created_by'        => $employeeId,
            'created_at'        => date('Y-m-d H:i:s'),
            'matched_by'        => $employeeId,
            'matched_at'        => date('Y-m-d H:i:s'),
        ]);
        $invoiceId = (int) $this->db->insertID();
        $this->logEvent($purchaseOrderId, 'invoice_added', $order->status, $invoiceNumber, $employeeId);
        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            return -1;
        }

        (new AccountingPostingService($this->db))->postPurchaseOrderInvoice($invoiceId, $employeeId);

        return $invoiceId;
    }

    public function matchInvoice(int $invoiceId, int $employeeId): bool
    {
        $invoice = $this->db->table('purchase_order_invoices')->where('invoice_id', $invoiceId)->get()->getRow();
        if ($invoice === null) {
            return false;
        }

        $receivedValue = $this->getReceivedValue((int) $invoice->purchase_order_id);
        $variance      = round((float) $invoice->invoice_amount - $receivedValue, 4);
        $matchStatus   = abs($variance) <= self::MATCH_TOLERANCE ? 'matched' : ($variance > 0 ? 'over' : 'under');

        $updated = $this->db->table('purchase_order_invoices')->where('invoice_id', $invoiceId)->update([
            'received_value' => $receivedValue,
            'variance'       => $variance,
            'match_status'   => $matchStatus,
            'matched_by'     => $employeeId,
            'matched_at'     => date('Y-m-d H:i:s'),
        ]);

        if (! $updated) {
            return false;
        }

        $this->logEvent((int) $invoice->purchase_order_id, 'invoice_matched', null, $matchStatus, $employeeId);

        return true;
    }

    public function addPayment(int $invoiceId, float $amount, string $paymentDate, ?string $paymentMethod, ?string $reference, int $employeeId): bool
    {
        $invoice     = $this->db->table('purchase_order_invoices')->where('invoice_id', $invoiceId)->get()->getRow();
        $paymentDate = $this->normalizeDate($paymentDate);
        if ($invoice === null || ! is_string($paymentDate) || ! is_finite($amount) || $amount <= 0 || $amount > 1.0e14) {
            return false;
        }

        $outstanding = (float) $invoice->invoice_amount - (float) $invoice->paid_amount;
        if ($amount > $outstanding + self::MATCH_TOLERANCE) {
            return false;
        }

        $this->db->transStart();
        $this->db->table('purchase_order_invoice_payments')->insert([
            'invoice_id'     => $invoiceId,
            'amount'         => $amount,
            'payment_date'   => $paymentDate,
            'payment_method' => $this->normalizeText($paymentMethod, 32),
            'reference'      => $this->normalizeText($reference, 64),
            'created_by'     => $employeeId,
            'created_at'     => date('Y-m-d H:i:s'),
        ]);
        $paymentId     = (int) $this->db->insertID();
        $paidAmount    = (float) $invoice->paid_amount + $amount;
        $paymentStatus = $paidAmount >= (float) $invoice->invoice_amount - self::MATCH_TOLERANCE ? 'paid' : 'partial';
        $this->db->table('purchase_order_invoices')->where('invoice_id', $invoiceId)->update([
            'paid_amount'    => $paidAmount,
            'payment_status' => $paymentStatus,
        ]);
        $this->logEvent((int) $invoice->purchase_order_id, 'payment_added', null, null, $employeeId);
        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            return false;
        }

        (new AccountingPostingService($this->db))->postPurchaseOrderPayment(
            $paymentId,
            $invoiceId,
            $amount,
            $paymentDate,
            $paymentMethod,
            $employeeId,
        );

        return true;
    }

    public function getProjectBudgetStatus(?int $projectId, float $additionalAmount = 0.0, ?int $excludePurchaseOrderId = null): array
    {
        $result = ['budget' => 0.0, 'spent' => 0.0, 'committed' => 0.0, 'available' => 0.0, 'within' => true];
        if ($projectId === null || $projectId < 1) {
            return $result;
        }

        $project = $this->db->table('projects')->where('project_id', $projectId)->where('deleted', 0)->get()->getRow();
        if ($project === null) {
            return $result;
        }

        $budget   = (float) $project->budget_amount;
        $spentRow = $this->db->table('expenses')->select('SUM(amount) AS spent_amount', false)
            ->where('project_id', $projectId)->where('deleted', 0)->get()->getRow();
        $spent = (float) ($spentRow->spent_amount ?? 0.0);

        $committedBuilder = $this->db->table('purchase_orders')
            ->select('SUM(total) AS committed_amount', false)
            ->where('project_id', $projectId)
            ->whereIn('status', self::ACTIVE_STATUSES);
        if ($excludePurchaseOrderId !== null) {
            $committedBuilder->where('purchase_order_id !=', $excludePurchaseOrderId);
        }
        $committedRow = $committedBuilder->get()->getRow();
        $committed    = (float) ($committedRow->committed_amount ?? 0.0);

        $available = round($budget - $spent - $committed, 4);

        return [
            'budget'    => $budget,
            'spent'     => $spent,
            'committed' => $committed,
            'available' => $available,
            'within'    => $budget <= 0 || $additionalAmount <= $available + self::BUDGET_TOLERANCE,
        ];
    }

    public function validateReceipt(int $purchaseOrderId, int $supplierId, int $locationId, array $cart, string $receiptToken): bool
    {
        $lockSuffix = $this->db->DBDriver === 'MySQLi' ? ' FOR UPDATE' : '';
        $order      = $this->db->query(
            'SELECT * FROM ' . $this->db->prefixTable('purchase_orders') . ' WHERE purchase_order_id = ?' . $lockSuffix,
            [$purchaseOrderId],
        )->getRow();

        if ($order === null || ! in_array($order->status, self::RECEIVABLE_STATUSES, true)
                            || (int) $order->supplier_id !== $supplierId || (int) $order->location_id !== $locationId) {
            return false;
        }

        if ($this->db->table('receivings')->where('purchase_order_id', $purchaseOrderId)
            ->where('purchase_order_receipt_token', $receiptToken)->countAllResults() > 0) {
            return false;
        }

        $orderedItems = [];

        foreach ($this->getItems($purchaseOrderId) as $item) {
            $orderedItems[(int) $item['item_id']] = $item;
        }

        $receivedByItem = [];

        foreach ($cart as $item) {
            $itemId           = (int) ($item['item_id'] ?? 0);
            $receivedQuantity = (float) ($item['quantity'] ?? 0) * (float) ($item['receiving_quantity'] ?? 1);

            if (! isset($orderedItems[$itemId]) || ! is_finite($receivedQuantity) || $receivedQuantity <= 0
                                                || (int) ($item['item_location'] ?? 0) !== $locationId) {
                return false;
            }

            $receivedByItem[$itemId] = ($receivedByItem[$itemId] ?? 0.0) + $receivedQuantity;
        }

        foreach ($receivedByItem as $itemId => $receivedQuantity) {
            $orderItem = $orderedItems[$itemId];
            if ((float) $orderItem['received_quantity'] + $receivedQuantity > (float) $orderItem['ordered_quantity']) {
                return false;
            }
        }

        return true;
    }

    public function recordReceipt(int $purchaseOrderId, array $cart): bool
    {
        $receivedByItem = [];

        foreach ($cart as $item) {
            $itemId                  = (int) $item['item_id'];
            $receivedByItem[$itemId] = ($receivedByItem[$itemId] ?? 0.0)
                + (float) $item['quantity'] * (float) ($item['receiving_quantity'] ?? 1);
        }

        foreach ($receivedByItem as $itemId => $receivedQuantity) {
            $this->db->table('purchase_order_items')
                ->where('purchase_order_id', $purchaseOrderId)
                ->where('item_id', $itemId)
                ->set('received_quantity', 'received_quantity + ' . $this->db->escape($receivedQuantity), false)
                ->update();
        }

        $remaining = $this->db->table('purchase_order_items')
            ->where('purchase_order_id', $purchaseOrderId)
            ->where('received_quantity < ordered_quantity')
            ->countAllResults();
        $status = $remaining === 0 ? 'fully_received' : 'partially_received';

        $updated = $this->db->table('purchase_orders')
            ->where('purchase_order_id', $purchaseOrderId)
            ->update([
                'status'       => $status,
                'completed_at' => $remaining === 0 ? date('Y-m-d H:i:s') : null,
            ]);

        if ($updated) {
            $this->logEvent($purchaseOrderId, 'received', $status, null, null);
        }

        return $updated;
    }

    private function getReceivedValue(int $purchaseOrderId): float
    {
        $row = $this->db->table('purchase_order_items')
            ->select('SUM(received_quantity * unit_cost) AS received_value')
            ->where('purchase_order_id', $purchaseOrderId)
            ->get()->getRow();

        return round((float) ($row->received_value ?? 0.0), 4);
    }

    private function recalculateTotal(int $purchaseOrderId): void
    {
        $order = $this->getOrder($purchaseOrderId);
        if ($order === null) {
            return;
        }

        $subtotal = 0.0;

        foreach ($this->getItems($purchaseOrderId) as $item) {
            $subtotal += (float) $item['line_total'];
        }

        $this->db->table('purchase_orders')->where('purchase_order_id', $purchaseOrderId)->update([
            'total' => $this->calculateTotal($subtotal, (float) $order->discount, (int) $order->discount_type, (float) $order->tax, (float) $order->shipping_cost),
        ]);
    }

    private function calculateTotal(float $subtotal, float $discount, int $discountType, float $tax, float $shippingCost): float
    {
        return max(0.0, round($subtotal + $tax + $shippingCost - $this->discountAmount($subtotal, $discount, $discountType), 4));
    }

    private function discountAmount(float $subtotal, float $discount, int $discountType): float
    {
        $discountAmount = $discountType === PERCENT ? $subtotal * $discount / 100 : $discount;

        return min($subtotal, max(0.0, $discountAmount));
    }

    private function normalizeCart(array $cart): array
    {
        $items = [];

        foreach ($cart as $item) {
            $itemId       = (int) ($item['item_id'] ?? 0);
            $quantity     = (float) ($item['quantity'] ?? 0) * (float) ($item['receiving_quantity'] ?? 1);
            $lineTotal    = (float) ($item['total'] ?? 0);
            $discount     = (float) ($item['discount'] ?? 0);
            $discountType = (int) ($item['discount_type'] ?? 0) === PERCENT ? PERCENT : 0;

            if ($itemId < 1 || ! is_finite($quantity) || $quantity <= 0 || $quantity > 1.0e14
                            || ! is_finite($lineTotal) || $lineTotal < 0 || $lineTotal > 1.0e14
                            || ! is_finite($discount) || $discount < 0) {
                return [];
            }

            if (! isset($items[$itemId])) {
                $items[$itemId] = [
                    'ordered_quantity' => 0.0,
                    'total_cost'       => 0.0,
                    'discount'         => 0.0,
                    'discount_type'    => $discountType,
                    'tax'              => 0.0,
                ];
            }
            $items[$itemId]['ordered_quantity'] += $quantity;
            $items[$itemId]['total_cost'] += $lineTotal;
            $items[$itemId]['discount'] += $discount;
        }

        return $items;
    }

    private function normalizeAmount(mixed $value): false|float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }

        $amount = (float) $value;
        if (! is_finite($amount) || $amount < 0 || $amount > 1.0e14) {
            return false;
        }

        return round($amount, 4);
    }

    private function normalizeQuantity(mixed $value): false|float
    {
        if ($value === null || $value === '') {
            return false;
        }

        $quantity = (float) $value;
        if (! is_finite($quantity) || $quantity < 0 || $quantity > 1.0e14) {
            return false;
        }

        return round($quantity, 4);
    }

    private function normalizeId(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        $id = (int) $value;

        return $id > 0 ? $id : null;
    }

    private function normalizeDate(mixed $value): false|string|null
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (! is_string($value)) {
            return false;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value ? $value : false;
    }

    private function normalizeText(mixed $value, int $maxLength): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);
        if ($value === '') {
            return null;
        }

        return mb_substr($value, 0, $maxLength);
    }

    private function logEvent(int $purchaseOrderId, string $eventType, ?string $status, ?string $description, ?int $employeeId): void
    {
        $this->db->table('purchase_order_events')->insert([
            'purchase_order_id' => $purchaseOrderId,
            'event_type'        => $eventType,
            'status'            => $status,
            'description'       => $this->normalizeText($description, 255),
            'created_by'        => $employeeId,
            'created_at'        => date('Y-m-d H:i:s'),
        ]);
    }
}
