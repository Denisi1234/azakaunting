<?php

namespace App\Models;

use App\Libraries\ApprovalWorkflowService;
use App\Libraries\CommunicationService;
use App\Libraries\WorkflowEngine;
use CodeIgniter\Model;

class UniversalRequest extends Model
{
    public const REQUEST_TYPES = [
        'leave'            => 'Leave Request',
        'purchase'         => 'Purchase Request',
        'maintenance'      => 'Maintenance Request',
        'it_support'       => 'IT Support Request',
        'expense_claim'    => 'Expense Claim',
        'payment'          => 'Payment Request',
        'document'         => 'Document Request',
        'internal_service' => 'Internal Service Request',
    ];
    public const VALID_STATUSES = [
        'draft',
        'pending_approval',
        'returned',
        'approved',
        'rejected',
        'fulfilled',
        'cancelled',
    ];
    private const REQUEST_CATEGORY_MAP = [
        'leave'            => 'hr_admin',
        'purchase'         => 'procurement',
        'maintenance'      => 'maintenance',
        'it_support'       => 'it_service',
        'expense_claim'    => 'finance',
        'payment'          => 'finance',
        'document'         => 'operations',
        'internal_service' => 'operations',
    ];

    protected $table            = 'universal_requests';
    protected $primaryKey       = 'request_id';
    protected $useAutoIncrement = true;
    protected $allowedFields    = [
        'organization_id',
        'reference',
        'legal_entity_id',
        'branch_id',
        'requester_id',
        'target_department_id',
        'request_type',
        'title',
        'description',
        'amount',
        'priority',
        'status',
        'current_step_order',
        'total_steps',
        'workflow_instance_id',
        'activity_id',
        'revision_no',
        'rejection_reason',
        'payload_json',
        'sla_due_at',
        'fulfilled_at',
        'created_at',
        'updated_at',
    ];

