<?php

declare(strict_types=1);

namespace App\Libraries;

use App\Models\Employee;
use CodeIgniter\HTTP\IncomingRequest;
use Config\Database;

final class NavigationRegistry
{
    /**
     * @var array<string, array<string, mixed>>
     */
    private static array $requestCache = [];

    public static function fromContext(object $userInfo, array $allowedModules, IncomingRequest $request): array
    {
        $personId     = (int) ($userInfo->person_id ?? 0);
        $uriSegments  = $request->getUri()->getSegments();
        $currentPath  = trim(implode('/', $uriSegments), '/');
        $currentQuery = $request->getUri()->getQuery();
        $cacheKey     = $personId . '|' . $currentPath . '|' . $currentQuery;

        if (isset(self::$requestCache[$cacheKey])) {
            return self::$requestCache[$cacheKey];
        }

        $grantRows = Database::connect()
            ->table('grants')
            ->select('permission_id')
            ->where('person_id', $personId)
            ->get()
            ->getResultArray();

        $grantedPermissions = [];

        foreach ($grantRows as $grantRow) {
            $grantedPermissions[(string) $grantRow['permission_id']] = true;
        }

        $canConfig          = model(Employee::class)->has_module_grant('config', $personId);
        $procurementEnabled = TenantContext::isModuleEnabled('procurement');
        $accountingEnabled  = TenantContext::isModuleEnabled('accounting');
        $hrEnabled          = TenantContext::isModuleEnabled('hr');

        $moduleIds = [];

        foreach ($allowedModules as $module) {
            if (isset($module->module_id)) {
                $moduleIds[] = (string) $module->module_id;
            }
        }

        return self::$requestCache[$cacheKey] = self::build(
            grantedPermissions: $grantedPermissions,
            allowedModuleIds: $moduleIds,
            canConfig: $canConfig,
            procurementEnabled: $procurementEnabled,
            accountingEnabled: $accountingEnabled,
            hrEnabled: $hrEnabled,
            currentPath: $currentPath,
            currentQuery: $currentQuery,
        );
    }

