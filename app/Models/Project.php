<?php

namespace App\Models;

use CodeIgniter\Model;

class Project extends Model
{
    protected $table            = 'projects';
    protected $primaryKey       = 'project_id';
    protected $useAutoIncrement = true;
    protected $allowedFields    = [
        'organization_id',
        'project_number',
        'project_name',
        'customer_id',
        'employee_id',
        'description',
        'budget_amount',
        'start_date',
        'end_date',
        'status',
        'deleted',
        'is_favorite',
        'email_alias',
        'rating_avg',
        'rating_count',
        'tags',
    ];
}
