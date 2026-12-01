<?php

namespace App\Libraries;

class EmployeeRolePresets
{
    private const OFFICE_MODULES = [
        'config',
        'employees',
        'taxes',
        'currencies',
        'attributes',
        'discounts',
        'expenses_categories',
        'payroll',
        'salary_structures',
        'office',
        'migrate',
    ];
    private const CASHIER_MODULES = [
        'home',
        'sales',
        'customers',
        'giftcards',
        'cashups',
        'timeclocks',
    ];
    private const STOREKEEPER_MODULES = [
        'home',
        'items',
        'item_kits',
        'suppliers',
        'receivings',
        'attributes',
        'timeclocks',
    ];
    private const ACCOUNTANT_MODULES = [
        'home',
        'office',
        'reports',
        'expenses',
        'expenses_categories',
        'credit_notes',
        'cashups',
        'taxes',
        'currencies',
        'customers',
        'suppliers',
        'sales',
        'receivings',
        'timeclocks',
        'accounting',
        'payments',
    ];
    private const RESTRICTED_NON_MANAGER_SUBPERMISSIONS = [
        'sales_change_price',
        'sales_delete',
        'timeclocks_manage',
    ];

    /**
     * Builds selectable role presets mapped to OSPOS modules, subpermissions, and menu groups.
     *
     * @param array<int, object> $allModules
     * @param array<int, object> $allSubpermissions
     *
     * @return array<string, array<string, mixed>>
     */
    public static function buildPresets(array $allModules, array $allSubpermissions, bool $includeAdminRole = true): array
    {
        $availableModuleIds = [];

        foreach ($allModules as $module) {
            $moduleId = (string) ($module->module_id ?? '');
            if ($moduleId !== '') {
                $availableModuleIds[] = $moduleId;
            }
        }

        $definitions = [
            'cashier' => [
                'code'        => 'cashier',
                'label'       => 'Cashier',
                'badge'       => 'POS & Front Desk',
                'description' => 'POS sales terminal, register shifts, customers, gift cards, cashups, and clock in/out.',
                'modules'     => array_values(array_intersect($availableModuleIds, self::CASHIER_MODULES)),
                'sub_mode'    => 'locations_only',
            ],
            'storekeeper' => [
                'code'        => 'storekeeper',
                'label'       => 'Storekeeper',
                'badge'       => 'Inventory & Stock',
                'description' => 'Manage items, item kits, barcodes, stock transfers, suppliers, and purchase receivings.',
                'modules'     => array_values(array_intersect($availableModuleIds, self::STOREKEEPER_MODULES)),
                'sub_mode'    => 'locations_only',
            ],
            'accountant' => [
                'code'        => 'accountant',
                'label'       => 'Accountant',
                'badge'       => 'Finance & Reports',
                'description' => 'Accounting, financial reports, expenses, credit notes, taxes, currencies, and cashups.',
                'modules'     => array_values(array_intersect($availableModuleIds, self::ACCOUNTANT_MODULES)),
                'sub_mode'    => 'non_manager',
            ],
            'manager' => [
                'code'        => 'manager',
                'label'       => 'Manager',
                'badge'       => 'Branch Operations',
                'description' => 'Full daily operations: sales & price changes, inventory, purchasing, reports, expenses, and staff.',
                'modules'     => array_values(array_diff($availableModuleIds, ['config', 'migrate'])),
                'sub_mode'    => 'all_for_modules',
            ],
        ];

        if ($includeAdminRole) {
            $definitions['admin'] = [
                'code'        => 'admin',
                'label'       => 'Administrator',
                'badge'       => 'Full Access',
                'description' => 'Unrestricted access to every module, store configuration, payroll, and employee permissions.',
                'modules'     => $availableModuleIds,
                'sub_mode'    => 'all_for_modules',
            ];
        }

        $presets = [];

        foreach ($definitions as $code => $definition) {
            $grantedModules = $definition['modules'];
            $subMode        = $definition['sub_mode'];
            $subpermissions = [];

            foreach ($allSubpermissions as $permission) {
                $permModuleId = (string) ($permission->module_id ?? '');
                if (! in_array($permModuleId, $grantedModules, true)) {
                    continue;
                }

                $permId = str_replace(' ', '_', (string) ($permission->permission_id ?? ''));
                if ($permId === '') {
                    continue;
                }

                if ($subMode === 'locations_only') {
                    if (empty($permission->location_id) || in_array($permId, self::RESTRICTED_NON_MANAGER_SUBPERMISSIONS, true)) {
                        continue;
                    }
                } elseif ($subMode === 'non_manager') {
                    if (in_array($permId, self::RESTRICTED_NON_MANAGER_SUBPERMISSIONS, true)) {
                        continue;
                    }
                }

                $subpermissions[] = $permId;
            }

            $menuGroups   = [];
            $moduleLabels = [];

            foreach ($grantedModules as $moduleId) {
                $menuGroups[$moduleId] = in_array($moduleId, self::OFFICE_MODULES, true) ? 'office' : 'home';
                $moduleLabels[]        = self::resolveModuleLabel($moduleId);
            }

            $presets[$code] = [
                'code'           => $code,
                'label'          => $definition['label'],
                'badge'          => $definition['badge'],
                'description'    => $definition['description'],
                'modules'        => $grantedModules,
                'module_labels'  => $moduleLabels,
                'subpermissions' => array_values(array_unique($subpermissions)),
                'menu_groups'    => $menuGroups,
            ];
        }

        return $presets;
    }

    /**
     * Detects which role preset matches an employee's current grants, or returns 'custom'.
     *
     * @param array<int, object>                  $allModules
     * @param array<int, object>                  $allSubpermissions
     * @param array<string, array<string, mixed>> $presets
     */
    public static function detectRole(array $allModules, array $allSubpermissions, array $presets): string
    {
        $grantedModules = [];

        foreach ($allModules as $module) {
            if ((int) ($module->grant ?? 0) === 1) {
                $grantedModules[] = (string) ($module->module_id ?? '');
            }
        }

        $grantedSubpermissions = [];

        foreach ($allSubpermissions as $permission) {
            if ((int) ($permission->grant ?? 0) === 1) {
                $grantedSubpermissions[] = str_replace(' ', '_', (string) ($permission->permission_id ?? ''));
            }
        }

        if ($grantedModules === [] && $grantedSubpermissions === []) {
            return array_key_exists('cashier', $presets) ? 'cashier' : (string) (array_key_first($presets) ?? 'custom');
        }

        sort($grantedModules);
        sort($grantedSubpermissions);

        foreach ($presets as $code => $preset) {
            $presetModules = $preset['modules'] ?? [];
            $presetSubs    = $preset['subpermissions'] ?? [];
            sort($presetModules);
            sort($presetSubs);

            if ($grantedModules === $presetModules && $grantedSubpermissions === $presetSubs) {
                return (string) $code;
            }
        }

        return 'custom';
    }

    private static function resolveModuleLabel(string $moduleId): string
    {
        $key        = "Module.{$moduleId}";
        $translated = function_exists('lang') ? (string) lang($key) : $key;

        if ($translated !== '' && $translated !== $key) {
            return $translated;
        }

        return ucwords(str_replace('_', ' ', $moduleId));
    }
}
