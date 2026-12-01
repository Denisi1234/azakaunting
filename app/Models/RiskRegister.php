<?php

namespace App\Models;

use CodeIgniter\Model;

class RiskRegister extends Model
{
    protected $table            = 'risk_register';
    protected $primaryKey       = 'risk_id';
    protected $useAutoIncrement = true;
    protected $allowedFields    = [
        'organization_id',
        'title',
        'category',
        'severity',
        'owner_id',
        'mitigation_plan',
        'status',
        'created_at',
    ];
}
