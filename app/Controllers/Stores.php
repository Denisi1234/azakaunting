<?php

namespace App\Controllers;

use App\Libraries\Sale_lib;
use App\Models\Stock_location;
use CodeIgniter\HTTP\ResponseInterface;

class Stores extends Secure_Controller
{
    private Stock_location $stockLocation;
    private Sale_lib $saleLib;

    public function __construct()
    {
        parent::__construct('config');

        $this->stockLocation = model(Stock_location::class);
        $this->saleLib       = new Sale_lib();
    }

    public function getIndex(): string
    {
        $stores       = $this->loadStoresWithStats();
        $activeId     = (int) ($this->saleLib->get_sale_location() ?: ($this->stockLocation->getDefaultLocationId('sales') ?? 0));
        $defaultStore = null;
        $activeStore  = null;
        $totalUnits   = 0.0;

        foreach ($stores as $store) {
            if ($store['is_default']) {
                $defaultStore = $store['location_name'];
            }
            if ($store['location_id'] === $activeId) {
                $activeStore = $store['location_name'];
            }
            $totalUnits += $store['total_units'];
        }

        return view('stores/index', [
            'controller_name' => 'stores',
            'stores'          => $stores,
            'active_store_id' => $activeId,
            'active_store'    => $activeStore ?? ($stores[0]['location_name'] ?? '—'),
            'default_store'   => $defaultStore ?? ($stores[0]['location_name'] ?? '—'),
            'total_stores'    => count($stores),
            'total_units'     => round($totalUnits, 2),
        ]);
    }

    public function getList(): ResponseInterface
    {
        return $this->response->setJSON([
            'success' => true,
            'rows'    => $this->loadStoresWithStats(),
        ]);
    }

    public function postSave(int $data_item_id = NEW_ENTRY): ResponseInterface|false
    {
        $payload      = $this->readPayload();
        $locationId   = (int) ($payload['location_id'] ?? $data_item_id);
        $locationName = trim((string) ($payload['location_name'] ?? ''));
        $makeDefault  = ! empty($payload['is_default']);

        if ($locationName === '') {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'Store name is required.',
            ]);
        }

        $locationData = ['location_name' => $locationName];
        $saved        = $this->stockLocation->saveValue($locationData, $locationId);

        if (! $saved) {
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'message' => 'Could not save store.',
            ]);
        }

        $savedId = (int) ($locationData['location_id'] ?? $locationId);
        if ($makeDefault && $savedId > 0) {
            $this->stockLocation->setDefaultLocation($savedId);
        }

        return $this->response->setJSON([
            'success' => true,
            'message' => $locationId === NEW_ENTRY ? "Store \"{$locationName}\" created." : "Store \"{$locationName}\" updated.",
            'rows'    => $this->loadStoresWithStats(),
        ]);
    }

    public function postSetDefault(int $locationId): ResponseInterface
    {
        if (! $this->stockLocation->exists($locationId)) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => 'Store not found.',
            ]);
        }

        $this->stockLocation->setDefaultLocation($locationId);

        return $this->response->setJSON([
            'success' => true,
            'message' => 'Default store updated.',
            'rows'    => $this->loadStoresWithStats(),
        ]);
    }

    public function postSwitch(int $locationId): ResponseInterface
    {
        if (! $this->stockLocation->exists($locationId)) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => 'Store not found.',
            ]);
        }

        $this->saleLib->set_sale_location($locationId);
        $this->session->set('active_store_id', $locationId);
        $name = $this->stockLocation->getLocationName($locationId);

        return $this->response->setJSON([
            'success'         => true,
            'active_store_id' => $locationId,
            'active_store'    => $name,
            'message'         => "Switched active store to \"{$name}\".",
            'rows'            => $this->loadStoresWithStats(),
        ]);
    }

    public function postDelete(int $locationId = 0): ResponseInterface
    {
        $all = $this->stockLocation->getAll()->getResultArray();
        if (count($all) <= 1) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'You must keep at least one active store.',
            ]);
        }

        if (! $this->stockLocation->exists($locationId)) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => 'Store not found.',
            ]);
        }

        $this->stockLocation->delete($locationId);

        return $this->response->setJSON([
            'success' => true,
            'message' => 'Store deleted.',
            'rows'    => $this->loadStoresWithStats(),
        ]);
    }

    private function loadStoresWithStats(): array
    {
        $rows     = $this->stockLocation->getAll()->getResultArray();
        $activeId = (int) ($this->saleLib->get_sale_location() ?: ($this->stockLocation->getDefaultLocationId('sales') ?? 0));
        $db       = $this->stockLocation->db;

        $statsRows = $db->table('item_quantities')
            ->select('location_id, COUNT(DISTINCT item_id) AS sku_count, COALESCE(SUM(quantity), 0) AS total_units')
            ->groupBy('location_id')
            ->get()
            ->getResultArray();

        $statsByLoc = [];
        foreach ($statsRows as $s) {
            $statsByLoc[(int) $s['location_id']] = [
                'sku_count'   => (int) $s['sku_count'],
                'total_units' => round((float) $s['total_units'], 2),
            ];
        }

        $result = [];
        foreach ($rows as $row) {
            $id    = (int) $row['location_id'];
            $stats = $statsByLoc[$id] ?? ['sku_count' => 0, 'total_units' => 0.0];
            $result[] = [
                'location_id'   => $id,
                'location_name' => (string) $row['location_name'],
                'is_default'    => ! empty($row['is_default']),
                'is_active'     => $id === $activeId,
                'sku_count'     => $stats['sku_count'],
                'total_units'   => $stats['total_units'],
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
