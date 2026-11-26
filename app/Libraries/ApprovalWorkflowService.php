<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use Config\Database;

class ApprovalWorkflowService
{
    public const VALID_DECISIONS = ['approved', 'returned', 'rejected'];

    private BaseConnection $db;
    private DomainEventBus $eventBus;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
        $this->eventBus = new DomainEventBus($this->db);
    }

    public function getStepsForRequest(
        int $organizationId,
        string $requestType,
        ?int $departmentId,
        float $amount,
        string $entityType = 'universal_request'
    ): array {
        if (! $this->db->tableExists('approval_workflows') || ! $this->db->tableExists('approval_steps')) {
            return [];
        }

        $workflow = $this->findMatchingWorkflow($organizationId, $requestType, $departmentId, $amount, $entityType);
        if ($workflow === null) {
            return [];
        }

        return $this->db->table('approval_steps')
            ->where('workflow_id', $workflow['workflow_id'])
            ->orderBy('step_order', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function findMatchingWorkflow(
        int $organizationId,
        string $requestType,
        ?int $departmentId,
        float $amount,
        string $entityType = 'universal_request',
        array $context = []
    ): ?array {
        if (! $this->db->tableExists('approval_workflows')) {
            return null;
        }

        $builder = $this->db->table('approval_workflows')
            ->where('organization_id', $organizationId)
            ->where('request_type', $requestType)
            ->where('is_active', 1)
            ->where('amount_min <=', $amount)
            ->groupStart()
                ->where('amount_max IS NULL', null, false)
                ->orWhere('amount_max >=', $amount)
            ->groupEnd();

        if ($this->db->fieldExists('entity_type', 'approval_workflows')) {
            $builder->groupStart()
                ->where('entity_type', $entityType)
                ->orWhere('entity_type', 'universal')
                ->orWhere('entity_type', 'universal_request')
                ->orWhere('entity_type IS NULL', null, false)
            ->groupEnd();
        }

        if ($departmentId !== null && $departmentId > 0) {
            $builder->groupStart()
                ->where('department_id', $departmentId)
                ->orWhere('department_id IS NULL', null, false)
            ->groupEnd();
        } else {
            $builder->where('department_id IS NULL', null, false);
        }

        $candidates = $builder->get()->getResultArray();
        if ($candidates === []) {
            return null;
        }

        $evalContext = array_merge($context, [
            'request_type'  => $requestType,
            'department_id' => $departmentId,
            'amount'        => $amount,
            'entity_type'   => $entityType,
        ]);

        $matched = [];
        foreach ($candidates as $wf) {
            if ($this->evaluateConditionList($wf['conditions_json'] ?? null, $evalContext)) {
                $matched[] = $wf;
            }
        }

        if ($matched === []) {
            return null;
        }

        usort($matched, static function (array $a, array $b) use ($entityType): int {
            $aExact = (($a['entity_type'] ?? '') === $entityType) ? 2 : ((($a['entity_type'] ?? '') === 'universal') ? 1 : 0);
            $bExact = (($b['entity_type'] ?? '') === $entityType) ? 2 : ((($b['entity_type'] ?? '') === 'universal') ? 1 : 0);
            if ($aExact !== $bExact) {
                return $bExact <=> $aExact;
            }

            $aDept = ! empty($a['department_id']) ? 1 : 0;
            $bDept = ! empty($b['department_id']) ? 1 : 0;
            if ($aDept !== $bDept) {
                return $bDept <=> $aDept;
            }

            $aPriority = (int) ($a['priority'] ?? 10);
            $bPriority = (int) ($b['priority'] ?? 10);
            if ($aPriority !== $bPriority) {
                return $aPriority <=> $bPriority;
            }

            return (float) ($b['amount_min'] ?? 0) <=> (float) ($a['amount_min'] ?? 0);
        });

        return $matched[0];
    }

    public function createWorkflowWithSteps(
        int $organizationId,
        string $requestType,
        ?int $departmentId,
        float $amountMin,
        ?float $amountMax,
        array $steps,
        array $options = []
    ): int|false {
        $hierarchyMode = (string) ($options['hierarchy_mode'] ?? 'explicit');
        if ($steps === [] && $hierarchyMode === 'explicit') {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $workflowData = [
            'organization_id' => $organizationId,
            'request_type'    => $requestType,
            'department_id'   => $departmentId && $departmentId > 0 ? $departmentId : null,
            'amount_min'      => max(0.0, $amountMin),
            'amount_max'      => $amountMax,
            'is_active'       => 1,
        ];

        $optionalWorkflowFields = [
            'name'                 => ! empty($options['name']) ? (string) $options['name'] : null,
            'entity_type'          => ! empty($options['entity_type']) ? (string) $options['entity_type'] : 'universal',
            'priority'             => isset($options['priority']) ? (int) $options['priority'] : 10,
            'conditions_json'      => ! empty($options['conditions']) ? json_encode($options['conditions']) : ($options['conditions_json'] ?? null),
            'hierarchy_mode'       => $hierarchyMode,
            'max_hierarchy_levels' => isset($options['max_hierarchy_levels']) ? max(1, (int) $options['max_hierarchy_levels']) : 3,
            'allow_resubmission'   => array_key_exists('allow_resubmission', $options) ? (int) (bool) $options['allow_resubmission'] : 1,
            'max_resubmissions'    => isset($options['max_resubmissions']) ? max(0, (int) $options['max_resubmissions']) : 3,
            'created_at'           => $now,
            'updated_at'           => $now,
        ];

        foreach ($optionalWorkflowFields as $col => $val) {
            if ($this->db->fieldExists($col, 'approval_workflows')) {
                $workflowData[$col] = $val;
            }
        }

        $this->db->transBegin();
        $this->db->table('approval_workflows')->insert($workflowData);
        $workflowId = (int) $this->db->insertID();

        $order = 1;
        foreach ($steps as $step) {
            $role = trim((string) ($step['approver_role'] ?? ''));
            $strategy = trim((string) ($step['assignment_strategy'] ?? 'role'));
            $userId = ! empty($step['approver_user_id']) ? (int) $step['approver_user_id'] : null;
            $positionId = ! empty($step['approver_position_id']) ? (int) $step['approver_position_id'] : null;

            if ($role === '' && $userId === null && $positionId === null && $strategy === 'role') {
                continue;
            }

            $stepData = [
                'workflow_id'      => $workflowId,
                'step_order'       => $order++,
                'approver_role'    => $role !== '' ? $role : $strategy,
                'approver_user_id' => $userId,
            ];

            $optionalStepFields = [
                'step_name'            => ! empty($step['step_name']) ? (string) $step['step_name'] : null,
                'assignment_strategy'  => $strategy !== '' ? $strategy : 'role',
                'approver_position_id' => $positionId,
                'condition_json'       => ! empty($step['condition']) ? json_encode($step['condition']) : ($step['condition_json'] ?? null),
                'min_approvals'        => isset($step['min_approvals']) ? max(1, (int) $step['min_approvals']) : 1,
                'sla_hours'            => isset($step['sla_hours']) ? max(1, (int) $step['sla_hours']) : 24,
                'escalate_after_hours' => ! empty($step['escalate_after_hours']) ? max(1, (int) $step['escalate_after_hours']) : null,
                'escalate_to_user_id'  => ! empty($step['escalate_to_user_id']) ? (int) $step['escalate_to_user_id'] : null,
                'escalate_to_role'     => ! empty($step['escalate_to_role']) ? trim((string) $step['escalate_to_role']) : null,
            ];

            foreach ($optionalStepFields as $col => $val) {
                if ($this->db->fieldExists($col, 'approval_steps')) {
                    $stepData[$col] = $val;
                }
            }

            $this->db->table('approval_steps')->insert($stepData);
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return false;
        }

        $this->db->transCommit();

        return $workflowId;
    }

    public function toggleWorkflowActive(int $organizationId, int $workflowId): bool
    {
        if (! $this->db->tableExists('approval_workflows')) {
            return false;
        }

        $row = $this->db->table('approval_workflows')
            ->where('organization_id', $organizationId)
            ->where('workflow_id', $workflowId)
            ->get()
            ->getRowArray();

        if ($row === null) {
            return false;
        }

        $next = (int) ($row['is_active'] ?? 1) === 1 ? 0 : 1;
        $update = ['is_active' => $next];
        if ($this->db->fieldExists('updated_at', 'approval_workflows')) {
            $update['updated_at'] = date('Y-m-d H:i:s');
        }

        return $this->db->table('approval_workflows')
            ->where('workflow_id', $workflowId)
            ->update($update);
    }

    public function resolveApprovalHierarchy(
        int $organizationId,
        int $requesterId,
        ?int $departmentId,
        float $amount,
        int $maxLevels = 5
    ): array {
        if (! $this->db->tableExists('employee_assignments') || ! $this->db->fieldExists('manager_employee_id', 'employee_assignments')) {
            return [];
        }

        $chain = [];
        $currentEmployeeId = $requesterId;
        $visited = [$requesterId];

        for ($level = 1; $level <= max(1, $maxLevels); $level++) {
            $assignBuilder = $this->db->table('employee_assignments')
                ->where('organization_id', $organizationId)
                ->where('employee_id', $currentEmployeeId)
                ->where('manager_employee_id IS NOT NULL', null, false);

            if ($this->db->fieldExists('status', 'employee_assignments')) {
                $assignBuilder->where('status', 'active');
            }

            $assignment = $assignBuilder->orderBy('is_primary', 'DESC')->get()->getRowArray();
            if ($assignment === null || empty($assignment['manager_employee_id'])) {
                break;
            }

            $managerId = (int) $assignment['manager_employee_id'];
            if ($managerId <= 0 || in_array($managerId, $visited, true)) {
                break;
            }
            $visited[] = $managerId;

            $mgrPos = $this->db->table('employee_assignments')
                ->select('positions.title, positions.code, positions.approval_limit')
                ->join('positions', 'positions.position_id = employee_assignments.position_id', 'left')
                ->where('employee_assignments.organization_id', $organizationId)
                ->where('employee_assignments.employee_id', $managerId)
                ->orderBy('employee_assignments.is_primary', 'DESC')
                ->get()
                ->getRowArray();

            $approvalLimit = (float) ($mgrPos['approval_limit'] ?? 0.0);
            $title = (string) ($mgrPos['title'] ?? ('Level ' . $level . ' Manager'));
            $roleCode = strtolower((string) ($mgrPos['code'] ?? 'manager'));

            $chain[] = [
                'step_order'          => $level,
                'step_name'           => $title . ' Approval',
                'approver_user_id'    => $managerId,
                'approver_role'       => $roleCode,
                'assignment_strategy' => 'user',
                'approval_limit'      => $approvalLimit,
                'sla_hours'           => 24,
            ];

            if ($approvalLimit >= $amount) {
                break;
            }

            $currentEmployeeId = $managerId;
        }

        if ($chain === [] && $departmentId !== null && $departmentId > 0) {
            $headId = $this->resolveDepartmentHead($organizationId, $departmentId, $requesterId);
            if ($headId !== null) {
                $chain[] = [
                    'step_order'          => 1,
                    'step_name'           => 'Department Head Approval',
                    'approver_user_id'    => $headId,
                    'approver_role'       => 'department_head',
                    'assignment_strategy' => 'department_head',
                    'approval_limit'      => $amount,
                    'sla_hours'           => 24,
                ];
            }
        }

        return $chain;
    }

    public function startWorkflow(int $organizationId, string $entityType, int $entityId, array $payload): array
    {
        if (! $this->db->tableExists('workflow_instances') || ! $this->db->tableExists('workflow_instance_steps')) {
            return ['success' => false, 'message' => 'Workflow engine tables are not migrated.'];
        }

        $requestType = (string) ($payload['request_type'] ?? 'internal_service');
        $requesterId = (int) ($payload['requester_id'] ?? 0);
        $departmentId = ! empty($payload['department_id']) ? (int) $payload['department_id'] : null;
        $amount = max(0.0, (float) ($payload['amount'] ?? 0.0));
        $priority = (string) ($payload['priority'] ?? 'normal');
        $context = $payload;

        $workflow = $this->findMatchingWorkflow($organizationId, $requestType, $departmentId, $amount, $entityType, $context);
        [$resolvedSteps, $skippedSteps] = $this->buildRuntimePlan($organizationId, $workflow, $requesterId, $departmentId, $amount, $priority, $context);

        if ($resolvedSteps === []) {
            $resolvedSteps = [[
                'step_order'           => 1,
                'step_name'            => 'Department Manager Approval',
                'approver_role'        => 'dept_manager',
                'assignment_strategy'  => 'department_head',
                'assigned_approver_id' => $this->resolveDepartmentHead($organizationId, $departmentId, $requesterId),
                'sla_hours'            => 24,
                'escalate_to_user_id'  => null,
                'escalate_to_role'     => 'executive',
            ]];
        }

        $now = date('Y-m-d H:i:s');
        $this->db->transBegin();

        $this->db->table('workflow_instances')->insert([
            'organization_id'    => $organizationId,
            'workflow_id'        => $workflow !== null ? (int) $workflow['workflow_id'] : null,
            'entity_type'        => $entityType,
            'entity_id'          => $entityId,
            'request_type'       => $requestType,
            'requester_id'       => $requesterId,
            'department_id'      => $departmentId && $departmentId > 0 ? $departmentId : null,
            'amount'             => $amount,
            'priority'           => $priority,
            'context_json'       => json_encode($context),
            'status'             => 'pending',
            'current_step_order' => 1,
            'total_steps'        => count($resolvedSteps),
            'revision_no'        => 1,
            'created_at'         => $now,
            'updated_at'         => $now,
        ]);
        $instanceId = (int) $this->db->insertID();

        $firstStep = $this->persistRuntimeSteps($organizationId, $instanceId, 1, $resolvedSteps, $requestType, $amount, $now);

        $this->recordHistory(
            $organizationId,
            $instanceId,
            $entityType,
            $entityId,
            1,
            1,
            'started',
            $requesterId > 0 ? $requesterId : null,
            null,
            null,
            'pending',
            sprintf('Workflow started (%d step%s)', count($resolvedSteps), count($resolvedSteps) === 1 ? '' : 's'),
            ['workflow_id' => $workflow['workflow_id'] ?? null, 'request_type' => $requestType, 'amount' => $amount]
        );

        foreach ($skippedSteps as $skipped) {
            $this->recordHistory(
                $organizationId,
                $instanceId,
                $entityType,
                $entityId,
                1,
                null,
                'step_skipped',
                null,
                null,
                'pending',
                'pending',
                'Skipped conditional step: ' . ($skipped['step_name'] ?: $skipped['approver_role']),
                ['condition' => $skipped['condition_json'] ?? null]
            );
        }

        if ($firstStep !== null && ! empty($firstStep['assigned_approver_id'])) {
            $this->recordHistory(
                $organizationId,
                $instanceId,
                $entityType,
                $entityId,
                1,
                1,
                'step_assigned',
                (int) $firstStep['assigned_approver_id'],
                null,
                'pending',
                'pending',
                'Assigned Step 1 (' . ($firstStep['step_name'] ?: $firstStep['approver_role']) . ')',
                ['assigned_approver_id' => (int) $firstStep['assigned_approver_id']]
            );
            $this->notifyPerson(
                (int) $firstStep['assigned_approver_id'],
                'Approval Needed',
                sprintf('Step 1 (%s) requires your approval for %s.', $firstStep['step_name'] ?: 'Review', $context['title'] ?? ($entityType . ' #' . $entityId)),
                'info',
                'workflows?instance_id=' . $instanceId,
                $organizationId
            );
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return ['success' => false, 'message' => 'Failed to start workflow instance.'];
        }

        $this->db->transCommit();

        $this->eventBus->publish($organizationId, 'WorkflowStarted', [
            'instance_id'  => $instanceId,
            'entity_type'  => $entityType,
            'entity_id'    => $entityId,
            'request_type' => $requestType,
            'total_steps'  => count($resolvedSteps),
        ]);

        return [
            'success'      => true,
            'instance_id'  => $instanceId,
            'workflow_id'  => $workflow !== null ? (int) $workflow['workflow_id'] : null,
            'status'       => 'pending',
            'total_steps'  => count($resolvedSteps),
            'current_step' => $firstStep,
            'steps'        => $resolvedSteps,
        ];
    }

    public function decideStep(
        int $organizationId,
        int $instanceId,
        int $actorId,
        string $decision,
        ?string $comment = null,
        array $metadata = []
    ): array {
        if (! in_array($decision, self::VALID_DECISIONS, true)) {
            return ['success' => false, 'message' => 'Invalid workflow decision. Use approved, returned, or rejected.'];
        }

        $instance = $this->db->table('workflow_instances')
            ->where('organization_id', $organizationId)
            ->where('instance_id', $instanceId)
            ->get()
            ->getRowArray();

        if ($instance === null || ! in_array($instance['status'], ['pending', 'in_review'], true)) {
            return ['success' => false, 'message' => 'Workflow instance is not awaiting a decision.'];
        }

        if ((int) $instance['requester_id'] === $actorId) {
            return ['success' => false, 'message' => 'Segregation of duties violation: requester cannot self-approve.'];
        }

        $cleanComment = $comment !== null ? trim($comment) : null;
        if ($decision === 'returned' && ($cleanComment === null || $cleanComment === '')) {
            return ['success' => false, 'message' => 'Comments are required when returning a request for revision.'];
        }

        $currentOrder = max(1, (int) $instance['current_step_order']);
        $revisionNo = max(1, (int) $instance['revision_no']);

        $step = $this->db->table('workflow_instance_steps')
            ->where('instance_id', $instanceId)
            ->where('revision_no', $revisionNo)
            ->where('step_order', $currentOrder)
            ->get()
            ->getRowArray();

        if ($step === null) {
            return ['success' => false, 'message' => 'Active workflow step could not be found.'];
        }

        $onBehalfOfId = null;
        $delegationId = null;
        $assignedApproverId = ! empty($step['assigned_approver_id']) ? (int) $step['assigned_approver_id'] : null;

        if ($assignedApproverId !== null && $assignedApproverId !== $actorId) {
            $delegation = $this->findActiveDelegation(
                $organizationId,
                $actorId,
                $assignedApproverId,
                'approval',
                (string) $instance['request_type'],
                (float) $instance['amount']
            );
            if ($delegation === null) {
                return ['success' => false, 'message' => 'Not authorized to decide this approval step (no matching active delegation within cap).'];
            }
            $onBehalfOfId = $assignedApproverId;
            $delegationId = (int) $delegation['delegation_id'];
        }

        $now = date('Y-m-d H:i:s');
        $fromStatus = (string) $instance['status'];
        $totalSteps = max(1, (int) $instance['total_steps']);
        $nextStatus = $fromStatus;
        $completedAt = null;
        $nextStepOrder = $currentOrder;
        $stepLabel = (string) ($step['step_name'] ?: $step['approver_role'] ?: ('Step ' . $currentOrder));
        $nextAssignedId = null;

        $this->db->transBegin();

        $this->db->table('workflow_instance_steps')
            ->where('instance_step_id', $step['instance_step_id'])
            ->update([
                'status'                => $decision,
                'effective_approver_id' => $actorId,
                'delegation_id'         => $delegationId ?? $step['delegation_id'],
                'decided_by'            => $actorId,
                'decision_comment'      => $cleanComment,
                'decided_at'            => $now,
                'updated_at'            => $now,
            ]);

        $this->recordDecision(
            (string) $instance['entity_type'],
            (int) $instance['entity_id'],
            $currentOrder,
            $actorId,
            $decision,
            $cleanComment,
            [
                'instance_id'     => $instanceId,
                'organization_id' => $organizationId,
                'on_behalf_of_id' => $onBehalfOfId,
                'delegation_id'   => $delegationId,
                'revision_no'     => $revisionNo,
            ]
        );

        if ($decision === 'rejected') {
            $nextStatus = 'rejected';
            $completedAt = $now;
            $this->db->table('workflow_instance_steps')
                ->where('instance_id', $instanceId)
                ->where('revision_no', $revisionNo)
                ->where('step_order >', $currentOrder)
                ->where('status', 'waiting')
                ->update(['status' => 'skipped', 'updated_at' => $now]);
        } elseif ($decision === 'returned') {
            $nextStatus = 'returned';
            $this->db->table('workflow_instance_steps')
                ->where('instance_id', $instanceId)
                ->where('revision_no', $revisionNo)
                ->where('step_order >', $currentOrder)
                ->where('status', 'waiting')
                ->update(['status' => 'skipped', 'updated_at' => $now]);
        } elseif ($currentOrder < $totalSteps) {
            $nextStepOrder = $currentOrder + 1;
            $nextStatus = 'pending';
            $nextStep = $this->db->table('workflow_instance_steps')
                ->where('instance_id', $instanceId)
                ->where('revision_no', $revisionNo)
                ->where('step_order', $nextStepOrder)
                ->get()
                ->getRowArray();
            if ($nextStep !== null) {
                $slaHours = max(1, (int) ($nextStep['sla_hours'] ?? 24));
                $nextAssignedId = ! empty($nextStep['assigned_approver_id']) ? (int) $nextStep['assigned_approver_id'] : null;
                $this->db->table('workflow_instance_steps')
                    ->where('instance_step_id', $nextStep['instance_step_id'])
                    ->update([
                        'status'     => 'pending',
                        'due_at'     => date('Y-m-d H:i:s', strtotime("+{$slaHours} hours")),
                        'updated_at' => $now,
                    ]);
            }
        } else {
            $nextStatus = 'approved';
            $completedAt = $now;
        }

        $this->db->table('workflow_instances')
            ->where('instance_id', $instanceId)
            ->update([
                'status'             => $nextStatus,
                'current_step_order' => $nextStepOrder,
                'completed_at'       => $completedAt,
                'updated_at'         => $now,
            ]);

        $historyEventType = $decision === 'approved' && $onBehalfOfId !== null ? 'delegated_approved' : $decision;
        $summary = sprintf(
            '%s %s%s',
            $stepLabel,
            $decision,
            $cleanComment !== null && $cleanComment !== '' ? ': ' . $cleanComment : ''
        );

        $this->recordHistory(
            $organizationId,
            $instanceId,
            (string) $instance['entity_type'],
            (int) $instance['entity_id'],
            $revisionNo,
            $currentOrder,
            $historyEventType,
            $actorId,
            $onBehalfOfId,
            $fromStatus,
            $nextStatus,
            substr($summary, 0, 255),
            array_merge($metadata, [
                'decision'      => $decision,
                'comment'       => $cleanComment,
                'delegation_id' => $delegationId,
            ])
        );

        if ($nextStatus === 'approved') {
            $this->recordHistory(
                $organizationId,
                $instanceId,
                (string) $instance['entity_type'],
                (int) $instance['entity_id'],
                $revisionNo,
                $currentOrder,
                'completed',
                $actorId,
                $onBehalfOfId,
                $fromStatus,
                'approved',
                'All approval steps completed',
                []
            );
            $this->notifyPerson((int) $instance['requester_id'], 'Approval Completed', $summary, 'success', 'workflows?instance_id=' . $instanceId, $organizationId);
        } elseif ($nextStatus === 'rejected') {
            $this->notifyPerson((int) $instance['requester_id'], 'Request Rejected', $summary, 'danger', 'workflows?instance_id=' . $instanceId, $organizationId);
        } elseif ($nextStatus === 'returned') {
            $this->notifyPerson((int) $instance['requester_id'], 'Returned for Revision', $summary, 'warning', 'workflows?instance_id=' . $instanceId, $organizationId);
        } elseif ($nextAssignedId !== null) {
            $this->notifyPerson($nextAssignedId, 'Next Approval Step Pending', sprintf('Step %d awaits your approval.', $nextStepOrder), 'info', 'workflows?instance_id=' . $instanceId, $organizationId);
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return ['success' => false, 'message' => 'Failed to persist workflow decision.'];
        }

        $this->db->transCommit();

        $eventName = match ($nextStatus) {
            'approved' => 'WorkflowCompleted',
            'returned' => 'WorkflowReturned',
            'rejected' => 'WorkflowRejected',
            default    => 'WorkflowStepApproved',
        };
        $this->eventBus->publish($organizationId, $eventName, [
            'instance_id'     => $instanceId,
            'entity_type'     => $instance['entity_type'],
            'entity_id'       => (int) $instance['entity_id'],
            'step_order'      => $currentOrder,
            'decision'        => $decision,
            'status'          => $nextStatus,
            'actor_id'        => $actorId,
            'on_behalf_of_id' => $onBehalfOfId,
        ]);

        return [
            'success'            => true,
            'instance_id'        => $instanceId,
            'status'             => $nextStatus,
            'current_step_order' => $nextStepOrder,
            'total_steps'        => $totalSteps,
            'is_final'           => in_array($nextStatus, ['approved', 'rejected'], true),
            'on_behalf_of_id'    => $onBehalfOfId,
            'delegation_id'      => $delegationId,
        ];
    }

    public function resubmitInstance(
        int $organizationId,
        int $instanceId,
        int $actorId,
        array $updates = [],
        ?string $note = null
    ): array {
        $instance = $this->db->table('workflow_instances')
            ->where('organization_id', $organizationId)
            ->where('instance_id', $instanceId)
            ->get()
            ->getRowArray();

        if ($instance === null) {
            return ['success' => false, 'message' => 'Workflow instance not found.'];
        }
        if ((int) $instance['requester_id'] !== $actorId) {
            return ['success' => false, 'message' => 'Only the original requester may revise and resubmit.'];
        }
        if (! in_array($instance['status'], ['returned', 'rejected'], true)) {
            return ['success' => false, 'message' => 'Only returned or rejected workflows can be resubmitted.'];
        }

        $workflow = ! empty($instance['workflow_id'])
            ? $this->db->table('approval_workflows')->where('workflow_id', $instance['workflow_id'])->get()->getRowArray()
            : null;

        $allowResubmission = $workflow === null ? 1 : (int) ($workflow['allow_resubmission'] ?? 1);
        $maxResubmissions = $workflow === null ? 3 : max(0, (int) ($workflow['max_resubmissions'] ?? 3));
        $currentRevision = max(1, (int) ($instance['revision_no'] ?? 1));

        if ($instance['status'] === 'rejected' && $allowResubmission === 0) {
            return ['success' => false, 'message' => 'This workflow does not allow resubmission after rejection.'];
        }
        if ($currentRevision >= ($maxResubmissions + 1)) {
            return ['success' => false, 'message' => 'Maximum number of revisions reached for this workflow.'];
        }

        $nextRevision = $currentRevision + 1;
        $amount = array_key_exists('amount', $updates) && $updates['amount'] !== null && $updates['amount'] !== ''
            ? max(0.0, (float) $updates['amount'])
            : (float) $instance['amount'];
        $priority = ! empty($updates['priority']) ? (string) $updates['priority'] : (string) $instance['priority'];
        $existingContext = ! empty($instance['context_json']) ? (json_decode((string) $instance['context_json'], true) ?: []) : [];
        $mergedContext = array_merge($existingContext, $updates, ['amount' => $amount, 'priority' => $priority]);
        $departmentId = ! empty($instance['department_id']) ? (int) $instance['department_id'] : null;

        $matchedWorkflow = $this->findMatchingWorkflow(
            $organizationId,
            (string) $instance['request_type'],
            $departmentId,
            $amount,
            (string) $instance['entity_type'],
            $mergedContext
        ) ?? $workflow;

        [$resolvedSteps, $skippedSteps] = $this->buildRuntimePlan(
            $organizationId,
            $matchedWorkflow,
            $actorId,
            $departmentId,
            $amount,
            $priority,
            $mergedContext
        );

        if ($resolvedSteps === []) {
            $resolvedSteps = [[
                'step_order'           => 1,
                'step_name'            => 'Department Manager Approval',
                'approver_role'        => 'dept_manager',
                'assignment_strategy'  => 'department_head',
                'assigned_approver_id' => $this->resolveDepartmentHead($organizationId, $departmentId, $actorId),
                'sla_hours'            => 24,
                'escalate_to_user_id'  => null,
                'escalate_to_role'     => 'executive',
            ]];
        }

        $now = date('Y-m-d H:i:s');
        $fromStatus = (string) $instance['status'];

        $this->db->transBegin();

        $this->db->table('workflow_instances')
            ->where('instance_id', $instanceId)
            ->update([
                'workflow_id'        => $matchedWorkflow !== null ? (int) $matchedWorkflow['workflow_id'] : $instance['workflow_id'],
                'amount'             => $amount,
                'priority'           => $priority,
                'context_json'       => json_encode($mergedContext),
                'status'             => 'pending',
                'current_step_order' => 1,
                'total_steps'        => count($resolvedSteps),
                'revision_no'        => $nextRevision,
                'resubmitted_at'     => $now,
                'completed_at'       => null,
                'updated_at'         => $now,
            ]);

        $this->persistRuntimeSteps($organizationId, $instanceId, $nextRevision, $resolvedSteps, (string) $instance['request_type'], $amount, $now);

        $cleanNote = trim((string) ($note ?? ''));
        $this->recordHistory(
            $organizationId,
            $instanceId,
            (string) $instance['entity_type'],
            (int) $instance['entity_id'],
            $nextRevision,
            1,
            'resubmitted',
            $actorId,
            null,
            $fromStatus,
            'pending',
            'Resubmitted (Revision #' . $nextRevision . ')' . ($cleanNote !== '' ? ': ' . $cleanNote : ''),
            ['amount' => $amount, 'note' => $cleanNote]
        );

        foreach ($skippedSteps as $skipped) {
            $this->recordHistory(
                $organizationId,
                $instanceId,
                (string) $instance['entity_type'],
                (int) $instance['entity_id'],
                $nextRevision,
                null,
                'step_skipped',
                null,
                null,
                'pending',
                'pending',
                'Skipped conditional step on rev #' . $nextRevision . ': ' . ($skipped['step_name'] ?: $skipped['approver_role']),
                ['condition' => $skipped['condition_json'] ?? null]
            );
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return ['success' => false, 'message' => 'Failed to resubmit workflow.'];
        }

        $this->db->transCommit();

        $this->eventBus->publish($organizationId, 'WorkflowResubmitted', [
            'instance_id' => $instanceId,
            'entity_type' => $instance['entity_type'],
            'entity_id'   => (int) $instance['entity_id'],
            'revision_no' => $nextRevision,
            'total_steps' => count($resolvedSteps),
        ]);

        return [
            'success'     => true,
            'instance_id' => $instanceId,
            'revision_no' => $nextRevision,
            'total_steps' => count($resolvedSteps),
            'status'      => 'pending',
        ];
    }

    public function escalateStep(
        int $organizationId,
        int $instanceId,
        ?int $actorId = null,
        ?string $reason = null,
        ?int $targetUserId = null
    ): array {
        if (! $this->db->tableExists('workflow_instances') || ! $this->db->tableExists('workflow_instance_steps')) {
            return ['success' => false, 'message' => 'Workflow engine tables are not migrated.'];
        }

        $instance = $this->db->table('workflow_instances')
            ->where('organization_id', $organizationId)
            ->where('instance_id', $instanceId)
            ->get()
            ->getRowArray();

        if ($instance === null || ! in_array($instance['status'], ['pending', 'in_review'], true)) {
            return ['success' => false, 'message' => 'Workflow instance is not pending.'];
        }

        $step = $this->db->table('workflow_instance_steps')
            ->where('instance_id', $instanceId)
            ->where('revision_no', (int) $instance['revision_no'])
            ->where('step_order', (int) $instance['current_step_order'])
            ->get()
            ->getRowArray();

        if ($step === null) {
            return ['success' => false, 'message' => 'Active workflow step not found.'];
        }

        $now = date('Y-m-d H:i:s');
        $prevApproverId = ! empty($step['assigned_approver_id']) ? (int) $step['assigned_approver_id'] : null;
        $resolvedTarget = $targetUserId !== null && $targetUserId > 0 ? $targetUserId : null;

        if ($resolvedTarget === null && ! empty($step['escalate_to_user_id'])) {
            $resolvedTarget = (int) $step['escalate_to_user_id'];
        }
        if ($resolvedTarget === null && ! empty($step['escalate_to_role'])) {
            $resolvedTarget = $this->resolveLoadBalancedRoleHolder($organizationId, (string) $step['escalate_to_role'], (int) $instance['requester_id']);
        }
        if ($resolvedTarget === null && $prevApproverId !== null) {
            $resolvedTarget = $this->resolveReportingManager($organizationId, $prevApproverId);
        }
        if ($resolvedTarget === (int) $instance['requester_id']) {
            $resolvedTarget = null;
        }

        $newApproverId = $resolvedTarget ?? $prevApproverId;
        $targetChanged = $newApproverId !== null && $newApproverId !== $prevApproverId;
        $slaHours = max(1, (int) ($step['sla_hours'] ?? 24));
        $newCount = (int) ($step['escalation_count'] ?? 0) + 1;
        $newRole = ! empty($step['escalate_to_role']) ? (string) $step['escalate_to_role'] : (string) $step['approver_role'];

        $this->db->table('workflow_instance_steps')
            ->where('instance_step_id', $step['instance_step_id'])
            ->update([
                'escalated_from_id'     => $prevApproverId,
                'assigned_approver_id'  => $newApproverId,
                'effective_approver_id' => $newApproverId,
                'approver_role'         => $newRole,
                'escalation_count'      => $newCount,
                'last_escalated_at'     => $now,
                'due_at'                => date('Y-m-d H:i:s', strtotime($now) + ($slaHours * 3600)),
                'updated_at'            => $now,
            ]);

        $cleanReason = trim((string) ($reason ?? 'SLA breach escalation'));
        $this->recordHistory(
            $organizationId,
            $instanceId,
            (string) $instance['entity_type'],
            (int) $instance['entity_id'],
            (int) $instance['revision_no'],
            (int) $step['step_order'],
            'escalated',
            $actorId,
            $prevApproverId,
            'pending',
            'pending',
            sprintf('Step %d escalated (#%d): %s', (int) $step['step_order'], $newCount, $cleanReason),
            ['previous_approver_id' => $prevApproverId, 'new_approver_id' => $newApproverId, 'reason' => $cleanReason]
        );

        if ($newApproverId !== null) {
            $this->notifyPerson(
                $newApproverId,
                'Escalated Approval Requires Action',
                sprintf('Workflow #%d Step %d was escalated to you: %s', $instanceId, (int) $step['step_order'], $cleanReason),
                'warning',
                'workflows?instance_id=' . $instanceId,
                $organizationId
            );
        }
        if ($prevApproverId !== null && $prevApproverId !== $newApproverId) {
            $this->notifyPerson(
                $prevApproverId,
                'Approval Step Escalated',
                sprintf('Workflow #%d Step %d was escalated due to %s.', $instanceId, (int) $step['step_order'], $cleanReason),
                'warning',
                'workflows?instance_id=' . $instanceId,
                $organizationId
            );
        }

        return [
            'success'              => true,
            'instance_id'          => $instanceId,
            'step_order'           => (int) $step['step_order'],
            'escalation_count'     => $newCount,
            'previous_approver_id' => $prevApproverId,
            'new_approver_id'      => $newApproverId,
            'escalated_to_id'      => $newApproverId,
            'target_changed'       => $targetChanged,
        ];
    }

    public function escalateOverdueSteps(int $organizationId, ?string $referenceNow = null, ?int $actorId = null): array
    {
        if (! $this->db->tableExists('workflow_instance_steps')) {
            return [];
        }

        $now = $referenceNow ?? date('Y-m-d H:i:s');
        $overdue = $this->db->table('workflow_instance_steps')
            ->where('organization_id', $organizationId)
            ->where('status', 'pending')
            ->where('due_at IS NOT NULL', null, false)
            ->where('due_at <', $now)
            ->get()
            ->getResultArray();

        $results = [];
        foreach ($overdue as $step) {
            $res = $this->escalateStep($organizationId, (int) $step['instance_id'], $actorId, 'SLA overdue automatic escalation');
            if ($res['success'] ?? false) {
                $results[] = $res;
            }
        }

        return $results;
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
        if ($delegatorId <= 0 || $delegateId <= 0 || $delegatorId === $delegateId || ! $this->db->tableExists('delegated_authorities')) {
            return false;
        }
        if ($validFrom === '' || $validTo === '' || strtotime($validTo) < strtotime($validFrom)) {
            return false;
        }

        $data = [
            'organization_id' => $organizationId,
            'delegator_id'    => $delegatorId,
            'delegate_id'     => $delegateId,
            'scope'           => $scope !== '' ? $scope : 'approval',
            'valid_from'      => strlen($validFrom) === 16 ? $validFrom . ':00' : $validFrom,
            'valid_to'        => strlen($validTo) === 16 ? $validTo . ':00' : $validTo,
        ];

        $optional = [
            'request_type' => $requestType !== '' ? $requestType : null,
            'max_amount'   => $maxAmount,
            'reason'       => $reason,
            'is_active'    => 1,
            'created_at'   => date('Y-m-d H:i:s'),
        ];

        foreach ($optional as $col => $val) {
            if ($this->db->fieldExists($col, 'delegated_authorities')) {
                $data[$col] = $val;
            }
        }

        $inserted = $this->db->table('delegated_authorities')->insert($data);

        return $inserted ? (int) $this->db->insertID() : false;
    }

    public function revokeDelegation(int $organizationId, int $delegationId, ?int $actorId = null): bool
    {
        if (! $this->db->tableExists('delegated_authorities')) {
            return false;
        }

        $existing = $this->db->table('delegated_authorities')
            ->where('organization_id', $organizationId)
            ->where('delegation_id', $delegationId)
            ->get()
            ->getRowArray();

        if ($existing === null) {
            return false;
        }

        $update = [];
        if ($this->db->fieldExists('is_active', 'delegated_authorities')) {
            $update['is_active'] = 0;
        }
        if ($this->db->fieldExists('revoked_at', 'delegated_authorities')) {
            $update['revoked_at'] = date('Y-m-d H:i:s');
        }
        if ($update === []) {
            $update['valid_to'] = date('Y-m-d H:i:s', time() - 60);
        }

        return $this->db->table('delegated_authorities')
            ->where('organization_id', $organizationId)
            ->where('delegation_id', $delegationId)
            ->update($update);
    }

    public function hasActiveDelegation(
        int $organizationId,
        int $delegateId,
        int $delegatorId,
        string $scope = 'approval',
        ?string $requestType = null,
        ?float $amount = null
    ): bool {
        return $this->findActiveDelegation($organizationId, $delegateId, $delegatorId, $scope, $requestType, $amount) !== null;
    }

    public function findActiveDelegation(
        int $organizationId,
        int $delegateId,
        int $delegatorId,
        string $scope = 'approval',
        ?string $requestType = null,
        ?float $amount = null
    ): ?array {
        if (! $this->db->tableExists('delegated_authorities')) {
            return null;
        }

        $now = date('Y-m-d H:i:s');
        $builder = $this->db->table('delegated_authorities')
            ->where('organization_id', $organizationId)
            ->where('delegate_id', $delegateId)
            ->where('delegator_id', $delegatorId)
            ->whereIn('scope', [$scope, 'all'])
            ->where('valid_from <=', $now)
            ->where('valid_to >=', $now);

        if ($this->db->fieldExists('is_active', 'delegated_authorities')) {
            $builder->where('is_active', 1);
        }
        if ($this->db->fieldExists('revoked_at', 'delegated_authorities')) {
            $builder->where('revoked_at IS NULL', null, false);
        }
        if ($requestType !== null && $requestType !== '' && $this->db->fieldExists('request_type', 'delegated_authorities')) {
            $builder->groupStart()
                ->where('request_type', $requestType)
                ->orWhere('request_type IS NULL', null, false)
                ->orWhere('request_type', '')
            ->groupEnd();
        }
        if ($amount !== null && $this->db->fieldExists('max_amount', 'delegated_authorities')) {
            $builder->groupStart()
                ->where('max_amount IS NULL', null, false)
                ->orWhere('max_amount >=', $amount)
            ->groupEnd();
        }

        return $builder->orderBy('delegation_id', 'DESC')->get()->getRowArray();
    }

    public function getDelegations(int $organizationId): array
    {
        if (! $this->db->tableExists('delegated_authorities')) {
            return [];
        }

        return $this->db->table('delegated_authorities')
            ->select('delegated_authorities.*, delegator.first_name AS delegator_first_name, delegator.last_name AS delegator_last_name, delegate.first_name AS delegate_first_name, delegate.last_name AS delegate_last_name')
            ->join('people AS delegator', 'delegator.person_id = delegated_authorities.delegator_id', 'left')
            ->join('people AS delegate', 'delegate.person_id = delegated_authorities.delegate_id', 'left')
            ->where('delegated_authorities.organization_id', $organizationId)
            ->orderBy('delegated_authorities.delegation_id', 'DESC')
            ->get()
            ->getResultArray();
    }

    public function getPendingApprovalsForUser(int $organizationId, int $personId): array
    {
        if (! $this->db->tableExists('workflow_instances') || ! $this->db->tableExists('workflow_instance_steps')) {
            return [];
        }

        $rows = $this->db->table('workflow_instance_steps')
            ->select(
                'workflow_instance_steps.*, '
                . 'workflow_instances.entity_type, workflow_instances.entity_id, workflow_instances.request_type, '
                . 'workflow_instances.requester_id, workflow_instances.amount, workflow_instances.priority, '
                . 'workflow_instances.status AS instance_status, workflow_instances.current_step_order, '
                . 'workflow_instances.total_steps, workflow_instances.revision_no AS current_revision_no, '
                . 'workflow_instances.context_json, '
                . 'requester.first_name AS requester_first_name, requester.last_name AS requester_last_name, '
                . 'assignee.first_name AS assigned_first_name, assignee.last_name AS assigned_last_name, '
                . 'departments.name AS department_name'
            )
            ->join('workflow_instances', 'workflow_instances.instance_id = workflow_instance_steps.instance_id')
            ->join('people AS requester', 'requester.person_id = workflow_instances.requester_id', 'left')
            ->join('people AS assignee', 'assignee.person_id = workflow_instance_steps.assigned_approver_id', 'left')
            ->join('departments', 'departments.department_id = workflow_instances.department_id', 'left')
            ->where('workflow_instances.organization_id', $organizationId)
            ->whereIn('workflow_instances.status', ['pending', 'in_review'])
            ->where('workflow_instance_steps.status', 'pending')
            ->where('workflow_instances.requester_id !=', $personId)
            ->orderBy('workflow_instance_steps.due_at', 'ASC')
            ->get()
            ->getResultArray();

        $now = date('Y-m-d H:i:s');
        $inbox = [];

        foreach ($rows as $row) {
            $assignedId = ! empty($row['assigned_approver_id']) ? (int) $row['assigned_approver_id'] : null;
            $source = null;
            $delegatedFromName = null;

            if ($assignedId === $personId) {
                $source = 'direct';
            } elseif ($assignedId !== null) {
                $del = $this->findActiveDelegation(
                    $organizationId,
                    $personId,
                    $assignedId,
                    'approval',
                    (string) $row['request_type'],
                    (float) $row['amount']
                );
                if ($del !== null) {
                    $source = 'delegated';
                    $delegatedFromName = trim(($row['assigned_first_name'] ?? '') . ' ' . ($row['assigned_last_name'] ?? '')) ?: ('User #' . $assignedId);
                }
            } else {
                $source = 'pool';
            }

            if ($source === null) {
                continue;
            }

            $context = ! empty($row['context_json']) ? (json_decode((string) $row['context_json'], true) ?: []) : [];
            $row['title'] = (string) ($context['title'] ?? ($row['entity_type'] . ' #' . $row['entity_id']));
            $row['current_step_name'] = (string) ($row['step_name'] ?: $row['approver_role'] ?: ('Step ' . $row['step_order']));
            $row['current_due_at'] = $row['due_at'];
            $row['inbox_source'] = $source;
            $row['delegated_from_name'] = $delegatedFromName;
            $row['is_overdue'] = ! empty($row['due_at']) && $row['due_at'] < $now;
            $inbox[] = $row;
        }

        return $inbox;
    }

    public function getDashboardCounts(int $organizationId, int $personId): array
    {
        $inbox = $this->getPendingApprovalsForUser($organizationId, $personId);
        $delegatedToMe = count(array_filter($inbox, static fn (array $r): bool => ($r['inbox_source'] ?? '') === 'delegated'));
        $now = date('Y-m-d H:i:s');

        $totalPending = $this->db->tableExists('workflow_instances')
            ? $this->db->table('workflow_instances')->where('organization_id', $organizationId)->whereIn('status', ['pending', 'in_review'])->countAllResults()
            : 0;
        $approved = $this->db->tableExists('workflow_instances')
            ? $this->db->table('workflow_instances')->where('organization_id', $organizationId)->where('status', 'approved')->countAllResults()
            : 0;
        $rejected = $this->db->tableExists('workflow_instances')
            ? $this->db->table('workflow_instances')->where('organization_id', $organizationId)->where('status', 'rejected')->countAllResults()
            : 0;
        $overdue = $this->db->tableExists('workflow_instance_steps')
            ? $this->db->table('workflow_instance_steps')
                ->where('organization_id', $organizationId)
                ->where('status', 'pending')
                ->where('due_at IS NOT NULL', null, false)
                ->where('due_at <', $now)
                ->countAllResults()
            : 0;

        $activeDelegations = 0;
        if ($this->db->tableExists('delegated_authorities')) {
            $delBuilder = $this->db->table('delegated_authorities')
                ->where('organization_id', $organizationId)
                ->where('valid_from <=', $now)
                ->where('valid_to >=', $now);
            if ($this->db->fieldExists('is_active', 'delegated_authorities')) {
                $delBuilder->where('is_active', 1);
            }
            if ($this->db->fieldExists('revoked_at', 'delegated_authorities')) {
                $delBuilder->where('revoked_at IS NULL', null, false);
            }
            $activeDelegations = $delBuilder->countAllResults();
        }

        return [
            'my_pending'         => count($inbox),
            'delegated_to_me'    => $delegatedToMe,
            'total_pending'      => $totalPending,
            'overdue'            => $overdue,
            'active_delegations' => $activeDelegations,
            'approved'           => $approved,
            'rejected'           => $rejected,
        ];
    }

    public function getInstances(int $organizationId, array $filters = []): array
    {
        if (! $this->db->tableExists('workflow_instances')) {
            return [];
        }

        $builder = $this->db->table('workflow_instances')
            ->select(
                'workflow_instances.*, approval_workflows.name AS workflow_name, '
                . 'requester.first_name AS requester_first_name, requester.last_name AS requester_last_name'
            )
            ->join('approval_workflows', 'approval_workflows.workflow_id = workflow_instances.workflow_id', 'left')
            ->join('people AS requester', 'requester.person_id = workflow_instances.requester_id', 'left')
            ->where('workflow_instances.organization_id', $organizationId);

        if (! empty($filters['status'])) {
            $builder->where('workflow_instances.status', (string) $filters['status']);
        }

        $rows = $builder->orderBy('workflow_instances.instance_id', 'DESC')->get()->getResultArray();
        $now = date('Y-m-d H:i:s');

        foreach ($rows as &$row) {
            $context = ! empty($row['context_json']) ? (json_decode((string) $row['context_json'], true) ?: []) : [];
            $row['title'] = (string) ($context['title'] ?? ($row['entity_type'] . ' #' . $row['entity_id']));
            $curStep = $this->db->table('workflow_instance_steps')
                ->select('workflow_instance_steps.*, people.first_name AS assignee_first_name, people.last_name AS assignee_last_name')
                ->join('people', 'people.person_id = workflow_instance_steps.assigned_approver_id', 'left')
                ->where('workflow_instance_steps.instance_id', $row['instance_id'])
                ->where('workflow_instance_steps.revision_no', (int) $row['revision_no'])
                ->where('workflow_instance_steps.step_order', (int) $row['current_step_order'])
                ->get()
                ->getRowArray();

            $row['assignee_first_name'] = $curStep['assignee_first_name'] ?? '';
            $row['assignee_last_name'] = $curStep['assignee_last_name'] ?? '';
            $row['escalation_count'] = (int) ($curStep['escalation_count'] ?? 0);
            $row['is_overdue'] = $curStep !== null
                && $curStep['status'] === 'pending'
                && ! empty($curStep['due_at'])
                && $curStep['due_at'] < $now;
        }
        unset($row);

        return $rows;
    }

    public function getInstanceDetails(int $organizationId, int $instanceId): ?array
    {
        if (! $this->db->tableExists('workflow_instances')) {
            return null;
        }

        $instance = $this->db->table('workflow_instances')
            ->select(
                'workflow_instances.*, approval_workflows.name AS workflow_name, approval_workflows.hierarchy_mode, '
                . 'departments.name AS department_name, people.first_name AS requester_first_name, people.last_name AS requester_last_name'
            )
            ->join('approval_workflows', 'approval_workflows.workflow_id = workflow_instances.workflow_id', 'left')
            ->join('departments', 'departments.department_id = workflow_instances.department_id', 'left')
            ->join('people', 'people.person_id = workflow_instances.requester_id', 'left')
            ->where('workflow_instances.organization_id', $organizationId)
            ->where('workflow_instances.instance_id', $instanceId)
            ->get()
            ->getRowArray();

        if ($instance === null) {
            return null;
        }

        $instance['context'] = ! empty($instance['context_json']) ? (json_decode((string) $instance['context_json'], true) ?: []) : [];
        $instance['steps'] = $this->db->table('workflow_instance_steps')
            ->select(
                'workflow_instance_steps.*, '
                . 'assigned.first_name AS assigned_first_name, assigned.last_name AS assigned_last_name, '
                . 'decider.first_name AS decider_first_name, decider.last_name AS decider_last_name, '
                . 'esc_from.first_name AS escalated_from_first_name, esc_from.last_name AS escalated_from_last_name'
            )
            ->join('people AS assigned', 'assigned.person_id = workflow_instance_steps.assigned_approver_id', 'left')
            ->join('people AS decider', 'decider.person_id = workflow_instance_steps.decided_by', 'left')
            ->join('people AS esc_from', 'esc_from.person_id = workflow_instance_steps.escalated_from_id', 'left')
            ->where('workflow_instance_steps.instance_id', $instanceId)
            ->where('workflow_instance_steps.revision_no', (int) $instance['revision_no'])
            ->orderBy('workflow_instance_steps.step_order', 'ASC')
            ->get()
            ->getResultArray();

        $instance['current_step'] = null;
        foreach ($instance['steps'] as $st) {
            if ((int) $st['step_order'] === (int) $instance['current_step_order']) {
                $instance['current_step'] = $st;
                break;
            }
        }

        $instance['history'] = $this->db->tableExists('workflow_history')
            ? $this->db->table('workflow_history')
                ->select(
                    'workflow_history.*, actor.first_name AS actor_first_name, actor.last_name AS actor_last_name, '
                    . 'behalf.first_name AS on_behalf_first_name, behalf.last_name AS on_behalf_last_name'
                )
                ->join('people AS actor', 'actor.person_id = workflow_history.actor_id', 'left')
                ->join('people AS behalf', 'behalf.person_id = workflow_history.on_behalf_of_id', 'left')
                ->where('workflow_history.instance_id', $instanceId)
                ->orderBy('workflow_history.history_id', 'ASC')
                ->get()
                ->getResultArray()
            : [];

        return $instance;
    }

    public function getWorkflowsWithSteps(int $organizationId): array
    {
        if (! $this->db->tableExists('approval_workflows')) {
            return [];
        }

        $rules = $this->db->table('approval_workflows')
            ->select('approval_workflows.*, departments.name AS department_name')
            ->join('departments', 'departments.department_id = approval_workflows.department_id', 'left')
            ->where('approval_workflows.organization_id', $organizationId)
            ->orderBy('approval_workflows.workflow_id', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($rules as &$rule) {
            $rule['steps'] = $this->db->tableExists('approval_steps')
                ? $this->db->table('approval_steps')
                    ->where('workflow_id', $rule['workflow_id'])
                    ->orderBy('step_order', 'ASC')
                    ->get()
                    ->getResultArray()
                : [];
        }
        unset($rule);

        return $rules;
    }

    public function getOverdueSteps(int $organizationId): array
    {
        if (! $this->db->tableExists('workflow_instance_steps')) {
            return [];
        }

        $rows = $this->db->table('workflow_instance_steps')
            ->select(
                'workflow_instance_steps.*, workflow_instances.entity_type, workflow_instances.entity_id, '
                . 'workflow_instances.context_json, people.first_name AS assigned_first_name, people.last_name AS assigned_last_name'
            )
            ->join('workflow_instances', 'workflow_instances.instance_id = workflow_instance_steps.instance_id')
            ->join('people', 'people.person_id = workflow_instance_steps.assigned_approver_id', 'left')
            ->where('workflow_instance_steps.organization_id', $organizationId)
            ->where('workflow_instance_steps.status', 'pending')
            ->where('workflow_instance_steps.due_at !=', null)
            ->where('workflow_instance_steps.due_at <', date('Y-m-d H:i:s'))
            ->orderBy('workflow_instance_steps.due_at', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($rows as &$row) {
            $context = ! empty($row['context_json']) ? (json_decode((string) $row['context_json'], true) ?: []) : [];
            $row['title'] = (string) ($context['title'] ?? ($row['entity_type'] . ' #' . $row['entity_id']));
        }
        unset($row);

        return $rows;
    }

    public function getWorkflowHistory(string $entityType, int $entityId, ?int $organizationId = null): array
    {
        if (! $this->db->tableExists('workflow_history')) {
            return [];
        }

        $builder = $this->db->table('workflow_history')
            ->select(
                'workflow_history.*, actor.first_name AS actor_first_name, actor.last_name AS actor_last_name, '
                . 'behalf.first_name AS on_behalf_first_name, behalf.last_name AS on_behalf_last_name'
            )
            ->join('people AS actor', 'actor.person_id = workflow_history.actor_id', 'left')
            ->join('people AS behalf', 'behalf.person_id = workflow_history.on_behalf_of_id', 'left')
            ->where('workflow_history.entity_type', $entityType)
            ->where('workflow_history.entity_id', $entityId);

        if ($organizationId !== null && $organizationId > 0) {
            $builder->where('workflow_history.organization_id', $organizationId);
        }

        return $builder->orderBy('workflow_history.history_id', 'ASC')->get()->getResultArray();
    }

    public function getOrganizationHistory(int $organizationId, array $filters = [], int $limit = 150): array
    {
        if (! $this->db->tableExists('workflow_history')) {
            return [];
        }

        $builder = $this->db->table('workflow_history')
            ->select(
                'workflow_history.*, actor.first_name AS actor_first_name, actor.last_name AS actor_last_name, '
                . 'behalf.first_name AS on_behalf_first_name, behalf.last_name AS on_behalf_last_name'
            )
            ->join('people AS actor', 'actor.person_id = workflow_history.actor_id', 'left')
            ->join('people AS behalf', 'behalf.person_id = workflow_history.on_behalf_of_id', 'left')
            ->where('workflow_history.organization_id', $organizationId);

        if (! empty($filters['event_type'])) {
            $builder->where('workflow_history.event_type', (string) $filters['event_type']);
        }

        return $builder->orderBy('workflow_history.history_id', 'DESC')->limit($limit)->get()->getResultArray();
    }

    public function recordDecision(
        string $entityType,
        int $entityId,
        int $stepOrder,
        int $approverId,
        string $decision,
        ?string $comment = null,
        array $extra = []
    ): bool {
        if (! in_array($decision, self::VALID_DECISIONS, true)) {
            return false;
        }

        $data = [
            'entity_type' => $entityType,
            'entity_id'   => $entityId,
            'step_order'  => $stepOrder,
            'approver_id' => $approverId,
            'decision'    => $decision,
            'comment'     => $comment,
            'decided_at'  => date('Y-m-d H:i:s'),
        ];

        foreach (['instance_id', 'organization_id', 'on_behalf_of_id', 'delegation_id', 'revision_no'] as $col) {
            if (array_key_exists($col, $extra) && $this->db->fieldExists($col, 'approval_records')) {
                $data[$col] = $extra[$col];
            }
        }

        return $this->db->table('approval_records')->insert($data);
    }

    public function getApprovalHistory(string $entityType, int $entityId): array
    {
        if (! $this->db->tableExists('approval_records')) {
            return [];
        }

        $builder = $this->db->table('approval_records')
            ->select('approval_records.*, people.first_name, people.last_name')
            ->join('people', 'people.person_id = approval_records.approver_id', 'left');

        if ($this->db->fieldExists('on_behalf_of_id', 'approval_records')) {
            $builder->select('behalf.first_name AS on_behalf_first_name, behalf.last_name AS on_behalf_last_name')
                ->join('people AS behalf', 'behalf.person_id = approval_records.on_behalf_of_id', 'left');
        }

        return $builder
            ->where('approval_records.entity_type', $entityType)
            ->where('approval_records.entity_id', $entityId)
            ->orderBy('approval_records.approval_id', 'ASC')
            ->get()
            ->getResultArray();
    }

    private function buildRuntimePlan(
        int $organizationId,
        ?array $workflow,
        int $requesterId,
        ?int $departmentId,
        float $amount,
        string $priority,
        array $context
    ): array {
        if ($workflow === null) {
            return [[], []];
        }

        $resolved = [];
        $skipped = [];
        $hierarchyMode = (string) ($workflow['hierarchy_mode'] ?? 'explicit');
        $evalContext = array_merge($context, [
            'amount'        => $amount,
            'priority'      => $priority,
            'department_id' => $departmentId,
        ]);

        if (in_array($hierarchyMode, ['org_hierarchy', 'reporting_line', 'hybrid'], true)) {
            $hierSteps = $this->resolveApprovalHierarchy(
                $organizationId,
                $requesterId,
                $departmentId,
                $amount,
                max(1, (int) ($workflow['max_hierarchy_levels'] ?? 3))
            );
            foreach ($hierSteps as $hs) {
                $resolved[] = [
                    'step_name'            => $hs['step_name'],
                    'approver_role'        => $hs['approver_role'],
                    'assignment_strategy'  => $hs['assignment_strategy'],
                    'assigned_approver_id' => $hs['approver_user_id'],
                    'sla_hours'            => $hs['sla_hours'] ?? 24,
                    'escalate_to_user_id'  => null,
                    'escalate_to_role'     => 'executive',
                ];
            }
            if ($hierarchyMode !== 'hybrid') {
                return [$resolved, $skipped];
            }
        }

        $rawSteps = $this->db->table('approval_steps')
            ->where('workflow_id', $workflow['workflow_id'])
            ->orderBy('step_order', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($rawSteps as $step) {
            if (! $this->evaluateConditionList($step['condition_json'] ?? null, $evalContext)) {
                $skipped[] = $step;
                continue;
            }

            $strategy = (string) ($step['assignment_strategy'] ?? 'role');
            $assignedId = $this->resolveStepAssignee($organizationId, $step, $requesterId, $departmentId);

            $resolved[] = [
                'step_name'            => (string) ($step['step_name'] ?: ucwords(str_replace('_', ' ', (string) $step['approver_role']))),
                'approver_role'        => (string) $step['approver_role'],
                'assignment_strategy'  => $strategy,
                'assigned_approver_id' => $assignedId,
                'sla_hours'            => max(1, (int) ($step['sla_hours'] ?? 24)),
                'escalate_to_user_id'  => ! empty($step['escalate_to_user_id']) ? (int) $step['escalate_to_user_id'] : null,
                'escalate_to_role'     => ! empty($step['escalate_to_role']) ? (string) $step['escalate_to_role'] : null,
            ];
        }

        return [$resolved, $skipped];
    }

    private function resolveStepAssignee(int $organizationId, array $step, int $requesterId, ?int $departmentId): ?int
    {
        $strategy = (string) ($step['assignment_strategy'] ?? 'role');

        if (! empty($step['approver_user_id'])) {
            $uid = (int) $step['approver_user_id'];

            return $uid !== $requesterId ? $uid : null;
        }

        if ($strategy === 'department_head') {
            return $this->resolveDepartmentHead($organizationId, $departmentId, $requesterId);
        }

        if (in_array($strategy, ['direct_manager', 'reporting_manager'], true)) {
            $mgr = $this->resolveReportingManager($organizationId, $requesterId);

            return ($mgr !== null && $mgr !== $requesterId) ? $mgr : null;
        }

        if ($strategy === 'position' && ! empty($step['approver_position_id']) && $this->db->tableExists('employee_assignments')) {
            $row = $this->db->table('employee_assignments')
                ->where('organization_id', $organizationId)
                ->where('position_id', (int) $step['approver_position_id'])
                ->where('employee_id !=', $requesterId)
                ->orderBy('is_primary', 'DESC')
                ->get()
                ->getRowArray();

            return $row !== null ? (int) $row['employee_id'] : null;
        }

        if ($strategy === 'role' && ! empty($step['approver_role'])) {
            return $this->resolveLoadBalancedRoleHolder($organizationId, (string) $step['approver_role'], $requesterId);
        }

        return null;
    }

    private function resolveLoadBalancedRoleHolder(int $organizationId, string $roleCode, int $excludePersonId): ?int
    {
        if (! $this->db->tableExists('roles') || ! $this->db->tableExists('user_roles') || ! $this->db->tableExists('user_accounts')) {
            return null;
        }

        $holders = $this->db->table('user_accounts')
            ->select('user_accounts.person_id')
            ->join('user_roles', 'user_roles.account_id = user_accounts.account_id')
            ->join('roles', 'roles.role_id = user_roles.role_id')
            ->where('roles.organization_id', $organizationId)
            ->where('roles.code', $roleCode)
            ->where('user_accounts.organization_id', $organizationId)
            ->where('user_accounts.status', 'active')
            ->where('user_accounts.person_id !=', null)
            ->where('user_accounts.person_id !=', $excludePersonId)
            ->orderBy('user_accounts.person_id', 'ASC')
            ->get()
            ->getResultArray();

        if ($holders === []) {
            return null;
        }

        $bestPersonId = null;
        $lowestLoad = PHP_INT_MAX;

        foreach ($holders as $holder) {
            $pid = (int) $holder['person_id'];
            $load = $this->db->table('workflow_instance_steps')
                ->where('organization_id', $organizationId)
                ->where('assigned_approver_id', $pid)
                ->where('status', 'pending')
                ->countAllResults();

            if ($load < $lowestLoad) {
                $lowestLoad = $load;
                $bestPersonId = $pid;
            }
        }

        return $bestPersonId;
    }

    private function resolveDepartmentHead(int $organizationId, ?int $departmentId, int $requesterId): ?int
    {
        if ($departmentId !== null && $departmentId > 0 && $this->db->tableExists('departments')) {
            $dept = $this->db->table('departments')
                ->where('organization_id', $organizationId)
                ->where('department_id', $departmentId)
                ->get()
                ->getRowArray();

            if ($dept !== null && ! empty($dept['head_employee_id']) && (int) $dept['head_employee_id'] !== $requesterId) {
                return (int) $dept['head_employee_id'];
            }
        }

        return $this->resolveReportingManager($organizationId, $requesterId);
    }

    private function resolveReportingManager(int $organizationId, int $employeeId): ?int
    {
        if (! $this->db->tableExists('employee_assignments') || ! $this->db->fieldExists('manager_employee_id', 'employee_assignments')) {
            return null;
        }

        $row = $this->db->table('employee_assignments')
            ->where('organization_id', $organizationId)
            ->where('employee_id', $employeeId)
            ->where('manager_employee_id IS NOT NULL', null, false)
            ->orderBy('is_primary', 'DESC')
            ->get()
            ->getRowArray();

        return $row !== null && ! empty($row['manager_employee_id']) ? (int) $row['manager_employee_id'] : null;
    }

    private function evaluateConditionList(?string $conditionJson, array $context): bool
    {
        if ($conditionJson === null || trim($conditionJson) === '') {
            return true;
        }

        $decoded = json_decode($conditionJson, true);
        if (! is_array($decoded) || $decoded === []) {
            return true;
        }

        if (isset($decoded['field'])) {
            return $this->evaluateSingleCondition($decoded, $context);
        }

        if (isset($decoded['min_amount']) && (float) ($context['amount'] ?? 0) < (float) $decoded['min_amount']) {
            return false;
        }
        if (isset($decoded['max_amount']) && (float) ($context['amount'] ?? 0) > (float) $decoded['max_amount']) {
            return false;
        }
        if (isset($decoded['priority_in']) && is_array($decoded['priority_in']) && ! in_array((string) ($context['priority'] ?? ''), $decoded['priority_in'], true)) {
            return false;
        }

        foreach ($decoded as $item) {
            if (is_array($item) && isset($item['field']) && ! $this->evaluateSingleCondition($item, $context)) {
                return false;
            }
        }

        return true;
    }

    private function evaluateSingleCondition(array $cond, array $context): bool
    {
        $field = (string) ($cond['field'] ?? '');
        $op = (string) ($cond['op'] ?? '=');
        $expected = $cond['value'] ?? null;
        $actual = $context[$field] ?? null;

        return match ($op) {
            '>='    => (float) $actual >= (float) $expected,
            '>'     => (float) $actual > (float) $expected,
            '<='    => (float) $actual <= (float) $expected,
            '<'     => (float) $actual < (float) $expected,
            '!='    => $actual != $expected,
            'in'    => is_array($expected)
                ? in_array((string) $actual, array_map('strval', $expected), true)
                : in_array((string) $actual, array_map('trim', explode(',', (string) $expected)), true),
            default => (string) $actual === (string) $expected,
        };
    }

    private function persistRuntimeSteps(
        int $organizationId,
        int $instanceId,
        int $revisionNo,
        array $resolvedSteps,
        string $requestType,
        float $amount,
        string $now
    ): ?array {
        $firstStep = null;

        foreach ($resolvedSteps as $index => $step) {
            $stepOrder = $index + 1;
            $assignedId = $step['assigned_approver_id'] ?? null;
            $effectiveId = $assignedId;
            $delegationId = null;

            if ($assignedId !== null && $this->db->tableExists('delegated_authorities')) {
                $activeDel = $this->findActiveDelegationForDelegator($organizationId, (int) $assignedId, $requestType, $amount);
                if ($activeDel !== null) {
                    $effectiveId = (int) $activeDel['delegate_id'];
                    $delegationId = (int) $activeDel['delegation_id'];
                }
            }

            $slaHours = max(1, (int) ($step['sla_hours'] ?? 24));
            $rowData = [
                'instance_id'           => $instanceId,
                'organization_id'       => $organizationId,
                'revision_no'           => $revisionNo,
                'step_order'            => $stepOrder,
                'step_name'             => $step['step_name'] ?? null,
                'approver_role'         => $step['approver_role'] ?? 'dept_manager',
                'assignment_strategy'   => $step['assignment_strategy'] ?? 'role',
                'assigned_approver_id'  => $assignedId,
                'effective_approver_id' => $effectiveId,
                'delegation_id'         => $delegationId,
                'escalate_to_user_id'   => $step['escalate_to_user_id'] ?? null,
                'escalate_to_role'      => $step['escalate_to_role'] ?? null,
                'sla_hours'             => $slaHours,
                'status'                => $stepOrder === 1 ? 'pending' : 'waiting',
                'due_at'                => $stepOrder === 1 ? date('Y-m-d H:i:s', strtotime("+{$slaHours} hours")) : null,
                'escalation_count'      => 0,
                'created_at'            => $now,
                'updated_at'            => $now,
            ];

            $this->db->table('workflow_instance_steps')->insert($rowData);
            if ($stepOrder === 1) {
                $rowData['instance_step_id'] = (int) $this->db->insertID();
                $firstStep = $rowData;
            }
        }

        return $firstStep;
    }

    private function findActiveDelegationForDelegator(int $organizationId, int $delegatorId, string $requestType, float $amount): ?array
    {
        $now = date('Y-m-d H:i:s');
        $builder = $this->db->table('delegated_authorities')
            ->where('organization_id', $organizationId)
            ->where('delegator_id', $delegatorId)
            ->whereIn('scope', ['approval', 'all'])
            ->where('valid_from <=', $now)
            ->where('valid_to >=', $now);

        if ($this->db->fieldExists('is_active', 'delegated_authorities')) {
            $builder->where('is_active', 1);
        }
        if ($this->db->fieldExists('revoked_at', 'delegated_authorities')) {
            $builder->where('revoked_at IS NULL', null, false);
        }
        if ($this->db->fieldExists('request_type', 'delegated_authorities')) {
            $builder->groupStart()
                ->where('request_type', $requestType)
                ->orWhere('request_type IS NULL', null, false)
                ->orWhere('request_type', '')
            ->groupEnd();
        }
        if ($this->db->fieldExists('max_amount', 'delegated_authorities')) {
            $builder->groupStart()
                ->where('max_amount IS NULL', null, false)
                ->orWhere('max_amount >=', $amount)
            ->groupEnd();
        }

        return $builder->orderBy('delegation_id', 'DESC')->get()->getRowArray();
    }

    private function recordHistory(
        int $organizationId,
        int $instanceId,
        string $entityType,
        int $entityId,
        int $revisionNo,
        ?int $stepOrder,
        string $eventType,
        ?int $actorId,
        ?int $onBehalfOfId,
        ?string $fromStatus,
        ?string $toStatus,
        string $summary,
        array $metadata
    ): void {
        if (! $this->db->tableExists('workflow_history')) {
            return;
        }

        $this->db->table('workflow_history')->insert([
            'organization_id' => $organizationId,
            'instance_id'     => $instanceId,
            'entity_type'     => $entityType,
            'entity_id'       => $entityId,
            'revision_no'     => $revisionNo,
            'step_order'      => $stepOrder,
            'event_type'      => $eventType,
            'actor_id'        => $actorId,
            'on_behalf_of_id' => $onBehalfOfId,
            'from_status'     => $fromStatus,
            'to_status'       => $toStatus,
            'summary'         => $summary,
            'metadata_json'   => $metadata !== [] ? json_encode($metadata) : null,
            'created_at'      => date('Y-m-d H:i:s'),
        ]);
    }

    private function notifyPerson(int $personId, string $title, string $message, string $type = 'info', ?string $link = null, ?int $organizationId = null): void
    {
        if ($personId <= 0) {
            return;
        }

        (new CommunicationService($this->db))->notify(
            $organizationId ?? TenantContext::getOrganizationId(),
            $personId,
            'workflows',
            $title,
            $message,
            $type,
            $link
        );
    }
}
