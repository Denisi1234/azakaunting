<?php

namespace Tests\Models;

use App\Libraries\TenantProvisioningService;
use App\Models\MeetingRoom;
use App\Models\RoomBooking;
use App\Models\VisitorAppointment;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Database;
use Tests\Support\DatabaseBootstrapTrait;

class VisitorAppointmentTest extends CIUnitTestCase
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

    public function testScheduleAndVerify_GeneratesPassCodeNotifiesHostAndVerifiesArrival(): void
    {
        $provisioning = new TenantProvisioningService();
        $tenant = $provisioning->registerOrganization([
            'name'           => 'Apt Flow Ltd',
            'tenant_code'    => 'apt-flow',
            'admin_username' => 'af_admin',
            'admin_password' => 'pass123',
        ]);
        $orgId = $tenant['organization_id'];
        $hostId = $tenant['admin_person_id'];

        $db = Database::connect();
        $db->table('people')->insert(['first_name' => 'Front', 'last_name' => 'Desk', 'organization_id' => $orgId]);
        $receptionId = (int) $db->insertID();

        $model = model(VisitorAppointment::class);
        $aptId = $model->schedule([
            'organization_id'  => $orgId,
            'visitor_name'     => 'Karim Consultant',
            'visitor_phone'    => '+971509988776',
            'visitor_email'    => 'karim@advisor.test',
            'company_name'     => 'Advisor Partners',
            'host_employee_id' => $hostId,
            'branch_id'        => $tenant['branch_id'],
            'visit_category'   => 'client_visit',
            'purpose'          => 'Quarterly tax advisory',
            'scheduled_start'  => date('Y-m-d H:i:s', strtotime('+1 hour')),
            'created_by'       => $receptionId,
        ]);

        $this->assertIsInt($aptId);
        $saved = $model->asArray()->find($aptId);
        $this->assertStringStartsWith('APT-' . date('Y') . '-', (string) $saved['reference']);
        $this->assertNotEmpty($saved['pass_code']);

        $lookup = $model->lookupByCodeOrReference($orgId, (string) $saved['pass_code']);
        $this->assertNotNull($lookup);
        $this->assertSame($aptId, (int) $lookup['appointment_id']);

        $verified = $model->verify($orgId, $aptId, $receptionId, 'Passport sighted');
        $this->assertTrue($verified['success']);
        $this->assertSame('verified', $verified['appointment']['status']);

        $hostAlerts = $db->table('notifications')
            ->where('person_id', $hostId)
            ->where('source_type', 'visitor_appointment')
            ->countAllResults();
        $this->assertGreaterThanOrEqual(2, $hostAlerts);

        $queuedVisitorMail = $db->table('email_outbox')
            ->where('organization_id', $orgId)
            ->where('to_email', 'karim@advisor.test')
            ->where('source_type', 'visitor_appointment')
            ->countAllResults();
        $this->assertSame(1, $queuedVisitorMail);

        $this->assertTrue($model->cancel($orgId, $aptId, $receptionId));
        $this->assertSame('cancelled', $model->asArray()->find($aptId)['status']);
    }

    public function testRescheduleAndDispatchReminders_MovesRoomBookingAndSendsDueAlerts(): void
    {
        $provisioning = new TenantProvisioningService();
        $tenant = $provisioning->registerOrganization([
            'name'           => 'Apt Rem Co',
            'tenant_code'    => 'apt-rem',
            'admin_username' => 'ar_admin',
            'admin_password' => 'pass123',
        ]);
        $orgId = $tenant['organization_id'];
        $hostId = $tenant['admin_person_id'];

        $roomId = model(MeetingRoom::class)->saveRoom([
            'organization_id' => $orgId,
            'code'            => 'VIP-1',
            'name'            => 'Visitor Lounge 1',
            'capacity'        => 4,
        ]);
        $this->assertIsInt($roomId);

        $model = model(VisitorAppointment::class);
        $aptId = $model->schedule([
            'organization_id'  => $orgId,
            'visitor_name'     => 'Dana Auditor',
            'visitor_email'    => 'dana@audit.test',
            'host_employee_id' => $hostId,
            'room_id'          => $roomId,
            'reminder_minutes' => 30,
            'purpose'          => 'Compliance review',
            'scheduled_start'  => '2026-12-29 09:00:00',
            'scheduled_end'    => '2026-12-29 10:00:00',
        ]);
        $this->assertIsInt($aptId);

        $rescheduled = $model->reschedule($orgId, $aptId, $hostId, '2026-12-29 11:00:00', '2026-12-29 12:00:00', $roomId, 'Flight delayed');
        $this->assertTrue($rescheduled['success']);

        $dispatched = $model->dispatchDueReminders($orgId, '2026-12-29 10:40:00');
        $this->assertCount(1, $dispatched);
        $this->assertSame($aptId, $dispatched[0]['id']);

        $this->assertTrue($model->cancel($orgId, $aptId, $hostId, 'Audit postponed'));
        $confirmedBookings = model(RoomBooking::class)->getFiltered($orgId, ['room_id' => $roomId, 'status' => 'confirmed']);
        $this->assertCount(0, $confirmedBookings);
    }
}
