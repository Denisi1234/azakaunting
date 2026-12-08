<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use Config\OSPOS;

class TenantContext
{
    private const DEFAULT_ORGANIZATION_ID = 1;

    /**
     * Structural software-behavior keys that may safely fall back to platform
     * app_config defaults. Everything else (business identity, credentials, taxes,
     * invoice/quote/receipt text, custom fields, currency, locale) is tenant-only.
     */
    public const SAFE_PLATFORM_INHERIT_KEYS = [
        'language',
        'language_code',
        'theme',
        'lines_per_page',
        'login_form',
        'barcode_type',
        'barcode_quality',
        'barcode_width',
        'barcode_height',
        'barcode_font',
        'barcode_font_size',
        'barcode_first_row',
        'barcode_second_row',
        'barcode_third_row',
        'barcode_num_in_row',
        'barcode_page_width',
        'barcode_page_cellspacing',
        'barcode_content',
        'barcode_generate_if_empty',
        'barcode_formats',
        'allow_duplicate_barcodes',
        'image_allowed_types',
        'image_max_width',
        'image_max_height',
        'image_max_size',
        'suggestions_first_column',
        'suggestions_second_column',
        'suggestions_third_column',
        'notify_horizontal_position',
        'notify_vertical_position',
        'sales_invoice_format',
        'recv_invoice_format',
        'sales_quote_format',
        'sales_delivery_note_format',
        'work_order_format',
        'invoice_enable',
        'invoice_type',
        'line_sequence',
        'receipt_template',
    ];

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

    /**
     * Whether settings reads/writes should target organization_settings rather than the
     * platform-wide app_config defaults. CLI processes (migrations, spark commands) edit
     * defaults unless they explicitly select an organization.
     */
    public static function isOrganizationScoped(): bool
    {
        if (self::$overrideOrganizationId !== null && self::$overrideOrganizationId > 0) {
            return true;
        }

        return ! is_cli();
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
        $useCache = ($db === null);
        $conn     = $db ?? Database::connect();
        $orgId    = $organizationId ?? self::getOrganizationId();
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

        // Only inherit non-identifying structural keys from app_config for tenants > 1
        // (and for org 1 as well once its own organization_settings have been seeded).
        $isolateFromAppConfig = ($orgId !== self::DEFAULT_ORGANIZATION_ID) || $rows !== [];
        if ($isolateFromAppConfig) {
            $defaults  = OSPOS::neutralDefaults();
            $safeBase  = array_intersect_key($baseSettings, array_flip(self::SAFE_PLATFORM_INHERIT_KEYS));
            $effective = array_merge($defaults, $safeBase);
        } else {
            $effective = array_merge(OSPOS::neutralDefaults(), $baseSettings);
        }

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

        foreach ($rows as $row) {
            $effective[$row['setting_key']] = $row['setting_value'];
        }

        return $effective;
    }
}
