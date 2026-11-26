<?php

namespace Tests\Libraries;

use App\Libraries\ApprovalWorkflowService;
use App\Libraries\TenantProvisioningService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Database;
use Tests\Support\DatabaseBootstrapTrait;

/**
 * @internal
 */
final class ApprovalWorkflowServiceTest extends CIUnitTestCase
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

    private function provisionOrg(string $slug): array
    {
        return (new TenantProvisioningService())->registerOrganization([
            'name'           => 'Workflow Org ' . $slug,
            'tenant_code'    => 'wf-' . $slug . '-' . bin2hex(random_bytes(3)),
            'admin_username' => 'wf_admin_' . $slug . '_' . bin2hex(random_bytes(2)),
            'admin_password' => 'pass123',
        ]);
    }

    private function createPerson(BaseConnection $db, int $orgId, string $first, string $last): int
    {
        $db->table('people')->insert([
            'first_name'      => $first,
            'last_name'       => $last,
            'organization_id' => $orgId,
        ]);

        return (int) $db->insertID();
    }

    public function testResolveApprovalHierarchy_WalksManagersUntilApprovalLimitMet(): void
    {
        $tenant        = $this->provisionOrg('hier');
        $orgId         = $tenant['organization_id'];
        $legalEntityId = $tenant['legal_entity_id'];
        $db            = Database::connect();

        $staffId    = $this->createPerson($db, $orgId, 'Staff', 'One');
        $mgrId      = $this->createPerson($db, $orgId, 'Team', 'Manager');
        $directorId = $this->createPerson($db, $orgId, 'Finance', 'Director');
        $ceoId      = $this->createPerson($db, $orgId, 'Chief', 'Executive');

        $db->table('departments')->insert([
            'organization_id'  => $orgId,
            'legal_entity_id'  => $legalEntityId,
            'name'             => 'Operations',
            'head_employee_id' => $directorId,
            'created_at'       => date('Y-m-d H:i:s'),
        ]);
        $deptId = (int) $db->insertID();

        $db->table('positions')->insert([
            'organization_id' => $orgId,
            'department_id'   => $deptId,
            'title'           => 'CEO',
            'code'            => 'CEO',
            'approval_limit'  => 100000.00,
            'is_management'   => 1,
            'status'          => 'active',
        ]);
        $ceoPosId = (int) $db->insertID();

        $db->table('positions')->insert([
            'organization_id'        => $orgId,
            'department_id'          => $deptId,
            'title'                  => 'Director',
            'code'                   => 'DIR',
            'reports_to_position_id' => $ceoPosId,
            'approval_limit'         => 10000.00,
            'is_management'          => 1,
            'status'                 => 'active',
        ]);
        $dirPosId = (int) $db->insertID();

        $db->table('positions')->insert([
            'organization_id'        => $orgId,
            'department_id'          => $deptId,
            'title'                  => 'Manager',
            'code'                   => 'MGR',
            'reports_to_position_id' => $dirPosId,
            'approval_limit'         => 1000.00,
            'is_management'          => 1,
            'status'                 => 'active',
        ]);
        $mgrPosId = (int) $db->insertID();

        $db->table('positions')->insert([
            'organization_id'        => $orgId,
            'department_id'          => $deptId,
            'title'                  => 'Analyst',
            'code'                   => 'ANL',
            'reports_to_position_id' => $mgrPosId,
            'approval_limit'         => 0.00,
            'is_management'          => 0,
            'status'                 => 'active',
        ]);
        $staffPosId = (int) $db->insertID();

        $db->table('employee_assignments')->insertBatch([
            ['organization_id' => $orgId, 'employee_id' => $ceoId, 'position_id' => $ceoPosId, 'department_id' => $deptId, 'manager_employee_id' => null, 'is_primary' => 1, 'status' => 'active'],
            ['organization_id' => $orgId, 'employee_id' => $directorId, 'position_id' => $dirPosId, 'department_id' => $deptId, 'manager_employee_id' => $ceoId, 'is_primary' => 1, 'status' => 'active'],
            ['organization_id' => $orgId, 'employee_id' => $mgrId, 'position_id' => $mgrPosId, 'department_id' => $deptId, 'manager_employee_id' => $directorId, 'is_primary' => 1, 'status' => 'active'],
            ['organization_id' => $orgId, 'employee_id' => $staffId, 'position_id' => $staffPosId, 'department_id' => $deptId, 'manager_employee_id' => $mgrId, 'is_primary' => 1, 'status' => 'active'],
        ]);

        $service = new ApprovalWorkflowService($db);

        $smallChain = $service->resolveApprovalHierarchy($orgId, $staffId, $deptId, 500.00, 5);
        $this->assertCount(1, $smallChain);
        $this->assertSame($mgrId, (int) $smallChain[0]['approver_user_id']);

        $mediumChain = $service->resolveApprovalHierarchy($orgId, $staffId, $deptId, 5000.00, 5);
        $this->assertCount(2, $mediumChain);
        $this->assertSame($mgrId, (int) $mediumChain[0]['approver_user_id']);
        $this->assertSame($directorId, (int) $mediumChain[1]['approver_user_id']);

        $largeChain = $service->resolveApprovalHierarchy($orgId, $staffId, $deptId, 25000.00, 5);
        $this->assertCount(3, $largeChain);
        $this->assertSame($ceoId, (int) $largeChain[2]['approver_user_id']);
    }

    public function testStartWorkflow_EvaluatesWorkflowAndStepConditionsAndSkipsUnmatched(): void
    {
        $tenant = $this->provisionOrg('cond');
        $orgId  = $tenant['organization_id'];
        $db     = Database::connect();

        $requesterId = $this->createPerson($db, $orgId, 'Req', 'User');
        $mgrId       = $this->createPerson($db, $orgId, 'Ops', 'Manager');
        $cfoId       = $this->createPerson($db, $orgId, 'Chief', 'Financial');

        $service    = new ApprovalWorkflowService($db);
        $workflowId = $service->createWorkflowWithSteps($orgId, 'purchase', null, 0.0, null, [
            [
                'step_name'           => 'Operations Review',
                'assignment_strategy' => 'user',
                'approver_user_id'    => $mgrId,
                'approver_role'       => 'ops_manager',
            ],
            [
                'step_name'           => 'CFO High-Value Signoff',
                'assignment_strategy' => 'user',
                'approver_user_id'    => $cfoId,
                'approver_role'       => 'cfo',
                'condition'           => ['field' => 'amount', 'op' => '>=', 'value' => 5000],
            ],
        ], [
            'name'       => 'Urgent Purchase Conditional Workflow',
            'conditions' => [
                ['field' => 'priority', 'op' => 'in', 'value' => ['high', 'urgent']],
            ],
        ]);
        $this->assertIsInt($workflowId);

        $lowValue = $service->startWorkflow($orgId, 'universal_request', 101, [
            'request_type' => 'purchase',
            'requester_id' => $requesterId,
            'amount'       => 1200.00,
            'priority'     => 'urgent',
            'title'        => 'Laptop Replacement',
        ]);

        $this->assertSame($workflowId, $lowValue['workflow_id']);
        $this->assertSame(1, $lowValue['total_steps']);
        $detailsLow    = $service->getInstanceDetails($orgId, $lowValue['instance_id']);
        $skippedEvents = array_filter($detailsLow['history'], static fn (array $e): bool => $e['event_type'] === 'step_skipped');
        $this->assertNotEmpty($skippedEvents);

        $highValue = $service->startWorkflow($orgId, 'universal_request', 102, [
            'request_type' => 'purchase',
            'requester_id' => $requesterId,
            'amount'       => 8500.00,
            'priority'     => 'high',
            'title'        => 'Server Cluster',
        ]);

        $this->assertSame($workflowId, $highValue['workflow_id']);
        $this->assertSame(2, $highValue['total_steps']);
    }

    public function testResolveStepAssignee_BalancesLoadAcrossActiveRoleHolders(): void
    {
        $tenant = $this->provisionOrg('autoassign');
        $orgId  = $tenant['organization_id'];
        $db     = Database::connect();

        $requesterId = $this->createPerson($db, $orgId, 'Req', 'Person');
        $fin1        = $this->createPerson($db, $orgId, 'Fin', 'One');
        $fin2        = $this->createPerson($db, $orgId, 'Fin', 'Two');

        $db->table('roles')->insert([
            'organization_id' => $orgId,
            'code'            => 'finance_approver',
            'name'            => 'Finance Approver',
            'created_at'      => date('Y-m-d H:i:s'),
        ]);
        $roleId = (int) $db->insertID();

        foreach ([$fin1 => 'fin1', $fin2 => 'fin2'] as $personId => $username) {
            $db->table('user_accounts')->insert([
                'organization_id' => $orgId,
                'person_id'       => $personId,
                'account_type'    => 'employee',
                'username'        => $username . '_' . $orgId,
                'password_hash'   => password_hash('secret', PASSWORD_DEFAULT),
                'status'          => 'active',
                'created_at'      => date('Y-m-d H:i:s'),
            ]);
            $accountId = (int) $db->insertID();
            $db->table('user_roles')->insert([
                'organization_id' => $orgId,
                'account_id'      => $accountId,
                'role_id'         => $roleId,
            ]);
        }

        $service = new ApprovalWorkflowService($db);
        $service->createWorkflowWithSteps($orgId, 'expense_claim', null, 0.0, null, [
            [
                'step_name'           => 'Finance Verification',
                'assignment_strategy' => 'role',
                'approver_role'       => 'finance_approver',
            ],
        ]);

        $firstRun = $service->startWorkflow($orgId, 'universal_request', 201, [
            'request_type' => 'expense_claim',
            'requester_id' => $requesterId,
            'amount'       => 200.00,
            'title'        => 'Travel Expense #1',
        ]);
        $secondRun = $service->startWorkflow($orgId, 'universal_request', 202, [
            'request_type' => 'expense_claim',
            'requester_id' => $requesterId,
            'amount'       => 250.00,
            'title'        => 'Travel Expense #2',
        ]);

        $assignee1 = (int) $firstRun['current_step']['assigned_approver_id'];
        $assignee2 = (int) $secondRun['current_step']['assigned_approver_id'];

        $this->assertContains($assignee1, [$fin1, $fin2]);
        $this->assertContains($assignee2, [$fin1, $fin2]);
        $this->assertNotSame($assignee1, $assignee2);
    }

    public function testDecideStep_AllowsActiveDelegateWithCapAndRecordsOnBehalfOf(): void
    {
        $tenant = $this->provisionOrg('delegate');
        $orgId  = $tenant['organization_id'];
        $db     = Database::connect();

        $requesterId = $this->createPerson($db, $orgId, 'Staff', 'Requester');
        $approverId  = $this->createPerson($db, $orgId, 'Primary', 'Approver');
        $delegateId  = $this->createPerson($db, $orgId, 'Acting', 'Delegate');
        $strangerId  = $this->createPerson($db, $orgId, 'Random', 'Employee');

        $service = new ApprovalWorkflowService($db);
        $service->createWorkflowWithSteps($orgId, 'payment', null, 0.0, null, [
            [
                'step_name'           => 'Treasurer Signoff',
                'assignment_strategy' => 'user',
                'approver_user_id'    => $approverId,
                'approver_role'       => 'treasurer',
            ],
        ]);

        $delegationId = $service->createDelegation(
            $orgId,
            $approverId,
            $delegateId,
            date('Y-m-d H:i:s', strtotime('-1 hour')),
            date('Y-m-d H:i:s', strtotime('+2 days')),
            'approval',
            'payment',
            1000.00,
            'On annual leave',
        );
        $this->assertIsInt($delegationId);

        $highRun = $service->startWorkflow($orgId, 'universal_request', 301, [
            'request_type' => 'payment',
            'requester_id' => $requesterId,
            'amount'       => 2500.00,
            'title'        => 'Over-cap Wire',
        ]);
        $overCap = $service->decideStep($orgId, $highRun['instance_id'], $delegateId, 'approved');
        $this->assertFalse($overCap['success']);

        $withinCapRun = $service->startWorkflow($orgId, 'universal_request', 302, [
            'request_type' => 'payment',
            'requester_id' => $requesterId,
            'amount'       => 750.00,
            'title'        => 'Vendor Invoice #9',
        ]);

        $strangerAttempt = $service->decideStep($orgId, $withinCapRun['instance_id'], $strangerId, 'approved');
        $this->assertFalse($strangerAttempt['success']);

        $delegateInbox = $service->getPendingApprovalsForUser($orgId, $delegateId);
        $this->assertCount(1, $delegateInbox);
        $this->assertSame('delegated', $delegateInbox[0]['inbox_source']);

        $approved = $service->decideStep($orgId, $withinCapRun['instance_id'], $delegateId, 'approved', 'Covered while OOO');
        $this->assertTrue($approved['success']);
        $this->assertSame('approved', $approved['status']);
        $this->assertSame($approverId, $approved['on_behalf_of_id']);
        $this->assertSame($delegationId, $approved['delegation_id']);

        $approvals = $service->getApprovalHistory('universal_request', 302);
        $this->assertCount(1, $approvals);
        $this->assertSame($approverId, (int) $approvals[0]['on_behalf_of_id']);

        $this->assertTrue($service->revokeDelegation($orgId, $delegationId, $approverId));
        $this->assertFalse($service->hasActiveDelegation($orgId, $delegateId, $approverId, 'approval', 'payment', 500.00));
    }

    public function testEscalateOverdueSteps_EscalatesToNextApproverAndNotifiesParties(): void
    {
        $tenant = $this->provisionOrg('escalate');
        $orgId  = $tenant['organization_id'];
        $db     = Database::connect();

        $requesterId = $this->createPerson($db, $orgId, 'Req', 'Esc');
        $approverId  = $this->createPerson($db, $orgId, 'Slow', 'Approver');
        $directorId  = $this->createPerson($db, $orgId, 'Escalation', 'Director');

        $service = new ApprovalWorkflowService($db);
        $service->createWorkflowWithSteps($orgId, 'maintenance', null, 0.0, null, [
            [
                'step_name'            => 'Facilities Approval',
                'assignment_strategy'  => 'user',
                'approver_user_id'     => $approverId,
                'approver_role'        => 'facilities',
                'sla_hours'            => 4,
                'escalate_after_hours' => 4,
                'escalate_to_user_id'  => $directorId,
            ],
        ]);

        $started = $service->startWorkflow($orgId, 'universal_request', 401, [
            'request_type' => 'maintenance',
            'requester_id' => $requesterId,
            'amount'       => 300.00,
            'title'        => 'HVAC Urgent Repair',
        ]);

        $db->table('workflow_instance_steps')
            ->where('instance_id', $started['instance_id'])
            ->update(['due_at' => date('Y-m-d H:i:s', strtotime('-2 hours'))]);

        $escalated = $service->escalateOverdueSteps($orgId);
        $this->assertCount(1, $escalated);
        $this->assertSame($approverId, $escalated[0]['previous_approver_id']);
        $this->assertSame($directorId, $escalated[0]['new_approver_id']);
        $this->assertTrue($escalated[0]['target_changed']);

        $details = $service->getInstanceDetails($orgId, $started['instance_id']);
        $this->assertSame($directorId, (int) $details['current_step']['assigned_approver_id']);
        $this->assertSame($approverId, (int) $details['current_step']['escalated_from_id']);
        $this->assertSame(1, (int) $details['current_step']['escalation_count']);

        $directorNotifs = $db->table('notifications')
            ->where('person_id', $directorId)
            ->where('type', 'warning')
            ->countAllResults();
        $this->assertGreaterThan(0, $directorNotifs);

        $decision = $service->decideStep($orgId, $started['instance_id'], $directorId, 'approved', 'Approved after escalation');
        $this->assertTrue($decision['success']);
        $this->assertSame('approved', $decision['status']);
    }

    public function testResubmitInstance_IncrementsRevisionReevaluatesConditionsAndRecordsHistory(): void
    {
        $tenant = $this->provisionOrg('resubmit');
        $orgId  = $tenant['organization_id'];
        $db     = Database::connect();

        $requesterId = $this->createPerson($db, $orgId, 'Resub', 'Requester');
        $mgrId       = $this->createPerson($db, $orgId, 'Line', 'Manager');
        $vpId        = $this->createPerson($db, $orgId, 'Exec', 'VP');

        $service = new ApprovalWorkflowService($db);
        $service->createWorkflowWithSteps($orgId, 'purchase', null, 0.0, null, [
            [
                'step_name'           => 'Manager Approval',
                'assignment_strategy' => 'user',
                'approver_user_id'    => $mgrId,
                'approver_role'       => 'manager',
            ],
            [
                'step_name'           => 'VP Approval',
                'assignment_strategy' => 'user',
                'approver_user_id'    => $vpId,
                'approver_role'       => 'vp',
                'condition'           => ['field' => 'amount', 'op' => '>=', 'value' => 3000],
            ],
        ], [
            'allow_resubmission' => true,
            'max_resubmissions'  => 1,
        ]);

        $started = $service->startWorkflow($orgId, 'universal_request', 501, [
            'request_type' => 'purchase',
            'requester_id' => $requesterId,
            'amount'       => 5000.00,
            'title'        => 'Office Furniture Order',
        ]);
        $this->assertSame(2, $started['total_steps']);

        $rejected = $service->decideStep($orgId, $started['instance_id'], $mgrId, 'rejected', 'Exceeds budget, reduce scope');
        $this->assertTrue($rejected['success']);
        $this->assertSame('rejected', $rejected['status']);

        $requesterNotifs = $db->table('notifications')
            ->where('person_id', $requesterId)
            ->where('type', 'danger')
            ->countAllResults();
        $this->assertGreaterThan(0, $requesterNotifs);

        $wrongActor = $service->resubmitInstance($orgId, $started['instance_id'], $mgrId, ['amount' => 1500.00]);
        $this->assertFalse($wrongActor['success']);

        $resubmitted = $service->resubmitInstance($orgId, $started['instance_id'], $requesterId, [
            'amount' => 1800.00,
        ], 'Trimmed order to stay under $3,000');

        $this->assertTrue($resubmitted['success']);
        $this->assertSame(2, $resubmitted['revision_no']);
        $this->assertSame(1, $resubmitted['total_steps']);

        $approved = $service->decideStep($orgId, $started['instance_id'], $mgrId, 'approved', 'Budget now acceptable');
        $this->assertTrue($approved['success']);
        $this->assertSame('approved', $approved['status']);

        $history    = $service->getWorkflowHistory('universal_request', 501, $orgId);
        $eventTypes = array_column($history, 'event_type');
        $this->assertContains('started', $eventTypes);
        $this->assertContains('rejected', $eventTypes);
        $this->assertContains('resubmitted', $eventTypes);
        $this->assertContains('step_skipped', $eventTypes);
        $this->assertContains('approved', $eventTypes);
        $this->assertContains('completed', $eventTypes);
    }
}
