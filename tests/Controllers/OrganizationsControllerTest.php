<?php

namespace Tests\Controllers;

use App\Libraries\TenantContext;
use App\Libraries\TenantProvisioningService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\DatabaseBootstrapTrait;

class OrganizationsControllerTest extends CIUnitTestCase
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
        TenantContext::setOrganizationId(null);
    }

    protected function tearDown(): void
    {
        TenantContext::setOrganizationId(null);

        parent::tearDown();
    }

    public function testPostAddEntityAndBranch_ScopesToActiveOrganization(): void
    {
        $service = new TenantProvisioningService();
        $tenant = $service->registerOrganization([
            'name'           => 'Sunrise Clinic',
            'tenant_code'    => 'sunrise-clinic',
            'industry'       => 'healthcare',
            'admin_username' => 'clinic_admin',
            'admin_password' => 'clinic123',
        ]);

        $session = [
            'person_id'       => $tenant['admin_person_id'],
            'organization_id' => $tenant['organization_id'],
        ];

        $entityResponse = $this->withSession($session)->post('/organizations/add_entity', [
            'name'               => 'Sunrise Lab Ltd',
            'entity_type'        => 'subsidiary',
            'base_currency_code' => 'USD',
        ]);
        $entityResponse->assertRedirectTo('organizations/section/entities');
        $this->seeInDatabase('legal_entities', [
            'organization_id' => $tenant['organization_id'],
            'name'            => 'Sunrise Lab Ltd',
        ]);

        $branchResponse = $this->withSession($session)->post('/organizations/add_branch', [
            'code'            => 'BR-WEST',
            'name'            => 'West Wing Pharmacy',
            'legal_entity_id' => $tenant['legal_entity_id'],
            'timezone'        => 'UTC',
        ]);
        $branchResponse->assertRedirectTo('organizations/section/branches');
        $this->seeInDatabase('branches', [
            'organization_id' => $tenant['organization_id'],
            'code'            => 'BR-WEST',
            'name'            => 'West Wing Pharmacy',
        ]);
    }
}
