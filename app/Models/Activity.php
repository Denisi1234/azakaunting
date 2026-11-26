<?php

namespace App\Models;

use App\Libraries\CommunicationService;
use App\Libraries\WorkflowEngine;
use CodeIgniter\Model;
use Throwable;

class Activity extends Model
{
    public const VALID_STATUSES = [
        'open',
        'in_progress',
        'awaiting_approval',
        'returned',
        'blocked',
        'completed',
        'cancelled',
    ];

    public const VALID_PRIORITIES = ['low', 'normal', 'high', 'urgent'];

    public const STANDARD_STAGES = [
        'submitted'           => 'Submitted',
        'department_review'   => 'Department Manager Review',
        'budget_verification' => 'Finance Budget Verification',
        'procurement'         => 'Procurement',
        'purchase_order'      => 'Purchase Order',
        'goods_receiving'     => 'Goods Receiving',
        'execution'           => 'Execution / In Progress',
        'verification'        => 'Verification',
        'completed'           => 'Completed',
    ];

    public const STANDARD_CATEGORIES = [
        'operations'        => 'General Operations',
        'procurement'       => 'Procurement & Purchasing',
        'hr_admin'          => 'HR & Administration',
        'finance'           => 'Finance & Budget',
        'it_service'        => 'IT & Systems Support',
        'maintenance'       => 'Facilities & Maintenance',
        'compliance'        => 'Compliance & Audit',
        'customer_delivery' => 'Customer Delivery & Service',
    ];

    protected $table = 'activities';
    protected $primaryKey = 'activity_id';
    protected $useAutoIncrement = true;
    protected $allowedFields = [
        'organization_id',
        'reference',
        'category_id',
        'category_code',
        'title',
        'description',
        'originating_department_id',
        'responsible_department_id',
        'owner_employee_id',
        'created_by',
        'priority',
        'status',
        'stage',
        'progress_percent',
        'amount',
        'source_type',
        'source_id',
        'workflow_instance_id',
        'due_at',
        'completed_at',
        'created_at',
        'updated_at',
    ];

    public function getCategories(int $organizationId): array
    {
        if (! $this->db->tableExists('activity_categories')) {
            $fallback = [];
            foreach (self::STANDARD_CATEGORIES as $code => $name) {
                $fallback[] = [
                    'category_id'           => 0,
                    'organization_id'       => $organizationId,
                    'code'                  => $code,
                    'name'                  => $name,
                    'default_department_id' => null,
                    'sla_hours'             => 48,
                    'requires_approval'     => 0,
                    'is_active'             => 1,
                ];
            }

            return $fallback;
        }

        $rows = $this->db->table('activity_categories')
            ->select('activity_categories.*, departments.name AS default_department_name')
            ->join('departments', 'departments.department_id = activity_categories.default_department_id', 'left')
            ->whereIn('activity_categories.organization_id', [$organizationId, 1])
            ->where('activity_categories.is_active', 1)
            ->orderBy('activity_categories.organization_id', 'DESC')
            ->orderBy('activity_categories.name', 'ASC')
            ->get()
            ->getResultArray();

        $deduped = [];
        foreach ($rows as $row) {
            if (! isset($deduped[$row['code']])) {
                $deduped[$row['code']] = $row;
            }
        }

        return array_values($deduped);
    }

    public function createCategory(
        int $organizationId,
        string $code,
        string $name,
        ?int $defaultDepartmentId = null,
        int $slaHours = 48,
        bool $requiresApproval = false
    ): int|false {
        if (! $this->db->tableExists('activity_categories')) {
            return false;
        }

        $cleanCode = strtolower(preg_replace('/[^a-zA-Z0-9_]+/', '_', trim($code)) ?? '');
        $cleanName = trim($name);
        if ($cleanCode === '' || $cleanName === '') {
            return false;
        }

        $existing = $this->db->table('activity_categories')
            ->where('organization_id', $organizationId)
            ->where('code', $cleanCode)
            ->get()
            ->getRowArray();

        if ($existing !== null) {
            $this->db->table('activity_categories')
                ->where('category_id', $existing['category_id'])
                ->update([
                    'name'                  => $cleanName,
                    'default_department_id' => $defaultDepartmentId && $defaultDepartmentId > 0 ? $defaultDepartmentId : null,
                    'sla_hours'             => max(1, $slaHours),
                    'requires_approval'     => $requiresApproval ? 1 : 0,
                    'is_active'             => 1,
                ]);

            return (int) $existing['category_id'];
        }

        $inserted = $this->db->table('activity_categories')->insert([
            'organization_id'       => $organizationId,
            'code'                  => $cleanCode,
            'name'                  => $cleanName,
            'default_department_id' => $defaultDepartmentId && $defaultDepartmentId > 0 ? $defaultDepartmentId : null,
            'sla_hours'             => max(1, $slaHours),
            'requires_approval'     => $requiresApproval ? 1 : 0,
            'is_active'             => 1,
            'created_at'            => date('Y-m-d H:i:s'),
        ]);

        return $inserted ? (int) $this->db->insertID() : false;
    }

