<?php

namespace App\Models;

use App\Libraries\CommunicationService;
use CodeIgniter\Model;

class Announcement extends Model
{
    public const AUDIENCES = [
        'all'        => 'Entire Organization',
        'department' => 'Specific Department',
        'branch'     => 'Specific Branch',
    ];
    public const PRIORITIES = [
        'normal'    => 'Normal',
        'important' => 'Important',
        'critical'  => 'Critical',
    ];
    public const STATUSES = ['scheduled', 'published', 'archived'];

    protected $table            = 'announcements';
    protected $primaryKey       = 'announcement_id';
    protected $useAutoIncrement = true;
    protected $allowedFields    = [
        'organization_id',
        'title',
        'body',
        'audience_type',
        'audience_id',
        'priority',
        'requires_acknowledgement',
        'is_pinned',
        'send_email',
        'status',
        'publish_at',
        'expires_at',
        'notified_at',
        'created_by',
        'created_at',
        'updated_at',
    ];

    public function publish(array $data): false|int
    {
        $organizationId = (int) ($data['organization_id'] ?? 0);
        $createdBy      = (int) ($data['created_by'] ?? 0);
        $title          = trim((string) ($data['title'] ?? ''));
        $body           = trim((string) ($data['body'] ?? ''));
        $audienceType   = (string) ($data['audience_type'] ?? 'all');
        $audienceId     = ! empty($data['audience_id']) ? (int) $data['audience_id'] : null;

        if ($organizationId <= 0 || $createdBy <= 0 || $title === '' || $body === '' || ! array_key_exists($audienceType, self::AUDIENCES)) {
            return false;
        }
        if ($audienceType !== 'all' && $audienceId === null) {
            return false;
        }
        if ($audienceType === 'all') {
            $audienceId = null;
        }

        $now       = date('Y-m-d H:i:s');
        $publishAt = $this->normalizeDateTime($data['publish_at'] ?? null) ?? $now;
        $expiresAt = $this->normalizeDateTime($data['expires_at'] ?? null);
        if ($expiresAt !== null && $expiresAt <= $publishAt) {
            return false;
        }

        $priority = array_key_exists((string) ($data['priority'] ?? ''), self::PRIORITIES) ? (string) $data['priority'] : 'normal';
        $status   = $publishAt <= $now ? 'published' : 'scheduled';

        if (! $this->insert([
            'organization_id'          => $organizationId,
            'title'                    => mb_substr($title, 0, 200),
            'body'                     => $body,
            'audience_type'            => $audienceType,
            'audience_id'              => $audienceId,
            'priority'                 => $priority,
            'requires_acknowledgement' => ! empty($data['requires_acknowledgement']) ? 1 : 0,
            'is_pinned'                => ! empty($data['is_pinned']) ? 1 : 0,
            'send_email'               => ! empty($data['send_email']) ? 1 : 0,
            'status'                   => $status,
            'publish_at'               => $publishAt,
            'expires_at'               => $expiresAt,
            'created_by'               => $createdBy,
            'created_at'               => $now,
            'updated_at'               => $now,
        ])) {
            return false;
        }

        $announcementId = (int) $this->getInsertID();
        if ($status === 'published') {
            $this->fanOut($organizationId, $announcementId);
        }

        return $announcementId;
    }

    public function releaseScheduled(int $organizationId): int
    {
        $due = $this->asArray()
            ->where('organization_id', $organizationId)
            ->where('status', 'scheduled')
            ->where('publish_at <=', date('Y-m-d H:i:s'))
            ->findAll();

        foreach ($due as $announcement) {
            $this->update((int) $announcement['announcement_id'], ['status' => 'published', 'updated_at' => date('Y-m-d H:i:s')]);
            $this->fanOut($organizationId, (int) $announcement['announcement_id']);
        }

        return count($due);
    }

    public function fanOut(int $organizationId, int $announcementId): int
    {
        $announcement = $this->findForOrganization($organizationId, $announcementId);
        if ($announcement === null || $announcement['status'] !== 'published' || $announcement['notified_at'] !== null) {
            return 0;
        }

        $audience = $this->getAudiencePersonIds($organizationId, (string) $announcement['audience_type'], $announcement['audience_id'] !== null ? (int) $announcement['audience_id'] : null);
        $service  = new CommunicationService($this->db);
        $type     = match ($announcement['priority']) {
            'critical'  => 'danger',
            'important' => 'warning',
            default     => 'info',
        };
        $link        = 'communications/section/announcements?announcement_id=' . $announcementId;
        $preview     = mb_strimwidth(strip_tags((string) $announcement['body']), 0, 180, '...');
        $titlePrefix = (int) $announcement['requires_acknowledgement'] === 1 ? 'Action required: ' : 'Announcement: ';
        $authorId    = (int) $announcement['created_by'];

        $notified = $service->notifyMany($organizationId, $audience, $authorId, 'announcements', $titlePrefix . $announcement['title'], $preview, $type, $link, 'announcement', $announcementId);

        if ((int) $announcement['send_email'] === 1) {
            $prefs = [];

            foreach ($audience as $personId) {
                if ($personId === $authorId) {
                    continue;
                }
                $prefs[$personId] = $service->getPreferences($organizationId, $personId)['announcements']['email'];
                if (! $prefs[$personId]) {
                    $body = '<h3>' . esc($announcement['title']) . '</h3><div>' . nl2br(esc((string) $announcement['body'])) . '</div>';
                    $service->queueEmail($organizationId, $personId, null, $titlePrefix . $announcement['title'], $body, 'announcement', $announcementId);
                }
            }
        }

        $this->update($announcementId, ['notified_at' => date('Y-m-d H:i:s')]);

        return count($notified);
    }

