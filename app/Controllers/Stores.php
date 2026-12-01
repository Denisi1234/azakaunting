<?php

namespace App\Controllers;

use App\Libraries\Sale_lib;
use App\Libraries\TenantContext;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use Throwable;

class Stores extends Secure_Controller
{
    private Sale_lib $saleLib;

    public function __construct()
    {
        parent::__construct('config');

        $this->saleLib = new Sale_lib();
    }

    public function getIndex(): string
    {
        $stores      = $this->loadStoresWithStats();
        $activeId    = TenantContext::getOrganizationId();
        $activeStore = '—';
        $totalItems  = 0;
        $totalSales  = 0;

        foreach ($stores as $store) {
            if ($store['organization_id'] === $activeId) {
                $activeStore = $store['name'];
            }
            $totalItems += $store['item_count'];
            $totalSales += $store['sale_count'];
        }

        return view('stores/index', [
            'controller_name' => 'stores',
            'stores'          => $stores,
            'active_store_id' => $activeId,
            'active_store'    => $activeStore,
            'total_stores'    => count($stores),
            'total_items'     => $totalItems,
            'total_sales'     => $totalSales,
        ]);
    }

    public function getList(): ResponseInterface
    {
        return $this->response->setJSON([
            'success' => true,
            'rows'    => $this->loadStoresWithStats(),
        ]);
    }