    public function createActivity(array $data): int|false
    {
        $now = date('Y-m-d H:i:s');
        $organizationId = (int) ($data['organization_id'] ?? 1);
        $createdBy = (int) ($data['created_by'] ?? 0);
        $title = trim((string) ($data['title'] ?? ''));

        if ($title === '') {
            return false;
        }

        $categoryCode = trim((string) ($data['category_code'] ?? 'operations'));
        if ($categoryCode === '') {
            $categoryCode = 'operations';
        }

        $categoryRow = $this->resolveCategory($organizationId, $categoryCode);
        $slaHours = $categoryRow !== null ? max(1, (int) ($categoryRow['sla_hours'] ?? 48)) : 48;
        $originatingDeptId = ! empty($data['originating_department_id']) ? (int) $data['originating_department_id'] : null;
        $responsibleDeptId = ! empty($data['responsible_department_id'])
            ? (int) $data['responsible_department_id']
            : ($categoryRow !== null && ! empty($categoryRow['default_department_id'])
                ? (int) $categoryRow['default_department_id']
                : $originatingDeptId);

        $requiresApproval = ! empty($data['requires_approval'])
            || ($categoryRow !== null && (int) ($categoryRow['requires_approval'] ?? 0) === 1 && ! array_key_exists('requires_approval', $data));

        $priority = in_array((string) ($data['priority'] ?? 'normal'), self::VALID_PRIORITIES, true)
            ? (string) $data['priority']
            : 'normal';

        $defaultStatus = $requiresApproval ? 'awaiting_approval' : 'open';
        $status = in_array((string) ($data['status'] ?? $defaultStatus), self::VALID_STATUSES, true)
            ? (string) ($data['status'] ?? $defaultStatus)
            : $defaultStatus;

        $amount = max(0.0, (float) ($data['amount'] ?? 0.0));
        $reference = ! empty($data['reference'])
            ? (string) $data['reference']
            : $this->generateReference($organizationId);

        $insertData = [
            'organization_id'           => $organizationId,
            'reference'                 => $reference,
            'category_id'               => $categoryRow !== null ? (int) $categoryRow['category_id'] : null,
            'category_code'             => $categoryCode,
            'title'                     => $title,
            'description'               => ! empty($data['description']) ? (string) $data['description'] : null,
            'originating_department_id' => $originatingDeptId,
            'responsible_department_id' => $responsibleDeptId,
            'owner_employee_id'         => ! empty($data['owner_employee_id']) ? (int) $data['owner_employee_id'] : null,
            'created_by'                => $createdBy,
            'priority'                  => $priority,
            'status'                    => $status,
            'stage'                     => $data['stage'] ?? ($requiresApproval ? 'department_review' : 'submitted'),
            'progress_percent'          => max(0, min(100, (int) ($data['progress_percent'] ?? 0))),
            'amount'                    => $amount,
            'source_type'               => $data['source_type'] ?? 'manual',
            'source_id'                 => ! empty($data['source_id']) ? (int) $data['source_id'] : null,
            'workflow_instance_id'      => ! empty($data['workflow_instance_id']) ? (int) $data['workflow_instance_id'] : null,
            'due_at'                    => ! empty($data['due_at']) ? (string) $data['due_at'] : date('Y-m-d H:i:s', strtotime("+{$slaHours} hours")),
            'created_at'                => $now,
            'updated_at'                => $now,
        ];

        if (! $this->insert($insertData)) {
            return false;
        }

        $activityId = (int) $this->getInsertID();
        if ($reference === null) {
            $reference = sprintf('ACT-%s-%04d', date('Y'), $activityId);
            $this->update($activityId, ['reference' => $reference]);
        }

        $this->recordEvent(
            $organizationId,
            $activityId,
            $createdBy > 0 ? $createdBy : null,
            'created',
            $originatingDeptId,
            $responsibleDeptId,
            null,
            $status,
            sprintf('Activity %s created in category %s', $reference, $categoryCode),
            $insertData['description']
        );

        if ($requiresApproval && empty($insertData['workflow_instance_id'])) {
            $engine = new WorkflowEngine($this->db);
            $requestType = (string) ($data['workflow_request_type'] ?? $categoryCode);
            $wf = $engine->startWorkflow(
                $organizationId,
                'activity',
                $activityId,
                $requestType,
                $createdBy,
                $responsibleDeptId ?? $originatingDeptId,
                $amount,
                $priority,
                ['activity_reference' => $reference, 'category_code' => $categoryCode]
            );
            if ($wf['success'] ?? false) {
                $this->update($activityId, [
                    'workflow_instance_id' => $wf['instance_id'],
                    'status'               => 'awaiting_approval',
                ]);
            }
        }

        return $activityId;
    }

