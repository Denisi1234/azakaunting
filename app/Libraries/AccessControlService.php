<?php

namespace App\Libraries;

use App\Models\Department;
use CodeIgniter\Database\BaseConnection;
use Config\Database;

class AccessControlService
{
    private BaseConnection $db;

    /**
     * @var array<string, list<string>>
     */
    private static array $effectiveCache = [];

    /**
     * @var array<string, array<string, true>>
     */
    private static array $deniedCache = [];

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    public static function clearCache(): void
    {
        self::$effectiveCache = [];
        self::$deniedCache    = [];
    }

    public function getEffectivePermissions(int $personId, ?int $organizationId = null): array
    {
        $orgId    = $organizationId ?? TenantContext::getOrganizationId();
        $cacheKey = spl_object_id($this->db) . ':' . $orgId . ':' . $personId;
        if (array_key_exists($cacheKey, self::$effectiveCache)) {
            return self::$effectiveCache[$cacheKey];
        }

        $allowed = [];
        $denied  = [];

        $grants = $this->db->table('grants')->where('person_id', $personId)->get()->getResultArray();

        foreach ($grants as $grant) {
            $allowed[$grant['permission_id']] = true;
        }

        if ($this->db->tableExists('user_accounts') && $this->db->tableExists('user_roles') && $this->db->tableExists('role_permissions')) {
            $rolePerms = $this->db->table('role_permissions')
                ->select('role_permissions.permission_id')
                ->join('user_roles', 'user_roles.role_id = role_permissions.role_id')
                ->join('user_accounts', 'user_accounts.account_id = user_roles.account_id')
                ->where('user_accounts.organization_id', $orgId)
                ->where('user_accounts.person_id', $personId)
                ->where('user_accounts.status', 'active')
                ->get()
                ->getResultArray();

            foreach ($rolePerms as $perm) {
                $allowed[$perm['permission_id']] = true;
            }
        }

        if ($this->db->tableExists('employee_assignments') && $this->db->tableExists('department_permissions')) {
            $assignments = $this->db->table('employee_assignments')
                ->where('organization_id', $orgId)
                ->where('employee_id', $personId)
                ->where('status', 'active')
                ->get()
                ->getResultArray();

            $deptIds         = [];
            $departmentModel = new Department();

            foreach ($assignments as $assignment) {
                $deptId = (int) ($assignment['department_id'] ?? 0);
                if ($deptId > 0) {
                    foreach ($departmentModel->getAncestorIds($deptId) as $ancestorId) {
                        $deptIds[$ancestorId] = true;
                    }
                }
            }

            if ($deptIds !== []) {
                $deptPerms = $this->db->table('department_permissions')
                    ->where('organization_id', $orgId)
                    ->whereIn('department_id', array_keys($deptIds))
                    ->get()
                    ->getResultArray();

                foreach ($deptPerms as $perm) {
                    $allowed[$perm['permission_id']] = true;
                }
            }
        }

        if ($this->db->tableExists('user_permission_exceptions')) {
            $exceptions = $this->db->table('user_permission_exceptions')
                ->where('organization_id', $orgId)
                ->where('person_id', $personId)
                ->get()
                ->getResultArray();

            foreach ($exceptions as $exception) {
                if ($exception['effect'] === 'deny') {
                    unset($allowed[$exception['permission_id']]);
                    $denied[$exception['permission_id']] = true;
                } elseif ($exception['effect'] === 'allow') {
                    $allowed[$exception['permission_id']] = true;
                }
            }
        }

        $effective                       = array_keys($allowed);
        self::$effectiveCache[$cacheKey] = $effective;
        self::$deniedCache[$cacheKey]    = $denied;

        return $effective;
    }

    public function hasEffectivePermission(int $personId, string $permissionId, ?int $organizationId = null): bool
    {
        $effective = $this->getEffectivePermissions($personId, $organizationId);
        if (in_array($permissionId, $effective, true)) {
            return true;
        }

        foreach ($effective as $granted) {
            if (str_starts_with($granted, $permissionId . '_')) {
                return true;
            }
        }

        return false;
    }

    public function isExplicitlyDenied(int $personId, string $permissionId, ?int $organizationId = null): bool
    {
        $orgId    = $organizationId ?? TenantContext::getOrganizationId();
        $cacheKey = spl_object_id($this->db) . ':' . $orgId . ':' . $personId;
        if (! array_key_exists($cacheKey, self::$deniedCache)) {
            $this->getEffectivePermissions($personId, $orgId);
        }

        return isset(self::$deniedCache[$cacheKey][$permissionId]);
    }
}
