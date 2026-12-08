<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use InvalidArgumentException;
use RuntimeException;

class TenantProvisioningService
{
    private const DEFAULT_MODULES = [
        'trial'        => ['organization', 'reception', 'crm', 'accounting'],
        'basic'        => ['organization', 'reception', 'crm', 'accounting'],
        'professional' => ['organization', 'reception', 'crm', 'accounting', 'hr', 'procurement', 'inventory', 'assets'],
        'enterprise'   => ['organization', 'reception', 'crm', 'accounting', 'hr', 'procurement', 'inventory', 'assets', 'projects', 'advanced_bi'],
    ];
    private const ADMIN_MODULE_IDS = [
        'home',
        'customers',
        'items',
        'item_kits',
        'suppliers',
        'reports',
        'receivings',
        'sales',
        'employees',
        'giftcards',
        'messages',
        'taxes',
        'expenses',
        'expenses_categories',
        'cashups',
        'office',
        'config',
        'payroll',
        'timeclocks',
        'projects',
    ];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    public function registerOrganization(array $input): array
    {
        $name          = trim((string) ($input['name'] ?? ''));
        $adminUsername = trim((string) ($input['admin_username'] ?? 'admin'));
        $adminPassword = (string) ($input['admin_password'] ?? '');
        $adminPhone    = LoginPhone::normalize((string) ($input['admin_phone'] ?? $input['phone'] ?? ''));
        $businessPhone = self::normalizeBusinessPhone((string) ($input['phone'] ?? ''));

        if ($name === '' || $adminUsername === '' || $adminPassword === '') {
            throw new InvalidArgumentException('Organization name, admin username, and password are required.');
        }
        if ($adminPhone === null) {
            throw new InvalidArgumentException('Enter a valid administrator phone number.');
        }
        if (trim((string) ($input['phone'] ?? '')) !== '' && $businessPhone === null) {
            throw new InvalidArgumentException('Enter a valid business phone number.');
        }
        $businessPhone ??= $adminPhone;

        $tenantCode = $this->resolveUniqueTenantCode((string) ($input['tenant_code'] ?? $name));
        $platform   = PlatformSettings::all($this->db);
        $planCode   = trim((string) ($input['plan_code'] ?? ($platform['default_trial_plan'] ?? 'trial')));
        $planId     = (int) ($input['plan_id'] ?? 0);

        $plan = $planId > 0
            ? $this->db->table('subscription_plans')->where('plan_id', $planId)->get()->getRowArray()
            : $this->db->table('subscription_plans')->where('code', $planCode)->get()->getRowArray();

        if ($plan === null) {
            $plan = $this->db->table('subscription_plans')->orderBy('monthly_price', 'ASC')->get()->getRowArray();
        }

        $now              = date('Y-m-d H:i:s');
        $resolvedPlanCode = $plan['code'] ?? 'trial';
        $status           = $resolvedPlanCode === 'trial' ? 'trial' : 'active';
        $currencyCode     = strtoupper(substr(trim((string) ($input['base_currency_code'] ?? ($platform['default_currency'] ?? 'TZS'))), 0, 3)) ?: 'TZS';
        $currencySymbol   = trim((string) ($input['currency_symbol'] ?? $currencyCode)) ?: $currencyCode;
        $fiscalMonth      = max(1, min(12, (int) ($input['fiscal_year_start_month'] ?? 1)));
        $timezone         = trim((string) ($input['timezone'] ?? ($platform['default_timezone'] ?? 'UTC'))) ?: 'UTC';
        $branchName       = trim((string) ($input['branch_name'] ?? 'Head Office')) ?: 'Head Office';

        $this->db->transBegin();

        $this->db->table('organizations')->insert([
            'name'                    => $name,
            'tenant_code'             => $tenantCode,
            'legal_name'              => trim((string) ($input['legal_name'] ?? $name)) ?: $name,
            'industry'                => trim((string) ($input['industry'] ?? 'general')) ?: 'general',
            'registration_no'         => trim((string) ($input['registration_no'] ?? '')) ?: null,
            'tax_id'                  => trim((string) ($input['tax_id'] ?? '')) ?: null,
            'address'                 => trim((string) ($input['address'] ?? '')) ?: null,
            'phone'                   => $businessPhone,
            'email'                   => trim((string) ($input['email'] ?? '')) ?: null,
            'base_currency_code'      => $currencyCode,
            'currency_symbol'         => $currencySymbol,
            'fiscal_year_start_month' => $fiscalMonth,
            'timezone'                => $timezone,
            'status'                  => $status,
            'created_at'              => $now,
            'updated_at'              => $now,
        ]);
        $organizationId = (int) $this->db->insertID();

        $this->db->table('legal_entities')->insert([
            'organization_id'    => $organizationId,
            'name'               => trim((string) ($input['legal_name'] ?? $name)) ?: $name,
            'legal_name'         => trim((string) ($input['legal_name'] ?? $name)) ?: $name,
            'entity_type'        => 'head_office',
            'tax_id'             => trim((string) ($input['tax_id'] ?? '')) ?: null,
            'registration_no'    => trim((string) ($input['registration_no'] ?? '')) ?: null,
            'base_currency_code' => $currencyCode,
            'address'            => trim((string) ($input['address'] ?? '')) ?: null,
            'status'             => 'active',
            'created_at'         => $now,
        ]);
        $legalEntityId = (int) $this->db->insertID();

        $this->db->table('stock_locations')->insert([
            'location_name'   => $branchName,
            'deleted'         => 0,
            'organization_id' => $organizationId,
        ]);
        $stockLocationId = (int) $this->db->insertID();

        $this->db->table('branches')->insert([
            'organization_id'   => $organizationId,
            'legal_entity_id'   => $legalEntityId,
            'code'              => 'HQ',
            'name'              => $branchName,
            'address'           => trim((string) ($input['address'] ?? '')) ?: null,
            'phone'             => $businessPhone,
            'timezone'          => $timezone,
            'stock_location_id' => $stockLocationId,
            'is_default'        => 1,
            'status'            => 'active',
            'created_at'        => $now,
        ]);
        $branchId = (int) $this->db->insertID();

        foreach ([
            'company'                 => $name,
            'address'                 => trim((string) ($input['address'] ?? '')),
            'phone'                   => $businessPhone,
            'email'                   => trim((string) ($input['email'] ?? '')),
            'tax_id'                  => trim((string) ($input['tax_id'] ?? '')),
            'currency_code'           => $currencyCode,
            'currency_symbol'         => $currencySymbol,
            'fiscal_year_start_month' => (string) $fiscalMonth,
            'timezone'                => $timezone,
            'language'                => 'english',
            'language_code'           => 'en',
            'theme'                   => 'flatly',
            'invoice_enable'          => '1',
            'work_order_enable'       => '0',
            'receipt_template'        => 'receipt_default',
        ] as $settingKey => $settingValue) {
            $this->db->table('organization_settings')->insert([
                'organization_id' => $organizationId,
                'setting_key'     => $settingKey,
                'setting_value'   => $settingValue,
                'updated_at'      => $now,
            ]);
        }

        if ($plan !== null) {
            $trialDays = (int) ($plan['trial_days'] ?? 14);
            $expiresAt = $resolvedPlanCode === 'trial'
                ? date('Y-m-d H:i:s', strtotime("+{$trialDays} days"))
                : date('Y-m-d H:i:s', strtotime('+1 month'));

            $this->db->table('tenant_subscriptions')->insert([
                'organization_id' => $organizationId,
                'plan_id'         => (int) $plan['plan_id'],
                'status'          => $status,
                'billing_cycle'   => 'monthly',
                'mrr'             => (float) ($plan['monthly_price'] ?? 0),
                'started_at'      => $now,
                'expires_at'      => $expiresAt,
            ]);
            $subscriptionId = (int) $this->db->insertID();

            if ((float) ($plan['monthly_price'] ?? 0) > 0 && $this->db->tableExists('platform_invoices')) {
                $this->db->table('platform_invoices')->insert([
                    'organization_id' => $organizationId,
                    'subscription_id' => $subscriptionId,
                    'amount'          => (float) $plan['monthly_price'],
                    'status'          => 'pending',
                    'issued_at'       => $now,
                ]);
            }
        }

        $modules = self::DEFAULT_MODULES[$resolvedPlanCode] ?? self::DEFAULT_MODULES['trial'];

        foreach ($modules as $moduleKey) {
            $this->db->table('tenant_module_entitlements')->insert([
                'organization_id' => $organizationId,
                'module_key'      => $moduleKey,
                'access_level'    => 'full',
                'is_enabled'      => 1,
            ]);
        }

        $this->db->table('people')->insert([
            'first_name'      => trim((string) ($input['admin_first_name'] ?? 'Admin')) ?: 'Admin',
            'last_name'       => trim((string) ($input['admin_last_name'] ?? $name)) ?: $name,
            'email'           => trim((string) ($input['admin_email'] ?? ($input['email'] ?? ''))),
            'phone_number'    => $adminPhone,
            'address_1'       => trim((string) ($input['address'] ?? '')),
            'organization_id' => $organizationId,
        ]);
        $adminPersonId = (int) $this->db->insertID();

        $this->db->table('employees')->insert([
            'person_id'       => $adminPersonId,
            'username'        => $adminUsername,
            'password'        => password_hash($adminPassword, PASSWORD_DEFAULT),
            'hash_version'    => 2,
            'deleted'         => 0,
            'organization_id' => $organizationId,
        ]);

        $this->grantDefaultAdminPermissions($adminPersonId, $stockLocationId);

        if ($this->db->tableExists('departments')) {
            $this->db->table('departments')->insert([
                'organization_id'  => $organizationId,
                'legal_entity_id'  => $legalEntityId,
                'name'             => 'General Administration',
                'head_employee_id' => $adminPersonId,
                'created_at'       => $now,
            ]);
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            throw new RuntimeException('Failed to provision organization.');
        }

        $this->db->transCommit();

        return [
            'organization_id'   => $organizationId,
            'tenant_code'       => $tenantCode,
            'legal_entity_id'   => $legalEntityId,
            'branch_id'         => $branchId,
            'stock_location_id' => $stockLocationId,
            'admin_person_id'   => $adminPersonId,
            'admin_username'    => $adminUsername,
        ];
    }