    public function getFiltered(int $organizationId, array $filters = []): array
    {
        $builder = $this->db->table($this->table)
            ->select(
                'activities.*, '
                . 'orig_dept.name AS originating_department_name, '
                . 'resp_dept.name AS responsible_department_name, '
                . 'owner.first_name AS owner_first_name, owner.last_name AS owner_last_name, '
                . 'creator.first_name AS creator_first_name, creator.last_name AS creator_last_name, '
                . 'activity_categories.name AS category_name'
            )
            ->join('departments AS orig_dept', 'orig_dept.department_id = activities.originating_department_id', 'left')
            ->join('departments AS resp_dept', 'resp_dept.department_id = activities.responsible_department_id', 'left')
            ->join('people AS owner', 'owner.person_id = activities.owner_employee_id', 'left')
            ->join('people AS creator', 'creator.person_id = activities.created_by', 'left')
            ->join('activity_categories', 'activity_categories.category_id = activities.category_id', 'left')
            ->where('activities.organization_id', $organizationId);

        if (! empty($filters['category_code'])) {
            $builder->where('activities.category_code', (string) $filters['category_code']);
        }
        if (! empty($filters['originating_department_id'])) {
            $builder->where('activities.originating_department_id', (int) $filters['originating_department_id']);
        }
        if (! empty($filters['responsible_department_id'])) {
            $builder->where('activities.responsible_department_id', (int) $filters['responsible_department_id']);
        }
        if (! empty($filters['status'])) {
            $builder->where('activities.status', (string) $filters['status']);
        }
        if (! empty($filters['priority'])) {
            $builder->where('activities.priority', (string) $filters['priority']);
        }
        if (! empty($filters['overdue'])) {
            $builder->where('activities.due_at IS NOT NULL', null, false)
                ->where('activities.due_at <', date('Y-m-d H:i:s'))
                ->whereNotIn('activities.status', ['completed', 'cancelled']);
        }
        if (! empty($filters['search'])) {
            $term = trim((string) $filters['search']);
            $builder->groupStart()
                ->like('activities.reference', $term)
                ->orLike('activities.title', $term)
                ->orLike('activities.description', $term)
            ->groupEnd();
        }

        $rows = $builder->orderBy('activities.activity_id', 'DESC')->get()->getResultArray();
        $now = date('Y-m-d H:i:s');

        foreach ($rows as &$row) {
            $row['is_overdue'] = ! empty($row['due_at'])
                && $row['due_at'] < $now
                && ! in_array($row['status'], ['completed', 'cancelled'], true);
            if (empty($row['category_name'])) {
                $row['category_name'] = self::STANDARD_CATEGORIES[$row['category_code']] ?? ucwords(str_replace('_', ' ', (string) $row['category_code']));
            }
        }
        unset($row);

        return $rows;
    }

    public function getSummaryCounts(int $organizationId): array
    {
        $rows = $this->getFiltered($organizationId);
        $counts = [
            'total'             => count($rows),
            'open'              => 0,
            'in_progress'       => 0,
            'awaiting_approval' => 0,
            'returned'          => 0,
            'blocked'           => 0,
            'completed'         => 0,
            'overdue'           => 0,
        ];

        foreach ($rows as $row) {
            if (isset($counts[$row['status']])) {
                $counts[$row['status']]++;
            }
            if ($row['is_overdue']) {
                $counts['overdue']++;
            }
        }

        return $counts;
    }

