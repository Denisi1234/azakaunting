<?php

namespace App\Controllers;

use App\Models\Item;
use App\Models\Stock_location;
use App\Models\Stock_picking;
use CodeIgniter\Database\RawSql;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use Config\Database;

class Inventory extends Secure_Controller
{
    public function __construct()
    {
        parent::__construct('items');
    }

    public function getIndex(): string
    {
        $db  = Database::connect();
        $now = date('Y-m-d H:i:s');

        $counts = [
            'receipts'   => ['to_process' => 0, 'late' => 0],
            'deliveries' => ['to_process' => 0, 'late' => 0],
            'internal'   => ['to_process' => 0, 'late' => 0],
        ];

        if ($db->tableExists('stock_pickings')) {
            $rows = model(Stock_picking::class)->workspaceQuery()
                ->select('operation_type, status, scheduled_date')
                ->whereIn('status', ['draft', 'ready'])
                ->get()
                ->getResultArray();

            foreach ($rows as $row) {
                $op = $row['operation_type'];
                if (! isset($counts[$op])) {
                    continue;
                }
                $counts[$op]['to_process']++;
                if ($row['scheduled_date'] < $now) {
                    $counts[$op]['late']++;
                }
            }
        }

        $cards = [
            [
                'title'         => 'Receipts',
                'url'           => site_url('inventory/operations/receipts'),
                'new'           => site_url('inventory/transfer/0?type=receipts'),
                'reporting_url' => site_url('inventory/reporting/moves'),
                'config_url'    => site_url('inventory/config/operation_types'),
                'to_process'    => $counts['receipts']['to_process'],
                'late'          => $counts['receipts']['late'],
                'bars'          => [38, 18, 74, 30, 28, 62],
            ],
            [
                'title'         => 'Delivery Orders',
                'url'           => site_url('inventory/operations/deliveries'),
                'new'           => site_url('inventory/transfer/0?type=deliveries'),
                'reporting_url' => site_url('inventory/reporting/moves'),
                'config_url'    => site_url('inventory/config/operation_types'),
                'to_process'    => $counts['deliveries']['to_process'],
                'late'          => $counts['deliveries']['late'],
                'bars'          => [18, 28, 56, 66, 66, 74],
            ],
            [
                'title'         => 'Internal Transfers',
                'url'           => site_url('inventory/operations/internal'),
                'new'           => site_url('inventory/transfer/0?type=internal'),
                'reporting_url' => site_url('inventory/reporting/moves'),
                'config_url'    => site_url('inventory/config/warehouses'),
                'to_process'    => $counts['internal']['to_process'],
                'late'          => $counts['internal']['late'],
                'bars'          => [26, 48, 34, 62, 44, 52],
            ],
        ];

        return view('inventory/overview', [
            'cards' => $cards,
        ]);
    }

    public function getOperations(string $type = 'receipts'): string
    {
        $db       = Database::connect();
        $viewType = (string) ($this->request->getGet('view') ?: 'list');
        $allowed  = ['receipts', 'deliveries', 'internal'];
        $type     = in_array($type, $allowed, true) ? $type : 'receipts';

        $titles = [
            'receipts'   => 'Receipts',
            'deliveries' => 'Delivery Orders',
            'internal'   => 'Internal Transfers',
        ];

        $rows = [];
        if ($db->tableExists('stock_pickings')) {
            $rows = model(Stock_picking::class)->workspaceQuery()
                ->orderBy('is_urgent', 'DESC')
                ->orderBy('picking_id', 'DESC')
                ->where('operation_type', $type)
                ->limit(100)
                ->get()
                ->getResultArray();
        }

        return view('inventory/operations', [
            'type'     => $type,
            'title'    => $titles[$type],
            'newUrl'   => site_url("inventory/transfer/0?type={$type}"),
            'viewType' => $viewType,
            'rows'     => $rows,
        ]);
    }