    public function submit(array $data): false|int
    {
        $now            = date('Y-m-d H:i:s');
        $organizationId = (int) ($data['organization_id'] ?? 1);
        $requestType    = (string) ($data['request_type'] ?? 'internal_service');
        $departmentId   = ! empty($data['target_department_id']) ? (int) $data['target_department_id'] : null;
        $amount         = max(0.0, (float) ($data['amount'] ?? 0));
        $priority       = in_array((string) ($data['priority'] ?? 'normal'), ['low', 'normal', 'high', 'urgent'], true)
            ? (string) ($data['priority'] ?? 'normal')
            : 'normal';

        $workflowService = new ApprovalWorkflowService($this->db);
        $steps           = $workflowService->getStepsForRequest($organizationId, $requestType, $departmentId, $amount, 'universal_request');
        $totalSteps      = max(1, count($steps));

        $slaHours = 48;
        if ($this->db->tableExists('request_types')) {
            $typeRow = $this->db->table('request_types')
                ->where('code', $requestType)
                ->whereIn('organization_id', [$organizationId, 1])
                ->orderBy('organization_id', 'DESC')
                ->get()
                ->getRowArray();
            if ($typeRow !== null) {
                $slaHours = max(1, (int) $typeRow['sla_hours']);
            }
        }

        $payload    = isset($data['payload']) && is_array($data['payload']) ? $data['payload'] : [];
        $insertData = [
            'organization_id'      => $organizationId,
            'legal_entity_id'      => $data['legal_entity_id'] ?? null,
            'branch_id'            => $data['branch_id'] ?? null,
            'requester_id'         => (int) $data['requester_id'],
            'target_department_id' => $departmentId,
            'request_type'         => $requestType,
            'title'                => $data['title'],
            'description'          => $data['description'] ?? null,
            'amount'               => $amount,
            'priority'             => $priority,
            'status'               => $data['status'] ?? 'pending_approval',
            'current_step_order'   => 1,
            'total_steps'          => $totalSteps,
            'payload_json'         => $payload !== [] ? json_encode($payload) : ($data['payload_json'] ?? null),
            'sla_due_at'           => $data['sla_due_at'] ?? date('Y-m-d H:i:s', strtotime("+{$slaHours} hours")),
            'created_at'           => $now,
            'updated_at'           => $now,
        ];

        if (! $this->insert($insertData)) {
            return false;
        }

        $requestId  = (int) $this->getInsertID();
        $reference  = sprintf('REQ-%s-%04d', date('Y'), $requestId);
        $postUpdate = [];

        if ($this->db->fieldExists('reference', $this->table)) {
            $postUpdate['reference'] = $reference;
        }

        $workflowInstanceId = null;
        if ($this->db->tableExists('workflow_instances')) {
            $engine = new WorkflowEngine($this->db);
            $wf     = $engine->startWorkflow(
                $organizationId,
                'universal_request',
                $requestId,
                $requestType,
                (int) $data['requester_id'],
                $departmentId,
                $amount,
                $priority,
                array_merge($payload, ['reference' => $reference, 'title' => $data['title']]),
            );
            if ($wf['success'] ?? false) {
                $workflowInstanceId = (int) $wf['instance_id'];
                if ($this->db->fieldExists('workflow_instance_id', $this->table)) {
                    $postUpdate['workflow_instance_id'] = $workflowInstanceId;
                }
                if ($this->db->fieldExists('total_steps', $this->table)) {
                    $postUpdate['total_steps'] = (int) $wf['total_steps'];
                }
            }
        }

        if ($this->db->tableExists('activities')) {
            $originatingDeptId = $this->resolveEmployeeDepartment($organizationId, (int) $data['requester_id']);
            $activityModel     = model(Activity::class);
            $activityId        = $activityModel->createActivity([
                'organization_id'           => $organizationId,
                'category_code'             => self::REQUEST_CATEGORY_MAP[$requestType] ?? 'operations',
                'title'                     => $reference . ': ' . $data['title'],
                'description'               => $data['description'] ?? null,
                'originating_department_id' => $originatingDeptId ?? $departmentId,
                'responsible_department_id' => $departmentId ?? $originatingDeptId,
                'created_by'                => (int) $data['requester_id'],
                'priority'                  => $priority,
                'status'                    => 'awaiting_approval',
                'stage'                     => 'department_review',
                'amount'                    => $amount,
                'source_type'               => 'universal_request',
                'source_id'                 => $requestId,
                'workflow_instance_id'      => $workflowInstanceId,
                'requires_approval'         => false,
                'due_at'                    => $insertData['sla_due_at'],
            ]);

            if ($activityId !== false) {
                $activityModel->linkEntity($organizationId, $activityId, 'universal_request', $requestId, 'origin_request');
                if ($this->db->fieldExists('activity_id', $this->table)) {
                    $postUpdate['activity_id'] = $activityId;
                }
                if ($this->db->tableExists('case_links')) {
                    $this->db->table('case_links')->insert([
                        'organization_id' => $organizationId,
                        'request_id'      => $requestId,
                        'linked_type'     => 'activity',
                        'linked_id'       => $activityId,
                        'link_role'       => 'tracking',
                        'created_at'      => $now,
                    ]);
                }
            }
        }

        if ($postUpdate !== []) {
            $this->update($requestId, $postUpdate);
        }

        return $requestId;
    }

    public function getFiltered(int $organizationId, array $filters = []): array
    {
        $builder = $this->db->table($this->table)
            ->select('universal_requests.*, people.first_name AS requester_first_name, people.last_name AS requester_last_name, departments.name AS department_name')
            ->join('people', 'people.person_id = universal_requests.requester_id', 'left')
            ->join('departments', 'departments.department_id = universal_requests.target_department_id', 'left')
            ->where('universal_requests.organization_id', $organizationId);

        if (! empty($filters['request_type'])) {
            $builder->where('universal_requests.request_type', (string) $filters['request_type']);
        }
        if (! empty($filters['status'])) {
            $builder->where('universal_requests.status', (string) $filters['status']);
        }
        if (! empty($filters['requester_id'])) {
            $builder->where('universal_requests.requester_id', (int) $filters['requester_id']);
        }

        return $builder->orderBy('universal_requests.request_id', 'DESC')->get()->getResultArray();
    }

