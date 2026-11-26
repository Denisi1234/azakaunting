<?php

namespace Tests\Controllers;

use App\Libraries\TenantProvisioningService;
use App\Models\Activity;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Database;
use Tests\Support\DatabaseBootstrapTrait;

class ActivitiesControllerTest extends CIUnitTestCase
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

    public function testPostCreateAndHandoff_CreatesActivityAndTransfersDepartment(): void
    {
        $provisioning = new TenantProvisioningService();
        $tenant = $provisioning->registerOrganization([
            'name'           => 'Act Ctrl Co',
            'tenant_code'    => 'act-ctrl',
            'admin_username' => 'ac_admin',
            'admin_password' => 'pass123',
        ]);
        $orgId = $tenant['organization_id'];

        $db = Database::connect();
        $now = date('Y-m-d H:i:s');
        $db->table('departments')->insert([
            'organization_id' => $orgId,
            'legal_entity_id' => $tenant['legal_entity_id'],
            'name'            => 'IT Department',
            'created_at'      => $now,
        ]);
        $itDeptId = (int) $db->insertID();
        $db->table('departments')->insert([
            'organization_id' => $orgId,
            'legal_entity_id' => $tenant['legal_entity_id'],
            'name'            => 'Finance',
            'created_at'      => $now,
        ]);
        $finDeptId = (int) $db->insertID();

        $session = [
            'person_id'       => $tenant['admin_person_id'],
            'organization_id' => $orgId,
        ];

        $createRes = $this->withSession($session)->post('/activities/create', [
            'title'                     => 'Annual ERP License Renewal',
            'category_code'             => 'it_service',
            'originating_department_id' => (string) $itDeptId,
            'responsible_department_id' => (string) $itDeptId,
            'priority'                  => 'high',
            'amount'                    => '3200.00',
        ]);
        $this->assertTrue($createRes->isRedirect());

        $activities = model(Activity::class)->getFiltered($orgId);
        $this->assertCount(1, $activities);
        $activityId = (int) $activities[0]['activity_id'];

        $handoffRes = $this->withSession($session)->post('/activities/handoff', [
            'activity_id'               => (string) $activityId,
            'responsible_department_id' => (string) $finDeptId,
            'reason'                    => 'Invoice settlement required',
            'stage'                     => 'budget_verification',
        ]);
        $this->assertTrue($handoffRes->isRedirect());

        $updated = model(Activity::class)->getActivityDetails($orgId, $activityId);
        $this->assertSame('Finance', $updated['responsible_department_name']);
        $this->assertSame('IT Department', $updated['originating_department_name']);
    }
}
