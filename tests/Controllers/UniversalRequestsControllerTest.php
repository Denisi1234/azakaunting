<?php

namespace Tests\Controllers;

use App\Libraries\TenantProvisioningService;
use App\Models\UniversalRequest;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\DatabaseBootstrapTrait;

class UniversalRequestsControllerTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;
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
    }

    public function testPostSubmit_SupportsAllStandardRequestTypes(): void
    {
        $service = new TenantProvisioningService();
        $tenant = $service->registerOrganization([
            'name'           => 'MultiReq Co',
            'tenant_code'    => 'multireq-co',
            'admin_username' => 'mr_admin',
            'admin_password' => 'pass123',
        ]);

        $session = [
            'person_id'       => $tenant['admin_person_id'],
            'organization_id' => $tenant['organization_id'],
        ];

        $response = $this->withSession($session)->post('/universal_requests/submit', [
            'request_type' => 'expense_claim',
            'title'        => 'Client Travel Reimbursement',
            'amount'       => '145.50',
            'priority'     => 'normal',
            'meta'         => ['vendor_or_location' => 'City Transit'],
        ]);

        $this->assertTrue($response->isRedirect());
        $requests = model(UniversalRequest::class)->getFiltered($tenant['organization_id'], ['request_type' => 'expense_claim']);
        $this->assertCount(1, $requests);
        $this->assertSame('Client Travel Reimbursement', $requests[0]['title']);
    }
}
