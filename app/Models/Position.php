<?php

namespace App\Models;

use CodeIgniter\Model;

class Position extends Model
{
    protected $table            = 'positions';
    protected $primaryKey       = 'position_id';
    protected $useAutoIncrement = true;
    protected $allowedFields    = [
        'organization_id',
        'department_id',
        'title',
        'code',
        'reports_to_position_id',
        'job_description',
        'responsibilities',
        'approval_limit',
        'is_management',
        'status',
    ];

    public function getByOrganization(int $organizationId): array
    {
        return $this->db->table($this->table)
            ->select('positions.*, departments.name AS department_name, parent_pos.title AS reports_to_title')
            ->join('departments', 'departments.department_id = positions.department_id', 'left')
            ->join('positions AS parent_pos', 'parent_pos.position_id = positions.reports_to_position_id', 'left')
            ->where('positions.organization_id', $organizationId)
            ->orderBy('positions.title', 'ASC')
            ->get()
            ->getResultArray();
    }
}
