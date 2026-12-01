<?php

namespace App\Models;

use CodeIgniter\Model;

class Department extends Model
{
    protected $table            = 'departments';
    protected $primaryKey       = 'department_id';
    protected $useAutoIncrement = true;
    protected $allowedFields    = [
        'organization_id',
        'legal_entity_id',
        'parent_department_id',
        'branch_id',
        'code',
        'name',
        'unit_type',
        'head_employee_id',
        'description',
        'status',
        'created_at',
    ];

    public function getChildren(int $departmentId): array
    {
        return $this->asArray()->where('parent_department_id', $departmentId)->findAll();
    }

    public function getAncestorIds(int $departmentId): array
    {
        $ids       = [];
        $currentId = $departmentId;
        $depth     = 0;

        while ($currentId > 0 && $depth < 20) {
            if (in_array($currentId, $ids, true)) {
                break;
            }
            $ids[]     = $currentId;
            $row       = $this->asArray()->select('parent_department_id')->find($currentId);
            $currentId = (int) ($row['parent_department_id'] ?? 0);
            $depth++;
        }

        return $ids;
    }

    public function getTree(int $organizationId): array
    {
        $rows = $this->db->table($this->table)
            ->select('departments.*, people.first_name AS head_first_name, people.last_name AS head_last_name')
            ->join('people', 'people.person_id = departments.head_employee_id', 'left')
            ->where('departments.organization_id', $organizationId)
            ->orderBy('departments.parent_department_id', 'ASC')
            ->orderBy('departments.name', 'ASC')
            ->get()
            ->getResultArray();

        $byParent = [];

        foreach ($rows as $row) {
            $parentKey              = (int) ($row['parent_department_id'] ?? 0);
            $byParent[$parentKey][] = $row;
        }

        return $this->buildBranch($byParent, 0);
    }

    private function buildBranch(array $byParent, int $parentId): array
    {
        $branch = [];

        foreach ($byParent[$parentId] ?? [] as $node) {
            $node['children'] = $this->buildBranch($byParent, (int) $node['department_id']);
            $branch[]         = $node;
        }

        return $branch;
    }
}
