<?php

namespace App\Models;

use App\Libraries\CommunicationService;
use CodeIgniter\Model;

class Task extends Model
{
    public const VALID_PRIORITIES = ['low', 'normal', 'high', 'urgent'];
    public const VALID_STATUSES = ['open', 'in_progress', 'pending_verification', 'completed', 'cancelled'];

    protected $table = 'tasks';
    protected $primaryKey = 'task_id';
    protected $useAutoIncrement = true;
    protected $allowedFields = [
        'organization_id',
        'task_number',
        'source_type',
        'source_id',
        'title',
        'description',
        'assigned_to',
        'department_id',
        'priority',
        'progress_percent',
        'due_date',
        'status',
        'created_by',
        'verified_by',
        'verified_at',
        'completed_at',
        'created_at',
        'updated_at',
    ];

    public function createTask(array $data): int|false
    {
        $now = date('Y-m-d H:i:s');
        $organizationId = (int) ($data['organization_id'] ?? 1);
        $priority = (string) ($data['priority'] ?? 'normal');

        $data['organization_id'] = $organizationId;
        $data['priority'] = in_array($priority, self::VALID_PRIORITIES, true) ? $priority : 'normal';
        $data['status'] = in_array((string) ($data['status'] ?? 'open'), self::VALID_STATUSES, true) ? ($data['status'] ?? 'open') : 'open';
        $data['progress_percent'] = max(0, min(100, (int) ($data['progress_percent'] ?? 0)));
        $data['created_at'] = $data['created_at'] ?? $now;
        $data['updated_at'] = $now;

        if (! $this->insert($data)) {
            return false;
        }

        $taskId = (int) $this->getInsertID();
        if (empty($data['task_number']) && $this->db->fieldExists('task_number', $this->table)) {
            $taskNumber = sprintf('TSK-%s-%04d', date('Y'), $taskId);
            $this->update($taskId, ['task_number' => $taskNumber]);
        }

        return $taskId;
    }

    public function getFiltered(int $organizationId, array $filters = []): array
    {
        $builder = $this->db->table($this->table)
            ->select('tasks.*, assignee.first_name AS assignee_first_name, assignee.last_name AS assignee_last_name, creator.first_name AS creator_first_name, creator.last_name AS creator_last_name, verifier.first_name AS verifier_first_name, verifier.last_name AS verifier_last_name, departments.name AS department_name')
            ->join('people AS assignee', 'assignee.person_id = tasks.assigned_to', 'left')
            ->join('people AS creator', 'creator.person_id = tasks.created_by', 'left')
            ->join('people AS verifier', 'verifier.person_id = tasks.verified_by', 'left')
            ->join('departments', 'departments.department_id = tasks.department_id', 'left')
            ->where('tasks.organization_id', $organizationId);

        if (! empty($filters['assigned_to'])) {
            $builder->where('tasks.assigned_to', (int) $filters['assigned_to']);
        }
        if (! empty($filters['department_id'])) {
            $builder->where('tasks.department_id', (int) $filters['department_id']);
        }
        if (! empty($filters['status'])) {
            $builder->where('tasks.status', (string) $filters['status']);
        }
        if (! empty($filters['priority'])) {
            $builder->where('tasks.priority', (string) $filters['priority']);
        }
        if (! empty($filters['overdue'])) {
            $builder->where('tasks.due_date IS NOT NULL', null, false)
                ->where('tasks.due_date <', date('Y-m-d H:i:s'))
                ->whereNotIn('tasks.status', ['completed', 'cancelled']);
        }
        if (! empty($filters['search'])) {
            $term = trim((string) $filters['search']);
            $builder->groupStart()
                ->like('tasks.title', $term)
                ->orLike('tasks.task_number', $term)
                ->orLike('tasks.description', $term)
                ->groupEnd();
        }

        $rows = $builder->orderBy('tasks.task_id', 'DESC')->get()->getResultArray();
        $now = date('Y-m-d H:i:s');

        foreach ($rows as &$row) {
            $row['is_overdue'] = ! empty($row['due_date'])
                && $row['due_date'] < $now
                && ! in_array($row['status'], ['completed', 'cancelled'], true);
        }
        unset($row);

        return $rows;
    }

    public function getOverdueTasks(int $organizationId, ?int $employeeId = null): array
    {
        $filters = ['overdue' => true];
        if ($employeeId !== null) {
            $filters['assigned_to'] = $employeeId;
        }

        return $this->getFiltered($organizationId, $filters);
    }

