<?php

namespace App\Models;

use CodeIgniter\Model;

class Role extends Model
{
    protected $table            = 'roles';
    protected $primaryKey       = 'role_id';
    protected $useAutoIncrement = true;
    protected $allowedFields    = ['organization_id', 'code', 'name', 'description', 'created_at'];

    public function getByOrganization(int $organizationId): array
    {
        return $this->asArray()->where('organization_id', $organizationId)->orderBy('name', 'ASC')->findAll();
    }

    public function setRolePermissions(int $roleId, array $permissionIds): void
    {
        $this->db->table('role_permissions')->where('role_id', $roleId)->delete();

        foreach (array_unique($permissionIds) as $permId) {
            $perm = trim((string) $permId);
            if ($perm !== '') {
                $this->db->table('role_permissions')->insert([
                    'role_id'       => $roleId,
                    'permission_id' => $perm,
                ]);
            }
        }
    }

    public function assignToAccount(int $organizationId, int $accountId, int $roleId): void
    {
        $exists = $this->db->table('user_roles')
            ->where('account_id', $accountId)
            ->where('role_id', $roleId)
            ->countAllResults() > 0;

        if (! $exists) {
            $this->db->table('user_roles')->insert([
                'organization_id' => $organizationId,
                'account_id'      => $accountId,
                'role_id'         => $roleId,
            ]);
        }
    }

    public function grantDepartmentPermission(int $organizationId, int $departmentId, string $permissionId): void
    {
        $exists = $this->db->table('department_permissions')
            ->where('department_id', $departmentId)
            ->where('permission_id', $permissionId)
            ->countAllResults() > 0;

        if (! $exists) {
            $this->db->table('department_permissions')->insert([
                'organization_id' => $organizationId,
                'department_id'   => $departmentId,
                'permission_id'   => $permissionId,
            ]);
        }
    }

    public function setPermissionException(int $organizationId, int $personId, string $permissionId, string $effect): void
    {
        if (! in_array($effect, ['allow', 'deny'], true)) {
            return;
        }

        $this->db->table('user_permission_exceptions')
            ->where('organization_id', $organizationId)
            ->where('person_id', $personId)
            ->where('permission_id', $permissionId)
            ->delete();

        $this->db->table('user_permission_exceptions')->insert([
            'organization_id' => $organizationId,
            'person_id'       => $personId,
            'permission_id'   => $permissionId,
            'effect'          => $effect,
        ]);
    }
}