    public function getActivityDetails(int $organizationId, int $activityId): ?array
    {
        $rows = $this->getFiltered($organizationId);
        $activity = null;
        foreach ($rows as $row) {
            if ((int) $row['activity_id'] === $activityId) {
                $activity = $row;
                break;
            }
        }

        if ($activity === null) {
            return null;
        }

        $activity['events'] = $this->db->tableExists('activity_events')
            ? $this->db->table('activity_events')
                ->select('activity_events.*, people.first_name AS actor_first_name, people.last_name AS actor_last_name, from_dept.name AS from_department_name, to_dept.name AS to_department_name')
                ->join('people', 'people.person_id = activity_events.actor_id', 'left')
                ->join('departments AS from_dept', 'from_dept.department_id = activity_events.from_department_id', 'left')
                ->join('departments AS to_dept', 'to_dept.department_id = activity_events.to_department_id', 'left')
                ->where('activity_events.organization_id', $organizationId)
                ->where('activity_events.activity_id', $activityId)
                ->orderBy('activity_events.event_id', 'ASC')
                ->get()
                ->getResultArray()
            : [];

        $activity['links'] = $this->db->tableExists('activity_links')
            ? $this->db->table('activity_links')
                ->where('organization_id', $organizationId)
                ->where('activity_id', $activityId)
                ->orderBy('link_id', 'ASC')
                ->get()
                ->getResultArray()
            : [];

        $activity['tasks'] = $this->db->tableExists('tasks')
            ? model(Task::class)->asArray()
                ->where('organization_id', $organizationId)
                ->where('source_type', 'activity')
                ->where('source_id', $activityId)
                ->findAll()
            : [];

        $activity['documents'] = $this->db->tableExists('documents')
            ? model(Document::class)->getForEntity($organizationId, 'activity', $activityId)
            : [];

        $workflow = null;
        if (! empty($activity['workflow_instance_id'])) {
            $workflow = (new WorkflowEngine($this->db))->getInstanceDetails($organizationId, (int) $activity['workflow_instance_id']);
        }
        $activity['workflow'] = $workflow;

        return $activity;
    }

    public function updateStatus(
        int $organizationId,
        int $activityId,
        int $actorId,
        string $status,
        ?int $progressPercent = null,
        ?string $note = null,
        ?string $stage = null
    ): bool {
        if (! in_array($status, self::VALID_STATUSES, true)) {
            return false;
        }

        $existing = $this->asArray()->where('organization_id', $organizationId)->find($activityId);
        if ($existing === null) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $progress = $progressPercent !== null
            ? max(0, min(100, $progressPercent))
            : ($status === 'completed' ? 100 : (int) ($existing['progress_percent'] ?? 0));

        $updateData = [
            'status'           => $status,
            'progress_percent' => $progress,
            'updated_at'       => $now,
        ];

        if ($stage !== null && trim($stage) !== '') {
            $updateData['stage'] = trim($stage);
        } elseif ($status === 'completed') {
            $updateData['stage'] = 'completed';
        }

        if ($status === 'completed') {
            $updateData['completed_at'] = $now;
        }

        if (! $this->update($activityId, $updateData)) {
            return false;
        }

        $this->recordEvent(
            $organizationId,
            $activityId,
            $actorId > 0 ? $actorId : null,
            'status_changed',
            ! empty($existing['responsible_department_id']) ? (int) $existing['responsible_department_id'] : null,
            ! empty($existing['responsible_department_id']) ? (int) $existing['responsible_department_id'] : null,
            (string) $existing['status'],
            $status,
            sprintf('Status changed from %s to %s (%d%%)', $existing['status'], $status, $progress),
            $note
        );

        return true;
    }

