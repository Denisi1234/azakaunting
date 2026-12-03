<?php

namespace Tests\Libraries;

use App\Libraries\NavigationRegistry;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class NavigationRegistryTest extends CIUnitTestCase
{
    public function testBuildIdentifiesHomeLauncherOnRootAndHomePath(): void
    {
        $grants = ['sales' => true, 'items' => true, 'reports' => true];

        $rootNav = NavigationRegistry::build($grants, ['sales', 'items', 'reports'], true, true, true, true, '');
        $homeNav = NavigationRegistry::build($grants, ['sales', 'items', 'reports'], true, true, true, true, 'home');

        $this->assertTrue($rootNav['isHomeLauncher']);
        $this->assertNull($rootNav['activeApp']);
        $this->assertTrue($homeNav['isHomeLauncher']);
        $this->assertNotEmpty($homeNav['apps']);
        $this->assertNotEmpty($homeNav['searchEntries']);
    }

    public function testBuildActivatesDashboardAppOnAnalyticsRoute(): void
    {
        $nav = NavigationRegistry::build(
            ['reports' => true],
            ['reports'],
            false,
            false,
            false,
            false,
            'analytics',
            'd=accounting',
        );

        $this->assertFalse($nav['isHomeLauncher']);
        $this->assertNotNull($nav['activeApp']);
        $this->assertSame('dashboard', $nav['activeApp']['id']);
        $this->assertSame('Accounting', $nav['activeTitle']);
    }

    public function testBuildActivatesAccountingAndResolvesActiveSubmenu(): void
    {
        $nav = NavigationRegistry::build(
            ['reports' => true, 'taxes' => true],
            ['reports', 'taxes'],
            false,
            false,
            true,
            false,
            'accounting/profitLoss',
        );

        $this->assertFalse($nav['isHomeLauncher']);
        $this->assertNotNull($nav['activeApp']);
        $this->assertSame('accounting', $nav['activeApp']['id']);
        $this->assertSame('Profit & Loss (P&L)', $nav['activeTitle']);

        $activeTopMenus = array_values(array_filter(
            $nav['activeApp']['menus'],
            static fn (array $menu): bool => ! empty($menu['active']),
        ));
        $this->assertCount(1, $activeTopMenus);
        $this->assertSame('Reporting', $activeTopMenus[0]['label']);
    }

    public function testBuildMatchesQueryScopedInventoryItems(): void
    {
        $grants = ['items' => true];

        $productsNav = NavigationRegistry::build($grants, ['items'], false, false, false, false, 'items', '');
        $servicesNav = NavigationRegistry::build($grants, ['items'], false, false, false, false, 'items', 'item_type=1');

        $this->assertSame('Products', $productsNav['activeTitle']);
        $this->assertSame('Services', $servicesNav['activeTitle']);
        $this->assertSame('inventory', $servicesNav['activeApp']['id']);
    }

    public function testBuildResolvesMobileBackUrlOnDetailRoutes(): void
    {
        $nav = NavigationRegistry::build(
            ['employees' => true],
            ['employees'],
            false,
            false,
            false,
            false,
            'projects/view/42',
        );

        $this->assertSame('projects', $nav['backUrl']);
    }

    public function testBuildRespectsPermissionGrantsAndHidesUnauthorizedApps(): void
    {
        $nav = NavigationRegistry::build(
            ['customers' => true],
            ['customers'],
            false,
            false,
            false,
            false,
            'home',
        );

        $appIds = array_column($nav['apps'], 'id');

        $this->assertContains('dashboard', $appIds);
        $this->assertContains('contacts', $appIds);
        $this->assertNotContains('accounting', $appIds);
        $this->assertNotContains('pos', $appIds);
        $this->assertNotContains('settings', $appIds);
    }

    public function testBuildActivatesPosAppOnSalesTerminalDashboardRoute(): void
    {
        $nav = NavigationRegistry::build(
            ['sales' => true],
            ['sales'],
            false,
            false,
            false,
            false,
            'sales_terminal/dashboard',
        );

        $this->assertFalse($nav['isHomeLauncher']);
        $this->assertNotNull($nav['activeApp']);
        $this->assertSame('pos', $nav['activeApp']['id']);
        $this->assertSame('Dashboard', $nav['activeTitle']);
    }

    public function testBuildActivatesPosTerminalOnSalesQuickRoute(): void
    {
        $nav = NavigationRegistry::build(
            ['sales' => true],
            ['sales'],
            false,
            false,
            false,
            false,
            'sales/quick',
        );

        $this->assertNotNull($nav['activeApp']);
        $this->assertSame('pos', $nav['activeApp']['id']);
        $this->assertSame('Sales Terminal', $nav['activeTitle']);
    }

    public function testBuildExcludesLegacyPosRegisterFromPosMenus(): void
    {
        $nav = NavigationRegistry::build(
            ['sales' => true],
            ['sales'],
            false,
            false,
            false,
            false,
            'sales_terminal/dashboard',
        );

        $posLabels = array_column($nav['activeApp']['menus'], 'label');

        $this->assertContains('Dashboard', $posLabels);
        $this->assertContains('Sales Terminal', $posLabels);
        $this->assertNotContains('POS Register', $posLabels);
    }

    public function testBuildActivatesInventoryAppAcrossOdooRoutes(): void
    {
        $grants  = ['sales' => true, 'items' => true, 'reports' => true];
        $modules = ['sales', 'items', 'reports'];

        $overview       = NavigationRegistry::build($grants, $modules, true, true, true, true, 'inventory');
        $receipts       = NavigationRegistry::build($grants, $modules, true, true, true, true, 'inventory/operations/receipts');
        $products       = NavigationRegistry::build($grants, $modules, true, true, true, true, 'inventory/products');
        $legacyItems    = NavigationRegistry::build($grants, $modules, true, true, true, true, 'items');
        $stockReport    = NavigationRegistry::build($grants, $modules, true, true, true, true, 'inventory/reporting/stock');
        $warehouses     = NavigationRegistry::build($grants, $modules, true, true, true, true, 'inventory/config/warehouses');
        $invSettings    = NavigationRegistry::build($grants, $modules, true, true, true, true, 'inventory/config/settings');
        $globalSettings = NavigationRegistry::build($grants, $modules, true, true, true, true, 'config');

        $this->assertSame('inventory', $overview['activeApp']['id']);
        $this->assertSame('Overview', $overview['activeTitle']);
        $this->assertSame('inventory', $receipts['activeApp']['id']);
        $this->assertSame('Receipts', $receipts['activeTitle']);
        $this->assertSame('inventory', $products['activeApp']['id']);
        $this->assertSame('Products', $products['activeTitle']);
        $this->assertSame('inventory', $legacyItems['activeApp']['id']);
        $this->assertSame('Products', $legacyItems['activeTitle']);
        $this->assertSame('inventory', $stockReport['activeApp']['id']);
        $this->assertSame('Stock', $stockReport['activeTitle']);
        $this->assertSame('inventory', $warehouses['activeApp']['id']);
        $this->assertSame('Warehouses', $warehouses['activeTitle']);
        $this->assertSame('inventory', $invSettings['activeApp']['id']);
        $this->assertSame('Settings', $invSettings['activeTitle']);
        $this->assertSame('settings', $globalSettings['activeApp']['id']);
        $this->assertSame('Configuration', $globalSettings['activeTitle']);
    }

    public function testBuildSeparatesPayrollFromEmployeesModule(): void
    {
        $grants  = ['employees' => true, 'payroll' => true, 'reports' => true];
        $modules = ['employees', 'payroll', 'reports'];

        $empNav     = NavigationRegistry::build($grants, $modules, false, false, false, true, 'employees');
        $deptNav    = NavigationRegistry::build($grants, $modules, false, false, false, true, 'hr/departments');
        $payrollNav = NavigationRegistry::build($grants, $modules, false, false, false, true, 'payroll');
        $allowNav   = NavigationRegistry::build($grants, $modules, false, false, false, true, 'hr/allowances');

        $this->assertSame('hr', $empNav['activeApp']['id']);
        $this->assertSame('Employees', $empNav['activeApp']['label']);
        $empMenuPaths = array_column($empNav['activeApp']['menus'], 'path');
        $this->assertNotContains('payroll', $empMenuPaths);

        $this->assertSame('hr', $deptNav['activeApp']['id']);
        $this->assertSame('payroll', $payrollNav['activeApp']['id']);
        $this->assertSame('Payroll', $payrollNav['activeApp']['label']);
        $this->assertSame('payroll', $allowNav['activeApp']['id']);
    }

    public function testBuildActivatesPayrollRoutesAndBackUrls(): void
    {
        $grants  = ['employees' => true, 'payroll' => true, 'reports' => true];
        $modules = ['employees', 'payroll', 'reports'];

        $dashNav      = NavigationRegistry::build($grants, $modules, false, false, false, true, 'payroll');
        $runsNav      = NavigationRegistry::build($grants, $modules, false, false, false, true, 'payroll/runs');
        $slipsNav     = NavigationRegistry::build($grants, $modules, false, false, false, true, 'payroll/payslips');
        $timeNav      = NavigationRegistry::build($grants, $modules, false, false, false, true, 'payroll/workingDays');
        $structNav    = NavigationRegistry::build($grants, $modules, false, false, false, true, 'payroll/salaryStructures');
        $itemNav      = NavigationRegistry::build($grants, $modules, false, false, false, true, 'payroll/items/5');
        $slipNav      = NavigationRegistry::build($grants, $modules, false, false, false, true, 'payroll/payslip/9');
        $ssViewNav    = NavigationRegistry::build($grants, $modules, false, false, false, true, 'salary_structures/view/2');
        $slipPrintNav = NavigationRegistry::build($grants, $modules, false, false, false, true, 'payroll/payslipPrint/9');
        $runPrintNav  = NavigationRegistry::build($grants, $modules, false, false, false, true, 'payroll/runPrint/5');
        $repPrintNav  = NavigationRegistry::build($grants, $modules, false, false, false, true, 'payroll/reportPrint');

        $this->assertSame('payroll', $dashNav['activeApp']['id']);
        $this->assertSame('Dashboard', $dashNav['activeTitle']);
        $this->assertSame('Pay Runs', $runsNav['activeTitle']);
        $this->assertSame('Payslips', $slipsNav['activeTitle']);
        $this->assertSame('Time Offs', $timeNav['activeTitle']);
        $this->assertSame('Salary Structures', $structNav['activeTitle']);

        $this->assertSame('payroll/runs', $itemNav['backUrl']);
        $this->assertSame('Pay Runs', $itemNav['activeTitle']);
        $this->assertSame('payroll/payslips', $slipNav['backUrl']);
        $this->assertSame('Payslips', $slipNav['activeTitle']);
        $this->assertSame('payroll/salaryStructures', $ssViewNav['backUrl']);
        $this->assertSame('Salary Structures', $ssViewNav['activeTitle']);
        $this->assertSame('payroll/payslips', $slipPrintNav['backUrl']);
        $this->assertSame('Payslips', $slipPrintNav['activeTitle']);
        $this->assertSame('payroll/runs', $runPrintNav['backUrl']);
        $this->assertSame('Pay Runs', $runPrintNav['activeTitle']);
        $this->assertSame('payroll/report', $repPrintNav['backUrl']);
        $this->assertSame('Payroll Summary', $repPrintNav['activeTitle']);
    }

    public function testBuildActivatesOdooExpensesRoutesAndBackUrls(): void
    {
        $grants = ['expenses' => true, 'expenses_categories' => true, 'reports' => true];
        $perms  = ['expenses', 'expenses_categories', 'reports'];

        $listNav     = NavigationRegistry::build($grants, $perms, false, false, false, false, 'expenses');
        $pendingNav  = NavigationRegistry::build($grants, $perms, false, false, false, false, 'expenses', 'status=pending_approval');
        $viewNav     = NavigationRegistry::build($grants, $perms, false, false, false, false, 'expenses/view/5');
        $printNav    = NavigationRegistry::build($grants, $perms, false, false, false, false, 'expenses/print/5');
        $reportNav   = NavigationRegistry::build($grants, $perms, false, false, false, false, 'expenses/report');
        $repPrintNav = NavigationRegistry::build($grants, $perms, false, false, false, false, 'expenses/reportPrint');
        $catNav      = NavigationRegistry::build($grants, $perms, false, false, false, false, 'expenses_categories');
        $catViewNav  = NavigationRegistry::build($grants, $perms, false, false, false, false, 'expenses_categories/view/3');

        $this->assertSame('expenses', $listNav['activeApp']['id'] ?? null);
        $this->assertSame('Expenses', $listNav['activeApp']['label'] ?? null);
        $this->assertSame('My Expenses', $listNav['activeTitle']);
        $this->assertSame('Pending Approval', $pendingNav['activeTitle']);
        $this->assertSame('expenses', $viewNav['backUrl']);
        $this->assertSame('expenses', $printNav['backUrl']);
        $this->assertSame('Expense Analysis', $reportNav['activeTitle']);
        $this->assertSame('expenses/report', $repPrintNav['backUrl']);
        $this->assertSame('Expense Categories', $catNav['activeTitle']);
        $this->assertSame('expenses_categories', $catViewNav['backUrl']);
    }

    public function testBuildActivatesContactsAppOnCustomersRoutes(): void
    {
        $grants = ['sales' => true, 'reports' => true, 'customers' => true, 'suppliers' => true];
        $perms  = ['sales', 'reports', 'customers', 'suppliers'];

        $listNav   = NavigationRegistry::build($grants, $perms, false, false, true, false, 'customers');
        $dueNav    = NavigationRegistry::build($grants, $perms, false, false, true, false, 'customers', 'status=with_balance');
        $viewNav   = NavigationRegistry::build($grants, $perms, false, false, true, false, 'customers/view/12');
        $printNav  = NavigationRegistry::build($grants, $perms, false, false, true, false, 'customers/print/12');
        $importNav = NavigationRegistry::build($grants, $perms, false, false, true, false, 'customers/csvImport');

        $this->assertSame('contacts', $listNav['activeApp']['id'] ?? null);
        $this->assertSame('Customers', $listNav['activeTitle']);
        $this->assertSame('contacts', $dueNav['activeApp']['id'] ?? null);
        $this->assertSame('Credit & Balances', $dueNav['activeTitle']);
        $this->assertSame('contacts', $viewNav['activeApp']['id'] ?? null);
        $this->assertSame('customers', $viewNav['backUrl']);
        $this->assertSame('customers', $printNav['backUrl']);
        $this->assertSame('customers', $importNav['backUrl']);
    }

    public function testBuildActivatesStandaloneContactsSuppliersAndMessagesRoutes(): void
    {
        $grants = ['sales' => true, 'customers' => true, 'suppliers' => true, 'messages' => true];
        $perms  = ['sales', 'customers', 'suppliers', 'messages'];

        $contactsNav     = NavigationRegistry::build($grants, $perms, false, false, true, false, 'contacts');
        $suppliersNav    = NavigationRegistry::build($grants, $perms, false, false, true, false, 'suppliers');
        $supplierViewNav = NavigationRegistry::build($grants, $perms, false, false, true, false, 'suppliers/view/4');
        $supplierDocNav  = NavigationRegistry::build($grants, $perms, false, false, true, false, 'suppliers/print/4');
        $messagesNav     = NavigationRegistry::build($grants, $perms, false, false, true, false, 'messages');

        $this->assertSame('contacts', $contactsNav['activeApp']['id'] ?? null);
        $this->assertSame('Contacts', $contactsNav['activeTitle']);
        $this->assertSame('contacts', $suppliersNav['activeApp']['id'] ?? null);
        $this->assertSame('Suppliers', $suppliersNav['activeTitle']);
        $this->assertSame('contacts', $supplierViewNav['activeApp']['id'] ?? null);
        $this->assertSame('suppliers', $supplierViewNav['backUrl']);
        $this->assertSame('suppliers', $supplierDocNav['backUrl']);
        $this->assertSame('contacts', $messagesNav['activeApp']['id'] ?? null);
        $this->assertSame('Messages', $messagesNav['activeTitle']);
    }

    public function testBuildActivatesEmployeesAndDetailBackRoutes(): void
    {
        $grants = ['sales' => true, 'employees' => true, 'timeclocks' => true];
        $perms  = ['sales', 'employees', 'timeclocks'];

        $listNav  = NavigationRegistry::build($grants, $perms, false, false, true, false, 'employees');
        $newNav   = NavigationRegistry::build($grants, $perms, false, false, true, false, 'employees/view/-1');
        $printNav = NavigationRegistry::build($grants, $perms, false, false, true, false, 'employees/print/12');

        $this->assertSame('hr', $listNav['activeApp']['id'] ?? null);
        $this->assertSame('Employees', $listNav['activeTitle']);
        $this->assertSame('hr', $newNav['activeApp']['id'] ?? null);
        $this->assertSame('employees', $newNav['backUrl']);
        $this->assertSame('employees', $printNav['backUrl']);
    }
}
