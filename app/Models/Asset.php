<?php

namespace App\Models;

use CodeIgniter\Model;

class Asset extends Model
{
    protected $table            = 'assets';
    protected $primaryKey       = 'asset_id';
    protected $useAutoIncrement = true;
    protected $allowedFields    = [
        'organization_id',
        'asset_tag',
        'name',
        'category',
        'serial_no',
        'purchase_cost',
        'custodian_id',
        'location_id',
        'status',
        'created_at',
    ];

    public function assignCustodian(int $assetId, int $employeeId): bool
    {
        return $this->update($assetId, [
            'custodian_id' => $employeeId,
            'status'       => 'assigned',
        ]);
    }
}
