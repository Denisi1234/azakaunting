<?php

namespace App\Controllers;

use App\Libraries\TenantContext;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use Throwable;

class Stores extends Secure_Controller
{
    public function __construct()
    {
        parent::__construct('config');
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

        if ($orgId !== TenantContext::getOrganizationId()) {
            return $this->storeAccessDenied();
        }

        if (! $db->table('organizations')->where('organization_id', $orgId)->update([
            'name'       => $name,
            'updated_at' => date('Y-m-d H:i:s'),
        ])) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'message' => 'Could not update this store.']);
        }

        return $this->response->setJSON([
            'success' => true,
            'message' => "Store \"{$name}\" updated.",
            'rows'    => $this->loadStoresWithStats(),
        ]);
    }

    public function postSwitch(int $orgId): ResponseInterface
    {
        if ($orgId !== TenantContext::getOrganizationId()) {
            return $this->storeAccessDenied();
        }

        return $this->response->setJSON([
            'success' => true,
            'message' => 'This store is already active.',
        ]);
    }

    public function postDelete(int $orgId = 0): ResponseInterface
    {
        if ($orgId !== TenantContext::getOrganizationId()) {
            return $this->storeAccessDenied();
        }

        return $this->response->setStatusCode(422)->setJSON([
            'success' => false,
            'message' => 'The signed-in store cannot be archived from its own workspace.',
        ]);
    }

    private function storeAccessDenied(): ResponseInterface
    {
        return $this->response->setStatusCode(403)->setJSON([
            'success' => false,
            'message' => 'Sign in separately to access another store.',
        ]);
    }

    private function loadStoresWithStats(): array
    {
        $db       = Database::connect();
        $activeId = TenantContext::getOrganizationId();

        try {
            $orgs = $db->table('organizations')
                ->where('organization_id', $activeId)
                ->whereIn('status', ['active', 'trial'])
                ->orderBy('organization_id', 'ASC')
                ->get()
                ->getResultArray();
        } catch (Throwable) {
            return [];
        }

        $itemCounts = [];

        try {
            foreach ($db->table('items')->select('organization_id, COUNT(*) AS cnt')->where('organization_id', $activeId)->where('deleted', 0)->groupBy('organization_id')->get()->getResultArray() as $r) {
                $itemCounts[(int) $r['organization_id']] = (int) $r['cnt'];
            }
        } catch (Throwable) {
        }

        $saleCounts = [];

        try {
            foreach ($db->table('sales')->select('organization_id, COUNT(*) AS cnt')->where('organization_id', $activeId)->groupBy('organization_id')->get()->getResultArray() as $r) {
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
