<?php

namespace Tests\Models;

use App\Libraries\TenantProvisioningService;
use App\Models\MeetingRoom;
use App\Models\RoomBooking;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Tests\Support\DatabaseBootstrapTrait;

class RoomBookingTest extends CIUnitTestCase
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

    public function testBookAndCancel_RejectsDoubleBookingAndReleasesCancelledSlot(): void
    {
        $provisioning = new TenantProvisioningService();
        $tenant = $provisioning->registerOrganization([
            'name'           => 'Space Book Ltd',
            'tenant_code'    => 'space-book',
            'admin_username' => 'sb_admin',
            'admin_password' => 'pass123',
        ]);
        $orgId = $tenant['organization_id'];
        $userId = $tenant['admin_person_id'];

        $roomId = model(MeetingRoom::class)->saveRoom([
            'organization_id' => $orgId,
            'code'            => 'CONF-B',
            'name'            => 'Conference Room B',
            'capacity'        => 8,
        ]);
        $this->assertIsInt($roomId);

        $bookingModel = model(RoomBooking::class);
        $first = $bookingModel->book([
            'organization_id' => $orgId,
            'room_id'         => $roomId,
            'booked_by'       => $userId,
            'title'           => 'Vendor Review',
            'starts_at'       => '2026-12-27 14:00:00',
            'ends_at'         => '2026-12-27 15:30:00',
        ]);
        $this->assertTrue($first['success']);
        $this->assertStringStartsWith('RMB-' . date('Y') . '-', (string) $first['reference']);

        $overlap = $bookingModel->book([
            'organization_id' => $orgId,
            'room_id'         => $roomId,
            'booked_by'       => $userId,
            'title'           => 'Conflicting Sync',
            'starts_at'       => '2026-12-27 15:00:00',
            'ends_at'         => '2026-12-27 16:00:00',
        ]);
        $this->assertFalse($overlap['success']);

        $this->assertTrue($bookingModel->cancel($orgId, (int) $first['booking_id'], $userId, 'Moved online'));

        $afterCancel = $bookingModel->book([
            'organization_id' => $orgId,
            'room_id'         => $roomId,
            'booked_by'       => $userId,
            'title'           => 'Reclaimed Slot Sync',
            'starts_at'       => '2026-12-27 15:00:00',
            'ends_at'         => '2026-12-27 16:00:00',
        ]);
        $this->assertTrue($afterCancel['success']);
    }
}
