<?php

namespace Tests\Libraries;

use App\Libraries\EmployeeRolePresets;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class EmployeeRolePresetsTest extends CIUnitTestCase
{
    public function testBuildPresetsConfiguresCashierWithoutPriceChangeOrDelete(): void
    {
        $modules        = $this->sampleModules();
        $subpermissions = $this->sampleSubpermissions();

        $presets = EmployeeRolePresets::buildPresets($modules, $subpermissions, true);
        $cashier = $presets['cashier'];

        $this->assertSame(['home', 'sales', 'customers', 'cashups'], $cashier['modules']);
        $this->assertContains('sales_stock', $cashier['subpermissions']);
        $this->assertNotContains('sales_change_price', $cashier['subpermissions']);
        $this->assertNotContains('sales_delete', $cashier['subpermissions']);
        $this->assertSame('home', $cashier['menu_groups']['sales']);
    }

    public function testBuildPresetsConfiguresManagerWithoutConfigAndAdminWithAll(): void
    {
        $modules        = $this->sampleModules();
        $subpermissions = $this->sampleSubpermissions();

        $presets = EmployeeRolePresets::buildPresets($modules, $subpermissions, true);

        $this->assertNotContains('config', $presets['manager']['modules']);
        $this->assertNotContains('migrate', $presets['manager']['modules']);
        $this->assertContains('sales', $presets['manager']['modules']);
        $this->assertContains('sales_change_price', $presets['manager']['subpermissions']);
        $this->assertContains('sales_delete', $presets['manager']['subpermissions']);

        $this->assertContains('config', $presets['admin']['modules']);
        $this->assertContains('migrate', $presets['admin']['modules']);
        $this->assertSame('office', $presets['admin']['menu_groups']['config']);
    }

    public function testBuildPresetsOmitsAdminRoleWhenNotIncluded(): void
    {
        $presets = EmployeeRolePresets::buildPresets($this->sampleModules(), $this->sampleSubpermissions(), false);

        $this->assertArrayHasKey('cashier', $presets);
        $this->assertArrayHasKey('manager', $presets);
        $this->assertArrayNotHasKey('admin', $presets);
    }

    public function testDetectRoleIdentifiesMatchingPresetAndFallsBackToCustom(): void
    {
        $modules        = $this->sampleModules();
        $subpermissions = $this->sampleSubpermissions();
        $presets        = EmployeeRolePresets::buildPresets($modules, $subpermissions, true);

        // Unassigned grants -> default to cashier
        $this->assertSame('cashier', EmployeeRolePresets::detectRole($modules, $subpermissions, $presets));

        // Exact Cashier grants -> cashier
        foreach ($modules as $mod) {
            $mod->grant = in_array($mod->module_id, $presets['cashier']['modules'], true) ? 1 : 0;
        }

        foreach ($subpermissions as $perm) {
            $perm->grant = in_array($perm->permission_id, $presets['cashier']['subpermissions'], true) ? 1 : 0;
        }
        $this->assertSame('cashier', EmployeeRolePresets::detectRole($modules, $subpermissions, $presets));

        // Extra custom permission outside Cashier preset -> custom
        foreach ($subpermissions as $perm) {
            if ($perm->permission_id === 'sales_change_price') {
                $perm->grant = 1;
            }
        }
        $this->assertSame('custom', EmployeeRolePresets::detectRole($modules, $subpermissions, $presets));
    }

    /**
     * @return array<int, object>
     */
    private function sampleModules(): array
    {
        return [
            (object) ['module_id' => 'home', 'grant' => 0, 'menu_group' => 'home'],
            (object) ['module_id' => 'sales', 'grant' => 0, 'menu_group' => 'home'],
            (object) ['module_id' => 'customers', 'grant' => 0, 'menu_group' => 'home'],
            (object) ['module_id' => 'items', 'grant' => 0, 'menu_group' => 'home'],
            (object) ['module_id' => 'receivings', 'grant' => 0, 'menu_group' => 'home'],
            (object) ['module_id' => 'cashups', 'grant' => 0, 'menu_group' => 'home'],
            (object) ['module_id' => 'reports', 'grant' => 0, 'menu_group' => 'home'],
            (object) ['module_id' => 'employees', 'grant' => 0, 'menu_group' => 'office'],
            (object) ['module_id' => 'config', 'grant' => 0, 'menu_group' => 'office'],
            (object) ['module_id' => 'migrate', 'grant' => 0, 'menu_group' => 'office'],
        ];
    }

    /**
     * @return array<int, object>
     */
    private function sampleSubpermissions(): array
    {
        return [
            (object) ['permission_id' => 'sales_stock', 'module_id' => 'sales', 'location_id' => 1, 'grant' => 0],
            (object) ['permission_id' => 'sales_change_price', 'module_id' => 'sales', 'location_id' => null, 'grant' => 0],
            (object) ['permission_id' => 'sales_delete', 'module_id' => 'sales', 'location_id' => null, 'grant' => 0],
            (object) ['permission_id' => 'reports_sales', 'module_id' => 'reports', 'location_id' => null, 'grant' => 0],
        ];
    }
}