    /**
     * @param array<string, bool> $grantedPermissions
     * @param list<string>        $allowedModuleIds
     *
     * @return array{
     *     apps: list<array<string, mixed>>,
     *     activeApp: array<string, mixed>|null,
     *     isHomeLauncher: bool,
     *     activeTitle: string,
     *     backUrl: string|null,
     *     searchEntries: list<array<string, string>>
     * }
     */
    public static function build(
        array $grantedPermissions,
        array $allowedModuleIds,
        bool $canConfig,
        bool $procurementEnabled,
        bool $accountingEnabled,
        bool $hrEnabled,
        string $currentPath,
        string $currentQuery = '',
    ): array {
        $hasGrant       = static fn (string $perm): bool => isset($grantedPermissions[$perm]);
        $canEmployees   = $hasGrant('employees');
        $canPurchasing  = $hasGrant('receivings') && $procurementEnabled;
        $normalizedPath = trim($currentPath, '/');
        $segments       = $normalizedPath === '' ? [] : explode('/', $normalizedPath);
        $firstSegment   = $segments[0] ?? '';
        $secondSegment  = $segments[1] ?? '';
        $isHomeLauncher = $normalizedPath === '' || $normalizedPath === 'home' || $normalizedPath === 'home/index';

        $apps = [];

        // 1. Dashboards
        $dashboardMenus = [];

        if ($hasGrant('reports')) {
            $dashboardMenus[] = self::link('Dashboards', 'analytics');
            $dashboardMenus[] = self::link('Sales', 'analytics?d=sales');
            $dashboardMenus[] = self::link('Accounting', 'analytics?d=accounting');
            $dashboardMenus[] = self::link('Inventory', 'analytics?d=warehouse');
            $dashboardMenus[] = self::link('Projects', 'analytics?d=projects');
            $dashboardMenus[] = self::link('Payroll', 'analytics?d=payroll');
            $apps[]           = self::app('dashboard', 'Dashboards', 'dashboard', 'analytics', $dashboardMenus);
        } else {
            $dashboardMenus[] = self::link('Overview', 'home/dashboard');
            $apps[]           = self::app('dashboard', 'Dashboards', 'dashboard', 'home/dashboard', $dashboardMenus);
        }

        // 2. Point of Sale
        if ($hasGrant('sales')) {
            $posMenus = [
                self::link('Dashboard', 'sales_terminal/dashboard'),
                self::link('Sales Terminal', 'sales_terminal'),
                self::group('Orders', [
                    self::link('Orders & Takings', 'sales/manage'),
                    self::link('Shifts & Cash Control', 'register_shifts'),
                    self::link('Cashups', 'cashups'),
                ]),
                self::group('Promotions', [
                    self::link('Gift Cards', 'giftcards'),
                    self::link('Discounts', 'discounts'),
                ]),
            ];
            $apps[] = self::app('pos', 'Point of Sale', 'pos', 'sales_terminal/dashboard', $posMenus);
        }

        // 3. Sales & Invoicing (Odoo 19 Sales hierarchy)
        if ($hasGrant('sales')) {
            $salesMenus = [
                self::group('Orders', [
                    self::link('Quotations', 'sales/orders?view=quotations'),
                    self::link('Orders', 'sales/orders?view=orders'),
                    self::link('Sales History', 'sales/manage'),
                    self::link('Customers', 'customers'),
                ]),
                self::group('To Invoice', [
                    self::link('Orders to Invoice', 'sales/orders?view=to_invoice'),
                    self::link('Invoices', 'sales/orders?view=invoices'),
                    self::link('Invoice Payments', 'payment_receipts'),
                    self::link('Credit Memos', 'credit_notes'),
                ]),
                self::group('Fulfillment', [
                    self::link('Delivery Notes', 'delivery_notes'),
                    self::link('Sales Refunds', 'sales/mode/return'),
                    self::link('Accounts Receivable', 'accounting/accountsReceivable'),
                ]),
                self::link('Products', 'items'),
                self::link('Reporting', 'analytics?d=sales'),
            ];
            $apps[] = self::app('sales', 'Sales', 'sales', 'sales/orders', $salesMenus);
        }

        // 4. Accounting & Invoicing (Odoo 19 unified hierarchy)
        $accountingMenus = [];

        if ($hasGrant('reports') && $accountingEnabled) {
            $accountingMenus[] = self::link('Overview', 'accounting');

            $customerItems = [
                self::link('Invoices', 'accounting/invoices'),
                self::link('Credit Notes', 'credit_notes'),
                self::link('Payments', 'payment_receipts'),
                self::link('Accounts Receivable', 'accounting/accountsReceivable'),
                self::link('Customers', 'customers'),
            ];
            $accountingMenus[] = self::group('Customers', $customerItems);

            $vendorItems = [
                self::link('Bills', 'accounting/bills'),
                self::link('Accounts Payable', 'accounting/accountsPayable'),
                self::link('Vendors', 'suppliers'),
            ];

            if ($hasGrant('accounting') && $hasGrant('debit_notes')) {
                $vendorItems[] = self::link('Debit Notes', 'debit_notes');
            }
            $accountingMenus[] = self::group('Vendors', $vendorItems);

            $ledgerItems = [
                self::link('Journal Entries', 'accounting/journalEntries'),
                self::link('General Ledger', 'accounting/generalLedger'),
                self::link('Chart of Accounts', 'accounting/chartOfAccounts'),
                self::link('Cash & Bank', 'accounting/cashBank'),
                self::link('Bank Reconciliation', 'accounting/bankReconciliation'),
                self::link('Petty Cash', 'accounting/pettyCash'),
                self::link('Periods & Close', 'accounting/periods'),
                self::link('Fixed Assets', 'accounting/fixedAssets'),
                self::link('Tax & Compliance', 'accounting/taxCompliance'),
            ];

            if ($hasGrant('reports_payments')) {
                $ledgerItems[] = self::link('Payment Reconciliation', 'payment_reconciliation');
            }

            if ($canEmployees) {
                $ledgerItems[] = self::link('Fixed Asset Register', 'asset_register');
            }
            $accountingMenus[] = self::group('Accounting', $ledgerItems);

            $accountingMenus[] = self::group('Reporting', [
                self::link('Profit & Loss (P&L)', 'accounting/profitLoss'),
                self::link('Balance Sheet', 'accounting/balanceSheet'),
                self::link('Cash Flow Statement', 'accounting/cashFlow'),
                self::link('Trial Balance', 'accounting/trialBalance'),
                self::link('Budgets & Cost Centres', 'accounting/budgets'),
                self::link('Controls & Audit', 'accounting/controls'),
            ]);

            $configItems = [
                self::link('Accounting Settings', 'accounting/accountingSettings'),
                self::link('Account Groups', 'accounting/accountGroups'),
                self::link('Journal Types', 'accounting/journalTypes'),
                self::link('Multi-Currency / FX', 'accounting/multiCurrency'),
                self::link('Renewal Alerts', 'accounting/renewalAlerts'),
            ];

            if ($hasGrant('taxes')) {
                $configItems[] = self::link('Taxes', 'taxes');
            }
            $accountingMenus[] = self::group('Configuration', $configItems);
        } elseif ($hasGrant('reports')) {
            // Lean Invoicing mode when full Accounting is disabled
            $accountingMenus[] = self::link('Invoices', 'accounting/invoices');
            $accountingMenus[] = self::link('Bills', 'accounting/bills');
            $accountingMenus[] = self::link('Payments', 'payment_receipts');
            $accountingMenus[] = self::link('Credit Notes', 'credit_notes');
        } elseif ($hasGrant('taxes') || $canEmployees) {
            if ($canEmployees) {
                $accountingMenus[] = self::link('Fixed Assets', 'asset_register');
            }

            if ($hasGrant('taxes')) {
                $accountingMenus[] = self::link('Taxes', 'taxes');
            }
        }

        if ($accountingMenus !== []) {
            $appLabel              = $accountingEnabled ? 'Accounting' : 'Invoicing';
            $defaultAccountingPath = $hasGrant('reports')
                ? ($accountingEnabled ? 'accounting' : 'accounting/invoices')
                : $accountingMenus[0]['path'];
            $apps[] = self::app('accounting', $appLabel, 'accounting', $defaultAccountingPath, $accountingMenus);
        }

        // 5. Inventory
        $inventoryMenus = [];

        if ($hasGrant('items')) {
            $inventoryMenus[] = self::link('Overview', 'inventory');

            $opItems = [
                self::link('Receipts', 'inventory/operations/receipts'),
                self::link('Deliveries', 'inventory/operations/deliveries'),
                self::link('Internal Transfers', 'inventory/operations/internal'),
                self::link('Physical Inventory', 'inventory/physical_inventory'),
                self::link('Scrap', 'inventory/scrap'),
                self::link('Replenishment', 'inventory/replenishment'),
            ];
            $inventoryMenus[] = self::group('Operations', $opItems);

            $inventoryMenus[] = self::group('Products', [
                self::link('Products', 'inventory/products'),
                self::link('Non-Inventory', 'inventory/products?stock_type=1'),
                self::link('Services', 'inventory/products?item_type=1'),
                ...($hasGrant('item_kits') ? [self::link('Bundles', 'item_kits')] : []),
                ...($hasGrant('attributes') ? [self::link('Attributes', 'attributes')] : []),
            ]);
        } else {
            if ($hasGrant('item_kits')) {
                $inventoryMenus[] = self::link('Bundles', 'item_kits');
            }
            if ($hasGrant('attributes')) {
                $inventoryMenus[] = self::link('Attributes', 'attributes');
            }
        }

        if ($hasGrant('items')) {
            $reportingItems = [
                self::link('Stock', 'inventory/reporting/stock'),
                self::link('Moves History', 'inventory/reporting/moves'),
                self::link('Moves Analysis', 'inventory/reporting/analysis'),
                self::link('Returns', 'inventory/reporting/returns'),
            ];

            if ($hasGrant('reports')) {
                $reportingItems[] = self::link('Low Inventory', 'reports/inventory_low');
                $reportingItems[] = self::link('Inventory Valuation', 'reports/inventory_summary');
            }
            $inventoryMenus[] = self::group('Reporting', $reportingItems);

            $configItems = [
                self::link('Warehouses', 'inventory/config/warehouses'),
                self::link('Operations Types', 'inventory/config/operation_types'),
                self::link('Categories', 'inventory/config/categories'),
            ];

            if ($canConfig) {
                $configItems[] = self::link('Settings', 'inventory/config/settings');
            }
            $inventoryMenus[] = self::group('Configuration', $configItems);
        }

        if ($inventoryMenus !== []) {
            $apps[] = self::app('inventory', 'Inventory', 'inventory', $inventoryMenus[0]['path'] ?? 'inventory', $inventoryMenus);
        }

        // 6. Purchases
        $purchaseMenus = [];

        if ($canPurchasing) {
            $purchaseMenus[] = self::link('Purchase Orders', 'purchase_orders');
            $purchaseMenus[] = self::link('Receivings / Bills', 'receivings');
        }

        if ($hasGrant('suppliers')) {
            $purchaseMenus[] = self::link('Suppliers', 'suppliers');
        }

        if ($hasGrant('reports') && $purchaseMenus !== []) {
            $purchaseMenus[] = self::link('Accounts Payable', 'accounting/accountsPayable');
        }

        if ($purchaseMenus !== []) {
            $apps[] = self::app('purchases', 'Purchases', 'purchases', $purchaseMenus[0]['path'], $purchaseMenus);
        }

        // 7. Expenses (Odoo Expenses hierarchy)
        $expenseMenus = [];

        if ($hasGrant('expenses')) {
            $expenseMenus[] = self::link('My Expenses', 'expenses');
            $expenseMenus[] = self::link('Pending Approval', 'expenses?status=pending_approval');

            $expReportItems = [
                self::link('Expense Analysis', 'expenses/report'),
            ];
            if ($hasGrant('reports')) {
                $expReportItems[] = self::link('Category Summary', 'reports/summary_expenses_categories');
                $expReportItems[] = self::link('Graphical Summary', 'reports/graphical_summary_expenses_categories');
            }
            $expenseMenus[] = self::group('Reporting', $expReportItems);
        }

        if ($hasGrant('expenses_categories')) {
            $expenseMenus[] = self::group('Configuration', [
                self::link('Expense Categories', 'expenses_categories'),
            ]);
        }

        if ($expenseMenus !== []) {
            $apps[] = self::app('expenses', 'Expenses', 'expenses', $expenseMenus[0]['path'], $expenseMenus);
        }

        // 8. Contacts (Odoo Standalone Contacts Directory)
        $contactMenus = [];

        if ($hasGrant('customers') || $hasGrant('suppliers') || $hasGrant('messages')) {
            $contactMenus[] = self::link('Contacts', 'contacts');
        }

        if ($hasGrant('customers')) {
            $contactMenus[] = self::link('Customers', 'customers');
            $contactMenus[] = self::link('Credit & Balances', 'customers?status=with_balance');
        }

        if ($hasGrant('suppliers')) {
            $contactMenus[] = self::link('Suppliers', 'suppliers');
        }

        if ($hasGrant('messages')) {
            $contactMenus[] = self::link('Messages', 'messages');
        }

        if ($hasGrant('reports') && $contactMenus !== []) {
            $contactMenus[] = self::group('Reporting', [
                self::link('Customer Sales', 'reports/summary_customers'),
                self::link('Specific Customer', 'reports/specific_customers'),
                self::link('Accounts Receivable', 'accounting/accountsReceivable'),
                self::link('Accounts Payable', 'accounting/accountsPayable'),
            ]);
        }

        if ($contactMenus !== []) {
            $apps[] = self::app('contacts', 'Contacts', 'contacts', $contactMenus[0]['path'], $contactMenus);
        }

        // 9. Employees (Odoo Employees directory & HR)
        $hrMenus = [];

        if ($canEmployees) {
            $hrMenus[] = self::link('Employees', 'employees');
            $hrMenus[] = self::group('Departments & Org', [
                self::link('Departments', 'hr/departments'),
                self::link('Designations', 'hr/designations'),
                self::link('Stations / Branches', 'hr/stations'),
            ]);
            $hrMenus[] = self::group('Staff Changes', [
                self::link('Status Changes', 'hr/statusChanges'),
                self::link('Particular Changes', 'hr/particularChanges'),
            ]);
        }

        if (in_array('timeclocks', $allowedModuleIds, true) || $hasGrant('timeclocks')) {
            $hrMenus[] = self::link('Timeclocks', 'timeclocks');
        }

        if ($hrMenus !== []) {
            $apps[] = self::app('hr', 'Employees', 'hr', $hrMenus[0]['path'], $hrMenus);
        }

        // 9b. Payroll (standalone module matching Odoo Payroll hierarchy)
        if ($hasGrant('payroll') && $hrEnabled) {
            $payrollMenus = [
                self::link('Dashboard', 'payroll'),
                self::link('Time Offs', 'payroll/workingDays'),
                self::group('Payslips', [
                    self::link('Payslips', 'payroll/payslips'),
                    self::link('Pay Runs', 'payroll/runs'),
                    self::link('Manage Allowances', 'hr/allowances'),
                    self::link('Manage Deductions', 'hr/deductions'),
                    self::link('Loans / Advance Salary', 'hr/loans'),
                    self::link('Bulk Recovery', 'hr/bulkRecovery'),
                ]),
                self::group('Reporting', [
                    self::link('Payroll Summary', 'payroll/report'),
                    self::link('Compliance (SDL / WCF / NSSF)', 'payroll/compliance'),
                    self::link('PAYE Brackets', 'payroll/paye'),
                    self::link('Health Insurance (NHIF)', 'payroll/healthInsurance'),
                    self::link('Payroll Returns', 'payroll/returns'),
                ]),
                self::group('Configuration', [
                    self::link('Salary Structures', 'payroll/salaryStructures'),
                    self::link('Registered Banks', 'hr/banks'),
                    self::link('Accounting Settings', 'payroll/accountingSettings'),
                ]),
            ];
            $apps[] = self::app('payroll', 'Payroll', 'payroll', 'payroll', $payrollMenus);
        }

        // 10. Projects
        if ($canEmployees) {
            $projectMenus = [
                self::link('Portfolio', 'projects'),
                self::link('My Tasks', 'projects/tasks?scope=my'),
                self::link('All Tasks', 'projects/tasks?scope=all'),
            ];

            if ($hasGrant('reports')) {
                $projectMenus[] = self::group('Reporting', [
                    self::link('Tasks Analysis', 'projects/tasks?view=pivot'),
                    self::link('Portfolio Analytics', 'analytics/projects'),
                ]);
            }
            $apps[] = self::app('projects', 'Projects', 'projects', 'projects', $projectMenus);
        }

        // 11. Reporting
        if ($hasGrant('reports')) {
            $reportMenus = [
                self::link('Operational Reports', 'reports'),
                self::link('Business Analytics', 'analytics/business'),
                self::link('On-Progress', 'analytics/progress'),
            ];
            $apps[] = self::app('reports', 'Reporting', 'reports', 'reports', $reportMenus);
        }

        // 12. Settings
        if ($canConfig) {
            $settingsMenus = [
                self::link('Configuration', 'config'),
                self::link('Document Templates', 'config?tab=document_templates'),
                self::link('Stores / Branches', 'stores'),
            ];
            $apps[] = self::app('settings', 'Settings', 'settings', 'config', $settingsMenus);
        }

        // Include any ungrouped allowed modules dynamically so no route becomes unreachable.
        $registeredSegments = self::collectBaseSegments($apps);

        foreach ($allowedModuleIds as $moduleId) {
            if (
                isset($registeredSegments[$moduleId])
                || in_array($moduleId, ['home', 'office', 'reports', 'expenses', 'expenses_categories'], true)
            ) {
                continue;
            }
            $label  = ucwords(str_replace('_', ' ', $moduleId));
            $apps[] = self::app($moduleId, $label, 'default', $moduleId, [
                self::link($label, $moduleId),
            ]);
        }

        $activeApp     = null;
        $activeTitle   = 'Apps';
        $searchEntries = [];
        $bestScore     = -1;

        foreach ($apps as $appIndex => &$app) {
            $appActive       = false;
            $bestAppScore    = -1;
            $matchedLabel    = $app['label'];
            $searchEntries[] = [
                'appId'    => $app['id'],
                'appLabel' => $app['label'],
                'label'    => $app['label'],
                'path'     => $app['url'],
                'type'     => 'app',
            ];

            foreach ($app['menus'] as &$menu) {
                if (isset($menu['children'])) {
                    foreach ($menu['children'] as &$child) {
                        $score           = self::matchScore($child['path'], $normalizedPath, $currentQuery, (string) $app['id']);
                        $child['_score'] = $score;
                        $searchEntries[] = [
                            'appId'    => $app['id'],
                            'appLabel' => $app['label'],
                            'label'    => $child['label'],
                            'path'     => $child['path'],
                            'type'     => 'menu',
                        ];

                        if ($score > $bestAppScore && $score > 0) {
                            $bestAppScore = $score;
                            $matchedLabel = $child['label'];
                        }
                    }
                    unset($child);
                } else {
                    $score           = self::matchScore($menu['path'], $normalizedPath, $currentQuery, (string) $app['id']);
                    $menu['_score']  = $score;
                    $searchEntries[] = [
                        'appId'    => $app['id'],
                        'appLabel' => $app['label'],
                        'label'    => $menu['label'],
                        'path'     => $menu['path'],
                        'type'     => 'menu',
                    ];

                    if ($score > $bestAppScore && $score > 0) {
                        $bestAppScore = $score;
                        $matchedLabel = $menu['label'];
                    }
                }
            }
            unset($menu);

            // Mark only the highest-scoring item(s) active to prevent double highlights.
            foreach ($app['menus'] as &$menu) {
                if (isset($menu['children'])) {
                    $groupActive = false;

                    foreach ($menu['children'] as &$child) {
                        $isMatch         = $bestAppScore > 0 && ($child['_score'] ?? 0) === $bestAppScore;
                        $child['active'] = $isMatch;
                        unset($child['_score']);

                        if ($isMatch) {
                            $groupActive = true;
                        }
                    }
                    unset($child);
                    $menu['active'] = $groupActive;

                    if ($groupActive) {
                        $appActive = true;
                    }
                } else {
                    $isMatch        = $bestAppScore > 0 && ($menu['_score'] ?? 0) === $bestAppScore;
                    $menu['active'] = $isMatch;
                    unset($menu['_score']);

                    if ($isMatch) {
                        $appActive = true;
                    }
                }
            }
            unset($menu);

            $app['active'] = false;

            if (! $isHomeLauncher && $appActive && $bestAppScore > $bestScore) {
                $bestScore   = $bestAppScore;
                $activeApp   = $appIndex;
                $activeTitle = $matchedLabel;
            }
        }
        unset($app);

        $resolvedActiveApp = null;

        if ($activeApp !== null) {
            $apps[$activeApp]['active'] = true;
            $resolvedActiveApp          = $apps[$activeApp];
        } elseif (! $isHomeLauncher && $firstSegment !== '') {
            $activeTitle = ucwords(str_replace(['_', '-'], ' ', $firstSegment));
        }

        $backUrl = self::resolveBackUrl($segments, $resolvedActiveApp, $isHomeLauncher);

        return [
            'apps'           => $apps,
            'activeApp'      => $resolvedActiveApp,
            'isHomeLauncher' => $isHomeLauncher,
            'activeTitle'    => $activeTitle,
            'backUrl'        => $backUrl,
            'searchEntries'  => $searchEntries,
        ];
    }