    public function getCountsByType(int $organizationId): array
    {
        $counts        = array_fill_keys(array_keys(self::REQUEST_TYPES), 0);
        $counts['all'] = 0;

        $rows = $this->asArray()->where('organization_id', $organizationId)->findAll();

        foreach ($rows as $row) {
            $counts['all']++;
            $type = (string) ($row['request_type'] ?? '');
            if (isset($counts[$type])) {
                $counts[$type]++;
            }
        }

        return $counts;
    }

    public function getRequestDetails(int $organizationId, int $requestId): ?array
    {
        $rows = $this->getFiltered($organizationId);
        $req  = null;

        foreach ($rows as $row) {
            if ((int) $row['request_id'] === $requestId) {
                $req = $row;
                break;
            }
        }

        if ($req === null) {
            return null;
        }

        $req['payload']   = ! empty($req['payload_json']) ? (json_decode((string) $req['payload_json'], true) ?: []) : [];
        $req['approvals'] = (new ApprovalWorkflowService($this->db))->getApprovalHistory('universal_request', $requestId);
        $workflowDetails  = ! empty($req['workflow_instance_id'])
            ? (new WorkflowEngine($this->db))->getInstanceDetails($organizationId, (int) $req['workflow_instance_id'])
            : null;
        $req['workflow']          = $workflowDetails;
        $req['workflow_instance'] = $workflowDetails;
        $req['workflow_history']  = $workflowDetails['history'] ?? [];
        $req['activity']          = (! empty($req['activity_id']) && $this->db->tableExists('activities'))
            ? model(Activity::class)->asArray()->where('organization_id', $organizationId)->find((int) $req['activity_id'])
            : null;
        $req['documents'] = $this->db->tableExists('documents')
            ? model(Document::class)->getForEntity($organizationId, 'universal_request', $requestId)
            : [];
        $req['comments'] = $this->db->tableExists('request_comments')
            ? $this->db->table('request_comments')
                ->select('request_comments.*, people.first_name, people.last_name')
                ->join('people', 'people.person_id = request_comments.author_id', 'left')
                ->where('request_comments.organization_id', $organizationId)
                ->where('request_comments.request_id', $requestId)
                ->orderBy('request_comments.comment_id', 'ASC')
                ->get()
                ->getResultArray()
            : [];
        $req['tasks'] = $this->db->tableExists('tasks')
            ? model(Task::class)->asArray()
                ->where('organization_id', $organizationId)
                ->where('source_type', 'universal_request')
                ->where('source_id', $requestId)
                ->findAll()
            : [];

        return $req;
    }