    public function handoffDepartment(
        int $organizationId,
        int $activityId,
        int $actorId,
        int $toDepartmentId,
        ?int $newOwnerId = null,
        ?string $reason = null,
        ?string $stage = null
    ): bool {
        if ($toDepartmentId <= 0) {
            return false;
        }

        $existing = $this->asArray()->where('organization_id', $organizationId)->find($activityId);
        if ($existing === null) {
            return false;
        }

        $fromDeptId = ! empty($existing['responsible_department_id']) ? (int) $existing['responsible_department_id'] : null;
        $updateData = [
            'responsible_department_id' => $toDepartmentId,
            'updated_at'                => date('Y-m-d H:i:s'),
        ];

        if ($newOwnerId !== null && $newOwnerId > 0) {
            $updateData['owner_employee_id'] = $newOwnerId;
        }
        if ($stage !== null && trim($stage) !== '') {
            $updateData['stage'] = trim($stage);
        }
        if ($existing['status'] === 'open') {
            $updateData['status'] = 'in_progress';
        }

        if (! $this->update($activityId, $updateData)) {
            return false;
        }

        $this->recordEvent(
            $organizationId,
            $activityId,
            $actorId > 0 ? $actorId : null,
            'department_handoff',
            $fromDeptId,
            $toDepartmentId,
            (string) $existing['status'],
            (string) ($updateData['status'] ?? $existing['status']),
            'Responsible department handed off' . ($stage !== null && trim($stage) !== '' ? ' (stage: ' . trim($stage) . ')' : ''),
            $reason
        );

        return true;
    }

    public function addComment(int $organizationId, int $activityId, int $actorId, string $comment): int|false
    {
        $text = trim($comment);
        if ($text === '') {
            return false;
        }

        $existing = $this->asArray()->where('organization_id', $organizationId)->find($activityId);
        if ($existing === null) {
            return false;
        }

        $eventId = $this->recordEvent(
            $organizationId,
            $activityId,
            $actorId > 0 ? $actorId : null,
            'comment',
            ! empty($existing['responsible_department_id']) ? (int) $existing['responsible_department_id'] : null,
            ! empty($existing['responsible_department_id']) ? (int) $existing['responsible_department_id'] : null,
            (string) $existing['status'],
            (string) $existing['status'],
            'Comment posted',
            $text
        );

        if ($eventId !== false) {
            (new CommunicationService($this->db))->notifyCommentStakeholders($organizationId, 'activity', $activityId, $actorId, $text);
        }

        return $eventId;
    }

    public function linkEntity(int $organizationId, int $activityId, string $linkedType, int $linkedId, string $linkRole = 'related'): bool
    {
        if (! $this->db->tableExists('activity_links') || $activityId <= 0 || $linkedId <= 0) {
            return false;
        }

        return $this->db->table('activity_links')->insert([
            'organization_id' => $organizationId,
            'activity_id'     => $activityId,
            'linked_type'     => $linkedType,
            'linked_id'       => $linkedId,
            'link_role'       => $linkRole,
            'created_at'      => date('Y-m-d H:i:s'),
        ]);
    }

