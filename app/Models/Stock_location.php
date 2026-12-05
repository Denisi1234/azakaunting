<?php

namespace App\Models;

use App\Models\Traits\TenantScopedTrait;
use CodeIgniter\Database\ResultInterface;
use CodeIgniter\Model;
use CodeIgniter\Session\Session;

/**
 * Stock_location class
 *
 * @property employee employee
 * @property item item
 * @property Session session
 */
class Stock_location extends Model
{
    use TenantScopedTrait;

    protected $table            = 'stock_locations';
    protected $primaryKey       = 'location_id';
    protected $useAutoIncrement = true;
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'location_name',
        'deleted',
        'is_default',
        'sort_order',
        'organization_id',
    ];
    private Session $session;
    private Employee $employee;

    public function __construct()
    {
        parent::__construct();

        $this->session = session();
    }

    public function exists(int $location_id = NEW_ENTRY): bool
    {
        $builder = $this->db->table('stock_locations');
        $builder->where('location_id', $location_id);
        $this->applyTenantScope($builder);

        return $builder->get()->getNumRows() >= 1;
    }

    public function getAll(): ResultInterface
    {
        $builder = $this->db->table('stock_locations');
        $builder->where('deleted', 0);
        $this->applyTenantScope($builder, 'stock_locations');
        $builder->orderBy('sort_order', 'ASC');

        return $builder->get();
    }

    public function getUndeletedAll(string $moduleId = 'items'): ResultInterface
    {
        $builder = $this->db->table('stock_locations');
        $builder->join('permissions AS permissions', 'permissions.location_id = stock_locations.location_id');
        $builder->join('grants AS grants', 'grants.permission_id = permissions.permission_id');
        $builder->where('person_id', $this->session->get('person_id'));
        $builder->like('permissions.permission_id', $moduleId, 'after');
        $builder->where('deleted', 0);
        $this->applyTenantScope($builder, 'stock_locations');
        $builder->orderBy('stock_locations.sort_order', 'ASC');

        return $builder->get();
    }

    public function showLocations(string $module_id = 'items'): bool
    {
        $stockLocations = $this->get_allowed_locations($module_id);

        return count($stockLocations) > 1;
    }

    public function multipleLocations(): bool
    {
        return $this->getAll()->getNumRows() > 1;
    }

    public function get_allowed_locations(string $module_id = 'items'): array
    {
        $stock          = $this->getUndeletedAll($module_id)->getResultArray();
        $stockLocations = [];

        foreach ($stock as $locationData) {
            $stockLocations[$locationData['location_id']] = $locationData['location_name'];
        }

        return $stockLocations;
    }

    public function is_allowed_location(int $location_id, string $module_id = 'items'): bool
    {
        $builder = $this->db->table('stock_locations');
        $builder->join('permissions AS permissions', 'permissions.location_id = stock_locations.location_id');
        $builder->join('grants AS grants', 'grants.permission_id = permissions.permission_id');
        $builder->where('person_id', $this->session->get('person_id'));
        $builder->like('permissions.permission_id', $module_id, 'after');
        $builder->where('stock_locations.location_id', $location_id);
        $builder->where('deleted', 0);
        $this->applyTenantScope($builder, 'stock_locations');

        return $builder->countAllResults() > 0;
    }

    public function getDefaultLocationId(string $moduleId = 'items'): ?int
    {
        $builder = $this->db->table('stock_locations');
        $builder->join('permissions AS permissions', 'permissions.location_id = stock_locations.location_id');
        $builder->join('grants AS grants', 'grants.permission_id = permissions.permission_id');
        $builder->where('person_id', $this->session->get('person_id'));
        $builder->like('permissions.permission_id', $moduleId, 'after');
        $builder->where('deleted', 0);
        $this->applyTenantScope($builder, 'stock_locations');
        $builder->orderBy('stock_locations.is_default', 'DESC');
        $builder->orderBy('stock_locations.sort_order', 'ASC');
        $builder->limit(1);

        $row = $builder->get()->getRow();

        return $row?->location_id;
    }

    /**
     * Marks a single stock location as the default, clearing the flag on all others.
     */
    public function setDefaultLocation(int $locationId): bool
    {
        $location = $this->applyTenantScope($this->db->table('stock_locations'))
            ->where('location_id', $locationId)->where('deleted', 0);
        if ($location->countAllResults(false) !== 1) {
            return false;
        }

        $this->db->transStart();
        $this->applyTenantScope($this->db->table('stock_locations'))->update(['is_default' => 0]);
        $location->update(['is_default' => 1]);

        return $this->db->transComplete();
    }

    public function saveSortOrder(array $orderedLocationIds): bool
    {
        if ($orderedLocationIds === []) {
            return true;
        }

        $this->db->transStart();
        $builder = $this->applyTenantScope($this->db->table('stock_locations'))
            ->select('sort_order')->where('deleted', 0)
            ->whereIn('location_id', $orderedLocationIds)->orderBy('sort_order', 'ASC');
        $positions = array_column($builder->get()->getResultArray(), 'sort_order');
        if (count($positions) !== count($orderedLocationIds)) {
            $this->db->transRollback();

            return false;
        }

        // The unique position index is shared by all stores.
        $this->applyTenantScope($this->db->table('stock_locations'))->whereIn('location_id', $orderedLocationIds)
            ->update(['sort_order' => null]);
        foreach ($orderedLocationIds as $index => $locationId) {
            $this->applyTenantScope($this->db->table('stock_locations'))->where('location_id', $locationId)
                ->update(['sort_order' => $positions[$index]]);
        }

        return $this->db->transComplete();
    }

    public function getLocationName(int $location_id): string
    {
        $builder = $this->db->table('stock_locations');
        $builder->where('location_id', $location_id);
        $this->applyTenantScope($builder);

        return $builder->get()->getRow()->location_name ?? '';
    }

    public function saveValue(array &$locationData, int $locationId): bool
    {
        $locationName = $locationData['location_name'];

        $locationDataToSave = ['location_name' => $locationName, 'deleted' => 0];

        if ($locationId === NEW_ENTRY) {
            $table = $this->db->prefixTable('stock_locations');

            $this->db->transStart();

            $row                              = $this->db->query("SELECT COALESCE(MAX(sort_order), -1) + 1 AS next_position FROM {$table} FOR UPDATE")->getRow();
            $locationDataToSave['sort_order'] = (int) $row->next_position;

            $builder = $this->db->table('stock_locations');
            if (! $builder->insert($this->withTenantOrganization($locationDataToSave))) {
                $this->db->transRollback();

                return false;
            }
            $locationId                  = $this->db->insertID();
            $locationData['location_id'] = $locationId;

            $this->_insert_new_permission('items', $locationId);    // TODO: need to refactor out the hungarian notation.
            $this->_insert_new_permission('sales', $locationId);
            $this->_insert_new_permission('receivings', $locationId);

            // Insert quantities for existing items
            $item    = model(Item::class);
            $builder = $this->db->table('item_quantities');
            $items   = $item->get_all();

            foreach ($items->getResultArray() as $item) {
                $quantityData = [
                    'item_id'     => $item['item_id'],
                    'location_id' => $locationId,
                    'quantity'    => 0,
                ];
                $builder->insert($quantityData);
            }

            $this->db->transComplete();

            return $this->db->transStatus();
        }

        if (! $this->exists($locationId)) {
            return false;
        }

        $builder = $this->applyTenantScope($this->db->table('stock_locations'));
        $builder->where('location_id', $locationId);

        return $builder->update($locationDataToSave);
    }

    private function _insert_new_permission(string $module, int $location_id): void    // TODO: refactor out hungarian notation
    {
        // Insert new permission for stock location
        $permission_id   = $module . '_location_' . $location_id;
        $permission_data = ['permission_id' => $permission_id, 'module_id' => $module, 'location_id' => $location_id];

        $builder = $this->db->table('permissions');
        $builder->insert($permission_data);

        // Insert grants for new permission
        $employee  = model(Employee::class);
        $employees = $employee->get_all();

        $builder = $this->db->table('grants');

        foreach ($employees->getResultArray() as $employee) {
            $this->employee = model(Employee::class);

            // Retrieve the menu_group assigned to the grant for the module and use that for the new stock locations
            $menu_group = $this->employee->get_menu_group($module, $employee['person_id']);

            $grants_data = ['permission_id' => $permission_id, 'person_id' => $employee['person_id'], 'menu_group' => $menu_group];

            $builder->insert($grants_data);
        }
    }

    /**
     * Deletes one item
     *
     * @param int|null $locationId
     */
    public function delete($locationId = null, bool $purge = false): bool
    {
        if (! is_numeric($locationId) || ! $this->exists((int) $locationId)) {
            return false;
        }

        $this->db->transStart();
        $this->applyTenantScope($this->db->table('stock_locations'))->where('location_id', $locationId)
            ->update(['deleted' => 1, 'sort_order' => null]);

        $builder = $this->db->table('permissions');
        $builder->delete(['location_id' => $locationId]);

        $this->db->transComplete();

        return $this->db->transStatus();
    }
}