    /**
     * @param list<array<string, mixed>> $menus
     *
     * @return array<string, mixed>
     */
    private static function app(string $id, string $label, string $icon, string $url, array $menus): array
    {
        return [
            'id'     => $id,
            'label'  => $label,
            'icon'   => $icon,
            'url'    => $url,
            'menus'  => $menus,
            'active' => false,
        ];
    }

    /**
     * @return array{label: string, path: string, active: bool}
     */
    private static function link(string $label, string $path): array
    {
        return [
            'label'  => $label,
            'path'   => $path,
            'active' => false,
        ];
    }

    /**
     * @param list<array{label: string, path: string, active: bool}> $children
     *
     * @return array{label: string, children: list<array{label: string, path: string, active: bool}>, active: bool}
     */
    private static function group(string $label, array $children): array
    {
        return [
            'label'    => $label,
            'children' => $children,
            'active'   => false,
        ];
    }

    /**
     * @param list<array<string, mixed>> $apps
     *
     * @return array<string, true>
     */
    private static function collectBaseSegments(array $apps): array
    {
        $segments = [];

        foreach ($apps as $app) {
            foreach ($app['menus'] as $menu) {
                $paths = isset($menu['children'])
                    ? array_column($menu['children'], 'path')
                    : [$menu['path']];

                foreach ($paths as $path) {
                    $base            = explode('/', explode('?', $path, 2)[0], 2)[0];
                    $segments[$base] = true;
                }
            }
        }

        return $segments;
    }