    public static function normalizeBusinessPhone(string $value): ?string
    {
        $phone = preg_replace('/[ ().-]/', '', trim($value));
        if (preg_match('/^0[24][0-9]{8}$/D', $phone)) {
            return '+255' . substr($phone, 1);
        }
        if (preg_match('/^255[24][0-9]{8}$/D', $phone)) {
            return '+' . $phone;
        }

        return LoginPhone::normalize($value);
    }

    private function resolveUniqueTenantCode(string $raw): string
    {
        $slug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $raw), '-'));
        if ($slug === '') {
            $slug = 'org';
        }
        $slug      = substr($slug, 0, 40);
        $candidate = $slug;
        $counter   = 1;

        while ($this->db->table('organizations')->where('tenant_code', $candidate)->countAllResults() > 0) {
            $counter++;
            $candidate = substr($slug, 0, 34) . '-' . $counter;
        }

        return $candidate;
    }

    private function grantDefaultAdminPermissions(int $personId, int $stockLocationId): void
    {
        $existingPermissions = $this->db->table('permissions')->select('permission_id, module_id')->get()->getResultArray();
        $permissionMap       = [];

        foreach ($existingPermissions as $perm) {
            $permissionMap[$perm['permission_id']] = $perm['module_id'];
        }

        foreach (['items', 'sales', 'receivings', 'stock_locations'] as $prefix) {
            $locPerm = $prefix . '_' . $stockLocationId;
            if (! isset($permissionMap[$locPerm]) && $this->db->table('modules')->where('module_id', $prefix)->countAllResults() > 0) {
                $this->db->table('permissions')->ignore(true)->insert([
                    'permission_id' => $locPerm,
                    'module_id'     => $prefix,
                    'location_id'   => $stockLocationId,
                ]);
                $permissionMap[$locPerm] = $prefix;
            }
        }

        $grants = [];

        foreach (self::ADMIN_MODULE_IDS as $moduleId) {
            if (isset($permissionMap[$moduleId])) {
                $grants[] = [
                    'permission_id' => $moduleId,
                    'person_id'     => $personId,
                    'menu_group'    => in_array($moduleId, ['office', 'config', 'employees', 'taxes'], true) ? 'office' : 'both',
                ];
            }
        }

        foreach ($permissionMap as $permissionId => $moduleId) {
            if (str_ends_with($permissionId, '_' . $stockLocationId) || $permissionId === 'reports_payments' || $permissionId === 'reports_sales') {
                $grants[] = [
                    'permission_id' => $permissionId,
                    'person_id'     => $personId,
                    'menu_group'    => 'both',
                ];
            }
        }

        foreach ($grants as $grant) {
            $this->db->table('grants')->ignore(true)->insert($grant);
        }
    }
}
