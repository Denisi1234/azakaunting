<?php

namespace Tests\Controllers;

use App\Libraries\TenantProvisioningService;
use App\Models\Announcement;
use App\Models\Conversation;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Database;
use Tests\Support\DatabaseBootstrapTrait;

class CommunicationsControllerTest extends CIUnitTestCase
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

    public function testMessagingAnnouncementAndEmail_OperateEndToEndWithinTenant(): void
    {
        $provisioning = new TenantProvisioningService();
        $tenant = $provisioning->registerOrganization([
            'name'           => 'Hub Test Org',
            'tenant_code'    => 'hub-test',
            'admin_username' => 'hub_admin',
            'admin_password' => 'pass123',
        ]);
        $orgId = $tenant['organization_id'];
        $adminId = $tenant['admin_person_id'];

        $db = Database::connect();
        $db->table('people')->insert(['first_name' => 'Omar', 'last_name' => 'Peer', 'email' => 'omar@hubtest.test', 'organization_id' => $orgId]);
        $peerId = (int) $db->insertID();

        $session = [
            'person_id'       => $adminId,
            'organization_id' => $orgId,
        ];

        $directRes = $this->withSession($session)->post('/communications/start_direct', [
            'recipient_id' => (string) $peerId,
        ]);
        $this->assertTrue($directRes->isRedirect());

        $inbox = model(Conversation::class)->getInbox($orgId, $adminId);
        $this->assertCount(1, $inbox);
        $convId = (int) $inbox[0]['conversation_id'];

        $msgRes = $this->withSession($session)->post('/communications/send_message', [
            'conversation_id' => (string) $convId,
            'body'            => 'Welcome to the operations chat!',
        ]);
        $this->assertTrue($msgRes->isRedirect());
        $this->assertSame(1, model(Conversation::class)->getUnreadTotal($orgId, $peerId));

        $annRes = $this->withSession($session)->post('/communications/publish_announcement', [
            'title'         => 'System Upgrade Window',
            'body'          => 'Scheduled maintenance Sunday 02:00 UTC.',
            'audience_type' => 'all',
            'priority'      => 'important',
            'is_pinned'     => '1',
        ]);
        $this->assertTrue($annRes->isRedirect());
        $this->assertCount(1, model(Announcement::class)->getManageList($orgId));

        $emailRes = $this->withSession($session)->post('/communications/send_email', [
            'target_mode'         => 'colleague',
            'recipient_person_id' => (string) $peerId,
            'subject'             => 'Weekly Digest',
            'body'                => 'Summary attached in portal.',
        ]);
        $this->assertTrue($emailRes->isRedirect());
        $this->assertSame(1, $db->table('email_outbox')->where('organization_id', $orgId)->where('status', 'queued')->countAllResults());

        $hubRes = $this->withSession($session)->get('/communications');
        $this->assertTrue($hubRes->isOK());
        $this->assertStringContainsString('Communication Hub', (string) $hubRes->getBody());
    }
}