    public static function matchScore(string $menuPath, string $currentPath, string $currentQuery, string $appId = ''): int
    {
        [$itemPath, $itemQuery] = array_pad(explode('?', $menuPath, 2), 2, '');
        $itemPath               = trim($itemPath, '/');
        $currentPath            = trim($currentPath, '/');

        if ($currentPath === '') {
            return 0;
        }

        $currentSegments = explode('/', $currentPath);
        $firstSegment    = $currentSegments[0] ?? '';
        $secondSegment   = $currentSegments[1] ?? '';

        if ($itemQuery !== '') {
            if ($itemPath === 'inventory/products') {
                parse_str($itemQuery, $expectedParams);
                parse_str($currentQuery, $actualParams);

                if (in_array($currentPath, ['inventory/products', 'items'], true)) {
                    foreach ($expectedParams as $key => $val) {
                        if (($actualParams[$key] ?? null) !== $val) {
                            return 0;
                        }
                    }

                    return 100;
                }

                return 0;
            }

            if ($itemPath === 'sales/orders' && $itemQuery === 'view=quotations') {
                parse_str($currentQuery, $actualParams);

                if ($currentPath === 'sales/orders' && (($actualParams['view'] ?? '') === '' || ($actualParams['view'] ?? '') === 'quotations')) {
                    return 95;
                }

                if ($firstSegment === 'sales' && $secondSegment === 'order') {
                    return 75;
                }
            }

            if ($currentPath !== $itemPath) {
                return 0;
            }
            parse_str($itemQuery, $expectedParams);
            parse_str($currentQuery, $actualParams);

            foreach ($expectedParams as $key => $val) {
                if (($actualParams[$key] ?? null) !== $val) {
                    return 0;
                }
            }

            return 100;
        }

        if ($itemPath === 'inventory') {
            if (in_array($currentPath, ['inventory', 'inventory/index', 'items/overview'], true)) {
                return 95;
            }

            return $firstSegment === 'inventory' ? 20 : 0;
        }

        if ($itemPath === 'inventory/products') {
            parse_str($currentQuery, $actualParams);

            if (in_array($currentPath, ['inventory/products', 'items'], true) && ! isset($actualParams['stock_type']) && ! isset($actualParams['item_type'])) {
                return 90;
            }

            if ($firstSegment === 'items' && ($secondSegment === 'view' || $secondSegment === 'form')) {
                return 75;
            }

            return 0;
        }

        if ($itemPath === 'items') {
            parse_str($currentQuery, $actualParams);

            if ($firstSegment === 'items' && ! isset($actualParams['stock_type']) && ! isset($actualParams['item_type'])) {
                return 80;
            }

            return 0;
        }

        if ($itemPath === 'payroll') {
            if ($currentPath === 'payroll' || $currentPath === 'payroll/index') {
                return 95;
            }

            return $firstSegment === 'payroll' ? 15 : 0;
        }

        if ($itemPath === 'payroll/runs') {
            if ($currentPath === 'payroll/runs' || ($firstSegment === 'payroll' && in_array($secondSegment, ['items', 'view', 'runPrint'], true))) {
                return 90;
            }

            return 0;
        }

        if ($itemPath === 'payroll/payslips') {
            if ($currentPath === 'payroll/payslips' || ($firstSegment === 'payroll' && in_array($secondSegment, ['payslip', 'payslipPrint'], true))) {
                return 90;
            }

            return 0;
        }

        if ($itemPath === 'payroll/report' && $currentPath === 'payroll/reportPrint') {
            return 90;
        }

        if ($itemPath === 'payroll/salaryStructures' && $firstSegment === 'salary_structures') {
            return 85;
        }

        if ($itemPath === 'expenses') {
            parse_str($currentQuery, $actualParams);

            if (($actualParams['status'] ?? '') === 'pending_approval') {
                return 10;
            }

            if ($currentPath === 'expenses' || $currentPath === 'expenses/index' || ($firstSegment === 'expenses' && in_array($secondSegment, ['view', 'print'], true))) {
                return 95;
            }

            return $firstSegment === 'expenses' ? 15 : 0;
        }

        if ($itemPath === 'expenses/report' && in_array($currentPath, ['expenses/report', 'expenses/reportPrint'], true)) {
            return 90;
        }

        if ($itemPath === 'expenses_categories') {
            if ($currentPath === 'expenses_categories' || $firstSegment === 'expenses_categories') {
                return 90;
            }

            return 0;
        }

        if ($itemPath === 'contacts') {
            if ($currentPath === 'contacts' || $currentPath === 'contacts/index' || $firstSegment === 'contacts') {
                return 98;
            }

            return 0;
        }

        if ($itemPath === 'suppliers') {
            if ($currentPath === 'suppliers' || $currentPath === 'suppliers/index' || ($firstSegment === 'suppliers' && in_array($secondSegment, ['view', 'print'], true))) {
                return $appId === 'contacts' ? 96 : 75;
            }

            return $firstSegment === 'suppliers' ? ($appId === 'contacts' ? 90 : 50) : 0;
        }

        if ($itemPath === 'messages') {
            if ($currentPath === 'messages' || $firstSegment === 'messages') {
                return 96;
            }

            return 0;
        }

        if ($itemPath === 'customers') {
            parse_str($currentQuery, $actualParams);

            if (($actualParams['status'] ?? '') === 'with_balance') {
                return $appId === 'contacts' ? 10 : 0;
            }

            if ($currentPath === 'customers' || $currentPath === 'customers/index' || ($firstSegment === 'customers' && in_array($secondSegment, ['view', 'print', 'csvImport'], true))) {
                return $appId === 'contacts' ? 96 : 75;
            }

            return $firstSegment === 'customers' ? ($appId === 'contacts' ? 90 : 50) : 0;
        }

        if ($itemPath === 'employees') {
            if ($currentPath === 'employees' || $currentPath === 'employees/index' || ($firstSegment === 'employees' && in_array($secondSegment, ['view', 'print'], true))) {
                return 90;
            }

            return $firstSegment === 'employees' ? 70 : 0;
        }

        if ($itemPath === 'config') {
            parse_str($currentQuery, $actualParams);

            if ($firstSegment === 'config' && ($actualParams['tab'] ?? '') !== 'document_templates') {
                return 80;
            }

            return 0;
        }

        if ($itemPath === 'analytics') {
            parse_str($currentQuery, $actualParams);

            if ($firstSegment === 'analytics' && ($actualParams['d'] ?? '') === '') {
                return 80;
            }

            return $firstSegment === 'analytics' ? 30 : 0;
        }

        if ($itemPath === 'sales_terminal/dashboard') {
            return $currentPath === 'sales_terminal/dashboard' ? 95 : 0;
        }

        if ($itemPath === 'sales_terminal') {
            if ($currentPath === 'sales_terminal' || $currentPath === 'sales_terminal/index' || ($firstSegment === 'sales' && $secondSegment === 'quick')) {
                return 95;
            }

            return 0;
        }

        if ($itemPath === 'sales') {
            return ($firstSegment === 'sales' && ! in_array($secondSegment, ['manage', 'mode', 'orders', 'order', 'quick'], true)) ? 75 : 0;
        }

        if ($itemPath === 'projects') {
            if ($currentPath === 'projects' || $currentPath === 'projects/index' || ($firstSegment === 'projects' && in_array($secondSegment, ['view', 'print'], true))) {
                return 95;
            }

            return $firstSegment === 'projects' ? 40 : 0;
        }

        if ($itemPath === 'accounting') {
            if ($currentPath === 'accounting' || $currentPath === 'accounting/index') {
                return 90;
            }

            return $firstSegment === 'accounting' ? 20 : 0;
        }

        if ($currentPath === $itemPath) {
            return 90;
        }

        if (str_contains($itemPath, '/') && str_starts_with($currentPath, $itemPath . '/')) {
            return 70;
        }

        if (! str_contains($itemPath, '/') && $firstSegment === $itemPath) {
            return 50;
        }

        return 0;
    }

