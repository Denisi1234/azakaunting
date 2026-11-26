<?php

namespace Tests\Models;

use App\Libraries\TenantProvisioningService;
use App\Models\MeetingRoom;
use App\Models\RoomBooking;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Tests\Support\DatabaseBootstrapTrait;

class MeetingRoomTest extends CIUnitTestCase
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

    public function testSaveRoomAndIsAvailable_ChecksStatusAndOverlappingWindows(): void
    {
        $provisioning = new TenantProvisioningService();
        $tenant = $provisioning->registerOrganization([
            'name'           => 'Room Ops Co',
            'tenant_code'    => 'room-ops',
            'admin_username' => 'ro_admin',
            'admin_password' => 'pass123',
        ]);
        $orgId = $tenant['organization_id'];
        $userId = $tenant['admin_person_id'];

        $roomModel = model(MeetingRoom::class);
        $roomId = $roomModel->saveRoom([
            'organization_id' => $orgId,
            'branch_id'       => $tenant['branch_id'],
            'code'            => 'BOARD-1',
            'name'            => 'Executive Boardroom',
            'capacity'        => 14,
            'floor_location'  => '4th Floor',
            'amenities'       => 'Video Conf, Projector',
            'status'          => 'active',
        ]);
        $this->assertIsInt($roomId);

        $this->assertTrue($roomModel->isAvailable($orgId, $roomId, '2026-12-25 10:00:00', '2026-12-25 11:00:00'));

        $booked = model(RoomBooking::class)->book([
            'organization_id' => $orgId,
            'room_id'         => $roomId,
            'booked_by'       => $userId,
            'title'           => 'Finance Steering',
            'starts_at'       => '2026-12-25 10:00:00',
            'ends_at'         => '2026-12-25 11:00:00',
        ]);
        $this->assertTrue($booked['success']);

        $this->assertFalse($roomModel->isAvailable($orgId, $roomId, '2026-12-25 10:30:00', '2026-12-25 11:30:00'));
        $this->assertTrue($roomModel->isAvailable($orgId, $roomId, '2026-12-25 11:00:00', '2026-12-25 12:00:00'));

        $roomModel->saveRoom([
            'organization_id' => $orgId,
            'code'            => 'BOARD-1',
            'name'            => 'Executive Boardroom',
            'status'          => 'maintenance',
        ]);
        $this->assertFalse($roomModel->isAvailable($orgId, $roomId, '2026-12-26 10:00:00', '2026-12-26 11:00:00'));
    }
}
