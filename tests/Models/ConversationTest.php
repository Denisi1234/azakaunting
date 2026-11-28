<?php

namespace Tests\Models;

use App\Libraries\TenantProvisioningService;
use App\Models\Conversation;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Database;
use Tests\Support\DatabaseBootstrapTrait;

class ConversationTest extends CIUnitTestCase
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

    public function testGetOrCreateDirect_DeduplicatesPairAndRejectsCrossTenantMember(): void
    {
        $provisioning = new TenantProvisioningService();
        $tenantA = $provisioning->registerOrganization([
            'name'           => 'Comm Alpha',
            'tenant_code'    => 'comm-alpha',
            'admin_username' => 'ca_admin',
            'admin_password' => 'pass123',
        ]);
        $tenantB = $provisioning->registerOrganization([
            'name'           => 'Comm Beta',
            'tenant_code'    => 'comm-beta',
            'admin_username' => 'cb_admin',
            'admin_password' => 'pass123',
        ]);
        $orgA = $tenantA['organization_id'];
        $user1 = $tenantA['admin_person_id'];

        $db = Database::connect();
        $db->table('people')->insert(['first_name' => 'Jane', 'last_name' => 'Doe', 'organization_id' => $orgA]);
        $user2 = (int) $db->insertID();

        $convModel = model(Conversation::class);
        $convId1 = $convModel->getOrCreateDirect($orgA, $user1, $user2);
        $convId2 = $convModel->getOrCreateDirect($orgA, $user2, $user1);

        $this->assertIsInt($convId1);
        $this->assertSame($convId1, $convId2);
        $this->assertFalse($convModel->getOrCreateDirect($orgA, $user1, $user1));
        $this->assertFalse($convModel->getOrCreateDirect($orgA, $user1, $tenantB['admin_person_id']));

        $msgId = $convModel->postMessage($orgA, $convId1, $user1, 'Hello @Jane.Doe, please review.');
        $this->assertIsInt($msgId);
        $this->assertSame(1, $convModel->getUnreadTotal($orgA, $user2));
        $this->assertSame(0, $convModel->getUnreadTotal($orgA, $user1));

        $thread = $convModel->getConversation($orgA, $convId1, $user2);
        $this->assertNotNull($thread);
        $this->assertCount(1, $thread['messages']);
        $this->assertSame(0, $convModel->getUnreadTotal($orgA, $user2));
    }

    public function testCreateGroupAndDepartmentChannel_EnforcesMembershipAndMuting(): void
    {
        $provisioning = new TenantProvisioningService();
        $tenant = $provisioning->registerOrganization([
            'name'           => 'Channel Ops Co',
            'tenant_code'    => 'chan-ops',
            'admin_username' => 'ch_admin',
            'admin_password' => 'pass123',
        ]);
        $orgId = $tenant['organization_id'];
        $adminId = $tenant['admin_person_id'];

        $db = Database::connect();
        $db->table('people')->insert(['first_name' => 'Sam', 'last_name' => 'Fin', 'organization_id' => $orgId]);
        $memberId = (int) $db->insertID();
        $db->table('people')->insert(['first_name' => 'Pat', 'last_name' => 'Out', 'organization_id' => $orgId]);
        $outsiderId = (int) $db->insertID();

        $db->table('departments')->insert([
            'organization_id'  => $orgId,
            'legal_entity_id'  => $tenant['legal_entity_id'],
            'name'             => 'Finance',
            'head_employee_id' => $adminId,
            'created_at'       => date('Y-m-d H:i:s'),
        ]);
        $deptId = (int) $db->insertID();
        $db->table('employee_assignments')->insert([
            'organization_id' => $orgId,
            'employee_id'     => $memberId,
            'department_id'   => $deptId,
            'is_primary'      => 1,
            'status'          => 'active',
        ]);

        $convModel = model(Conversation::class);
        $this->assertFalse($convModel->getOrCreateDepartmentChannel($orgId, $deptId, $outsiderId));

        $deptChannelId = $convModel->getOrCreateDepartmentChannel($orgId, $deptId, $memberId);
        $this->assertIsInt($deptChannelId);
        $this->assertTrue($convModel->isParticipant($orgId, $deptChannelId, $adminId));
        $this->assertFalse($convModel->isParticipant($orgId, $deptChannelId, $outsiderId));

        $groupId = $convModel->createGroup($orgId, $adminId, 'Month End Close', [$memberId], 'Closing coordination');
        $this->assertIsInt($groupId);
        $this->assertSame(1, $convModel->addParticipants($orgId, $groupId, $adminId, [$outsiderId]));
        $this->assertTrue($convModel->setMuted($orgId, $groupId, $memberId, true));
        $this->assertIsInt($convModel->postMessage($orgId, $groupId, $adminId, 'Reconciliation ready'));

        $this->assertTrue($convModel->leave($orgId, $groupId, $outsiderId));
        $this->assertFalse($convModel->isParticipant($orgId, $groupId, $outsiderId));
    }
}
