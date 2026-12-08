<?php

namespace App\Models\Traits;

use App\Libraries\TenantContext;
use CodeIgniter\Database\BaseBuilder;

trait TenantScopedTrait
{
    private static array $tenantColumnCache = [];

    protected function hasTenantColumn(?string $table = null): bool
    {
        $target   = $table ?? $this->table;
        $cacheKey = spl_object_id($this->db) . ':' . $target;
        if (isset(self::$tenantColumnCache[$cacheKey])) {
            return self::$tenantColumnCache[$cacheKey];
        }

        return self::$tenantColumnCache[$cacheKey] = $this->db->fieldExists('organization_id', $target);
    }

    protected function applyTenantScope(BaseBuilder $builder, ?string $alias = null): BaseBuilder
    {
        $table = $alias ?? $this->table;
        if ($this->hasTenantColumn($this->table)) {
            $builder->where($table . '.organization_id', TenantContext::getOrganizationId());
        }

        return $builder;
    }

    protected function withTenantOrganization(array $data): array
    {
        if ($this->hasTenantColumn($this->table) && empty($data['organization_id'])) {
            $data['organization_id'] = TenantContext::getOrganizationId();
        }

        return $data;
    }
}