    public function decide(int $organizationId, int $requestId, int $approverId, string $decision, ?string $comment = null): array
    {
        if (! in_array($decision, ['approved', 'returned', 'rejected'], true)) {
            return ['success' => false, 'message' => 'Invalid decision.'];
        }

        $existing = $this->asArray()->where('organization_id', $organizationId)->find($requestId);
        if ($existing === null || $existing['status'] !== 'pending_approval') {
            return ['success' => false, 'message' => 'Request is not pending approval.'];
        }

        if ((int) $existing['requester_id'] === $approverId) {
            return ['success' => false, 'message' => 'Segregation of duties violation: requester cannot self-approve.'];
        }

        $now                = date('Y-m-d H:i:s');
        $workflowInstanceId = ! empty($existing['workflow_instance_id']) ? (int) $existing['workflow_instance_id'] : null;

        if ($workflowInstanceId !== null && $this->db->tableExists('workflow_instances')) {
            $engine   = new WorkflowEngine($this->db);
            $wfResult = $engine->decide($organizationId, $workflowInstanceId, $approverId, $decision, $comment);
            if (! ($wfResult['success'] ?? false)) {
                return $wfResult;
            }

            if ($wfResult['status'] === 'returned') {
                $update = ['status' => 'returned', 'updated_at' => $now];
                if ($this->db->fieldExists('rejection_reason', $this->table)) {
                    $update['rejection_reason'] = $comment;
                }
                $this->update($requestId, $update);
                $this->syncLinkedActivity($organizationId, $existing, $approverId, 'returned', 'returned_for_revision', $comment);

                return ['success' => true, 'status' => 'returned', 'task_id' => null];
            }

            if ($wfResult['status'] === 'rejected') {
                $update = ['status' => 'rejected', 'updated_at' => $now];
                if ($this->db->fieldExists('rejection_reason', $this->table)) {
                    $update['rejection_reason'] = $comment;
                }
                $this->update($requestId, $update);
                $this->syncLinkedActivity($organizationId, $existing, $approverId, 'cancelled', 'rejected', $comment);

                return ['success' => true, 'status' => 'rejected', 'task_id' => null];
            }

            if ($wfResult['status'] === 'in_review') {
                $this->update($requestId, [
                    'current_step_order' => (int) $wfResult['current_step_order'],
                    'updated_at'         => $now,
                ]);
                $this->syncLinkedActivity($organizationId, $existing, $approverId, 'awaiting_approval', 'budget_verification', $comment);

                return ['success' => true, 'status' => 'pending_approval', 'task_id' => null];
            }
        } else {
            if ($decision === 'returned' && trim((string) $comment) === '') {
                return ['success' => false, 'message' => 'Comments are required when returning a request for revision.'];
            }

            $currentStep = max(1, (int) ($existing['current_step_order'] ?? 1));
            $totalSteps  = max(1, (int) ($existing['total_steps'] ?? 1));

            $workflowService = new ApprovalWorkflowService($this->db);
            $workflowService->recordDecision('universal_request', $requestId, $currentStep, $approverId, $decision, $comment);

            if ($decision === 'returned') {
                $this->update($requestId, ['status' => 'returned', 'updated_at' => $now]);

                return ['success' => true, 'status' => 'returned', 'task_id' => null];
            }

            if ($decision === 'rejected') {
                $this->update($requestId, ['status' => 'rejected', 'updated_at' => $now]);

                return ['success' => true, 'status' => 'rejected', 'task_id' => null];
            }

            if ($currentStep < $totalSteps) {
                $this->update($requestId, [
                    'current_step_order' => $currentStep + 1,
                    'updated_at'         => $now,
                ]);

                return ['success' => true, 'status' => 'pending_approval', 'task_id' => null];
            }
        }

        $this->update($requestId, ['status' => 'approved', 'updated_at' => $now]);

        $taskId = model(Task::class)->createTask([
            'organization_id' => $organizationId,
            'source_type'     => 'universal_request',
            'source_id'       => $requestId,
            'title'           => 'Fulfill ' . ($existing['reference'] ?? ('REQ-' . $requestId)) . ': ' . $existing['title'],
            'description'     => $existing['description'] ?? null,
            'department_id'   => $existing['target_department_id'] ?: null,
            'priority'        => $existing['priority'] ?? 'normal',
            'due_date'        => $existing['sla_due_at'] ?? null,
            'created_by'      => $approverId,
        ]);

        if ($taskId !== false && $this->db->tableExists('case_links')) {
            $this->db->table('case_links')->insert([
                'organization_id' => $organizationId,
                'request_id'      => $requestId,
                'linked_type'     => 'task',
                'linked_id'       => $taskId,
                'link_role'       => 'fulfillment',
                'created_at'      => $now,
            ]);
        }

        $nextStage = ($existing['request_type'] ?? '') === 'purchase' ? 'procurement' : 'execution';
        $this->syncLinkedActivity($organizationId, $existing, $approverId, 'in_progress', $nextStage, $comment, $taskId ?: null);

        if (($existing['request_type'] ?? '') === 'purchase' && $this->db->tableExists('purchase_requisitions')) {
            $alreadyLinked = $this->db->table('purchase_requisitions')
                ->where('organization_id', $organizationId)
                ->where('request_id', $requestId)
                ->countAllResults() > 0;
            if (! $alreadyLinked) {
                $payload   = ! empty($existing['payload_json']) ? (json_decode((string) $existing['payload_json'], true) ?: []) : [];
                $reqInsert = [
                    'organization_id' => $organizationId,
                    'request_id'      => $requestId,
                    'requester_id'    => (int) $existing['requester_id'],
                    'department_id'   => $existing['target_department_id'] ?: null,
                    'item_name'       => (string) $existing['title'],
                    'quantity'        => max(1, (int) ($payload['quantity'] ?? $payload['end_date_or_qty'] ?? 1)),
                    'estimated_cost'  => (float) ($existing['amount'] ?? 0),
                    'status'          => 'approved',
                    'created_at'      => $now,
                ];
                if ($this->db->fieldExists('workflow_instance_id', 'purchase_requisitions') && $workflowInstanceId !== null) {
                    $reqInsert['workflow_instance_id'] = $workflowInstanceId;
                }
                if ($this->db->fieldExists('activity_id', 'purchase_requisitions') && ! empty($existing['activity_id'])) {
                    $reqInsert['activity_id'] = (int) $existing['activity_id'];
                }
                $this->db->table('purchase_requisitions')->insert($reqInsert);
            }
        }

        return ['success' => true, 'status' => 'approved', 'task_id' => $taskId ?: null];
    }

