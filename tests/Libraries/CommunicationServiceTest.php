<?php

namespace Tests\Libraries;

use App\Libraries\CommunicationService;
use App\Libraries\TenantProvisioningService;
use App\Models\Activity;
use App\Models\Task;
use App\Models\UniversalRequest;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Database;
use Tests\Support\DatabaseBootstrapTrait;

class CommunicationServiceTest extends CIUnitTestCase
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

    public function testNotifyAndProcessOutbox_HonorsPreferencesAndUpdatesDeliveryStatus(): void
    {
        $provisioning = new TenantProvisioningService();
        $tenant = $provisioning->registerOrganization([
            'name'           => 'Mail Hub Ltd',
            'tenant_code'    => 'mail-hub',
            'admin_username' => 'mh_admin',
            'admin_password' => 'pass123',
        ]);
        $orgId = $tenant['organization_id'];

        $db = Database::connect();
        $db->table('people')->insert(['first_name' => 'Rami', 'last_name' => 'Finance', 'email' => 'rami@mailhub.test', 'organization_id' => $orgId]);
        $personId = (int) $db->insertID();

        $service = new CommunicationService($db);
        $this->assertTrue($service->savePreferences($orgId, $personId, [
            'tasks' => ['in_app' => 1, 'email' => 1],
        ]));

        $this->assertTrue($service->notify($orgId, $personId, 'tasks', 'Task Assigned', 'Please review Q4 VAT return', 'info', 'tasks?task_id=10'));

        $this->assertSame(1, $db->table('notifications')->where('person_id', $personId)->where('category', 'tasks')->countAllResults());
        $this->assertSame(1, $db->table('email_outbox')->where('to_person_id', $personId)->where('status', 'queued')->countAllResults());

        $sentLog = [];
        $summary = $service->processOutbox($orgId, 10, static function (string $to, string $subject, string $body) use (&$sentLog): bool {
            $sentLog[] = ['to' => $to, 'subject' => $subject, 'body' => $body];

            return true;
        });

        $this->assertSame(['sent' => 1, 'failed' => 0], $summary);
        $this->assertCount(1, $sentLog);
        $this->assertSame('rami@mailhub.test', $sentLog[0]['to']);
        $this->assertSame(1, $db->table('email_outbox')->where('to_person_id', $personId)->where('status', 'sent')->countAllResults());
    }

    public function testCommentStakeholders_NotifiesAssigneesAndAtMentionsAcrossTasksAndRequests(): void
    {
        $provisioning = new TenantProvisioningService();
        $tenant = $provisioning->registerOrganization([
            'name'           => 'Collab Ops Co',
            'tenant_code'    => 'collab-ops',
            'admin_username' => 'co_admin',
            'admin_password' => 'pass123',
        ]);
        $orgId = $tenant['organization_id'];
        $creatorId = $tenant['admin_person_id'];

        $db = Database::connect();
        $db->table('people')->insert(['first_name' => 'Nora', 'last_name' => 'Tech', 'organization_id' => $orgId]);
        $assigneeId = (int) $db->insertID();
        $db->table('people')->insert(['first_name' => 'Tariq', 'last_name' => 'Lead', 'organization_id' => $orgId]);
        $mentionedId = (int) $db->insertID();
        $db->table('user_accounts')->insert([
            'organization_id' => $orgId,
            'person_id'       => $mentionedId,
            'account_type'    => 'employee',
            'username'        => 'tariq_lead',
            'password_hash'   => password_hash('secret', PASSWORD_DEFAULT),
            'status'          => 'active',
            'created_at'      => date('Y-m-d H:i:s'),
        ]);

        $taskModel = model(Task::class);
        $taskId = $taskModel->createTask([
            'organization_id' => $orgId,
            'title'           => 'Upgrade Core Firewall',
            'assigned_to'     => $assigneeId,
            'created_by'      => $creatorId,
        ]);
        $this->assertIsInt($taskId);

        $this->assertIsInt($taskModel->addComment($orgId, $taskId, $creatorId, 'Status check @tariq_lead please advise.'));

        $this->assertSame(1, $db->table('notifications')->where('person_id', $assigneeId)->where('source_type', 'task')->countAllResults());
        $this->assertSame(1, $db->table('notifications')->where('person_id', $mentionedId)->where('source_type', 'task')->where('type', 'warning')->countAllResults());

        $reqModel = model(UniversalRequest::class);
        $reqId = $reqModel->submit([
            'organization_id' => $orgId,
            'requester_id'    => $assigneeId,
            'request_type'    => 'it_support',
            'title'           => 'VPN Token Reset',
        ]);
        $this->assertIsInt($reqId);
        $this->assertIsInt($reqModel->addComment($orgId, $reqId, $creatorId, 'Checking with @tariq_lead on token serial.'));

        $this->assertSame(1, $db->table('notifications')->where('person_id', $assigneeId)->where('source_type', 'universal_request')->countAllResults());

        $actModel = model(Activity::class);
        $actId = $actModel->createActivity([
            'organization_id'   => $orgId,
            'title'             => 'Data Center Audit',
            'owner_employee_id' => $assigneeId,
            'created_by'        => $creatorId,
        ]);
        $this->assertIsInt($actId);
        $this->assertIsInt($actModel->addComment($orgId, $actId, $creatorId, 'Audit scheduled next Tuesday.'));

        $feed = (new CommunicationService($db))->getCommentFeed($orgId, $assigneeId);
        $this->assertCount(3, $feed);
    }
}
