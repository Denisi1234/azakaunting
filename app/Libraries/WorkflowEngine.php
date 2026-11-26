<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use Config\Database;

class WorkflowEngine
{
    public const VALID_DECISIONS = ['approved', 'returned', 'rejected'];
    public const VALID_ENTITY_TYPES = [
        'universal'            => 'All Modules (Universal)',
        'universal_request'    => 'Universal Requests',
        'purchase_requisition' => 'Procurement Requisitions',
        'activity'             => 'Organizational Activities',
        'leave_request'        => 'HR Leave Requests',
        'expense_claim'        => 'Expense Claims',
        'payment_request'      => 'Payment Requests',
    ];
    public const VALID_STRATEGIES = [
        'role'              => 'Role / Queue',
        'department_head'   => 'Department Manager / Head',
        'reporting_manager' => 'Direct Reporting Manager',
        'position'          => 'Position Holder',
        'user'              => 'Specific User',
    ];

    private BaseConnection $db;
    private ApprovalWorkflowService $service;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
        $this->service = new ApprovalWorkflowService($this->db);
    }

    public function startWorkflow(
        int $organizationId,
        string $entityType,
        int $entityId,
        string $requestType,
        int $requesterId,
        ?int $departmentId = null,
        float $amount = 0.0,
        string $priority = 'normal',
        array $context = []
    ): array {
        return $this->service->startWorkflow($organizationId, $entityType, $entityId, array_merge($context, [
            'request_type'  => $requestType,
            'requester_id'  => $requesterId,
            'department_id' => $departmentId,
            'amount'        => $amount,
            'priority'      => $priority,
        ]));
    }

    public function decide(
        int $organizationId,
        int $instanceId,
        int $actorId,
        string $decision,
        ?string $comment = null,
        array $metadata = []
    ): array {
        $result = $this->service->decideStep($organizationId, $instanceId, $actorId, $decision, $comment, $metadata);
        if (($result['success'] ?? false) && $result['status'] === 'pending' && ($result['current_step_order'] ?? 1) > 1) {
            $result['status'] = 'in_review';
        }

        return $result;
    }

    public function resubmit(
        int $organizationId,
        int $instanceId,
        int $requesterId,
        array $updatedContext = [],
        ?float $updatedAmount = null,
        ?string $comment = null
    ): array {
        $updates = $updatedContext;
        if ($updatedAmount !== null) {
            $updates['amount'] = $updatedAmount;
        }

        return $this->service->resubmitInstance($organizationId, $instanceId, $requesterId, $updates, $comment);
    }

    public function escalateStep(int $organizationId, int $instanceId, ?int $actorId = null, ?string $reason = null, ?int $targetUserId = null): array
    {
        return $this->service->escalateStep($organizationId, $instanceId, $actorId, $reason, $targetUserId);
    }

    public function escalateOverdueSteps(int $organizationId, ?string $referenceNow = null, ?int $actorId = null): array
    {
        return $this->service->escalateOverdueSteps($organizationId, $referenceNow, $actorId);
    }

    public function getInstanceDetails(int $organizationId, int $instanceId): ?array
    {
        return $this->service->getInstanceDetails($organizationId, $instanceId);
    }

    public function getInstanceForEntity(int $organizationId, string $entityType, int $entityId): ?array
    {
        if (! $this->db->tableExists('workflow_instances')) {
            return null;
        }

        $row = $this->db->table('workflow_instances')
            ->where('organization_id', $organizationId)
            ->where('entity_type', $entityType)
            ->where('entity_id', $entityId)
            ->orderBy('instance_id', 'DESC')
            ->get()
            ->getRowArray();

        return $row !== null ? $this->service->getInstanceDetails($organizationId, (int) $row['instance_id']) : null;
    }

    public function getPendingApprovals(int $organizationId, ?int $personId = null): array
    {
        if ($personId !== null && $personId > 0) {
            return $this->service->getPendingApprovalsForUser($organizationId, $personId);
        }

        return $this->service->getInstances($organizationId, ['status' => 'pending']);
    }

    public function listWorkflowRules(int $organizationId): array
    {
        return $this->service->getWorkflowsWithSteps($organizationId);
    }

    public function createDelegation(
        int $organizationId,
        int $delegatorId,
        int $delegateId,
        string $validFrom,
        string $validTo,
        string $scope = 'approval',
        ?string $requestType = null,
        ?float $maxAmount = null,
        ?string $reason = null
    ): int|false {
        return $this->service->createDelegation($organizationId, $delegatorId, $delegateId, $validFrom, $validTo, $scope, $requestType, $maxAmount, $reason);
    }

    public function revokeDelegation(int $organizationId, int $delegationId, ?int $actorId = null): bool
    {
        return $this->service->revokeDelegation($organizationId, $delegationId, $actorId);
    }

    public function listDelegations(int $organizationId): array
    {
        return $this->service->getDelegations($organizationId);
    }

    public function seedStandardProcurementWorkflow(int $organizationId): int|false
    {
        return $this->service->createWorkflowWithSteps(
            $organizationId,
            'purchase',
            null,
            0.0,
            null,
            [
                [
                    'step_name'            => 'Department Manager Approval',
                    'approver_role'        => 'dept_manager',
                    'assignment_strategy'  => 'department_head',
                    'sla_hours'            => 24,
                    'escalate_after_hours' => 24,
                    'escalate_to_role'     => 'operations_director',
                ],
                [
                    'step_name'            => 'Finance Budget Verification',
                    'approver_role'        => 'finance_budget_officer',
                    'assignment_strategy'  => 'role',
                    'sla_hours'            => 24,
                    'escalate_after_hours' => 24,
                    'escalate_to_role'     => 'finance_director',
                ],
            ],
            [
                'name'               => 'Standard Purchase Approval (Dept Manager -> Finance Budget Verification)',
                'entity_type'        => 'universal',
                'priority'           => 5,
                'allow_resubmission' => 1,
                'max_resubmissions'  => 3,
            ]
        );
    }
}