    public function getCounts(int $organizationId): array
    {
        $rows = $this->getFiltered($organizationId);
        $counts = [
            'total'                => count($rows),
            'open'                 => 0,
            'in_progress'          => 0,
            'pending_verification' => 0,
            'completed'            => 0,
            'overdue'              => 0,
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

    public function getTaskDetails(int $organizationId, int $taskId): ?array
    {
        $rows = $this->getFiltered($organizationId);
        $task = null;
        foreach ($rows as $row) {
            if ((int) $row['task_id'] === $taskId) {
                $task = $row;
                break;
            }
        }

        if ($task === null) {
            return null;
        }

        $task['comments'] = $this->db->tableExists('task_comments')
            ? $this->db->table('task_comments')
                ->select('task_comments.*, people.first_name, people.last_name')
                ->join('people', 'people.person_id = task_comments.author_id', 'left')
                ->where('task_comments.organization_id', $organizationId)
                ->where('task_comments.task_id', $taskId)
                ->orderBy('task_comments.comment_id', 'ASC')
                ->get()
                ->getResultArray()
            : [];

        $task['documents'] = $this->db->tableExists('documents')
            ? model(Document::class)->getForEntity($organizationId, 'task', $taskId)
            : [];

        return $task;
    }

    public function updateProgress(int $organizationId, int $taskId, string $status, int $progressPercent, int $actorId): bool
    {
        if (! in_array($status, ['open', 'in_progress', 'pending_verification', 'cancelled'], true)) {
            return false;
        }

        $task = $this->asArray()->where('organization_id', $organizationId)->find($taskId);
        if ($task === null || $task['status'] === 'completed') {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $update = [
            'status'           => $status,
            'progress_percent' => $status === 'pending_verification' ? 100 : max(0, min(100, $progressPercent)),
            'updated_at'       => $now,
        ];

        if ($status === 'pending_verification') {
            $update['completed_at'] = $now;
        }

        $saved = $this->update($taskId, $update);
        if ($saved) {
            $this->addComment($organizationId, $taskId, $actorId, "Updated status to {$status} ({$update['progress_percent']}%).");
        }

        return $saved;
    }

    public function reassign(int $organizationId, int $taskId, ?int $assignedTo, ?int $departmentId, int $actorId, ?string $note = null): bool
    {
        $task = $this->asArray()->where('organization_id', $organizationId)->find($taskId);
        if ($task === null || $task['status'] === 'completed') {
            return false;
        }

        if (($assignedTo === null || $assignedTo <= 0) && ($departmentId === null || $departmentId <= 0)) {
            return false;
        }

        $saved = $this->update($taskId, [
            'assigned_to'   => $assignedTo > 0 ? $assignedTo : null,
            'department_id' => $departmentId > 0 ? $departmentId : null,
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        if ($saved) {
            $msg = 'Task reassigned.';
            if ($note !== null && trim($note) !== '') {
                $msg .= ' Note: ' . trim($note);
            }
            $this->addComment($organizationId, $taskId, $actorId, $msg);
        }

        return $saved;
    }

    public function verifyWork(int $organizationId, int $taskId, int $verifierId, bool $approved, ?string $comment = null): bool
    {
        $task = $this->asArray()->where('organization_id', $organizationId)->find($taskId);
        if ($task === null || $task['status'] === 'completed') {
            return false;
        }

        if (! empty($task['assigned_to']) && (int) $task['assigned_to'] === $verifierId) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        if ($approved) {
            $saved = $this->update($taskId, [
                'status'           => 'completed',
                'progress_percent' => 100,
                'verified_by'      => $verifierId,
                'verified_at'      => $now,
                'completed_at'     => $task['completed_at'] ?? $now,
                'updated_at'       => $now,
            ]);
            if ($saved) {
                $this->addComment($organizationId, $taskId, $verifierId, 'Work verified and marked completed.' . ($comment ? ' ' . $comment : ''));
            }

            return $saved;
        }

        $saved = $this->update($taskId, [
            'status'           => 'in_progress',
            'progress_percent' => 75,
            'verified_by'      => null,
            'verified_at'      => null,
            'updated_at'       => $now,
        ]);
        if ($saved) {
            $this->addComment($organizationId, $taskId, $verifierId, 'Verification rejected; returned for rework.' . ($comment ? ' Reason: ' . $comment : ''));
        }

        return $saved;
    }

    public function addComment(int $organizationId, int $taskId, int $authorId, string $comment): int|false
    {
        $text = trim($comment);
        if ($text === '' || ! $this->db->tableExists('task_comments')) {
            return false;
        }

        $inserted = $this->db->table('task_comments')->insert([
            'organization_id' => $organizationId,
            'task_id'         => $taskId,
            'author_id'       => $authorId,
            'comment'         => $text,
            'created_at'      => date('Y-m-d H:i:s'),
        ]);

        if (! $inserted) {
            return false;
        }

        $commentId = (int) $this->db->insertID();
        (new CommunicationService($this->db))->notifyCommentStakeholders($organizationId, 'task', $taskId, $authorId, $text);

        return $commentId;
    }
}
