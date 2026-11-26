<?php

namespace Tests\Models;

use App\Libraries\TenantProvisioningService;
use App\Libraries\WorkflowEngine;
use App\Models\Activity;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Database;
use Tests\Support\DatabaseBootstrapTrait;

class ActivityTest extends CIUnitTestCase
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

    public function testCreateActivityAndHandoff_GeneratesReferenceTracksDepartmentsAndWorkflow(): void
    {
        $provisioning = new TenantProvisioningService();
        $tenant = $provisioning->registerOrganization([
            'name'           => 'Activity Ops Ltd',
            'tenant_code'    => 'act-ops',
            'admin_username' => 'ao_admin',
            'admin_password' => 'pass123',
        ]);
        $orgId = $tenant['organization_id'];
        $approverId = $tenant['admin_person_id'];

        $db = Database::connect();
        $db->table('people')->insert(['first_name' => 'Ops', 'last_name' => 'Lead', 'organization_id' => $orgId]);
        $creatorId = (int) $db->insertID();

        $now = date('Y-m-d H:i:s');
        $db->table('departments')->insert([
            'organization_id' => $orgId,
            'legal_entity_id' => $tenant['legal_entity_id'],
            'name'            => 'Operations',
            'created_at'      => $now,
        ]);
        $opsDeptId = (int) $db->insertID();

        $db->table('departments')->insert([
            'organization_id' => $orgId,
            'legal_entity_id' => $tenant['legal_entity_id'],
            'name'            => 'Procurement',
            'created_at'      => $now,
        ]);
        $procDeptId = (int) $db->insertID();

        $activityModel = model(Activity::class);
        $catId = $activityModel->createCategory($orgId, 'fleet_ops', 'Fleet Operations', $procDeptId, 36, false);
        $this->assertIsInt($catId);

        (new WorkflowEngine($db))->seedStandardProcurementWorkflow($orgId);

        $activityId = $activityModel->createActivity([
            'organization_id'           => $orgId,
            'category_code'             => 'procurement',
            'title'                     => 'Purchase Warehouse Forklift',
            'originating_department_id' => $opsDeptId,
            'responsible_department_id' => $opsDeptId,
            'created_by'                => $creatorId,
            'amount'                    => 12500.00,
            'workflow_request_type'     => 'purchase',
            'requires_approval'         => true,
        ]);

        $this->assertIsInt($activityId);
        $details = $activityModel->getActivityDetails($orgId, $activityId);
        $this->assertNotNull($details);
        $this->assertStringStartsWith('ACT-' . date('Y') . '-', (string) $details['reference']);
        $this->assertSame('Operations', $details['originating_department_name']);
        $this->assertSame('awaiting_approval', $details['status']);
        $this->assertNotNull($details['workflow']);

        $step1 = $activityModel->decideApproval($orgId, $activityId, $approverId, 'approved', 'Manager approved');
        $this->assertTrue($step1['success']);
        $this->assertSame('awaiting_approval', $step1['activity_status']);

        $step2 = $activityModel->decideApproval($orgId, $activityId, $approverId, 'approved', 'Finance budget verified');
        $this->assertTrue($step2['success']);
        $this->assertSame('in_progress', $step2['activity_status']);
        $this->assertSame('procurement', $step2['stage']);

        $handoff = $activityModel->handoffDepartment($orgId, $activityId, $approverId, $procDeptId, null, 'Issue PO to supplier', 'purchase_order');
        $this->assertTrue($handoff);

        $done = $activityModel->updateStatus($orgId, $activityId, $approverId, 'completed', 100, 'Forklift received and verified', 'completed');
        $this->assertTrue($done);

        $final = $activityModel->getActivityDetails($orgId, $activityId);
        $this->assertSame('Procurement', $final['responsible_department_name']);
        $this->assertSame('completed', $final['status']);
        $this->assertSame(100, (int) $final['progress_percent']);
        $this->assertGreaterThanOrEqual(5, count($final['events']));
    }
}
