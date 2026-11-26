<?php

namespace Tests\Controllers;

use App\Libraries\TenantProvisioningService;
use App\Models\VisitorAppointment;
use App\Models\VisitorVisit;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\DatabaseBootstrapTrait;

class VisitorsControllerTest extends CIUnitTestCase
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

    public function testReceptionLifecycle_VerifiesAppointmentChecksInPrintsBadgeAndExportsCsv(): void
    {
        $provisioning = new TenantProvisioningService();
        $tenant = $provisioning->registerOrganization([
            'name'           => 'Reception Ctrl Co',
            'tenant_code'    => 'rec-ctrl',
            'admin_username' => 'rc_admin',
            'admin_password' => 'pass123',
        ]);
        $orgId = $tenant['organization_id'];
        $adminId = $tenant['admin_person_id'];

        $session = [
            'person_id'       => $adminId,
            'organization_id' => $orgId,
        ];

        $aptRes = $this->withSession($session)->post('/visitors/schedule_appointment', [
            'visitor_name'     => 'Nadia Guest',
            'visitor_phone'    => '+971501234567',
            'visitor_email'    => 'nadia@client.test',
            'company_name'     => 'Client Corp',
            'host_employee_id' => (string) $adminId,
            'visit_category'   => 'client_visit',
            'purpose'          => 'Product demo session',
            'scheduled_start'  => '2026-12-22T10:00',
        ]);
        $this->assertTrue($aptRes->isRedirect());

        $apts = model(VisitorAppointment::class)->getFiltered($orgId);
        $this->assertCount(1, $apts);
        $aptId = (int) $apts[0]['appointment_id'];

        $verifyRes = $this->withSession($session)->post('/visitors/verify_appointment', [
            'appointment_id'     => (string) $aptId,
            'verification_notes' => 'Checked national ID at desk',
        ]);
        $this->assertTrue($verifyRes->isRedirect());

        $checkInRes = $this->withSession($session)->post('/visitors/check_in', [
            'appointment_id'   => (string) $aptId,
            'visitor_name'     => 'Nadia Guest',
            'visitor_phone'    => '+971501234567',
            'company_name'     => 'Client Corp',
            'host_employee_id' => (string) $adminId,
            'visit_category'   => 'client_visit',
            'purpose'          => 'Product demo session',
            'id_type'          => 'national_id',
            'id_number'        => 'ID-884422',
            'id_verified'      => '1',
        ]);
        $this->assertTrue($checkInRes->isRedirect());

        $visits = model(VisitorVisit::class)->getFiltered($orgId);
        $this->assertCount(1, $visits);
        $visitId = (int) $visits[0]['visit_id'];

        $badgeRes = $this->withSession($session)->get('/visitors/badge/' . $visitId);
        $this->assertTrue($badgeRes->isOK());
        $this->assertStringContainsString('Nadia Guest', (string) $badgeRes->getBody());
        $this->assertStringContainsString((string) $visits[0]['badge_no'], (string) $badgeRes->getBody());

        $checkOutRes = $this->withSession($session)->post('/visitors/check_out', [
            'visit_id'       => (string) $visitId,
            'badge_returned' => '1',
            'checkout_notes' => 'Demo completed',
        ]);
        $this->assertTrue($checkOutRes->isRedirect());

        $csvRes = $this->withSession($session)->get('/visitors/export');
        $this->assertTrue($csvRes->isOK());
        $this->assertStringContainsString('Nadia Guest', (string) $csvRes->getBody());
        $this->assertStringContainsString('ID-884422', (string) $csvRes->getBody());

        $deskRes = $this->withSession($session)->get('/visitors');
        $this->assertTrue($deskRes->isOK());
        $this->assertStringContainsString('Reception &amp; Visitor Management', (string) $deskRes->getBody());

        $reportRes = $this->withSession($session)->get('/visitors/section/reports');
        $this->assertTrue($reportRes->isOK());
        $this->assertStringContainsString('Visitor Reports &amp; Compliance Summary', (string) $reportRes->getBody());
    }
}
