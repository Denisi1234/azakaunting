<?php

namespace App\Controllers;

use App\Libraries\Receiving_lib;
use App\Libraries\TenantContext;
use App\Models\Item;
use App\Models\Project;
use App\Models\PurchaseOrder;
use App\Models\Stock_location;
use App\Models\Supplier;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class PurchaseOrders extends Secure_Controller
{
    private PurchaseOrder $purchaseOrder;
    private Stock_location $stockLocation;
    private Receiving_lib $receivingLib;
    private Supplier $supplier;
    private Project $project;

    public function __construct()
    {
        parent::__construct('receivings');
        $this->purchaseOrder = model(PurchaseOrder::class);
        $this->stockLocation = model(Stock_location::class);
        $this->receivingLib  = new Receiving_lib();
        $this->supplier      = model(Supplier::class);
        $this->project       = model(Project::class);
    }

    public function getIndex(): string
    {
        $locationIds = $this->permittedLocationIds();
        $personId    = (int) $this->session->get('person_id');
        $canManage   = $this->employee->has_grant('employees', $personId);
        $orderCounts = ['draft' => 0, 'pending_approval' => 0, 'receivable' => 0];

        foreach ($this->purchaseOrder->getAll($locationIds)->getResultArray() as $order) {
            $status = $order['status'];
            if (in_array($status, ['approved', 'sent_to_supplier', 'partially_received'], true)) {
                $orderCounts['receivable']++;
            } elseif (isset($orderCounts[$status])) {
                $orderCounts[$status]++;
            }
        }

        return view('receivings/purchase_orders', [
            'orderCounts' => $orderCounts,
            'canApprove'  => $canManage,
            'success'     => $this->session->getFlashdata('success'),
            'error'       => $this->session->getFlashdata('error'),
        ]);
    }

    public function getReplenishment(): string
    {
        $locations  = $this->stockLocation->get_allowed_locations('receivings');
        $locationId = (int) ($this->request->getGet('location') ?? array_key_first($locations));
        $items      = isset($locations[$locationId])
            ? $this->purchaseOrder->getReplenishmentItems(TenantContext::getOrganizationId(), $locationId)
            : [];

        return view('receivings/replenishment', compact('locations', 'locationId', 'items'));
    }

    public function postReplenishment(): RedirectResponse
    {
        $locationId = (int) $this->request->getPost('location');
        $selected   = $this->request->getPost('selected');
        $targets    = $this->request->getPost('target');
        $return     = redirect()->to(site_url('purchase_orders/replenishment') . '?location=' . $locationId);
        if (! $this->stockLocation->is_allowed_location($locationId, 'receivings') || ! is_array($selected) || ! is_array($targets)) {
            return $return->with('error', 'Select a location and products to replenish.');
        }

        $orders = [];

        foreach ($this->purchaseOrder->getReplenishmentItems(TenantContext::getOrganizationId(), $locationId) as $item) {
            $itemId = (int) $item['item_id'];
            $target = $targets[$itemId] ?? null;
            if (! isset($selected[$itemId]) || ! is_numeric($target) || (float) $target < (float) $item['reorder_level']) {
                continue;
            }
            $supplierId = (int) $item['supplier_id'];
            if ($supplierId < 1) {
                continue;
            }
            $quantity = round((float) $target - (float) $item['on_hand'] - (float) $item['incoming'], 4);
            if ($quantity > 0) {
                $orders[$supplierId][] = ['item_id' => $itemId, 'quantity' => $quantity, 'total' => $quantity * (float) $item['cost_price']];
            }
        }
        $created = 0;

        foreach ($orders as $supplierId => $cart) {
            if ($this->purchaseOrder->createDraft($cart, $supplierId, $locationId, (int) $this->session->get('person_id'), 'Stock replenishment', null) > 0) {
                $created++;
            }
        }

        if ($created !== count($orders) || $created === 0) {
            return $return->with('error', $created . ' draft order(s) created. Check the selected products, suppliers, and target quantities before retrying.');
        }

        return $return->with('success', $created . ' draft purchase order(s) created.');
    }

    public function getSearch(): ResponseInterface
    {
        $locationIds  = $this->permittedLocationIds();
        $orders       = $this->purchaseOrder->getAll($locationIds)->getResultArray();
        $rows         = [];
        $statusFilter = (string) $this->request->getGet('status');
        $startDate    = (string) $this->request->getGet('start_date');
        $endDate      = (string) $this->request->getGet('end_date');

        foreach ($orders as $order) {
            $status    = (string) $order['status'];
            $orderDate = (string) $order['order_date'];
            if (($statusFilter === 'receivable' && ! in_array($status, ['approved', 'sent_to_supplier', 'partially_received'], true))
                || ($statusFilter !== '' && $statusFilter !== 'receivable' && $statusFilter !== $status)
                || ($startDate !== '' && $orderDate < $startDate)
                || ($endDate !== '' && $orderDate > $endDate)) {
                continue;
            }

            $id     = (int) ($order['purchase_order_id'] ?? 0);
            $rows[] = [
                'purchase_order_id' => $id,
                'po_number'         => esc($order['order_number'] ?? ('PO-' . $id)),
                'supplier_name'     => esc($order['company_name'] ?: trim(($order['supplier_first_name'] ?? '') . ' ' . ($order['supplier_last_name'] ?? ''))),
                'location_name'     => esc($order['location_name'] ?? ''),
                'order_date'        => to_date(strtotime($orderDate) ?: 0),
                'total_amount'      => to_currency((string) ($order['total'] ?? 0)),
                'status'            => esc(lang('Receivings.purchase_order_status_' . $status)),
                'status_style'      => match ($status) {
                    'pending_approval', 'partially_received' => 'warning',
                    'approved', 'sent_to_supplier'           => 'info',
                    'received', 'fully_received'             => 'success',
                    'cancelled', 'rejected'                  => 'danger',
                    default                                  => 'default',
                },
                'view' => site_url('purchase_orders/view/' . $id),
            ];
        }

        return $this->response->setJSON([
            'total' => count($rows),
            'rows'  => $rows,
        ]);
    }

    public function getView(int $purchaseOrderId = -1): RedirectResponse|string
    {
        $order = $this->purchaseOrder->getOrderDetails($purchaseOrderId);
        if ($order === null || ! $this->isAllowedOrder($order)) {
            return $this->failure('Receivings.purchase_order_invalid');
        }

        $personId  = (int) $this->session->get('person_id');
        $canManage = $this->employee->has_grant('employees', $personId);
        $invoices  = [];

        foreach ($this->purchaseOrder->getInvoices($purchaseOrderId) as $invoice) {
            $invoice['payments'] = $this->purchaseOrder->getPayments((int) $invoice['invoice_id']);
            $invoices[]          = $invoice;
        }

        return view('receivings/purchase_order_view', [
            'order'      => $order,
            'items'      => $this->purchaseOrder->getItems($purchaseOrderId),
            'revisions'  => $this->purchaseOrder->getRevisions($purchaseOrderId),
            'quotations' => $this->purchaseOrder->getQuotations($purchaseOrderId),
            'invoices'   => $invoices,
            'receivings' => $this->purchaseOrder->getReceivings($purchaseOrderId),
            'events'     => $this->purchaseOrder->getEvents($purchaseOrderId),
            'suppliers'  => $this->supplier->get_all()->getResult(),
            'projects'   => $this->project->where('deleted', 0)->orderBy('project_name')->findAll(),
            'budget'     => $this->purchaseOrder->getProjectBudgetStatus(
                $order->project_id === null ? null : (int) $order->project_id,
                (float) $order->total,
                $purchaseOrderId,
            ),
            'canManage'  => $canManage,
            'canApprove' => $canManage && (int) $order->created_by !== $personId,
            'canEdit'    => in_array($order->status, ['draft', 'rejected'], true)
                && ($canManage || (int) $order->created_by === $personId),
            'canReceive' => in_array($order->status, ['approved', 'sent_to_supplier', 'partially_received'], true),
            'success'    => $this->session->getFlashdata('success'),
            'error'      => $this->session->getFlashdata('error'),
        ]);
    }

    public function getEdit(int $purchaseOrderId): RedirectResponse|string
    {
        $order = $this->purchaseOrder->getOrderDetails($purchaseOrderId);
        if ($order === null || ! $this->isAllowedOrder($order)
                            || ! in_array($order->status, ['draft', 'rejected'], true)) {
            return $this->failure('Receivings.purchase_order_not_editable');
        }

        return view('receivings/purchase_order_edit', [
            'order'     => $order,
            'items'     => $this->purchaseOrder->getItems($purchaseOrderId),
            'locations' => $this->stockLocation->get_allowed_locations('receivings'),
            'projects'  => $this->project->where('deleted', 0)->orderBy('project_name')->findAll(),
            'canManage' => $this->employee->has_grant('employees', (int) $this->session->get('person_id')),
            'success'   => $this->session->getFlashdata('success'),
            'error'     => $this->session->getFlashdata('error'),
        ]);
    }

    public function postSave(int $purchaseOrderId = -1): RedirectResponse
    {
        $order = $this->purchaseOrder->getOrder($purchaseOrderId);
        if ($order === null || ! $this->isAllowedOrder($order)
                            || ! in_array($order->status, ['draft', 'rejected'], true)) {
            return $this->failure('Receivings.purchase_order_not_editable');
        }

        $items = $this->request->getPost('items');
        $items = is_array($items) ? $items : [];
        $data  = [
            'supplier_reference'   => $this->request->getPost('supplier_reference', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
            'payment_terms'        => $this->request->getPost('payment_terms', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
            'delivery_location_id' => $this->request->getPost('delivery_location_id', FILTER_SANITIZE_NUMBER_INT),
            'expected_date'        => $this->request->getPost('expected_date', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
            'shipping_cost'        => $this->request->getPost('shipping_cost', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION),
            'discount'             => $this->request->getPost('discount', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION),
            'discount_type'        => $this->request->getPost('discount_type', FILTER_SANITIZE_NUMBER_INT),
            'tax'                  => $this->request->getPost('tax', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION),
            'project_id'           => $this->request->getPost('project_id', FILTER_SANITIZE_NUMBER_INT),
            'comment'              => $this->request->getPost('comment', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
        ];

        if (! $this->purchaseOrder->updateDraft($purchaseOrderId, $data, $items, (int) $this->session->get('person_id'))) {
            return $this->failure('Receivings.purchase_order_save_failed');
        }

        $this->saveAttachment($purchaseOrderId);
        $this->session->setFlashdata('success', lang('Receivings.purchase_order_updated'));

        return redirect()->to('purchase_orders/view/' . $purchaseOrderId);
    }

    public function postAddItem(int $purchaseOrderId): RedirectResponse
    {
        $order         = $this->purchaseOrder->getOrder($purchaseOrderId);
        $itemInput     = trim((string) $this->request->getPost('item', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $item          = $itemInput === '' ? null : model(Item::class)->get_info_by_id_or_number($itemInput);
        $quantity      = (float) parse_quantity($this->request->getPost('quantity', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $unitCostInput = $this->request->getPost('unit_cost', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
        $unitCost      = $unitCostInput === null || $unitCostInput === '' ? (float) ($item->cost_price ?? 0) : (float) $unitCostInput;

        if ($order === null || ! $this->isAllowedOrder($order) || empty($item)
                            || ! $this->purchaseOrder->addItem($purchaseOrderId, (int) $item->item_id, $quantity, $unitCost, (int) $this->session->get('person_id'))) {
            return $this->failure('Receivings.purchase_order_item_add_failed');
        }

        $this->session->setFlashdata('success', lang('Receivings.purchase_order_item_added'));

        return redirect()->to('purchase_orders/edit/' . $purchaseOrderId);
    }

    public function postRemoveItem(int $purchaseOrderId, int $itemId): RedirectResponse
    {
        $order = $this->purchaseOrder->getOrder($purchaseOrderId);
        if ($order === null || ! $this->isAllowedOrder($order)
                            || ! $this->purchaseOrder->removeItem($purchaseOrderId, $itemId, (int) $this->session->get('person_id'))) {
            return $this->failure('Receivings.purchase_order_item_remove_failed');
        }

        $this->session->setFlashdata('success', lang('Receivings.purchase_order_item_removed'));

        return redirect()->to('purchase_orders/edit/' . $purchaseOrderId);
    }

    public function postSubmit(int $purchaseOrderId): RedirectResponse
    {
        $order = $this->purchaseOrder->getOrder($purchaseOrderId);
        if ($order === null || ! $this->isAllowedOrder($order)
                            || ! $this->purchaseOrder->submitForApproval($purchaseOrderId, (int) $this->session->get('person_id'))) {
            return $this->failure('Receivings.purchase_order_action_failed');
        }

        $this->session->setFlashdata('success', lang('Receivings.purchase_order_submitted'));

        return redirect()->to('purchase_orders/view/' . $purchaseOrderId);
    }

    public function postApprove(int $purchaseOrderId): RedirectResponse
    {
        $employeeId     = (int) $this->session->get('person_id');
        $reason         = trim((string) $this->request->getPost('reason', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $overrideBudget = $this->request->getPost('override_budget') === '1';
        $order          = $this->purchaseOrder->getOrder($purchaseOrderId);

        if (! $this->employee->has_grant('employees', $employeeId)
            || $order === null
            || ! $this->isAllowedOrder($order)
            || ! $this->purchaseOrder->approve($purchaseOrderId, $employeeId, $reason, $overrideBudget)) {
            return $this->failure('Receivings.purchase_order_approval_failed');
        }

        $this->session->setFlashdata('success', lang('Receivings.purchase_order_approved'));

        return redirect()->to('purchase_orders/view/' . $purchaseOrderId);
    }

    public function postReject(int $purchaseOrderId): RedirectResponse
    {
        $employeeId = (int) $this->session->get('person_id');
        $reason     = trim((string) $this->request->getPost('reason', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $order      = $this->purchaseOrder->getOrder($purchaseOrderId);

        if (! $this->employee->has_grant('employees', $employeeId)
            || $order === null
            || ! $this->isAllowedOrder($order)
            || ! $this->purchaseOrder->reject($purchaseOrderId, $employeeId, $reason)) {
            return $this->failure('Receivings.purchase_order_reject_failed');
        }

        $this->session->setFlashdata('success', lang('Receivings.purchase_order_rejected'));

        return redirect()->to('purchase_orders/view/' . $purchaseOrderId);
    }

    public function postSend(int $purchaseOrderId): RedirectResponse
    {
        $employeeId = (int) $this->session->get('person_id');
        $order      = $this->purchaseOrder->getOrder($purchaseOrderId);
        if (! $this->employee->has_grant('employees', $employeeId)
            || $order === null
            || ! $this->isAllowedOrder($order)
            || ! $this->purchaseOrder->sendToSupplier($purchaseOrderId, $employeeId)) {
            return $this->failure('Receivings.purchase_order_send_failed');
        }

        $this->session->setFlashdata('success', lang('Receivings.purchase_order_sent'));

        return redirect()->to('purchase_orders/view/' . $purchaseOrderId);
    }

    public function postClose(int $purchaseOrderId): RedirectResponse
    {
        $employeeId = (int) $this->session->get('person_id');
        $order      = $this->purchaseOrder->getOrder($purchaseOrderId);
        if (! $this->employee->has_grant('employees', $employeeId)
            || $order === null
            || ! $this->isAllowedOrder($order)
            || ! $this->purchaseOrder->close($purchaseOrderId, $employeeId)) {
            return $this->failure('Receivings.purchase_order_close_failed');
        }

        $this->session->setFlashdata('success', lang('Receivings.purchase_order_closed'));

        return redirect()->to('purchase_orders/view/' . $purchaseOrderId);
    }

    public function postCancel(int $purchaseOrderId): RedirectResponse
    {
        $employeeId = (int) $this->session->get('person_id');
        $reason     = trim((string) $this->request->getPost('reason', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $order      = $this->purchaseOrder->getOrder($purchaseOrderId);
        $canCancel  = $this->employee->has_grant('employees', $employeeId)
            || ($order !== null && (int) $order->created_by === $employeeId);

        if (! $canCancel
            || $order === null
            || ! $this->isAllowedOrder($order)
            || ! $this->purchaseOrder->cancel($purchaseOrderId, $employeeId, $reason)) {
            return $this->failure('Receivings.purchase_order_cancel_failed');
        }

        $this->session->setFlashdata('success', lang('Receivings.purchase_order_cancelled'));

        return redirect()->to('purchase_orders/view/' . $purchaseOrderId);
    }

    public function postReceive(int $purchaseOrderId): RedirectResponse
    {
        $order = $this->purchaseOrder->getOrder($purchaseOrderId);
        if ($order === null
            || ! in_array($order->status, ['approved', 'sent_to_supplier', 'partially_received'], true)
            || ! $this->stockLocation->is_allowed_location((int) $order->location_id, 'receivings')) {
            return $this->failure('Receivings.purchase_order_receipt_invalid');
        }

        $scanned = $this->request->getPost('scanned_quantity');
        if ($scanned !== null && ! is_array($scanned)) {
            return redirect()->to('purchase_orders/view/' . $purchaseOrderId)->with('error', 'Enter valid quantities to receive.');
        }
        $receiptItems = [];

        foreach ($this->purchaseOrder->getItems($purchaseOrderId) as $item) {
            $remaining = max(0, (float) $item['ordered_quantity'] - (float) $item['received_quantity']);
            $quantity  = $scanned === null ? $remaining : ($scanned[$item['item_id']] ?? 0);
            if (! is_numeric($quantity) || (float) $quantity < 0 || (float) $quantity > $remaining) {
                return redirect()->to('purchase_orders/view/' . $purchaseOrderId)->with('error', 'A scanned quantity exceeds the outstanding order.');
            }
            if ((float) $quantity > 0) {
                $receiptItems[] = [$item, (float) $quantity];
            }
        }
        if ($receiptItems === []) {
            return redirect()->to('purchase_orders/view/' . $purchaseOrderId)->with('error', 'Enter at least one quantity to receive.');
        }

        $this->receivingLib->clear_all();
        $this->receivingLib->set_supplier((int) $order->supplier_id);
        $this->receivingLib->set_mode('receive');
        $this->receivingLib->set_stock_source((int) $order->location_id);
        $this->receivingLib->setPurchaseOrderId($purchaseOrderId);
        $this->receivingLib->set_reference($order->order_number);
        $this->receivingLib->set_comment(trim((string) $order->comment . ' ' . lang('Receivings.purchase_order_reference') . ': ' . $order->order_number));

        foreach ($receiptItems as [$item, $quantity]) {
            if (! $this->receivingLib->add_item(
                (string) $item['item_id'],
                $quantity,
                (int) $order->location_id,
                0,
                PERCENT,
                (float) $item['unit_cost'],
                null,
                null,
                1,
            )) {
                $this->receivingLib->clear_all();

                return redirect()->to('purchase_orders/view/' . $purchaseOrderId)->with('error', 'A product could not be added to the receipt.');
            }
        }

        return redirect()->to('receivings');
    }

    public function postRequestQuote(int $purchaseOrderId): RedirectResponse
    {
        $order      = $this->purchaseOrder->getOrder($purchaseOrderId);
        $supplierId = (int) $this->request->getPost('supplier_id', FILTER_SANITIZE_NUMBER_INT);
        $notes      = $this->request->getPost('notes', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        if ($order === null || ! $this->isAllowedOrder($order)
                            || $this->purchaseOrder->requestQuotation($purchaseOrderId, $supplierId, (int) $this->session->get('person_id'), is_string($notes) ? $notes : null) < 1) {
            return $this->failure('Receivings.purchase_order_action_failed');
        }

        $this->session->setFlashdata('success', lang('Receivings.purchase_order_quote_requested'));

        return redirect()->to('purchase_orders/view/' . $purchaseOrderId);
    }

    public function postSaveQuote(int $quotationId): RedirectResponse
    {
        $quotation = $this->purchaseOrder->getQuotation($quotationId);
        $order     = $quotation === null ? null : $this->purchaseOrder->getOrder((int) $quotation->purchase_order_id);
        if ($order === null || ! $this->isAllowedOrder($order)) {
            return $this->failure('Receivings.purchase_order_action_failed');
        }

        $validUntil = $this->request->getPost('valid_until', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $leadTime   = $this->request->getPost('lead_time_days', FILTER_SANITIZE_NUMBER_INT);
        if (! $this->purchaseOrder->saveQuotation(
            $quotationId,
            (float) $this->request->getPost('amount', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION),
            $this->request->getPost('supplier_reference', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
            is_string($validUntil) ? $validUntil : null,
            $leadTime === null || $leadTime === '' ? null : (int) $leadTime,
            $this->request->getPost('notes', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
            (int) $this->session->get('person_id'),
        )) {
            return $this->failure('Receivings.purchase_order_action_failed');
        }

        $this->session->setFlashdata('success', lang('Receivings.purchase_order_quote_saved'));

        return redirect()->to('purchase_orders/view/' . (int) $quotation->purchase_order_id);
    }

    public function postSelectQuote(int $quotationId): RedirectResponse
    {
        $employeeId = (int) $this->session->get('person_id');
        $quotation  = $this->purchaseOrder->getQuotation($quotationId);
        $order      = $quotation === null ? null : $this->purchaseOrder->getOrder((int) $quotation->purchase_order_id);
        if (! $this->employee->has_grant('employees', $employeeId)
            || $order === null
            || ! $this->isAllowedOrder($order)
            || ! $this->purchaseOrder->selectQuotation($quotationId, $employeeId)) {
            return $this->failure('Receivings.purchase_order_action_failed');
        }

        $this->session->setFlashdata('success', lang('Receivings.purchase_order_quote_selected'));

        return redirect()->to('purchase_orders/view/' . (int) $quotation->purchase_order_id);
    }

    public function postRejectQuote(int $quotationId): RedirectResponse
    {
        $quotation = $this->purchaseOrder->getQuotation($quotationId);
        $order     = $quotation === null ? null : $this->purchaseOrder->getOrder((int) $quotation->purchase_order_id);
        if ($order === null || ! $this->isAllowedOrder($order)
                            || ! $this->purchaseOrder->rejectQuotation($quotationId, (int) $this->session->get('person_id'))) {
            return $this->failure('Receivings.purchase_order_action_failed');
        }

        $this->session->setFlashdata('success', lang('Receivings.purchase_order_quote_rejected'));

        return redirect()->to('purchase_orders/view/' . (int) $quotation->purchase_order_id);
    }

    public function postAddInvoice(int $purchaseOrderId): RedirectResponse
    {
        $order = $this->purchaseOrder->getOrder($purchaseOrderId);
        if ($order === null || ! $this->isAllowedOrder($order)) {
            return $this->failure('Receivings.purchase_order_invoice_failed');
        }

        $invoiceDate = $this->request->getPost('invoice_date', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $supplierId  = (int) $this->request->getPost('supplier_id', FILTER_SANITIZE_NUMBER_INT);
        $invoiceId   = $this->purchaseOrder->addInvoice(
            $purchaseOrderId,
            $supplierId > 0 ? $supplierId : (int) $order->supplier_id,
            (string) $this->request->getPost('invoice_number', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
            is_string($invoiceDate) ? $invoiceDate : '',
            (float) $this->request->getPost('invoice_amount', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION),
            (int) $this->session->get('person_id'),
            $this->request->getPost('notes', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
        );
        if ($invoiceId < 1) {
            return $this->failure('Receivings.purchase_order_invoice_failed');
        }

        $this->session->setFlashdata('success', lang('Receivings.purchase_order_invoice_added'));

        return redirect()->to('purchase_orders/view/' . $purchaseOrderId);
    }

    public function postMatchInvoice(int $invoiceId): RedirectResponse
    {
        $invoice = $this->purchaseOrder->getInvoice($invoiceId);
        $order   = $invoice === null ? null : $this->purchaseOrder->getOrder((int) $invoice->purchase_order_id);
        if ($order === null || ! $this->isAllowedOrder($order)
                            || ! $this->purchaseOrder->matchInvoice($invoiceId, (int) $this->session->get('person_id'))) {
            return $this->failure('Receivings.purchase_order_invoice_match_failed');
        }

        $this->session->setFlashdata('success', lang('Receivings.purchase_order_invoice_matched'));

        return redirect()->to('purchase_orders/view/' . (int) $invoice->purchase_order_id);
    }

    public function postAddPayment(int $invoiceId): RedirectResponse
    {
        $invoice     = $this->purchaseOrder->getInvoice($invoiceId);
        $order       = $invoice === null ? null : $this->purchaseOrder->getOrder((int) $invoice->purchase_order_id);
        $paymentDate = $this->request->getPost('payment_date', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        if ($order === null || ! $this->isAllowedOrder($order) || ! $this->purchaseOrder->addPayment(
            $invoiceId,
            (float) $this->request->getPost('amount', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION),
            is_string($paymentDate) ? $paymentDate : '',
            $this->request->getPost('payment_method', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
            $this->request->getPost('reference', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
            (int) $this->session->get('person_id'),
        )) {
            return $this->failure('Receivings.purchase_order_payment_failed');
        }

        $this->session->setFlashdata('success', lang('Receivings.purchase_order_payment_added'));

        return redirect()->to('purchase_orders/view/' . (int) $invoice->purchase_order_id);
    }

    public function postAllocateLandedCost(int $purchaseOrderId): RedirectResponse
    {
        $order = $this->purchaseOrder->getOrder($purchaseOrderId);
        if ($order === null || ! $this->isAllowedOrder($order)) {
            return $this->failure('Receivings.purchase_order_action_failed');
        }

        $shippingCost  = (float) $this->request->getPost('shipping_cost', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
        $customsDuty   = (float) $this->request->getPost('customs_duty', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
        $insuranceCost = (float) $this->request->getPost('insurance_cost', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
        $handlingCost  = (float) $this->request->getPost('handling_cost', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
        $method        = (string) $this->request->getPost('allocation_method', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $updateItems   = $this->request->getPost('update_item_cost') === '1';

        if (! $this->purchaseOrder->allocateLandedCost(
            $purchaseOrderId,
            $shippingCost,
            $customsDuty,
            $insuranceCost,
            $handlingCost,
            $method ?: 'value',
            (int) $this->session->get('person_id'),
            $updateItems,
        )) {
            return $this->failure('Receivings.purchase_order_action_failed');
        }

        $this->session->setFlashdata('success', lang('Receivings.purchase_order_updated'));

        return redirect()->to('purchase_orders/view/' . $purchaseOrderId);
    }

    public function getPdf(int $purchaseOrderId): RedirectResponse|ResponseInterface
    {
        $order = $this->purchaseOrder->getOrderDetails($purchaseOrderId);
        if ($order === null || ! $this->isAllowedOrder($order)) {
            return $this->failure('Receivings.purchase_order_invalid');
        }

        helper('dompdf');
        $html = view('receivings/purchase_order_pdf', [
            'order' => $order,
            'items' => $this->purchaseOrder->getItems($purchaseOrderId),
        ]);

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $order->order_number . '.pdf"')
            ->setBody(create_pdf($html));
    }

    public function getAttachment(int $purchaseOrderId): RedirectResponse|ResponseInterface
    {
        $order = $this->purchaseOrder->getOrder($purchaseOrderId);
        if ($order === null || ! $this->isAllowedOrder($order) || empty($order->attachment)) {
            return $this->failure('Receivings.purchase_order_attachment_failed');
        }

        $filename = basename((string) $order->attachment);
        $path     = FCPATH . 'uploads/purchase_orders/' . $filename;
        if (! is_file($path)) {
            return $this->failure('Receivings.purchase_order_attachment_failed');
        }

        return $this->response->download($path, null);
    }

    private function saveAttachment(int $purchaseOrderId): void
    {
        $file = $this->request->getFile('attachment');
        if ($file === null || ! $file->isValid() || $file->hasMoved()) {
            return;
        }

        $extension = strtolower((string) $file->getClientExtension());
        if (! in_array($extension, ['pdf', 'png', 'jpg', 'jpeg', 'doc', 'docx', 'xls', 'xlsx', 'txt', 'csv', 'zip'], true)
            || $file->getSize() > 5 * 1024 * 1024) {
            return;
        }

        $directory = FCPATH . 'uploads/purchase_orders/';
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $filename = 'PO-' . $purchaseOrderId . '-' . time() . '.' . $extension;
        $file->move($directory, $filename);
        $this->purchaseOrder->updateAttachment($purchaseOrderId, $filename);
    }

    private function isAllowedOrder(object $order): bool
    {
        return $order->location_id !== null
            && $this->stockLocation->is_allowed_location((int) $order->location_id, 'receivings');
    }

    private function permittedLocationIds(): array
    {
        return array_map('intval', array_keys($this->stockLocation->get_allowed_locations('receivings')));
    }

    private function failure(string $langKey): RedirectResponse
    {
        $this->session->setFlashdata('error', lang($langKey));

        return redirect()->to('purchase_orders');
    }
}
