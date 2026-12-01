<?php

namespace App\Models;

use CodeIgniter\Model;

class Branch extends Model
{
    protected $table            = 'branches';
    protected $primaryKey       = 'branch_id';
    protected $useAutoIncrement = true;
    protected $allowedFields    = [
        'organization_id',
        'legal_entity_id',
        'code',
        'name',
        'address',
        'phone',
        'timezone',
        'stock_location_id',
        'is_default',
        'status',
        'created_at',
    ];

    public function getByOrganization(int $organizationId): array
    {
        return $this->db->table('branches')
            ->select('branches.*, legal_entities.name AS entity_name, stock_locations.location_name')
            ->join('legal_entities', 'legal_entities.legal_entity_id = branches.legal_entity_id', 'left')
            ->join('stock_locations', 'stock_locations.location_id = branches.stock_location_id', 'left')
            ->where('branches.organization_id', $organizationId)
            ->orderBy('branches.is_default', 'DESC')
            ->orderBy('branches.branch_id', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function createWithLocation(
        int $organizationId,
        int $legalEntityId,
        string $code,
        string $name,
        ?string $address = null,
        ?string $phone = null,
        string $timezone = 'UTC',
        int $grantToEmployeeId = 0,
    ): false|int {
        $this->db->transBegin();

        $this->db->table('stock_locations')->insert([
            'location_name'   => $name,
            'deleted'         => 0,
            'organization_id' => $organizationId,
        ]);
        $locationId = (int) $this->db->insertID();

        $this->insert([
            'organization_id'   => $organizationId,
            'legal_entity_id'   => $legalEntityId,
            'code'              => strtoupper(trim($code)),
            'name'              => trim($name),
            'address'           => $address,
            'phone'             => $phone,
            'timezone'          => $timezone,
            'stock_location_id' => $locationId,
            'is_default'        => 0,
            'status'            => 'active',
            'created_at'        => date('Y-m-d H:i:s'),
        ]);
        $branchId = (int) $this->getInsertID();

        if ($grantToEmployeeId > 0) {
            foreach (['items', 'sales', 'receivings', 'stock_locations'] as $prefix) {
                if ($this->db->table('modules')->where('module_id', $prefix)->countAllResults() > 0) {
                    $permId = $prefix . '_' . $locationId;
                    $this->db->table('permissions')->ignore(true)->insert([
                        'permission_id' => $permId,
                        'module_id'     => $prefix,
                        'location_id'   => $locationId,
                    ]);
                    $this->db->table('grants')->ignore(true)->insert([
                        'permission_id' => $permId,
                        'person_id'     => $grantToEmployeeId,
                        'menu_group'    => 'both',
                    ]);
                }
            }
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return false;
        }

        $this->db->transCommit();

        return $branchId;
    }
}
