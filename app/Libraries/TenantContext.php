<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use Config\Database;

class TenantContext
{
    private static ?int $overrideOrganizationId = null;

    public static function setOrganizationId(?int $organizationId): void
    {
        self::$overrideOrganizationId = $organizationId;
    }

    public static function getOrganizationId(): int
    {
        if (self::$overrideOrganizationId !== null && self::$overrideOrganizationId > 0) {
            return self::$overrideOrganizationId;
        }

        if (function_exists('session')) {
            $sessionOrgId = (int) session()->get('organization_id');
            if ($sessionOrgId > 0) {
                return $sessionOrgId;
            }
        }

        return 1;
    }

    public static function currentOrganizationId(): int
    {
        return self::getOrganizationId();
    }

    public static function getOrganization(?int $organizationId = null, ?BaseConnection $db = null): ?array
    {
        $db ??= Database::connect();
        $orgId = $organizationId ?? self::getOrganizationId();

        if (! $db->tableExists('organizations')) {
            return null;
        }

        $row = $db->table('organizations')->where('organization_id', $orgId)->get()->getRowArray();

        return $row ?: null;
    }

    public static function isOrganizationActive(?int $organizationId = null, ?BaseConnection $db = null): bool
    {
        $org = self::getOrganization($organizationId, $db);
        if ($org === null) {
            return true;
        }

        return in_array($org['status'] ?? 'active', ['active', 'trial'], true);
    }

    public static function isModuleEnabled(string $moduleKey, ?int $organizationId = null, ?BaseConnection $db = null): bool
    {
        $db ??= Database::connect();
        $orgId = $organizationId ?? self::getOrganizationId();

        if (! $db->tableExists('tenant_module_entitlements')) {
            return true;
        }

        $rows = $db->table('tenant_module_entitlements')
            ->where('organization_id', $orgId)
            ->get()
            ->getResultArray();

        if ($rows === []) {
            return true;
        }

        foreach ($rows as $row) {
            if ($row['module_key'] === $moduleKey) {
                return (int) $row['is_enabled'] === 1 && ($row['access_level'] ?? 'full') !== 'none';
            }
        }

        return true;
    }

    public static function getEffectiveSettings(array $baseSettings, ?int $organizationId = null, ?BaseConnection $db = null): array
    {
        $db ??= Database::connect();
        $orgId     = $organizationId ?? self::getOrganizationId();
        $effective = $baseSettings;

        $org = self::getOrganization($orgId, $db);
        if ($org !== null) {
            if (! empty($org['name']) && $org['name'] !== 'Default Organization' && (empty($effective['company']) || $effective['company'] === 'Home')) {
                $effective['company'] = $org['name'];
            }
            if (! empty($org['address'])) {
                $effective['address'] = $org['address'];
            }
            if (! empty($org['phone'])) {
                $effective['phone'] = $org['phone'];
            }
            if (! empty($org['email'])) {
                $effective['email'] = $org['email'];
            }
            if (! empty($org['currency_symbol'])) {
                $effective['currency_symbol'] = $org['currency_symbol'];
            }
            if (! empty($org['base_currency_code'])) {
                $effective['currency_code'] = $org['base_currency_code'];
            }
            if (! empty($org['timezone'])) {
                $effective['timezone'] = $org['timezone'];
            }
            if (! empty($org['date_format'])) {
                $effective['dateformat'] = $org['date_format'];
            }
            if (! empty($org['time_format'])) {
                $effective['timeformat'] = $org['time_format'];
            }
            if (! empty($org['logo_path'])) {
                $effective['company_logo'] = $org['logo_path'];
            }
        }

        if ($db->tableExists('organization_settings')) {
            $rows = $db->table('organization_settings')
                ->where('organization_id', $orgId)
                ->get()
                ->getResultArray();

            foreach ($rows as $row) {
                $effective[$row['setting_key']] = $row['setting_value'];
            }
        }

        return $effective;
    }
}
