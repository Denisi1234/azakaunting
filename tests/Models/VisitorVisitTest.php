<?php

namespace Tests\Models;

use App\Libraries\TenantProvisioningService;
use App\Models\VisitorAppointment;
use App\Models\VisitorVisit;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Database;
use Tests\Support\DatabaseBootstrapTrait;

class VisitorVisitTest extends CIUnitTestCase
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

    public function testCheckInAcknowledgeCheckOutAndReport_CoversFullReceptionLifecycle(): void
    {
        $provisioning = new TenantProvisioningService();
        $tenant = $provisioning->registerOrganization([
            'name'           => 'Front Desk Corp',
            'tenant_code'    => 'front-desk',
            'admin_username' => 'fd_admin',
            'admin_password' => 'pass123',
        ]);
        $orgId = $tenant['organization_id'];
        $hostId = $tenant['admin_person_id'];

        $db = Database::connect();
        $db->table('people')->insert(['first_name' => 'Reception', 'last_name' => 'Staff', 'organization_id' => $orgId]);
        $receptionId = (int) $db->insertID();

        $aptModel = model(VisitorAppointment::class);
        $aptId = $aptModel->schedule([
            'organization_id'  => $orgId,
            'visitor_name'     => 'Youssef Engineer',
            'company_name'     => 'FiberNet',
            'host_employee_id' => $hostId,
            'branch_id'        => $tenant['branch_id'],
            'visit_category'   => 'contractor',
            'purpose'          => 'Server room cabling upgrade',
            'scheduled_start'  => date('Y-m-d H:i:s'),
            'created_by'       => $hostId,
        ]);
        $this->assertIsInt($aptId);

        $visitModel = model(VisitorVisit::class);
        $visitId = $visitModel->checkIn([
            'organization_id'  => $orgId,
            'appointment_id'   => $aptId,
            'visitor_name'     => 'Youssef Engineer',
            'visitor_phone'    => '+971553334455',
            'company_name'     => 'FiberNet',
            'host_employee_id' => $hostId,
            'branch_id'        => $tenant['branch_id'],
            'visit_category'   => 'contractor',
            'purpose'          => 'Server room cabling upgrade',
            'id_type'          => 'national_id',
            'id_number'        => '784-1990-1234567-1',
            'id_verified'      => true,
            'escort_required'  => true,
            'checked_in_by'    => $receptionId,
        ]);
        $this->assertIsInt($visitId);

        $details = $visitModel->getVisitDetails($orgId, $visitId);
        $this->assertNotNull($details);
        $this->assertStringStartsWith('VIS-' . date('Y') . '-', (string) $details['badge_no']);
        $this->assertSame('host_notified', $details['status']);
        $this->assertSame(1, (int) $details['id_verified']);

        $hostAlerts = $db->table('notifications')
            ->where('person_id', $hostId)
            ->where('source_type', 'visitor_visit')
            ->countAllResults();
        $this->assertSame(1, $hostAlerts);

        $this->assertTrue($visitModel->acknowledgeHost($orgId, $visitId, $hostId, 'Escorting from lobby now'));
        $this->assertTrue($visitModel->checkOut($visitId, $orgId, $receptionId, true, 'All tools accounted for'));

        $finished = $visitModel->getVisitDetails($orgId, $visitId);
        $this->assertSame('checked_out', $finished['status']);
        $this->assertSame('returned', $finished['badge_status']);
        $this->assertNotNull($finished['checked_out_at']);
        $this->assertSame('completed', $aptModel->asArray()->find($aptId)['status']);

        $report = $visitModel->getReportSummary($orgId);
        $this->assertSame(1, $report['total_visits']);
        $this->assertSame(1, $report['completed_visits']);
        $this->assertSame(100.0, $report['id_verified_rate']);
        $this->assertSame(1, $report['by_category']['contractor']);
    }
}