    public function postSave(int $data_item_id = NEW_ENTRY): false|ResponseInterface
    {
        $payload = $this->readPayload();
        $orgId   = (int) ($payload['organization_id'] ?? $data_item_id);
        $name    = trim((string) ($payload['name'] ?? ''));

        if ($name === '') {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'Store name is required.',
            ]);
        }

        $db = Database::connect();
        if (! $db->tableExists('organizations')) {
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'message' => 'Organizations table is not installed.',
            ]);
        }

        if ($orgId > 0) {
            $db->table('organizations')
                ->where('organization_id', $orgId)
                ->update([
                    'name'       => $name,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);

            return $this->response->setJSON([
                'success' => true,
                'message' => "Store \"{$name}\" updated.",
                'rows'    => $this->loadStoresWithStats(),
            ]);
        }

        $insertData = [
            'name'       => $name,
            'status'     => 'active',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        if ($db->fieldExists('base_currency_code', 'organizations')) {
            $insertData['base_currency_code'] = 'TZS';
        }
        if ($db->fieldExists('currency_symbol', 'organizations')) {
            $insertData['currency_symbol'] = 'TZS';
        }

        $db->table('organizations')->insert($insertData);
        $newOrgId = (int) $db->insertID();

        // Create a dedicated default stock location for this isolated store
        if ($newOrgId > 0 && $db->tableExists('stock_locations')) {
            $locData = [
                'location_name' => $name,
                'deleted'       => 0,
            ];
            if ($db->fieldExists('organization_id', 'stock_locations')) {
                $locData['organization_id'] = $newOrgId;
            }
            if ($db->fieldExists('is_default', 'stock_locations')) {
                $locData['is_default'] = 1;
            }
            if ($db->fieldExists('sort_order', 'stock_locations')) {
                $maxSort               = (int) ($db->table('stock_locations')->selectMax('sort_order')->get()->getRowArray()['sort_order'] ?? 0);
                $locData['sort_order'] = $maxSort + 1;
            }
            $db->table('stock_locations')->insert($locData);
            $newLocId = (int) $db->insertID();

            // Grant current employee access to the new store's location for items, sales, receivings
            if ($newLocId > 0) {
                $empId = (int) $this->session->get('person_id');
                $clean = preg_replace('/\s+/', '_', $name) ?? 'store';

                foreach (['items', 'sales', 'receivings'] as $mod) {
                    $permId = $mod . '_' . $clean . '_' . $newLocId;

                    try {
                        $db->table('permissions')->ignore(true)->insert([
                            'permission_id' => $permId,
                            'module_id'     => $mod,
                            'location_id'   => $newLocId,
                        ]);
                        if ($empId > 0) {
                            $db->table('grants')->ignore(true)->insert([
                                'permission_id' => $permId,
                                'person_id'     => $empId,
                                'menu_group'    => 'home',
                            ]);
                        }
                    } catch (Throwable) {
                    }
                }
            }
        }

        return $this->response->setJSON([
            'success' => true,
            'message' => "Isolated store \"{$name}\" created.",
            'rows'    => $this->loadStoresWithStats(),
        ]);
    }

    public function postSwitch(int $orgId): ResponseInterface
    {
        $db  = Database::connect();
        $org = $db->table('organizations')
            ->where('organization_id', $orgId)
            ->get()
            ->getRowArray();

        if ($org === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => 'Store not found.',
            ]);
        }

        // Switch tenant organization in session — isolates all modules immediately
        $this->session->set('organization_id', $orgId);
        TenantContext::setOrganizationId($orgId);

        // Clear active POS & Sales Terminal baskets so no items leak across stores
        $this->saleLib->clear_all();
        $this->session->remove('sales_terminal_basket');
        $this->session->remove('sales_terminal_held');

        // Point active stock location to this store's location if present
        if ($db->tableExists('stock_locations') && $db->fieldExists('organization_id', 'stock_locations')) {
            $loc = $db->table('stock_locations')
                ->where('organization_id', $orgId)
                ->where('deleted', 0)
                ->orderBy('location_id', 'ASC')
                ->get()
                ->getRowArray();
            if ($loc !== null) {
                $locId = (int) $loc['location_id'];
                $this->saleLib->set_sale_location($locId);
                $this->session->set('active_store_id', $locId);
            }
        }

        return $this->response->setJSON([
            'success' => true,
            'message' => 'Switched to "' . $org['name'] . '". All data is now isolated to this store.',
            'reload'  => true,
        ]);
    }

    public function postDelete(int $orgId = 0): ResponseInterface
    {
        $db     = Database::connect();
        $active = TenantContext::getOrganizationId();

        if ($orgId === $active) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'Cannot delete the currently active store. Switch to another store first.',
            ]);
        }

        $total = $db->table('organizations')->where('status', 'active')->countAllResults();
        if ($total <= 1) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'You must keep at least one active store.',
            ]);
        }

        $db->table('organizations')
            ->where('organization_id', $orgId)
            ->update([
                'status'     => 'suspended',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        return $this->response->setJSON([
            'success' => true,
            'message' => 'Store archived.',
            'rows'    => $this->loadStoresWithStats(),
        ]);
    }

    private function loadStoresWithStats(): array
    {
        $db       = Database::connect();
        $activeId = TenantContext::getOrganizationId();

        try {
            $orgs = $db->table('organizations')
                ->whereIn('status', ['active', 'trial'])
                ->orderBy('organization_id', 'ASC')
                ->get()
                ->getResultArray();
        } catch (Throwable) {
            return [];
        }

        $itemCounts = [];

        try {
            foreach ($db->table('items')->select('organization_id, COUNT(*) AS cnt')->where('deleted', 0)->groupBy('organization_id')->get()->getResultArray() as $r) {
                $itemCounts[(int) $r['organization_id']] = (int) $r['cnt'];
            }
        } catch (Throwable) {
        }

        $saleCounts = [];

        try {
            foreach ($db->table('sales')->select('organization_id, COUNT(*) AS cnt')->groupBy('organization_id')->get()->getResultArray() as $r) {
                $saleCounts[(int) $r['organization_id']] = (int) $r['cnt'];
            }
        } catch (Throwable) {
        }

        $result = [];

        foreach ($orgs as $org) {
            $id       = (int) $org['organization_id'];
            $result[] = [
                'organization_id' => $id,
                'name'            => (string) $org['name'],
                'slug'            => (string) ($org['slug'] ?? ''),
                'status'          => (string) ($org['status'] ?? 'active'),
                'is_active'       => $id === $activeId,
                'item_count'      => $itemCounts[$id] ?? 0,
                'sale_count'      => $saleCounts[$id] ?? 0,
            ];
        }

        return $result;
    }

    private function readPayload(): array
    {
        $json = $this->request->getJSON(true);
        if (is_array($json)) {
            return $json;
        }

        $post = $this->request->getPost();

        return is_array($post) ? $post : [];
    }
}