    /**
     * @param list<string>              $segments
     * @param array<string, mixed>|null $activeApp
     */
    private static function resolveBackUrl(array $segments, ?array $activeApp, bool $isHomeLauncher): ?string
    {
        if ($isHomeLauncher || count($segments) < 2) {
            return null;
        }

        if ($segments[0] === 'sales' && $segments[1] === 'order') {
            return 'sales/orders';
        }

        if ($segments[0] === 'inventory' && $segments[1] === 'transfer') {
            return 'inventory';
        }

        if ($segments[0] === 'payroll' && in_array($segments[1], ['items', 'view', 'runPrint'], true)) {
            return 'payroll/runs';
        }

        if ($segments[0] === 'payroll' && in_array($segments[1], ['payslip', 'payslipPrint'], true)) {
            return 'payroll/payslips';
        }

        if ($segments[0] === 'payroll' && $segments[1] === 'reportPrint') {
            return 'payroll/report';
        }

        if ($segments[0] === 'salary_structures' || ($segments[0] === 'payroll' && $segments[1] === 'salaryStructures' && count($segments) > 2)) {
            return 'payroll/salaryStructures';
        }

        if ($segments[0] === 'expenses' && in_array($segments[1], ['view', 'print'], true)) {
            return 'expenses';
        }

        if ($segments[0] === 'expenses' && $segments[1] === 'reportPrint') {
            return 'expenses/report';
        }

        if ($segments[0] === 'expenses_categories' && count($segments) > 1) {
            return 'expenses_categories';
        }

        if ($segments[0] === 'customers' && in_array($segments[1], ['view', 'print', 'csvImport'], true)) {
            return 'customers';
        }

        if ($segments[0] === 'suppliers' && in_array($segments[1], ['view', 'print'], true)) {
            return 'suppliers';
        }

        if ($segments[0] === 'contacts' && count($segments) > 1) {
            return 'contacts';
        }

        if ($segments[0] === 'employees' && in_array($segments[1], ['view', 'print'], true)) {
            return 'employees';
        }

        if ($segments[0] === 'projects' && $segments[1] === 'task') {
            return 'projects/tasks';
        }

        if ($segments[0] === 'projects' && in_array($segments[1], ['view', 'print'], true)) {
            return 'projects';
        }

        $detailActions = ['view', 'edit', 'form', 'receipt', 'invoice', 'detail', 'details', 'customerStatement'];

        if (in_array($segments[1], $detailActions, true) || ctype_digit($segments[1])) {
            return $segments[0];
        }

        if (count($segments) >= 3 && (ctype_digit($segments[2]) || in_array($segments[2], $detailActions, true))) {
            return $activeApp['url'] ?? $segments[0];
        }

        return null;
    }
}
