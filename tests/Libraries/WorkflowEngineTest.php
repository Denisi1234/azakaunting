<?php

namespace Tests\Libraries;

use App\Libraries\TenantProvisioningService;
use App\Libraries\WorkflowEngine;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Database;
use Tests\Support\DatabaseBootstrapTrait;

class WorkflowEngineTest extends CIUnitTestCase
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

    public function testStartWorkflowAndDecide_ReusesSameEngineAcrossModulesAndSupportsRevisionCycle(): void
    {
        $provisioning = new TenantProvisioningService();
        $tenant = $provisioning->registerOrganization([
            'name'           => 'Universal Flow Corp',
            'tenant_code'    => 'uni-flow',
            'admin_username' => 'uf_admin',
            'admin_password' => 'pass123',
        ]);
        $orgId = $tenant['organization_id'];
        $deptManagerId = $tenant['admin_person_id'];

        $db = Database::connect();
        $db->table('people')->insert(['first_name' => 'Staff', 'last_name' => 'Requester', 'organization_id' => $orgId]);
        $requesterId = (int) $db->insertID();
        $db->table('people')->insert(['first_name' => 'Finance', 'last_name' => 'Officer', 'organization_id' => $orgId]);
        $financeId = (int) $db->insertID();

        $engine = new WorkflowEngine($db);
        $workflowId = $engine->seedStandardProcurementWorkflow($orgId);
        $this->assertIsInt($workflowId);

        $started = $engine->startWorkflow($orgId, 'purchase_requisition', 101, 'purchase', $requesterId, null, 2500.00, 'high', ['item' => 'Server Rack']);
        $this->assertTrue($started['success']);
        $this->assertSame(2, $started['total_steps']);
        $instanceId = (int) $started['instance_id'];

        $selfAttempt = $engine->decide($orgId, $instanceId, $requesterId, 'approved', 'Self');
        $this->assertFalse($selfAttempt['success']);

        $returnWithoutComment = $engine->decide($orgId, $instanceId, $deptManagerId, 'returned', '');
        $this->assertFalse($returnWithoutComment['success']);

        $returned = $engine->decide($orgId, $instanceId, $deptManagerId, 'returned', 'Attach two vendor quotes.');
        $this->assertTrue($returned['success']);
        $this->assertSame('returned', $returned['status']);

        $resubmitted = $engine->resubmit($orgId, $instanceId, $requesterId, ['quotes_attached' => true], 2100.00, 'Attached quotes and reduced cost');
        $this->assertTrue($resubmitted['success']);
        $this->assertSame(2, $resubmitted['revision_no']);
        $this->assertSame('pending', $resubmitted['status']);

        $step1 = $engine->decide($orgId, $instanceId, $deptManagerId, 'approved', 'Department Manager approved');
        $this->assertTrue($step1['success']);
        $this->assertSame('in_review', $step1['status']);
        $this->assertSame(2, $step1['current_step_order']);

        $step2 = $engine->decide($orgId, $instanceId, $financeId, 'approved', 'Budget available');
        $this->assertTrue($step2['success']);
        $this->assertSame('approved', $step2['status']);
        $this->assertTrue($step2['is_final']);

        $details = $engine->getInstanceDetails($orgId, $instanceId);
        $this->assertNotNull($details);
        $this->assertSame('approved', $details['status']);
        $this->assertGreaterThanOrEqual(4, count($details['history']));
    }

    public function testDecideAndEscalate_HonorsDelegationAndEscalatesOverdueSteps(): void
    {
        $provisioning = new TenantProvisioningService();
        $tenant = $provisioning->registerOrganization([
            'name'           => 'Delegate Esc Ltd',
            'tenant_code'    => 'del-esc',
            'admin_username' => 'de_admin',
            'admin_password' => 'pass123',
        ]);
        $orgId = $tenant['organization_id'];
        $managerId = $tenant['admin_person_id'];

        $db = Database::connect();
        $db->table('people')->insert(['first_name' => 'Emp', 'last_name' => 'One', 'organization_id' => $orgId]);
        $requesterId = (int) $db->insertID();
        $db->table('people')->insert(['first_name' => 'Acting', 'last_name' => 'Manager', 'organization_id' => $orgId]);
        $delegateId = (int) $db->insertID();

        $db->table('departments')->insert([
            'organization_id'  => $orgId,
            'legal_entity_id'  => $tenant['legal_entity_id'],
            'name'             => 'HR Operations',
            'head_employee_id' => $managerId,
            'created_at'       => date('Y-m-d H:i:s'),
        ]);
        $deptId = (int) $db->insertID();

        $engine = new WorkflowEngine($db);
        $delegationId = $engine->createDelegation(
            $orgId,
            $managerId,
            $delegateId,
            date('Y-m-d H:i:s', strtotime('-1 hour')),
            date('Y-m-d H:i:s', strtotime('+1 day')),
            'approval',
            'leave',
            5000.00,
            'Annual leave cover'
        );
        $this->assertIsInt($delegationId);

        $started = $engine->startWorkflow($orgId, 'leave_request', 55, 'leave', $requesterId, $deptId, 0.0);
        $this->assertTrue($started['success']);
        $instanceId = (int) $started['instance_id'];

        $db->table('workflow_instance_steps')
            ->where('instance_id', $instanceId)
            ->update(['due_at' => date('Y-m-d H:i:s', strtotime('-2 hours'))]);

        $escalated = $engine->escalateOverdueSteps($orgId);
        $this->assertCount(1, $escalated);
        $this->assertSame(1, $escalated[0]['escalation_count']);

        $decided = $engine->decide($orgId, $instanceId, $delegateId, 'approved', 'Approved under delegation');
        $this->assertTrue($decided['success']);
        $this->assertSame($managerId, $decided['on_behalf_of_id']);
        $this->assertSame($delegationId, $decided['delegation_id']);
    }
}