    public function getTransfer(int $pickingId = 0): string
    {
        $pickingModel = model(Stock_picking::class);
        $type         = (string) ($this->request->getGet('type') ?: 'receipts');
        $picking      = $pickingId > 0 ? $pickingModel->findInWorkspace($pickingId) : null;

        if ($pickingId > 0 && $picking === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        if ($picking === null) {
            $picking = [
                'picking_id'      => 0,
                'reference'       => 'New',
                'operation_type'  => in_array($type, ['receipts', 'deliveries', 'internal'], true) ? $type : 'receipts',
                'partner_name'    => '',
                'location_id'     => model(Stock_location::class)->getDefaultLocationId() ?? 0,
                'scheduled_date'  => date('Y-m-d\TH:i'),
                'source_document' => '',
                'is_urgent'       => 0,
                'status'          => 'draft',
                'note'            => '',
            ];
        }

        $lines = $pickingId > 0 ? $pickingModel->getLines($pickingId) : [];
        $items = model(Item::class)->catalogQuery()
            ->select('item_id, name, item_number')
            ->where('deleted', 0)
            ->orderBy('name', 'ASC')
            ->limit(250)
            ->get()
            ->getResultArray();

        $locations = model(Stock_location::class)->getUndeletedAll()->getResultArray();

        return view('inventory/transfer_form', [
            'picking'   => $picking,
            'lines'     => $lines,
            'items'     => $items,
            'locations' => $locations,
        ]);
    }

    public function postTransferSave(): RedirectResponse
    {
        $db = Database::connect();
        $pickingModel = model(Stock_picking::class);
        $pickingId    = (int) $this->request->getPost('picking_id');
        $opType       = (string) ($this->request->getPost('operation_type') ?: 'receipts');
        $action       = (string) ($this->request->getPost('workflow_action') ?: 'save');
        $userId       = (int) $this->session->get('person_id');

        $locationId = (int) $this->request->getPost('location_id');
        if (! model(Stock_location::class)->is_allowed_location($locationId)) {
            throw PageNotFoundException::forPageNotFound();
        }
        if (! in_array($opType, ['receipts', 'deliveries', 'internal'], true)
            || ! in_array($action, ['save', 'mark_todo', 'validate', 'cancel'], true)
        ) {
            return redirect()->to('inventory/operations/receipts');
        }

        $data = [
            'operation_type'  => $opType,
            'partner_name'    => trim((string) $this->request->getPost('partner_name')),
            'location_id'     => $locationId,
            'scheduled_date'  => str_replace('T', ' ', (string) ($this->request->getPost('scheduled_date') ?: date('Y-m-d H:i:s'))),
            'source_document' => trim((string) $this->request->getPost('source_document')),
            'is_urgent'       => $this->request->getPost('is_urgent') ? 1 : 0,
            'note'            => trim((string) $this->request->getPost('note')),
        ];

        $itemIds = (array) $this->request->getPost('line_item_id');
        $demands = (array) $this->request->getPost('line_demand_qty');
        $dones   = (array) $this->request->getPost('line_done_qty');

        $lines = [];

        foreach ($itemIds as $idx => $itemId) {
            if ((int) $itemId <= 0) {
                continue;
            }
            if (! model(Item::class)->hasCatalogItem((int) $itemId)) {
                throw PageNotFoundException::forPageNotFound();
            }
            $lines[] = [
                'item_id'    => (int) $itemId,
                'demand_qty' => (float) ($demands[$idx] ?? 0),
                'done_qty'   => (float) ($dones[$idx] ?? 0),
            ];
        }
        $originalId = $pickingId;
        $db->transStart();
        if ($pickingId > 0) {
            $current = $pickingModel->findInWorkspace($pickingId, forUpdate: true);
            if ($current === null || ! in_array($current['status'], ['draft', 'ready'], true)) {
                $db->transRollback();

                throw PageNotFoundException::forPageNotFound();
            }
            $saved = $pickingModel->update($pickingId, $data);
        } else {
            $data['reference'] = $pickingModel->generateReference($opType);
            $data['status'] = 'draft';
            $data['created_by'] = $userId;
            $pickingId = (int) $pickingModel->insert($data, true);
            $saved = $pickingId > 0;
        }
        $saved = $saved && $pickingModel->replaceLines($pickingId, $lines);
        if ($saved) {
            $saved = match ($action) {
                'mark_todo' => $pickingModel->update($pickingId, ['status' => 'ready']),
                'validate' => $lines !== [] && $pickingModel->validatePicking($pickingId, $userId),
                'cancel' => $pickingModel->update($pickingId, ['status' => 'cancelled']),
                default => true,
            };
        }
        if (! $saved) {
            $db->transRollback();
        }
        if (! $saved || ! $db->transComplete()) {
            $this->session->setFlashdata('error', $opType === 'internal' && $action === 'validate'
                ? 'Use Stock Transfers to post an internal stock movement.'
                : 'Could not save this stock operation. Check the location, quantities and available stock.');

            return redirect()->to("inventory/transfer/{$originalId}?type={$opType}");
        }

        return redirect()->to("inventory/transfer/{$pickingId}");
    }

    public function getPhysicalInventory(): string
    {
        $locationIds = $this->inventoryLocationIds();
        $rows = model(Item::class)->catalogQuery('i')
            ->select('i.item_id, i.name, i.item_number, i.category, q.quantity AS on_hand, q.location_id, l.location_name')
            ->join('item_quantities AS q', 'q.item_id = i.item_id')
            ->join('stock_locations AS l', 'l.location_id = q.location_id')
            ->whereIn('q.location_id', $locationIds)
            ->where('i.deleted', 0)
            ->orderBy('i.name', 'ASC')
            ->limit(200)
            ->get()
            ->getResultArray();

        return view('inventory/physical_inventory', [
            'rows' => $rows,
        ]);
    }

    public function postPhysicalInventoryApply(): RedirectResponse
    {
        $db         = Database::connect();
        $picking    = model(Stock_picking::class);
        $itemId     = (int) $this->request->getPost('item_id');
        $locationId = (int) $this->request->getPost('location_id');
        $countedQty = (float) $this->request->getPost('counted_qty');

        if ($itemId <= 0 || ! model(Item::class)->hasCatalogItem($itemId)
            || ! model(Stock_location::class)->is_allowed_location($locationId)
        ) {
            return redirect()->to('inventory/physical_inventory');
        }

        $userId     = (int) $this->session->get('person_id');

        $qtyRow = $db->table('item_quantities')
            ->where('item_id', $itemId)
            ->where('location_id', $locationId)
            ->get()
            ->getRowArray();

        $theoretical = (float) ($qtyRow['quantity'] ?? 0);
        $diff        = $countedQty - $theoretical;

        if ($itemId > 0 && abs($diff) > 0.0001) {
            if (! $picking->applyStockDelta($itemId, $locationId, $diff, $userId, 'Physical Inventory Adjustment')) {
                return redirect()->to('inventory/physical_inventory');
            }
            $db->table('stock_adjustments')->insert([
                'item_id'         => $itemId,
                'location_id'     => $locationId,
                'theoretical_qty' => $theoretical,
                'counted_qty'     => $countedQty,
                'difference_qty'  => $diff,
                'status'          => 'applied',
                'created_by'      => $userId,
                'created_at'      => date('Y-m-d H:i:s'),
            ]);
        }

        return redirect()->to(site_url('inventory/physical_inventory'));
    }

    public function postPhysicalInventoryApplyAll(): RedirectResponse
    {
        $db       = Database::connect();
        $picking  = model(Stock_picking::class);
        $userId   = (int) $this->session->get('person_id');
        $itemIds  = (array) $this->request->getPost('item_id');
        $locIds   = (array) $this->request->getPost('location_id');
        $counteds = (array) $this->request->getPost('counted_qty');

        foreach ($itemIds as $idx => $rawItemId) {
            $itemId     = (int) $rawItemId;
            $locationId = (int) ($locIds[$idx] ?? 0);
            $countedQty = (float) ($counteds[$idx] ?? 0);

            if ($itemId <= 0 || ! model(Item::class)->hasCatalogItem($itemId)
                || ! model(Stock_location::class)->is_allowed_location($locationId)
            ) {
                continue;
            }

            $qtyRow = $db->table('item_quantities')
                ->where('item_id', $itemId)
                ->where('location_id', $locationId)
                ->get()
                ->getRowArray();

            $theoretical = (float) ($qtyRow['quantity'] ?? 0);
            $diff        = $countedQty - $theoretical;

            if (abs($diff) > 0.0001) {
                if (! $picking->applyStockDelta($itemId, $locationId, $diff, $userId, 'Physical Inventory Adjustment')) {
                    continue;
                }
                $db->table('stock_adjustments')->insert([
                    'item_id'         => $itemId,
                    'location_id'     => $locationId,
                    'theoretical_qty' => $theoretical,
                    'counted_qty'     => $countedQty,
                    'difference_qty'  => $diff,
                    'status'          => 'applied',
                    'created_by'      => $userId,
                    'created_at'      => date('Y-m-d H:i:s'),
                ]);
            }
        }

        return redirect()->to(site_url('inventory/physical_inventory'));
    }

    public function getScrap(): string
    {
        $db     = Database::connect();
        $scraps = [];
        if ($db->tableExists('stock_scraps')) {
            $locationIds = $this->inventoryLocationIds();
            $scraps      = model(Item::class)->catalogQuery('i')
                ->select('s.*, i.name AS item_name, COALESCE(l.location_name, "WH/Stock") AS location_name')
                ->join('stock_scraps AS s', 's.item_id = i.item_id')
                ->whereIn('s.location_id', $locationIds)
                ->join('stock_locations AS l', 'l.location_id = s.location_id', 'left')
                ->orderBy('s.scrap_id', 'DESC')
                ->limit(100)
                ->get()
                ->getResultArray();
        }

        $items = model(Item::class)->catalogQuery()
            ->select('item_id, name, item_number')
            ->where('deleted', 0)
            ->orderBy('name', 'ASC')
            ->limit(200)
            ->get()
            ->getResultArray();

        $locations = model(Stock_location::class)->getUndeletedAll()->getResultArray();

        return view('inventory/scrap', [
            'scraps'    => $scraps,
            'items'     => $items,
            'locations' => $locations,
        ]);
    }

    public function postScrapSave(): RedirectResponse
    {
        $db         = Database::connect();
        $picking    = model(Stock_picking::class);
        $itemId     = (int) $this->request->getPost('item_id');
        $locationId = (int) $this->request->getPost('location_id');
        $qty        = (float) ($this->request->getPost('quantity') ?: 1);
        $reason     = trim((string) $this->request->getPost('reason'));
        $userId     = (int) $this->session->get('person_id');

        if ($itemId > 0 && $qty > 0 && model(Stock_location::class)->is_allowed_location($locationId)) {
            $db->transStart();
            $count = $db->table('stock_scraps')->countAllResults() + 1;
            $ref   = 'SP/' . str_pad((string) $count, 4, '0', STR_PAD_LEFT);

            $saved = $db->table('stock_scraps')->insert([
                'reference'   => $ref,
                'item_id'     => $itemId,
                'location_id' => $locationId,
                'quantity'    => $qty,
                'reason'      => $reason,
                'status'      => 'done',
                'created_by'  => $userId,
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
            if ($saved && $picking->applyStockDelta($itemId, $locationId, -$qty, $userId, $ref . ' - ' . $reason)) {
                $db->transComplete();
            } else {
                $db->transRollback();
            }
        }

        return redirect()->to(site_url('inventory/scrap'));
    }

    public function getReplenishment(): string
    {
        $quantityJoin = $this->inventoryQuantityJoin();
        $rows         = model(Item::class)->catalogQuery('i')
            ->select('i.item_id, i.name, i.reorder_level, COALESCE(q.quantity, 0) AS on_hand')
            ->join('item_quantities AS q', $quantityJoin, 'left')
            ->where('i.deleted', 0)
            ->where('COALESCE(q.quantity, 0) <= i.reorder_level')
            ->orderBy('i.name', 'ASC')
            ->limit(150)
            ->get()
            ->getResultArray();

        return view('inventory/replenishment', [
            'rows' => $rows,
        ]);
    }

    public function postReplenishmentOrder(): RedirectResponse
    {
        $pickingModel = model(Stock_picking::class);
        $itemId       = (int) $this->request->getPost('item_id');
        $qty          = (float) ($this->request->getPost('order_qty') ?: 1);
        $userId       = (int) $this->session->get('person_id');

        $locationId = model(Stock_location::class)->getDefaultLocationId();
        if ($locationId !== null && $itemId > 0 && $qty > 0 && model(Item::class)->hasCatalogItem($itemId)) {
            $pickingId = (int) $pickingModel->insert([
                'reference'       => $pickingModel->generateReference('receipts'),
                'operation_type'  => 'receipts',
                'partner_name'    => 'Replenishment',
                'location_id'     => $locationId,
                'scheduled_date'  => date('Y-m-d H:i:s'),
                'source_document' => 'Replenishment',
                'status'          => 'draft',
                'created_by'      => $userId,
            ], true);

            $pickingModel->replaceLines($pickingId, [[
                'item_id'    => $itemId,
                'demand_qty' => $qty,
                'done_qty'   => 0,
            ]]);

            return redirect()->to(site_url("inventory/transfer/{$pickingId}"));
        }

        return redirect()->to(site_url('inventory/replenishment'));
    }

    public function getReporting(string $section = 'stock'): string
    {
        $section    = in_array($section, ['stock', 'moves', 'analysis', 'returns'], true) ? $section : 'stock';
        $category   = (string) ($this->request->getGet('category') ?? '');
        $rows       = [];
        $categories = [];

        if ($section === 'moves') {
            $locationIds = $this->inventoryLocationIds();
            $rows        = model(Item::class)->catalogQuery('i')
                ->select('inv.trans_id, inv.trans_date, inv.trans_comment, inv.trans_inventory, i.name AS item_name, COALESCE(l.location_name, "WH/Stock") AS location_name')
                ->join('inventory AS inv', 'inv.trans_items = i.item_id')
                ->whereIn('inv.trans_location', $locationIds)
                ->join('stock_locations AS l', 'l.location_id = inv.trans_location', 'left')
                ->orderBy('inv.trans_id', 'DESC')
                ->limit(150)
                ->get()
                ->getResultArray();
        } elseif ($section === 'analysis') {
            $locationIds = $this->inventoryLocationIds();
            $rows        = model(Item::class)->catalogQuery('i')
                ->select('i.name AS item_name, COUNT(*) AS move_count, SUM(CASE WHEN inv.trans_inventory > 0 THEN inv.trans_inventory ELSE 0 END) AS qty_in, SUM(CASE WHEN inv.trans_inventory < 0 THEN ABS(inv.trans_inventory) ELSE 0 END) AS qty_out, SUM(inv.trans_inventory) AS net_qty')
                ->join('inventory AS inv', 'inv.trans_items = i.item_id')
                ->whereIn('inv.trans_location', $locationIds)
                ->groupBy('inv.trans_items, i.name')
                ->orderBy('i.name', 'ASC')
                ->limit(150)
                ->get()
                ->getResultArray();
        } elseif ($section === 'returns') {
            $locationIds = $this->inventoryLocationIds();
            $rows        = model(Item::class)->catalogQuery('i')
                ->select('inv.trans_id, inv.trans_date, inv.trans_comment, inv.trans_inventory, i.name AS item_name, COALESCE(l.location_name, "WH/Stock") AS location_name')
                ->join('inventory AS inv', 'inv.trans_items = i.item_id')
                ->whereIn('inv.trans_location', $locationIds)
                ->join('stock_locations AS l', 'l.location_id = inv.trans_location', 'left')
                ->like('inv.trans_comment', 'Return', 'both')
                ->orderBy('inv.trans_id', 'DESC')
                ->limit(100)
                ->get()
                ->getResultArray();
        } else {
            $categories = model(Item::class)->catalogQuery()
                ->select('category, COUNT(*) AS cnt')
                ->where('deleted', 0)
                ->where('category !=', '')
                ->groupBy('category')
                ->orderBy('category', 'ASC')
                ->get()
                ->getResultArray();

            $quantityJoin = $this->inventoryQuantityJoin();
            $builder      = model(Item::class)->catalogQuery('i')
                ->select('i.item_id, i.name, i.item_number, i.category, i.cost_price, COALESCE(q.quantity, 0) AS on_hand, COALESCE(l.location_name, "WH/Stock") AS location_name')
                ->join('item_quantities AS q', $quantityJoin, 'left')
                ->join('stock_locations AS l', 'l.location_id = q.location_id', 'left')
                ->where('i.deleted', 0);

            if ($category !== '') {
                $builder->where('i.category', $category);
            }

            $rows = $builder
                ->orderBy('i.name', 'ASC')
                ->limit(250)
                ->get()
                ->getResultArray();
        }

        return view('inventory/reporting', [
            'section'    => $section,
            'rows'       => $rows,
            'categories' => $categories,
            'category'   => $category,
        ]);
    }

    public function getConfiguration(string $section = 'warehouses'): string
    {
        $section = in_array($section, ['warehouses', 'operation_types', 'categories', 'settings'], true) ? $section : 'warehouses';
        $rows    = [];

        if ($section === 'settings') {
            $rows = [
                ['group' => 'Operations', 'title' => 'Transfers & Picking', 'description' => 'Manage Receipts, Delivery Orders, and Internal Transfers.', 'url' => site_url('inventory/operations/receipts')],
                ['group' => 'Operations', 'title' => 'Physical Inventory', 'description' => 'Run stock counts and apply inventory adjustments.', 'url' => site_url('inventory/physical_inventory')],
                ['group' => 'Warehouse', 'title' => 'Storage Locations', 'description' => 'Configure warehouses and stock locations.', 'url' => site_url('inventory/config/warehouses')],
                ['group' => 'Procurement', 'title' => 'Replenishment Rules', 'description' => 'Monitor low-stock items and create receipt orders.', 'url' => site_url('inventory/replenishment')],
            ];
        } elseif ($section === 'categories') {
            $rows = model(Item::class)->catalogQuery()
                ->select('category, COUNT(*) AS product_count')
                ->where('deleted', 0)
                ->where('category !=', '')
                ->groupBy('category')
                ->orderBy('category', 'ASC')
                ->get()
                ->getResultArray();
        } elseif ($section === 'operation_types') {
            $rows = [
                ['name' => 'Receipts', 'code' => 'WH/IN/', 'type' => 'Incoming', 'url' => site_url('inventory/operations/receipts')],
                ['name' => 'Delivery Orders', 'code' => 'WH/OUT/', 'type' => 'Outgoing', 'url' => site_url('inventory/operations/deliveries')],
                ['name' => 'Internal Transfers', 'code' => 'WH/INT/', 'type' => 'Internal', 'url' => site_url('inventory/operations/internal')],
            ];
        } else {
            $rows = model(Stock_location::class)->getUndeletedAll()->getResultArray();
        }

        return view('inventory/config', [
            'section' => $section,
            'rows'    => $rows,
        ]);
    }

    public function getProducts(): string
    {
        $viewType  = (string) ($this->request->getGet('view') ?: 'kanban');
        $stockType = $this->request->getGet('stock_type');
        $itemType  = $this->request->getGet('item_type');

        $quantityJoin = $this->inventoryQuantityJoin();
        $builder      = model(Item::class)->catalogQuery('i')
            ->select('i.item_id, i.name, i.item_number, i.category, i.unit_price, i.cost_price, i.pic_filename, i.stock_type, i.item_type, COALESCE(SUM(q.quantity), 0) AS on_hand')
            ->join('item_quantities AS q', $quantityJoin, 'left')
            ->where('i.deleted', 0);

        $pageTitle   = 'Products';
        $filterQuery = [];

        if ($stockType !== null && $stockType !== '') {
            $builder->where('i.stock_type', (string) $stockType);
            $filterQuery['stock_type'] = (string) $stockType;
            if ((string) $stockType === '1') {
                $pageTitle = 'Non-Inventory';
            }
        }

        if ($itemType !== null && $itemType !== '') {
            $builder->where('i.item_type', (string) $itemType);
            $filterQuery['item_type'] = (string) $itemType;
            if ((string) $itemType === '1') {
                $pageTitle = 'Services';
            }
        }

        $rows = $builder
            ->groupBy('i.item_id, i.name, i.item_number, i.category, i.unit_price, i.cost_price, i.pic_filename, i.stock_type, i.item_type')
            ->orderBy('i.name', 'ASC')
            ->limit(250)
            ->get()
            ->getResultArray();

        return view('inventory/products', [
            'viewType'    => $viewType === 'list' ? 'list' : 'kanban',
            'pageTitle'   => $pageTitle,
            'filterQuery' => $filterQuery,
            'rows'        => $rows,
        ]);
    }
    private function inventoryLocationIds(): array
    {
        $locations = array_keys(model(Stock_location::class)->get_allowed_locations('items'));

        return $locations === [] ? [0] : array_map('intval', $locations);
    }

    private function inventoryQuantityJoin(): RawSql
    {
        $locationIds = implode(',', $this->inventoryLocationIds());

        return new RawSql("q.item_id = i.item_id AND q.location_id IN ({$locationIds})");
    }
}
