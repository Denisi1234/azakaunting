<?php

namespace App\Models;

use CodeIgniter\Model;

class LegalEntity extends Model
{
    protected $table            = 'legal_entities';
    protected $primaryKey       = 'legal_entity_id';
    protected $useAutoIncrement = true;
    protected $allowedFields    = [
        'organization_id',
        'parent_entity_id',
        'name',
        'legal_name',
        'entity_type',
        'tax_id',
        'registration_no',
        'base_currency_code',
        'address',
        'status',
        'created_at',
    ];

    public function getByOrganization(int $organizationId): array
    {
        return $this->asArray()
            ->where('organization_id', $organizationId)
            ->orderBy('legal_entity_id', 'ASC')
            ->findAll();
    }
}
