<?php

namespace Tests\Models;

use App\Libraries\TenantProvisioningService;
use App\Models\Document;
use App\Models\Task;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Database;
use Tests\Support\DatabaseBootstrapTrait;

class TaskTest extends CIUnitTestCase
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

    public function testCreateAndVerifyWork_EnforcesSoDAndTracksOverdue(): void
    {
        $service = new TenantProvisioningService();
        $tenant = $service->registerOrganization([
            'name'           => 'Workflow Corp',
            'tenant_code'    => 'workflow-corp',
            'admin_username' => 'wf_admin',
            'admin_password' => 'pass123',
        ]);
        $orgId = $tenant['organization_id'];
        $managerId = $tenant['admin_person_id'];

        $db = Database::connect();
        $db->table('people')->insert(['first_name' => 'Alex', 'last_name' => 'Worker', 'organization_id' => $orgId]);
        $workerId = (int) $db->insertID();

        $taskModel = model(Task::class);
        $taskId = $taskModel->createTask([
            'organization_id' => $orgId,
            'title'           => 'Inspect Server Rack',
            'assigned_to'     => $workerId,
            'priority'        => 'high',
            'due_date'        => date('Y-m-d H:i:s', strtotime('-1 day')),
            'created_by'      => $managerId,
        ]);

        $this->assertIsInt($taskId);
        $overdue = $taskModel->getOverdueTasks($orgId);
        $this->assertCount(1, $overdue);
        $this->assertTrue($overdue[0]['is_overdue']);

        $this->assertTrue($taskModel->updateProgress($orgId, $taskId, 'pending_verification', 100, $workerId));
        $this->assertFalse($taskModel->verifyWork($orgId, $taskId, $workerId, true));
        $this->assertTrue($taskModel->verifyWork($orgId, $taskId, $managerId, true, 'Looks good'));

        $details = $taskModel->getTaskDetails($orgId, $taskId);
        $this->assertSame('completed', $details['status']);
        $this->assertSame($managerId, (int) $details['verified_by']);
        $this->assertNotEmpty($details['comments']);

        $docId = model(Document::class)->attachFile($orgId, 'task', $taskId, 'uploads/tasks/test.pdf', 'test.pdf', 'application/pdf', 120, $workerId);
        $this->assertIsInt($docId);
        $this->assertCount(1, model(Document::class)->getForEntity($orgId, 'task', $taskId));
    }
}