    public function resubmit(
        int $organizationId,
        int $requestId,
        int $requesterId,
        array|string|null $updates = null,
        ?string $note = null,
    ): array {
        $existing = $this->asArray()->where('organization_id', $organizationId)->find($requestId);
        if ($existing === null) {
            return ['success' => false, 'message' => 'Request not found.'];
        }
        if ((int) $existing['requester_id'] !== $requesterId) {
            return ['success' => false, 'message' => 'Only the requester can resubmit this request.'];
        }
        if (! in_array($existing['status'], ['returned', 'rejected'], true)) {
            return ['success' => false, 'message' => 'Only returned or revision-eligible requests can be resubmitted.'];
        }

        $updateFields = is_array($updates) ? $updates : ($updates !== null ? ['description' => $updates] : []);
        $now          = date('Y-m-d H:i:s');
        $newAmount    = array_key_exists('amount', $updateFields) && $updateFields['amount'] !== null && $updateFields['amount'] !== ''
            ? max(0.0, (float) $updateFields['amount'])
            : (float) $existing['amount'];
        $nextRevision = max(1, (int) ($existing['revision_no'] ?? 1)) + 1;
        $totalSteps   = max(1, (int) ($existing['total_steps'] ?? 1));

        if (! empty($existing['workflow_instance_id']) && $this->db->tableExists('workflow_instances')) {
            $engine = new WorkflowEngine($this->db);
            $res    = $engine->resubmit(
                $organizationId,
                (int) $existing['workflow_instance_id'],
                $requesterId,
                $updateFields,
                $newAmount,
                $note,
            );
            if (! ($res['success'] ?? false)) {
                return $res;
            }
            $nextRevision = (int) $res['revision_no'];
            $totalSteps   = (int) $res['total_steps'];
        }

        $update = [
            'status'             => 'pending_approval',
            'current_step_order' => 1,
            'total_steps'        => $totalSteps,
            'amount'             => $newAmount,
            'updated_at'         => $now,
        ];
        if (! empty($updateFields['title'])) {
            $update['title'] = trim((string) $updateFields['title']);
        }
        if (array_key_exists('description', $updateFields) && trim((string) $updateFields['description']) !== '') {
            $update['description'] = trim((string) $updateFields['description']);
        }
        if ($this->db->fieldExists('revision_no', $this->table)) {
            $update['revision_no'] = $nextRevision;
        }
        if ($this->db->fieldExists('rejection_reason', $this->table)) {
            $update['rejection_reason'] = null;
        }

        $this->update($requestId, $update);
        $this->syncLinkedActivity($organizationId, $existing, $requesterId, 'awaiting_approval', 'department_review', $note ?? 'Revised and resubmitted');

        return [
            'success'     => true,
            'status'      => 'pending_approval',
            'revision_no' => $nextRevision,
            'total_steps' => $totalSteps,
        ];
    }

