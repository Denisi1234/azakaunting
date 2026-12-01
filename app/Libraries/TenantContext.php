<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use Config\Database;

class TenantContext
{
    private static ?int $overrideOrganizationId = null;

    /**
     * @var array<int, ?array>
     */
    private static array $organizationCache = [];

    /**
     * @var array<int, array<int, array<string, mixed>>>
     */
    private static array $entitlementsCache = [];

    /**
     * @var array<int, array<int, array<string, mixed>>>
     */
    private static array $orgSettingsCache = [];

    public static function setOrganizationId(?int $organizationId): void
    {
        self::$overrideOrganizationId = $organizationId;
        self::clearCache();
    }

    public static function clearCache(): void
    {
        self::$organizationCache = [];
        self::$entitlementsCache = [];
        self::$orgSettingsCache  = [];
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
        $orgId = $organizationId ?? self::getOrganizationId();
        if ($db === null && array_key_exists($orgId, self::$organizationCache)) {
            return self::$organizationCache[$orgId];
        }

        $conn = $db ?? Database::connect();
        if (! $conn->tableExists('organizations')) {
            return null;
        }

        $row    = $conn->table('organizations')->where('organization_id', $orgId)->get()->getRowArray();
        $result = $row ?: null;

        if ($db === null) {
            self::$organizationCache[$orgId] = $result;
        }

        return $result;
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
        $orgId = $organizationId ?? self::getOrganizationId();

        if ($db === null && array_key_exists($orgId, self::$entitlementsCache)) {
            $rows = self::$entitlementsCache[$orgId];
        } else {
            $conn = $db ?? Database::connect();
            if (! $conn->tableExists('tenant_module_entitlements')) {
                return true;
            }

            $rows = $conn->table('tenant_module_entitlements')
                ->where('organization_id', $orgId)
                ->get()
                ->getResultArray();

            if ($db === null) {
                self::$entitlementsCache[$orgId] = $rows;
            }
        }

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
        $useCache  = ($db === null);
        $conn      = $db ?? Database::connect();
        $orgId     = $organizationId ?? self::getOrganizationId();
        $effective = $baseSettings;

        $org = self::getOrganization($orgId, $useCache ? null : $conn);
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

        if ($useCache && array_key_exists($orgId, self::$orgSettingsCache)) {
            $rows = self::$orgSettingsCache[$orgId];
        } else {
            if ($conn->tableExists('organization_settings')) {
                $rows = $conn->table('organization_settings')
                    ->where('organization_id', $orgId)
                    ->get()
                    ->getResultArray();
            } else {
                $rows = [];
            }

            if ($useCache) {
                self::$orgSettingsCache[$orgId] = $rows;
            }
        }

        foreach ($rows as $row) {
            $effective[$row['setting_key']] = $row['setting_value'];
        }

        return $effective;
    }
}
