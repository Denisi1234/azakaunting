<?php

namespace Tests\Models;

use App\Libraries\TenantProvisioningService;
use App\Models\Visitor;
use App\Models\VisitorVisit;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Tests\Support\DatabaseBootstrapTrait;

class VisitorTest extends CIUnitTestCase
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
    }

    public function testUpsertAndSetBlacklist_DeduplicatesByIdAndReturnsFullHistory(): void
    {
        $provisioning = new TenantProvisioningService();
        $tenant = $provisioning->registerOrganization([
            'name'           => 'Digital Reception Co',
            'tenant_code'    => 'dig-rec',
            'admin_username' => 'dr_admin',
            'admin_password' => 'pass123',
        ]);
        $orgId = $tenant['organization_id'];
        $hostId = $tenant['admin_person_id'];

        $visitorModel = model(Visitor::class);
        $visitorId1 = $visitorModel->upsertProfile($orgId, [
            'full_name'          => 'Hana Mansour',
            'phone'              => '+971501112233',
            'email'              => 'hana@vendor.test',
            'company_name'       => 'Cloud Vendor LLC',
            'id_type'            => 'passport',
            'id_number'          => 'P9988776',
            'id_issuing_country' => 'UAE',
            'id_expiry_date'     => '2029-10-01',
        ]);
        $this->assertIsInt($visitorId1);

        $visitorId2 = $visitorModel->upsertProfile($orgId, [
            'full_name' => 'Hana Mansour',
            'id_number' => 'P9988776',
            'notes'     => 'VIP vendor contact',
        ]);
        $this->assertSame($visitorId1, $visitorId2);

        $visitModel = model(VisitorVisit::class);
        $visitId = $visitModel->checkIn([
            'organization_id'  => $orgId,
            'visitor_id'       => $visitorId1,
            'visitor_name'     => 'Hana Mansour',
            'host_employee_id' => $hostId,
            'purpose'          => 'Contract renewal briefing',
            'id_type'          => 'passport',
            'id_number'        => 'P9988776',
            'id_verified'      => true,
        ]);
        $this->assertIsInt($visitId);

        $history = $visitorModel->getVisitorHistory($orgId, $visitorId1);
        $this->assertNotNull($history);
        $this->assertSame(1, (int) $history['visit_count']);
        $this->assertCount(1, $history['visits']);
        $this->assertSame('VIP vendor contact', $history['notes']);

        $this->assertTrue($visitorModel->setBlacklist($orgId, $visitorId1, true, 'Expired NDA compliance'));
        $blockedAttempt = $visitModel->checkIn([
            'organization_id'  => $orgId,
            'visitor_id'       => $visitorId1,
            'visitor_name'     => 'Hana Mansour',
            'host_employee_id' => $hostId,
            'purpose'          => 'Unannounced drop-in',
        ]);
        $this->assertFalse($blockedAttempt);
    }
}
