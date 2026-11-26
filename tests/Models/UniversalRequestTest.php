<?php

namespace Tests\Models;

use App\Libraries\ApprovalWorkflowService;
use App\Libraries\TenantProvisioningService;
use App\Models\UniversalRequest;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Database;
use Tests\Support\DatabaseBootstrapTrait;

/**
 * @internal
 */
final class UniversalRequestTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use DatabaseBootstrapTrait;

    protected $migrate     = true;
    protected $migrateOnce = true;
    protected $seedOnce    = true;
    protected $refresh     = false;
    protected $namespace;

    protected function setUp(): void
    {
        $this->resetDatabaseOnce();

        parent::setUp();
    }

    public function testSubmitAndMultiStepApprove_EnforcesSoDAndSpawnsTask(): void
    {
        $service = new TenantProvisioningService();
        $tenant  = $service->registerOrganization([
            'name'           => 'Request Flow Ltd',
            'tenant_code'    => 'req-flow',
            'admin_username' => 'rf_admin',
            'admin_password' => 'pass123',
        ]);
        $orgId     = $tenant['organization_id'];
        $approver1 = $tenant['admin_person_id'];

        $db = Database::connect();
        $db->table('people')->insert(['first_name' => 'Req', 'last_name' => 'Staff', 'organization_id' => $orgId]);
        $requesterId = (int) $db->insertID();
        $db->table('people')->insert(['first_name' => 'Fin', 'last_name' => 'Director', 'organization_id' => $orgId]);
        $approver2 = (int) $db->insertID();

        $workflowService = new ApprovalWorkflowService($db);
        $workflowService->createWorkflowWithSteps($orgId, 'purchase', null, 100.0, null, [
            ['approver_role' => 'dept_manager'],
            ['approver_role' => 'finance_director'],
        ]);

        $model     = model(UniversalRequest::class);
        $requestId = $model->submit([
            'organization_id' => $orgId,
            'requester_id'    => $requesterId,
            'request_type'    => 'purchase',
            'title'           => 'New POS Terminal',
            'amount'          => 550.00,
            'payload'         => ['quantity' => '2', 'vendor' => 'TechSupply'],
        ]);

        $this->assertIsInt($requestId);
        $details = $model->getRequestDetails($orgId, $requestId);
        $this->assertSame(2, (int) $details['total_steps']);
        $this->assertSame('2', $details['payload']['quantity']);

        $selfApprove = $model->decide($orgId, $requestId, $requesterId, 'approved');
        $this->assertFalse($selfApprove['success']);

        $step1 = $model->decide($orgId, $requestId, $approver1, 'approved', 'Manager OK');
        $this->assertTrue($step1['success']);
        $this->assertSame('pending_approval', $step1['status']);

        $step2 = $model->decide($orgId, $requestId, $approver2, 'approved', 'Budget OK');
        $this->assertTrue($step2['success']);
        $this->assertSame('approved', $step2['status']);
        $this->assertNotNull($step2['task_id']);

        $final = $model->getRequestDetails($orgId, $requestId);
        $this->assertCount(2, $final['approvals']);
        $this->assertCount(1, $final['tasks']);
        $this->assertTrue($model->fulfill($orgId, $requestId));
    }

    public function testResubmit_ReevaluatesConditionalWorkflowAndSpawnsTaskAfterApproval(): void
    {
        $service = new TenantProvisioningService();
        $tenant  = $service->registerOrganization([
            'name'           => 'Resubmit Flow Ltd',
            'tenant_code'    => 'resub-flow',
            'admin_username' => 'resub_admin',
            'admin_password' => 'pass123',
        ]);
        $orgId     = $tenant['organization_id'];
        $managerId = $tenant['admin_person_id'];

        $db = Database::connect();
        $db->table('people')->insert(['first_name' => 'Req', 'last_name' => 'Employee', 'organization_id' => $orgId]);
        $requesterId = (int) $db->insertID();
        $db->table('people')->insert(['first_name' => 'CFO', 'last_name' => 'Exec', 'organization_id' => $orgId]);
        $cfoId = (int) $db->insertID();

        $workflowService = new ApprovalWorkflowService($db);
        $workflowService->createWorkflowWithSteps($orgId, 'expense_claim', null, 0.0, null, [
            ['step_name' => 'Manager Review', 'assignment_strategy' => 'user', 'approver_user_id' => $managerId, 'approver_role' => 'manager'],
            ['step_name' => 'CFO Review', 'assignment_strategy' => 'user', 'approver_user_id' => $cfoId, 'approver_role' => 'cfo', 'condition' => ['field' => 'amount', 'op' => '>=', 'value' => 2000]],
        ]);

        $model     = model(UniversalRequest::class);
        $requestId = $model->submit([
            'organization_id' => $orgId,
            'requester_id'    => $requesterId,
            'request_type'    => 'expense_claim',
            'title'           => 'Conference Travel',
            'amount'          => 2800.00,
        ]);

        $this->assertIsInt($requestId);
        $initial = $model->getRequestDetails($orgId, $requestId);
        $this->assertSame(2, (int) $initial['total_steps']);

        $rejected = $model->decide($orgId, $requestId, $managerId, 'rejected', 'Please reduce hotel cost');
        $this->assertTrue($rejected['success']);
        $this->assertSame('rejected', $rejected['status']);

        $resub = $model->resubmit($orgId, $requestId, $requesterId, ['amount' => 1400.00], 'Booked economy hotel');
        $this->assertTrue($resub['success']);
        $this->assertSame(2, $resub['revision_no']);
        $this->assertSame(1, $resub['total_steps']);

        $approved = $model->decide($orgId, $requestId, $managerId, 'approved', 'Looks reasonable now');
        $this->assertTrue($approved['success']);
        $this->assertSame('approved', $approved['status']);
        $this->assertNotNull($approved['task_id']);

        $final = $model->getRequestDetails($orgId, $requestId);
        $this->assertNotEmpty($final['workflow_history']);
        $this->assertCount(1, $final['tasks']);
    }

    public function testDecideAndResubmit_SupportsReturnWithCommentsAndRevisionCycle(): void
    {
        $service = new TenantProvisioningService();
        $tenant  = $service->registerOrganization([
            'name'           => 'Return Cycle Co',
            'tenant_code'    => 'ret-cycle',
            'admin_username' => 'rc_admin',
            'admin_password' => 'pass123',
        ]);
        $orgId      = $tenant['organization_id'];
        $approverId = $tenant['admin_person_id'];

        $db = Database::connect();
        $db->table('people')->insert(['first_name' => 'Rev', 'last_name' => 'Staff', 'organization_id' => $orgId]);
        $requesterId = (int) $db->insertID();

        $model     = model(UniversalRequest::class);
        $requestId = $model->submit([
            'organization_id' => $orgId,
            'requester_id'    => $requesterId,
            'request_type'    => 'purchase',
            'title'           => 'Office Chairs',
            'amount'          => 800.00,
        ]);
        $this->assertIsInt($requestId);

        $returned = $model->decide($orgId, $requestId, $approverId, 'returned', 'Reduce quantity or provide quote.');
        $this->assertTrue($returned['success']);
        $this->assertSame('returned', $returned['status']);

        $resubmitted = $model->resubmit($orgId, $requestId, $requesterId, ['description' => 'Updated with vendor quote', 'amount' => 650.00], 'Lower cost quote attached');
        $this->assertTrue($resubmitted['success']);
        $this->assertSame('pending_approval', $resubmitted['status']);
        $this->assertSame(2, $resubmitted['revision_no']);

        $approved = $model->decide($orgId, $requestId, $approverId, 'approved', 'Approved on revision 2');
        $this->assertTrue($approved['success']);
        $this->assertSame('approved', $approved['status']);
    }
}