    public function decideApproval(int $organizationId, int $activityId, int $actorId, string $decision, ?string $comment = null): array
    {
        $existing = $this->asArray()->where('organization_id', $organizationId)->find($activityId);
        if ($existing === null || empty($existing['workflow_instance_id'])) {
            return ['success' => false, 'message' => 'Activity has no active approval workflow.'];
        }

        $engine = new WorkflowEngine($this->db);
        $result = $engine->decide($organizationId, (int) $existing['workflow_instance_id'], $actorId, $decision, $comment);
        if (! ($result['success'] ?? false)) {
            return $result;
        }

        $newActivityStatus = match ($result['status']) {
            'approved' => 'in_progress',
            'returned' => 'returned',
            'rejected' => 'cancelled',
            default    => 'awaiting_approval',
        };
        $newStage = match ($result['status']) {
            'approved' => $existing['category_code'] === 'procurement' ? 'procurement' : 'execution',
            'returned' => 'returned_for_revision',
            'rejected' => 'rejected',
            default    => 'budget_verification',
        };

        $this->update($activityId, [
            'status'     => $newActivityStatus,
            'stage'      => $newStage,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $this->recordEvent(
            $organizationId,
            $activityId,
            $actorId,
            'workflow_decision',
            ! empty($existing['responsible_department_id']) ? (int) $existing['responsible_department_id'] : null,
            ! empty($existing['responsible_department_id']) ? (int) $existing['responsible_department_id'] : null,
            (string) $existing['status'],
            $newActivityStatus,
            sprintf('Approval workflow decision: %s (workflow status: %s)', $decision, $result['status']),
            $comment
        );

        return array_merge($result, ['activity_status' => $newActivityStatus, 'stage' => $newStage]);
    }

    public function resubmitApproval(int $organizationId, int $activityId, int $requesterId, ?float $updatedAmount = null, ?string $note = null): array
    {
        $existing = $this->asArray()->where('organization_id', $organizationId)->find($activityId);
        if ($existing === null || empty($existing['workflow_instance_id'])) {
            return ['success' => false, 'message' => 'Activity has no approval workflow to resubmit.'];
        }

        $engine = new WorkflowEngine($this->db);
        $result = $engine->resubmit($organizationId, (int) $existing['workflow_instance_id'], $requesterId, [], $updatedAmount, $note);
        if (! ($result['success'] ?? false)) {
            return $result;
        }

        $updateData = [
            'status'     => 'awaiting_approval',
            'stage'      => 'department_review',
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        if ($updatedAmount !== null) {
            $updateData['amount'] = max(0.0, $updatedAmount);
        }
        $this->update($activityId, $updateData);

        $this->recordEvent(
            $organizationId,
            $activityId,
            $requesterId,
            'resubmitted',
            ! empty($existing['responsible_department_id']) ? (int) $existing['responsible_department_id'] : null,
            ! empty($existing['responsible_department_id']) ? (int) $existing['responsible_department_id'] : null,
            (string) $existing['status'],
            'awaiting_approval',
            'Activity revised and resubmitted for approval (Revision #' . $result['revision_no'] . ')',
            $note
        );

        return $result;
    }

    public function syncFromWorkflowInstance(int $organizationId, int $instanceId, int $actorId = 0): void
    {
        if (! $this->db->tableExists('workflow_instances') || ! $this->db->tableExists('activities')) {
            return;
        }

        $instance = $this->db->table('workflow_instances')
            ->where('organization_id', $organizationId)
            ->where('instance_id', $instanceId)
            ->get(1)
            ->getRowArray();

        if ($instance === null) {
            return;
        }

        $activity = $this->asArray()
            ->where('organization_id', $organizationId)
            ->where('workflow_instance_id', $instanceId)
            ->first();

        if ($activity === null) {
            return;
        }

        $newStatus = match ($instance['status']) {
            'approved'  => 'in_progress',
            'returned'  => 'returned',
            'rejected'  => 'cancelled',
            'cancelled' => 'cancelled',
            default     => 'awaiting_approval',
        };
        $newStage = match ($instance['status']) {
            'approved' => $activity['category_code'] === 'procurement' ? 'procurement' : 'execution',
            'returned' => 'returned_for_revision',
            'rejected' => 'rejected',
            default    => (int) ($instance['current_step_order'] ?? 1) > 1 ? 'budget_verification' : 'department_review',
        };

        $this->updateStatus(
            $organizationId,
            (int) $activity['activity_id'],
            $actorId ?: (int) $activity['created_by'],
            $newStatus,
            $newStatus === 'in_progress' ? 40 : null,
            'Synced from workflow instance #' . $instanceId,
            $newStage
        );
    }

    private function resolveCategory(int $organizationId, string $code): ?array
    {
        if (! $this->db->tableExists('activity_categories')) {
            return null;
        }

        return $this->db->table('activity_categories')
            ->where('code', $code)
            ->whereIn('organization_id', [$organizationId, 1])
            ->orderBy('organization_id', 'DESC')
            ->get()
            ->getRowArray();
    }

    private function generateReference(int $organizationId): ?string
    {
        if (! $this->db->tableExists('document_sequences')) {
            return null;
        }

        try {
            $year = date('Y');
            $sequence = model(DocumentSequence::class);

            return $sequence->nextNumber('activity', $organizationId, $year, 'ACT-' . $year . '-', 4);
        } catch (Throwable) {
            return null;
        }
    }

    private function recordEvent(
        int $organizationId,
        int $activityId,
        ?int $actorId,
        string $eventType,
        ?int $fromDepartmentId,
        ?int $toDepartmentId,
        ?string $fromStatus,
        ?string $toStatus,
        string $summary,
        ?string $details = null
    ): int|false {
        if (! $this->db->tableExists('activity_events')) {
            return false;
        }

        $inserted = $this->db->table('activity_events')->insert([
            'organization_id'    => $organizationId,
            'activity_id'        => $activityId,
            'actor_id'           => $actorId,
            'event_type'         => $eventType,
            'from_department_id' => $fromDepartmentId,
            'to_department_id'   => $toDepartmentId,
            'from_status'        => $fromStatus,
            'to_status'          => $toStatus,
            'summary'            => substr($summary, 0, 255),
            'details'            => $details,
            'created_at'         => date('Y-m-d H:i:s'),
        ]);

        return $inserted ? (int) $this->db->insertID() : false;
    }
}
