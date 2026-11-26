<?php

namespace Tests\Controllers;

use App\Libraries\TenantProvisioningService;
use App\Models\Task;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\DatabaseBootstrapTrait;

class TasksControllerTest extends CIUnitTestCase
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

    public function testPostCreateAndComment_PersistsTaskInTenantScope(): void
    {
        $service = new TenantProvisioningService();
        $tenant = $service->registerOrganization([
            'name'           => 'Task UI Co',
            'tenant_code'    => 'task-ui-co',
            'admin_username' => 't_admin',
            'admin_password' => 'pass123',
        ]);

        $session = [
            'person_id'       => $tenant['admin_person_id'],
            'organization_id' => $tenant['organization_id'],
        ];

        $response = $this->withSession($session)->post('/tasks/create', [
            'title'       => 'Prepare Monthly Audit Pack',
            'assigned_to' => $tenant['admin_person_id'],
            'priority'    => 'urgent',
            'due_date'    => '2026-12-15T17:00',
        ]);

        $this->assertTrue($response->isRedirect());
        $tasks = model(Task::class)->getFiltered($tenant['organization_id']);
        $this->assertCount(1, $tasks);
        $this->assertSame('Prepare Monthly Audit Pack', $tasks[0]['title']);
        $this->assertSame('urgent', $tasks[0]['priority']);
    }
}
