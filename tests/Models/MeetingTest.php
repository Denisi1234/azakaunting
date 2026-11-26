<?php

namespace Tests\Models;

use App\Libraries\TenantProvisioningService;
use App\Models\Meeting;
use App\Models\MeetingRoom;
use App\Models\RoomBooking;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Database;
use Tests\Support\DatabaseBootstrapTrait;

class MeetingTest extends CIUnitTestCase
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

    public function testCreateAndRespondToInvitation_NotifiesInviteesUpdatesRsvpAndGeneratesIcs(): void
    {
        $provisioning = new TenantProvisioningService();
        $tenant = $provisioning->registerOrganization([
            'name'           => 'Meet Sync Ltd',
            'tenant_code'    => 'meet-sync',
            'admin_username' => 'ms_admin',
            'admin_password' => 'pass123',
        ]);
        $orgId = $tenant['organization_id'];
        $organizerId = $tenant['admin_person_id'];

        $db = Database::connect();
        $db->table('people')->insert(['first_name' => 'Lina', 'last_name' => 'Ops', 'email' => 'lina@meetsync.test', 'organization_id' => $orgId]);
        $inviteeId = (int) $db->insertID();

        $meetingModel = model(Meeting::class);
        $meetingId = $meetingModel->createMeeting([
            'organization_id' => $orgId,
            'organizer_id'    => $organizerId,
            'title'           => 'Q4 Budget Review',
            'scheduled_at'    => date('Y-m-d H:i:s', strtotime('+2 days')),
            'meeting_type'    => 'hybrid',
            'location'        => 'Boardroom 1',
            'meeting_link'    => 'https://meet.example.com/q4',
            'agenda'          => 'Finalize capex budget',
        ], [$inviteeId]);

        $this->assertIsInt($meetingId);

        $inviteNotifications = $db->table('notifications')
            ->where('person_id', $inviteeId)
            ->where('source_type', 'meeting')
            ->countAllResults();
        $this->assertSame(1, $inviteNotifications);

        $queuedEmails = $db->table('email_outbox')
            ->where('organization_id', $orgId)
            ->where('to_person_id', $inviteeId)
            ->where('source_type', 'meeting')
            ->countAllResults();
        $this->assertSame(1, $queuedEmails);

        $this->assertTrue($meetingModel->respondToInvitation($orgId, $meetingId, $inviteeId, 'accepted', 'Will join in room'));

        $details = $meetingModel->getMeetingDetails($orgId, $meetingId);
        $this->assertNotNull($details);
        $this->assertSame(2, $details['rsvp_counts']['accepted']);

        $decisionId = $meetingModel->recordDecision($orgId, $meetingId, 'Publish finalized capex sheet', $inviteeId);
        $this->assertIsInt($decisionId);

        $ics = $meetingModel->buildIcsInvite($details);
        $this->assertStringContainsString('BEGIN:VCALENDAR', $ics);
        $this->assertStringContainsString('SUMMARY:Q4 Budget Review', $ics);

        $this->assertTrue($meetingModel->cancelMeeting($orgId, $meetingId, $organizerId, 'Rescheduling'));
        $this->assertFalse($meetingModel->respondToInvitation($orgId, $meetingId, $inviteeId, 'declined'));
    }

    public function testScheduleWithRoomRescheduleAndDispatchReminders_PreventsDoubleBookingAndNotifiesParticipants(): void
    {
        $provisioning = new TenantProvisioningService();
        $tenant = $provisioning->registerOrganization([
            'name'           => 'Cal Flow Corp',
            'tenant_code'    => 'cal-flow',
            'admin_username' => 'cf_admin',
            'admin_password' => 'pass123',
        ]);
        $orgId = $tenant['organization_id'];
        $organizerId = $tenant['admin_person_id'];

        $db = Database::connect();
        $db->table('people')->insert(['first_name' => 'Salma', 'last_name' => 'Lead', 'email' => 'salma@calflow.test', 'organization_id' => $orgId]);
        $inviteeId = (int) $db->insertID();

        $roomId = model(MeetingRoom::class)->saveRoom([
            'organization_id' => $orgId,
            'code'            => 'BOARD-A',
            'name'            => 'Boardroom A',
            'capacity'        => 10,
        ]);
        $this->assertIsInt($roomId);

        $meetingModel = model(Meeting::class);
        $meetingId = $meetingModel->createMeeting([
            'organization_id'  => $orgId,
            'organizer_id'     => $organizerId,
            'title'            => 'Annual Ops Kickoff',
            'scheduled_at'     => '2026-12-28 10:00:00',
            'ends_at'          => '2026-12-28 11:00:00',
            'room_id'          => $roomId,
            'reminder_minutes' => 30,
        ], [$inviteeId]);
        $this->assertIsInt($meetingId);

        $conflictId = $meetingModel->createMeeting([
            'organization_id' => $orgId,
            'organizer_id'    => $organizerId,
            'title'           => 'Overlapping Briefing',
            'scheduled_at'    => '2026-12-28 10:30:00',
            'ends_at'         => '2026-12-28 11:30:00',
            'room_id'         => $roomId,
        ]);
        $this->assertFalse($conflictId);

        $rescheduled = $meetingModel->reschedule($orgId, $meetingId, $organizerId, '2026-12-28 14:00:00', '2026-12-28 15:00:00', $roomId, null, 'Moved to afternoon');
        $this->assertTrue($rescheduled['success']);
        $this->assertSame(1, $rescheduled['reschedule_count']);

        $due = $meetingModel->dispatchDueReminders($orgId, '2026-12-28 13:40:00');
        $this->assertCount(1, $due);
        $this->assertSame($meetingId, $due[0]['id']);

        $calendar = $meetingModel->getCalendarEvents($orgId, '2026-12', $roomId);
        $this->assertArrayHasKey('2026-12-28', $calendar);

        $this->assertTrue($meetingModel->cancelMeeting($orgId, $meetingId, $organizerId, 'Deferred'));
        $bookings = model(RoomBooking::class)->getFiltered($orgId, ['room_id' => $roomId, 'status' => 'confirmed']);
        $this->assertCount(0, $bookings);
    }
}
