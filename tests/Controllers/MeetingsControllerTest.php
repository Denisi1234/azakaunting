<?php

namespace Tests\Controllers;

use App\Libraries\TenantProvisioningService;
use App\Models\Meeting;
use App\Models\MeetingRoom;
use App\Models\RoomBooking;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Database;
use Tests\Support\DatabaseBootstrapTrait;

class MeetingsControllerTest extends CIUnitTestCase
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

    public function testPostCreateAndRsvp_SchedulesMeetingAndTracksParticipantResponse(): void
    {
        $provisioning = new TenantProvisioningService();
        $tenant = $provisioning->registerOrganization([
            'name'           => 'Meet Ctrl Org',
            'tenant_code'    => 'meet-ctrl',
            'admin_username' => 'mc_admin',
            'admin_password' => 'pass123',
        ]);
        $orgId = $tenant['organization_id'];
        $organizerId = $tenant['admin_person_id'];

        $db = Database::connect();
        $db->table('people')->insert(['first_name' => 'Maya', 'last_name' => 'Attendee', 'email' => 'maya@meetctrl.test', 'organization_id' => $orgId]);
        $attendeeId = (int) $db->insertID();
        $db->table('employees')->insert([
            'person_id'       => $attendeeId,
            'username'        => 'maya_att_' . $orgId,
            'password'        => password_hash('pass123', PASSWORD_DEFAULT),
            'hash_version'    => 2,
            'deleted'         => 0,
            'organization_id' => $orgId,
        ]);
        $db->table('grants')->ignore(true)->insert([
            'permission_id' => 'employees',
            'person_id'     => $attendeeId,
            'menu_group'    => 'office',
        ]);

        $createRes = $this->withSession([
            'person_id'       => $organizerId,
            'organization_id' => $orgId,
        ])->post('/meetings/create', [
            'title'           => 'Weekly Standup',
            'scheduled_at'    => '2026-12-20T09:30',
            'meeting_type'    => 'in_person',
            'location'        => 'Room 204',
            'agenda'          => 'Sprint blockers and priorities',
            'participant_ids' => [(string) $attendeeId],
        ]);
        $this->assertTrue($createRes->isRedirect());

        $meetings = model(Meeting::class)->where('organization_id', $orgId)->findAll();
        $this->assertCount(1, $meetings);
        $meetingId = (int) $meetings[0]['meeting_id'];

        $rsvpRes = $this->withSession([
            'person_id'       => $attendeeId,
            'organization_id' => $orgId,
        ])->post('/meetings/rsvp', [
            'meeting_id'  => (string) $meetingId,
            'rsvp_status' => 'accepted',
            'rsvp_note'   => 'Confirmed',
        ]);
        $this->assertTrue($rsvpRes->isRedirect());

        $details = model(Meeting::class)->getMeetingDetails($orgId, $meetingId);
        $this->assertNotNull($details);
        $this->assertSame(2, $details['rsvp_counts']['accepted']);

        $icsRes = $this->withSession([
            'person_id'       => $organizerId,
            'organization_id' => $orgId,
        ])->get('/meetings/ics/' . $meetingId);
        $this->assertTrue($icsRes->isOK());
        $this->assertStringContainsString('SUMMARY:Weekly Standup', (string) $icsRes->getBody());
    }

    public function testRoomBookingConflictRescheduleAndCalendar_EnforcesAvailabilityAndRendersCalendar(): void
    {
        $provisioning = new TenantProvisioningService();
        $tenant = $provisioning->registerOrganization([
            'name'           => 'Meet Cal Ctrl',
            'tenant_code'    => 'meet-cal',
            'admin_username' => 'mcal_admin',
            'admin_password' => 'pass123',
        ]);
        $orgId = $tenant['organization_id'];
        $adminId = $tenant['admin_person_id'];

        $session = [
            'person_id'       => $adminId,
            'organization_id' => $orgId,
        ];

        $roomRes = $this->withSession($session)->post('/meetings/save_room', [
            'code'           => 'TOWN-1',
            'name'           => 'Town Hall',
            'capacity'       => '30',
            'floor_location' => '2nd Floor',
            'status'         => 'active',
        ]);
        $this->assertTrue($roomRes->isRedirect());

        $rooms = model(MeetingRoom::class)->getByOrganization($orgId);
        $this->assertCount(1, $rooms);
        $roomId = (int) $rooms[0]['room_id'];

        $book1 = $this->withSession($session)->post('/meetings/book_room', [
            'room_id'   => (string) $roomId,
            'title'     => 'All-Hands Sync',
            'starts_at' => '2026-12-30T09:00',
            'ends_at'   => '2026-12-30T10:30',
        ]);
        $this->assertTrue($book1->isRedirect());

        $book2 = $this->withSession($session)->post('/meetings/book_room', [
            'room_id'   => (string) $roomId,
            'title'     => 'Conflicting Booking',
            'starts_at' => '2026-12-30T10:00',
            'ends_at'   => '2026-12-30T11:00',
        ]);
        $this->assertTrue($book2->isRedirect());
        $this->assertCount(1, model(RoomBooking::class)->getFiltered($orgId, ['room_id' => $roomId]));

        $calRes = $this->withSession($session)->get('/appointments?month=2026-12');
        $this->assertTrue($calRes->isOK());
        $this->assertStringContainsString('Appointments, Meetings', (string) $calRes->getBody());
    }
}