    public function escalate(int $organizationId, int $requestId, int $actorId, ?string $reason = null): array
    {
        $existing = $this->asArray()->where('organization_id', $organizationId)->find($requestId);
        if ($existing === null || empty($existing['workflow_instance_id'])) {
            return ['success' => false, 'message' => 'Request has no active workflow instance to escalate.'];
        }

        return (new WorkflowEngine($this->db))->escalateStep($organizationId, (int) $existing['workflow_instance_id'], $actorId, $reason);
    }

    public function syncFromWorkflowInstance(int $organizationId, int $instanceId, int $actorId = 0): void
    {
        if (! $this->db->tableExists('workflow_instances')) {
            return;
        }

        $instance = $this->db->table('workflow_instances')
            ->where('organization_id', $organizationId)
            ->where('instance_id', $instanceId)
            ->get(1)
            ->getRowArray();

        if ($instance === null || $instance['entity_type'] !== 'universal_request') {
            return;
        }

        $requestId = (int) $instance['entity_id'];
        $existing  = $this->asArray()->where('organization_id', $organizationId)->find($requestId);
        if ($existing === null) {
            return;
        }

        $mappedStatus = match ($instance['status']) {
            'approved'  => 'approved',
            'rejected'  => 'rejected',
            'returned'  => 'returned',
            'cancelled' => 'cancelled',
            default     => 'pending_approval',
        };

        $now    = date('Y-m-d H:i:s');
        $update = [
            'status'             => $mappedStatus,
            'current_step_order' => max(1, (int) $instance['current_step_order']),
            'total_steps'        => max(1, (int) $instance['total_steps']),
            'updated_at'         => $now,
        ];

        if ($this->db->fieldExists('revision_no', $this->table)) {
            $update['revision_no'] = max(1, (int) $instance['revision_no']);
        }

        $this->update($requestId, $update);

        if ($mappedStatus === 'approved' && $existing['status'] !== 'approved') {
            $existingTaskCount = $this->db->tableExists('tasks')
                ? $this->db->table('tasks')
                    ->where('organization_id', $organizationId)
                    ->where('source_type', 'universal_request')
                    ->where('source_id', $requestId)
                    ->countAllResults()
                : 0;

            $taskId = null;
            if ($existingTaskCount === 0 && $this->db->tableExists('tasks')) {
                $taskId = model(Task::class)->createTask([
                    'organization_id' => $organizationId,
                    'source_type'     => 'universal_request',
                    'source_id'       => $requestId,
                    'title'           => 'Fulfill ' . ($existing['reference'] ?? ('REQ-' . $requestId)) . ': ' . $existing['title'],
                    'description'     => $existing['description'] ?? null,
                    'department_id'   => $existing['target_department_id'] ?: null,
                    'priority'        => $existing['priority'] ?? 'normal',
                    'due_date'        => $existing['sla_due_at'] ?? null,
                    'created_by'      => $actorId ?: (int) $existing['requester_id'],
                ]) ?: null;
            }

            if (($existing['request_type'] ?? '') === 'purchase' && $this->db->tableExists('purchase_requisitions')) {
                $alreadyLinked = $this->db->table('purchase_requisitions')
                    ->where('organization_id', $organizationId)
                    ->where('request_id', $requestId)
                    ->countAllResults() > 0;
                if (! $alreadyLinked) {
                    $payload   = ! empty($existing['payload_json']) ? (json_decode((string) $existing['payload_json'], true) ?: []) : [];
                    $reqInsert = [
                        'organization_id' => $organizationId,
                        'request_id'      => $requestId,
                        'requester_id'    => (int) $existing['requester_id'],
                        'department_id'   => $existing['target_department_id'] ?: null,
                        'item_name'       => (string) ($payload['item_name'] ?? $existing['title']),
                        'quantity'        => max(1, (int) ($payload['quantity'] ?? 1)),
                        'estimated_cost'  => (float) ($existing['amount'] ?? 0.0),
                        'status'          => 'approved',
                        'created_at'      => $now,
                    ];
                    if ($this->db->fieldExists('workflow_instance_id', 'purchase_requisitions')) {
                        $reqInsert['workflow_instance_id'] = $instanceId;
                    }
                    if ($this->db->fieldExists('activity_id', 'purchase_requisitions') && ! empty($existing['activity_id'])) {
                        $reqInsert['activity_id'] = (int) $existing['activity_id'];
                    }
                    $this->db->table('purchase_requisitions')->insert($reqInsert);
                }
            }

            $nextStage = ($existing['request_type'] ?? '') === 'purchase' ? 'procurement' : 'execution';
            $this->syncLinkedActivity($organizationId, $existing, $actorId ?: (int) $existing['requester_id'], 'in_progress', $nextStage, null, $taskId);
        } elseif ($mappedStatus === 'returned') {
            $this->syncLinkedActivity($organizationId, $existing, $actorId ?: (int) $existing['requester_id'], 'returned', 'returned_for_revision');
        } elseif ($mappedStatus === 'rejected') {
            $this->syncLinkedActivity($organizationId, $existing, $actorId ?: (int) $existing['requester_id'], 'cancelled', 'rejected');
        }
    }