    public function getAudiencePersonIds(int $organizationId, string $audienceType, ?int $audienceId): array
    {
        if ($audienceType === 'all' || $audienceId === null) {
            $rows = $this->db->table('employees')
                ->select('person_id')
                ->where('organization_id', $organizationId)
                ->where('deleted', 0)
                ->get()
                ->getResultArray();

            return array_values(array_unique(array_map('intval', array_column($rows, 'person_id'))));
        }

        $ids    = [];
        $column = $audienceType === 'branch' ? 'branch_id' : 'department_id';
        if ($this->db->tableExists('employee_assignments') && $this->db->fieldExists($column, 'employee_assignments')) {
            $builder = $this->db->table('employee_assignments')
                ->select('employee_id')
                ->where('organization_id', $organizationId)
                ->where($column, $audienceId);
            if ($this->db->fieldExists('status', 'employee_assignments')) {
                $builder->where('status', 'active');
            }
            $ids = array_map('intval', array_column($builder->get()->getResultArray(), 'employee_id'));
        }

        if ($audienceType === 'department') {
            $head = $this->db->table('departments')
                ->select('head_employee_id')
                ->where('organization_id', $organizationId)
                ->where('department_id', $audienceId)
                ->get()
                ->getRowArray();
            if (! empty($head['head_employee_id'])) {
                $ids[] = (int) $head['head_employee_id'];
            }
        }

        return array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id > 0)));
    }

    public function getVisibleForPerson(int $organizationId, int $personId): array
    {
        if (! $this->db->tableExists('announcements')) {
            return [];
        }

        $now                         = date('Y-m-d H:i:s');
        [$departmentIds, $branchIds] = $this->getPersonScopes($organizationId, $personId);

        $builder = $this->db->table('announcements')
            ->select('announcements.*, announcement_reads.read_at, announcement_reads.acknowledged_at, people.first_name AS author_first_name, people.last_name AS author_last_name')
            ->join('announcement_reads', 'announcement_reads.announcement_id = announcements.announcement_id AND announcement_reads.person_id = ' . (int) $personId, 'left')
            ->join('people', 'people.person_id = announcements.created_by', 'left')
            ->where('announcements.organization_id', $organizationId)
            ->where('announcements.status', 'published')
            ->where('announcements.publish_at <=', $now)
            ->groupStart()
            ->where('announcements.expires_at IS NULL', null, false)
            ->orWhere('announcements.expires_at >', $now)
            ->groupEnd()
            ->groupStart()
            ->where('announcements.audience_type', 'all')
            ->orWhere('announcements.created_by', $personId);

        if ($departmentIds !== []) {
            $builder->orGroupStart()
                ->where('announcements.audience_type', 'department')
                ->whereIn('announcements.audience_id', $departmentIds)
                ->groupEnd();
        }
        if ($branchIds !== []) {
            $builder->orGroupStart()
                ->where('announcements.audience_type', 'branch')
                ->whereIn('announcements.audience_id', $branchIds)
                ->groupEnd();
        }

        $rows = $builder->groupEnd()
            ->orderBy('announcements.is_pinned', 'DESC')
            ->orderBy("FIELD(announcements.priority, 'critical', 'important', 'normal')", 'ASC', false)
            ->orderBy('announcements.publish_at', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($rows as &$row) {
            $row['needs_acknowledgement'] = (int) $row['requires_acknowledgement'] === 1 && $row['acknowledged_at'] === null && (int) $row['created_by'] !== $personId;
        }
        unset($row);

        return $rows;
    }

    public function isVisibleTo(int $organizationId, int $announcementId, int $personId): bool
    {
        foreach ($this->getVisibleForPerson($organizationId, $personId) as $row) {
            if ((int) $row['announcement_id'] === $announcementId) {
                return true;
            }
        }

        return false;
    }

    public function markRead(int $organizationId, int $announcementId, int $personId): bool
    {
        if (! $this->isVisibleTo($organizationId, $announcementId, $personId)) {
            return false;
        }

        $existing = $this->getReadRow($announcementId, $personId);
        if ($existing === null) {
            return $this->db->table('announcement_reads')->insert([
                'organization_id' => $organizationId,
                'announcement_id' => $announcementId,
                'person_id'       => $personId,
                'read_at'         => date('Y-m-d H:i:s'),
            ]);
        }

        if ($existing['read_at'] === null) {
            return $this->db->table('announcement_reads')->where('read_id', $existing['read_id'])->update(['read_at' => date('Y-m-d H:i:s')]);
        }

        return true;
    }

    public function acknowledge(int $organizationId, int $announcementId, int $personId): bool
    {
        if (! $this->markRead($organizationId, $announcementId, $personId)) {
            return false;
        }

        $existing = $this->getReadRow($announcementId, $personId);
        if ($existing === null) {
            return false;
        }
        if ($existing['acknowledged_at'] !== null) {
            return true;
        }

        return $this->db->table('announcement_reads')
            ->where('read_id', $existing['read_id'])
            ->update(['acknowledged_at' => date('Y-m-d H:i:s')]);
    }

    public function getStats(int $organizationId, int $announcementId): array
    {
        $announcement = $this->findForOrganization($organizationId, $announcementId);
        if ($announcement === null) {
            return ['audience' => 0, 'read' => 0, 'acknowledged' => 0];
        }

        $audience = $this->getAudiencePersonIds($organizationId, (string) $announcement['audience_type'], $announcement['audience_id'] !== null ? (int) $announcement['audience_id'] : null);

        $read = $this->db->table('announcement_reads')
            ->where('announcement_id', $announcementId)
            ->where('read_at IS NOT NULL', null, false)
            ->countAllResults();
        $acknowledged = $this->db->table('announcement_reads')
            ->where('announcement_id', $announcementId)
            ->where('acknowledged_at IS NOT NULL', null, false)
            ->countAllResults();

        return ['audience' => count($audience), 'read' => $read, 'acknowledged' => $acknowledged];
    }

    public function getManageList(int $organizationId): array
    {
        if (! $this->db->tableExists('announcements')) {
            return [];
        }

        $rows = $this->db->table('announcements')
            ->select('announcements.*, people.first_name AS author_first_name, people.last_name AS author_last_name, departments.name AS department_name, branches.name AS branch_name')
            ->join('people', 'people.person_id = announcements.created_by', 'left')
            ->join('departments', "departments.department_id = announcements.audience_id AND announcements.audience_type = 'department'", 'left')
            ->join('branches', "branches.branch_id = announcements.audience_id AND announcements.audience_type = 'branch'", 'left')
            ->where('announcements.organization_id', $organizationId)
            ->orderBy('announcements.announcement_id', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($rows as &$row) {
            $row['stats'] = $this->getStats($organizationId, (int) $row['announcement_id']);
        }
        unset($row);

        return $rows;
    }

    public function archive(int $organizationId, int $announcementId, int $actorId): bool
    {
        $announcement = $this->findForOrganization($organizationId, $announcementId);
        if ($announcement === null || (int) $announcement['created_by'] !== $actorId || $announcement['status'] === 'archived') {
            return false;
        }

        return $this->update($announcementId, ['status' => 'archived', 'is_pinned' => 0, 'updated_at' => date('Y-m-d H:i:s')]);
    }

    public function getUnreadCount(int $organizationId, int $personId): int
    {
        return count(array_filter(
            $this->getVisibleForPerson($organizationId, $personId),
            static fn (array $row): bool => $row['read_at'] === null && (int) $row['created_by'] !== $personId,
        ));
    }

    private function getPersonScopes(int $organizationId, int $personId): array
    {
        $departmentIds = [];
        $branchIds     = [];

        if ($this->db->tableExists('employee_assignments')) {
            $builder = $this->db->table('employee_assignments')
                ->where('organization_id', $organizationId)
                ->where('employee_id', $personId);
            if ($this->db->fieldExists('status', 'employee_assignments')) {
                $builder->where('status', 'active');
            }

            foreach ($builder->get()->getResultArray() as $assignment) {
                if (! empty($assignment['department_id'])) {
                    $departmentIds[] = (int) $assignment['department_id'];
                }
                if (! empty($assignment['branch_id'])) {
                    $branchIds[] = (int) $assignment['branch_id'];
                }
            }
        }

        $headed = $this->db->table('departments')
            ->select('department_id')
            ->where('organization_id', $organizationId)
            ->where('head_employee_id', $personId)
            ->get()
            ->getResultArray();
        $departmentIds = array_merge($departmentIds, array_map('intval', array_column($headed, 'department_id')));

        return [array_values(array_unique($departmentIds)), array_values(array_unique($branchIds))];
    }

    private function getReadRow(int $announcementId, int $personId): ?array
    {
        return $this->db->table('announcement_reads')
            ->where('announcement_id', $announcementId)
            ->where('person_id', $personId)
            ->get()
            ->getRowArray();
    }

    private function findForOrganization(int $organizationId, int $announcementId): ?array
    {
        return $this->asArray()
            ->where('organization_id', $organizationId)
            ->where('announcement_id', $announcementId)
            ->first();
    }

    private function normalizeDateTime(mixed $value): ?string
    {
        $raw = trim((string) ($value ?? ''));
        if ($raw === '') {
            return null;
        }

        $timestamp = strtotime(str_replace('T', ' ', $raw));

        return $timestamp === false ? null : date('Y-m-d H:i:s', $timestamp);
    }
}
