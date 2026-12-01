<?php

namespace App\Models;

use CodeIgniter\Model;

class Organization extends Model
{
    protected $table            = 'organizations';
    protected $primaryKey       = 'organization_id';
    protected $useAutoIncrement = true;
    protected $allowedFields    = [
        'name',
        'tenant_code',
        'legal_name',
        'industry',
        'logo_path',
        'registration_no',
        'tax_id',
        'address',
        'phone',
        'email',
        'base_currency_code',
        'currency_symbol',
        'fiscal_year_start_month',
        'timezone',
        'date_format',
        'time_format',
        'status',
        'created_at',
        'updated_at',
    ];

    public function findByTenantCode(string $tenantCode): ?array
    {
        $row = $this->asArray()->where('tenant_code', strtolower(trim($tenantCode)))->first();

        return $row ?: null;
    }
}