    public function fulfill(int $organizationId, int $requestId, ?int $actorId = null): bool
    {
        $existing = $this->asArray()->where('organization_id', $organizationId)->find($requestId);
        if ($existing === null || $existing['status'] !== 'approved') {
            return false;
        }

        $now     = date('Y-m-d H:i:s');
        $updated = $this->update($requestId, [
            'status'       => 'fulfilled',
            'fulfilled_at' => $now,
            'updated_at'   => $now,
        ]);

        if ($updated) {
            $this->syncLinkedActivity($organizationId, $existing, $actorId ?? (int) $existing['requester_id'], 'completed', 'completed', 'Request fulfilled');
        }

        return $updated;
    }

    public function addComment(int $organizationId, int $requestId, int $authorId, string $comment): false|int
    {
        $text = trim($comment);
        if ($text === '' || ! $this->db->tableExists('request_comments')) {
            return false;
        }

        $inserted = $this->db->table('request_comments')->insert([
            'organization_id' => $organizationId,
            'request_id'      => $requestId,
            'author_id'       => $authorId,
            'comment'         => $text,
            'created_at'      => date('Y-m-d H:i:s'),
        ]);

        if (! $inserted) {
            return false;
        }

        $commentId = (int) $this->db->insertID();
        (new CommunicationService($this->db))->notifyCommentStakeholders($organizationId, 'universal_request', $requestId, $authorId, $text);

        return $commentId;
    }

    private function resolveEmployeeDepartment(int $organizationId, int $personId): ?int
    {
        if (! $this->db->tableExists('employee_assignments') || ! $this->db->fieldExists('department_id', 'employee_assignments')) {
            return null;
        }

        $row = $this->db->table('employee_assignments')
            ->where('organization_id', $organizationId)
            ->where('employee_id', $personId)
            ->where('department_id IS NOT NULL', null, false)
            ->orderBy('is_primary', 'DESC')
            ->get()
            ->getRowArray();

        return $row !== null && ! empty($row['department_id']) ? (int) $row['department_id'] : null;
    }

    private function syncLinkedActivity(
        int $organizationId,
        array $requestRow,
        int $actorId,
        string $status,
        string $stage,
        ?string $note = null,
        ?int $taskId = null,
    ): void {
        if (empty($requestRow['activity_id']) || ! $this->db->tableExists('activities')) {
            return;
        }

        $activityId    = (int) $requestRow['activity_id'];
        $activityModel = model(Activity::class);
        $progress      = match ($status) {
            'completed'   => 100,
            'in_progress' => 50,
            default       => null,
        };
        $activityModel->updateStatus($organizationId, $activityId, $actorId, $status, $progress, $note, $stage);

        if ($taskId !== null && $taskId > 0) {
            $activityModel->linkEntity($organizationId, $activityId, 'task', $taskId, 'fulfillment');
        }
    }
}
