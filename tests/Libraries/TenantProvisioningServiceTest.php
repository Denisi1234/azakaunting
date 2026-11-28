<?php

namespace Tests\Libraries;

use App\Libraries\TenantContext;
use App\Libraries\TenantProvisioningService;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Item;
use App\Models\Stock_location;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Tests\Support\DatabaseBootstrapTrait;

class TenantProvisioningServiceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use DatabaseBootstrapTrait;

    protected $migrate     = true;
    protected $migrateOnce = true;
    protected $seedOnce    = true;
    protected $refresh     = false;
    protected $namespace   = null;

    protected function setUp(): void
    {
        $this->resetDatabaseOnce();

        parent::setUp();
        TenantContext::setOrganizationId(null);
    }

    protected function tearDown(): void
    {
        TenantContext::setOrganizationId(null);

        parent::tearDown();
    }

    public function testRegisterOrganization_ProvisionsIsolatedTenants(): void
    {
        $service = new TenantProvisioningService();

        $jobarn = $service->registerOrganization([
            'name'                    => 'JOBARN Ltd',
            'tenant_code'             => 'jobarn',
            'industry'                => 'retail',
            'plan_code'               => 'professional',
            'base_currency_code'      => 'KES',
            'currency_symbol'         => 'KSh',
            'fiscal_year_start_month' => 7,
            'timezone'                => 'Africa/Nairobi',
            'admin_first_name'        => 'Jane',
            'admin_last_name'         => 'Jobarn',
            'admin_username'          => 'admin',
            'admin_password'          => 'secret123',
        ]);

        $hospital = $service->registerOrganization([
            'name'                    => 'City Hospital',
            'tenant_code'             => 'city-hospital',
            'industry'                => 'healthcare',
            'plan_code'               => 'enterprise',
            'base_currency_code'      => 'USD',
            'currency_symbol'         => '$',
            'fiscal_year_start_month' => 1,
            'timezone'                => 'UTC',
            'admin_first_name'        => 'Dr',
            'admin_last_name'         => 'Hospital',
            'admin_username'          => 'admin',
            'admin_password'          => 'secret456',
        ]);

        $this->assertNotSame($jobarn['organization_id'], $hospital['organization_id']);

        TenantContext::setOrganizationId($jobarn['organization_id']);
        $customerModel = model(Customer::class);
        $jobarnPerson = ['first_name' => 'Alpha', 'last_name' => 'Client', 'email' => 'alpha@jobarn.test'];
        $jobarnCust = ['company_name' => 'Alpha Co'];
        $this->assertTrue($customerModel->save_customer($jobarnPerson, $jobarnCust));

        $itemModel = model(Item::class);
        $jobarnItem = [
            'name'        => 'Jobarn Scanner',
            'category'    => 'Hardware',
            'cost_price'  => 50,
            'unit_price'  => 100,
            'item_type'   => ITEM,
            'stock_type'  => HAS_STOCK,
        ];
        $this->assertTrue($itemModel->save_value($jobarnItem));

        $jobarnSettings = TenantContext::getEffectiveSettings([], $jobarn['organization_id']);
        $this->assertSame('JOBARN Ltd', $jobarnSettings['company']);
        $this->assertSame('KES', $jobarnSettings['currency_code']);
        $this->assertSame('Africa/Nairobi', $jobarnSettings['timezone']);

        TenantContext::setOrganizationId($hospital['organization_id']);
        $this->assertSame(0, $customerModel->get_total_rows());
        $this->assertSame(0, $itemModel->get_all()->getNumRows());

        $hospitalSettings = TenantContext::getEffectiveSettings([], $hospital['organization_id']);
        $this->assertSame('City Hospital', $hospitalSettings['company']);
        $this->assertSame('USD', $hospitalSettings['currency_code']);

        $employeeModel = model(Employee::class);
        $this->assertTrue($employeeModel->login('admin', 'secret456', 'city-hospital'));
        $this->assertSame($hospital['organization_id'], (int) session()->get('organization_id'));

        $locations = model(Stock_location::class)->getAll()->getResultArray();
        $locationIds = array_map(static fn (array $row): int => (int) $row['location_id'], $locations);
        $this->assertContains($hospital['stock_location_id'], $locationIds);
        $this->assertNotContains($jobarn['stock_location_id'], $locationIds);
    }
}
