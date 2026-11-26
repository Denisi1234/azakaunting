<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use Config\OSPOS;
use Throwable;

class CommunicationService
{
    public const CATEGORIES = [
        'messages'      => 'Direct, Group & Department Messages',
        'announcements' => 'Company Announcements',
        'meetings'      => 'Meeting Invitations & Updates',
        'visitors'      => 'Reception & Visitor Alerts',
        'crm'           => 'CRM Follow-Ups & Leads',
        'service_desk'  => 'Customer Service, Tickets & Escalations',
        'tasks'         => 'Task Comments & Mentions',
        'requests'      => 'Request Comments & Mentions',
        'activities'    => 'Activity Comments & Mentions',
        'workflows'     => 'Approvals & Workflows',
        'system'        => 'System Notices',
    ];

    private const EMAIL_DEFAULT_ON = ['announcements', 'meetings', 'visitors', 'crm', 'service_desk'];

    private const COMMENT_SOURCES = [
        'task' => [
            'table'         => 'tasks',
            'key'           => 'task_id',
            'stakeholders'  => ['assigned_to', 'created_by', 'verified_by'],
            'label'         => 'task_number',
            'comment_table' => 'task_comments',
            'comment_key'   => 'task_id',
            'category'      => 'tasks',
            'link'          => 'tasks?task_id=',
        ],
        'universal_request' => [
            'table'         => 'universal_requests',
            'key'           => 'request_id',
            'stakeholders'  => ['requester_id'],
            'label'         => 'reference',
            'comment_table' => 'request_comments',
            'comment_key'   => 'request_id',
            'category'      => 'requests',
            'link'          => 'universal_requests?request_id=',
        ],
        'activity' => [
            'table'         => 'activities',
            'key'           => 'activity_id',
            'stakeholders'  => ['owner_employee_id', 'created_by'],
            'label'         => 'reference',
            'comment_table' => null,
            'comment_key'   => null,
            'category'      => 'activities',
            'link'          => 'activities?activity_id=',
        ],
    ];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    public function notify(
        int $organizationId,
        int $personId,
        string $category,
        string $title,
        string $message,
        string $type = 'info',
        ?string $link = null,
        ?string $sourceType = null,
        ?int $sourceId = null,
        bool $sendEmail = true,
        ?string $emailBodyHtml = null
    ): bool {
        if ($personId <= 0) {
            return false;
        }

        $category = array_key_exists($category, self::CATEGORIES) ? $category : 'system';
        $prefs = $this->getPreferences($organizationId, $personId)[$category];
        $delivered = false;

        if ($prefs['in_app'] && $this->db->tableExists('notifications')) {
            $row = [
                'person_id'  => $personId,
                'title'      => mb_substr($title, 0, 255),
                'message'    => $message,
                'type'       => $type,
                'link'       => $link,
                'is_read'    => 0,
                'created_at' => date('Y-m-d H:i:s'),
                'deleted'    => 0,
            ];
            $optional = [
                'organization_id' => $organizationId,
                'category'        => $category,
                'source_type'     => $sourceType,
                'source_id'       => $sourceId,
            ];
            foreach ($optional as $column => $value) {
                if ($this->db->fieldExists($column, 'notifications')) {
                    $row[$column] = $value;
                }
            }
            $delivered = $this->db->table('notifications')->insert($row);
        }

        if ($sendEmail && $prefs['email']) {
            $body = $emailBodyHtml;
            if ($body === null) {
                $body = '<p>' . esc($message) . '</p>';
                if ($link !== null && $link !== '') {
                    helper('url');
                    $body .= '<p><a href="' . esc(site_url($link), 'attr') . '">Open in Aza Akaunting</a></p>';
                }
            }
            $delivered = $this->queueEmail($organizationId, $personId, null, $title, $body, $sourceType, $sourceId) !== false || $delivered;
        }

        return $delivered;
    }

    public function notifyMany(
        int $organizationId,
        array $personIds,
        ?int $excludePersonId,
        string $category,
        string $title,
        string $message,
        string $type = 'info',
        ?string $link = null,
        ?string $sourceType = null,
        ?int $sourceId = null,
        bool $sendEmail = true,
        ?string $emailBodyHtml = null
    ): array {
        $notified = [];
        foreach (array_unique(array_map('intval', $personIds)) as $personId) {
            if ($personId <= 0 || $personId === $excludePersonId) {
                continue;
            }
            if ($this->notify($organizationId, $personId, $category, $title, $message, $type, $link, $sourceType, $sourceId, $sendEmail, $emailBodyHtml)) {
                $notified[] = $personId;
            }
        }

        return $notified;
    }

    public function getPreferences(int $organizationId, int $personId): array
    {
        $prefs = [];
        foreach (array_keys(self::CATEGORIES) as $category) {
            $prefs[$category] = [
                'in_app' => true,
                'email'  => in_array($category, self::EMAIL_DEFAULT_ON, true),
            ];
        }

        if (! $this->db->tableExists('notification_preferences')) {
            return $prefs;
        }

        $rows = $this->db->table('notification_preferences')
            ->where('organization_id', $organizationId)
            ->where('person_id', $personId)
            ->get()
            ->getResultArray();

        foreach ($rows as $row) {
            if (isset($prefs[$row['category']])) {
                $prefs[$row['category']] = [
                    'in_app' => (int) $row['in_app'] === 1,
                    'email'  => (int) $row['email'] === 1,
                ];
            }
        }

        return $prefs;
    }

    public function savePreferences(int $organizationId, int $personId, array $preferences): bool
    {
        if (! $this->db->tableExists('notification_preferences') || $personId <= 0) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        foreach (array_keys(self::CATEGORIES) as $category) {
            $inApp = ! empty($preferences[$category]['in_app']) ? 1 : 0;
            $email = ! empty($preferences[$category]['email']) ? 1 : 0;

            $existing = $this->db->table('notification_preferences')
                ->where('organization_id', $organizationId)
                ->where('person_id', $personId)
                ->where('category', $category)
                ->get()
                ->getRowArray();

            if ($existing !== null) {
                $this->db->table('notification_preferences')
                    ->where('preference_id', $existing['preference_id'])
                    ->update(['in_app' => $inApp, 'email' => $email, 'updated_at' => $now]);
            } else {
                $this->db->table('notification_preferences')->insert([
                    'organization_id' => $organizationId,
                    'person_id'       => $personId,
                    'category'        => $category,
                    'in_app'          => $inApp,
                    'email'           => $email,
                    'updated_at'      => $now,
                ]);
            }
        }

        return true;
    }

    public function queueEmail(
        int $organizationId,
        ?int $personId,
        ?string $toEmail,
        string $subject,
        string $bodyHtml,
        ?string $sourceType = null,
        ?int $sourceId = null
    ): int|false {
        if (! $this->db->tableExists('email_outbox')) {
            return false;
        }

        $email = $toEmail !== null ? trim($toEmail) : '';
        if ($email === '' && $personId !== null && $personId > 0) {
            $person = $this->db->table('people')->select('email')->where('person_id', $personId)->get()->getRowArray();
            $email = trim((string) ($person['email'] ?? ''));
        }

        $isValid = $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;

        $inserted = $this->db->table('email_outbox')->insert([
            'organization_id' => $organizationId,
            'to_person_id'    => $personId,
            'to_email'        => $isValid ? $email : null,
            'subject'         => mb_substr($subject, 0, 255),
            'body_html'       => $bodyHtml,
            'source_type'     => $sourceType,
            'source_id'       => $sourceId,
            'status'          => $isValid ? 'queued' : 'skipped',
            'last_error'      => $isValid ? null : 'Recipient has no valid email address',
            'created_at'      => date('Y-m-d H:i:s'),
        ]);

        return $inserted ? (int) $this->db->insertID() : false;
    }

    public function processOutbox(int $organizationId, int $limit = 25, ?callable $sender = null): array
    {
        $summary = ['sent' => 0, 'failed' => 0];
        if (! $this->db->tableExists('email_outbox')) {
            return $summary;
        }

        $sender ??= static fn (string $to, string $subject, string $body): bool => (new Email_lib())->sendEmail($to, $subject, $body);

        $rows = $this->db->table('email_outbox')
            ->where('organization_id', $organizationId)
            ->whereIn('status', ['queued', 'failed'])
            ->where('attempts <', 3)
            ->orderBy('outbox_id', 'ASC')
            ->limit(max(1, $limit))
            ->get()
            ->getResultArray();

        foreach ($rows as $row) {
            $error = null;
            try {
                $ok = (bool) $sender((string) $row['to_email'], (string) $row['subject'], (string) $row['body_html']);
            } catch (Throwable $e) {
                $ok = false;
                $error = $e->getMessage();
            }

            $this->db->table('email_outbox')
                ->where('outbox_id', $row['outbox_id'])
                ->update([
                    'status'     => $ok ? 'sent' : 'failed',
                    'attempts'   => (int) $row['attempts'] + 1,
                    'last_error' => $ok ? null : mb_substr($error ?? 'Mail transport rejected the message', 0, 255),
                    'sent_at'    => $ok ? date('Y-m-d H:i:s') : null,
                ]);

            $summary[$ok ? 'sent' : 'failed']++;
        }

        return $summary;
    }

    public function getOutbox(int $organizationId, int $limit = 50): array
    {
        if (! $this->db->tableExists('email_outbox')) {
            return [];
        }

        return $this->db->table('email_outbox')
            ->select('email_outbox.*, people.first_name, people.last_name')
            ->join('people', 'people.person_id = email_outbox.to_person_id', 'left')
            ->where('email_outbox.organization_id', $organizationId)
            ->orderBy('email_outbox.outbox_id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    public function getOutboxCounts(int $organizationId): array
    {
        $counts = ['queued' => 0, 'sent' => 0, 'failed' => 0, 'skipped' => 0];
        if (! $this->db->tableExists('email_outbox')) {
            return $counts;
        }

        $rows = $this->db->table('email_outbox')
            ->select('status, COUNT(*) AS total')
            ->where('organization_id', $organizationId)
            ->groupBy('status')
            ->get()
            ->getResultArray();

        foreach ($rows as $row) {
            $counts[$row['status']] = (int) $row['total'];
        }

        return $counts;
    }

    public function getEmailIntegrationStatus(int $organizationId): array
    {
        $settings = config(OSPOS::class)->settings ?? [];
        $orgEmail = '';
        $orgName = (string) ($settings['company'] ?? '');

        if ($this->db->tableExists('organizations')) {
            $org = $this->db->table('organizations')->select('name, email')->where('organization_id', $organizationId)->get()->getRowArray();
            if ($org !== null) {
                $orgName = (string) ($org['name'] ?: $orgName);
                $orgEmail = (string) ($org['email'] ?: $orgEmail);
            }
        }

        $protocol = (string) ($settings['protocol'] ?? 'mail');
        $smtpHost = trim((string) ($settings['smtp_host'] ?? ''));
        $smtpUser = trim((string) ($settings['smtp_user'] ?? ''));
        $fromEmail = $orgEmail !== '' ? $orgEmail : trim((string) ($settings['email'] ?? ''));

        return [
            'protocol'        => $protocol,
            'smtp_host'       => $smtpHost,
            'smtp_port'       => (int) (! empty($settings['smtp_port']) ? $settings['smtp_port'] : 465),
            'smtp_crypto'     => (string) ($settings['smtp_crypto'] ?? 'ssl'),
            'from_email'      => $fromEmail,
            'from_name'       => $orgName,
            'smtp_configured' => $protocol !== 'smtp' || ($smtpHost !== '' && $smtpUser !== '' && ! empty($settings['smtp_pass'])),
        ];
    }

    public function resolveMentions(int $organizationId, string $text): array
    {
        if (! preg_match_all('/(?<![\w@])@([A-Za-z0-9_][A-Za-z0-9_.\-]*[A-Za-z0-9_])/', $text, $matches)) {
            return [];
        }

        $handles = array_unique(array_map('strtolower', $matches[1]));
        $handleLookup = array_flip($handles);
        $personIds = [];

        $employees = $this->db->table('employees')
            ->select('employees.person_id, employees.username, people.first_name, people.last_name')
            ->join('people', 'people.person_id = employees.person_id')
            ->where('employees.deleted', 0)
            ->where('employees.organization_id', $organizationId)
            ->get()
            ->getResultArray();

        foreach ($employees as $employee) {
            $username = strtolower((string) ($employee['username'] ?? ''));
            $full = strtolower(str_replace(' ', '', trim($employee['first_name'] . '.' . $employee['last_name'])));
            if (($username !== '' && isset($handleLookup[$username])) || ($full !== '.' && isset($handleLookup[$full]))) {
                $personIds[] = (int) $employee['person_id'];
            }
        }

        if ($this->db->tableExists('user_accounts')) {
            $accounts = $this->db->table('user_accounts')
                ->select('person_id, username')
                ->where('organization_id', $organizationId)
                ->where('status', 'active')
                ->where('person_id IS NOT NULL', null, false)
                ->get()
                ->getResultArray();
            foreach ($accounts as $account) {
                $username = strtolower((string) ($account['username'] ?? ''));
                if ($username !== '' && isset($handleLookup[$username])) {
                    $personIds[] = (int) $account['person_id'];
                }
            }
        }

        $people = $this->db->table('people')
            ->select('person_id, first_name, last_name')
            ->where('organization_id', $organizationId)
            ->get()
            ->getResultArray();
        foreach ($people as $person) {
            $full = strtolower(str_replace(' ', '', trim($person['first_name'] . '.' . $person['last_name'])));
            if ($full !== '.' && isset($handleLookup[$full])) {
                $personIds[] = (int) $person['person_id'];
            }
        }

        return array_values(array_unique(array_filter($personIds, static fn (int $id): bool => $id > 0)));
    }

    public function notifyCommentStakeholders(int $organizationId, string $entityType, int $entityId, int $authorId, string $comment): array
    {
        $source = self::COMMENT_SOURCES[$entityType] ?? null;
        if ($source === null || ! $this->db->tableExists($source['table'])) {
            return ['stakeholders' => [], 'mentioned' => []];
        }

        $entity = $this->db->table($source['table'])
            ->where('organization_id', $organizationId)
            ->where($source['key'], $entityId)
            ->get()
            ->getRowArray();

        if ($entity === null) {
            return ['stakeholders' => [], 'mentioned' => []];
        }

        $stakeholders = [];
        foreach ($source['stakeholders'] as $column) {
            if (! empty($entity[$column])) {
                $stakeholders[] = (int) $entity[$column];
            }
        }

        if ($source['comment_table'] !== null && $this->db->tableExists($source['comment_table'])) {
            $previousAuthors = $this->db->table($source['comment_table'])
                ->select('author_id')
                ->distinct()
                ->where('organization_id', $organizationId)
                ->where($source['comment_key'], $entityId)
                ->get()
                ->getResultArray();
            $stakeholders = array_merge($stakeholders, array_map('intval', array_column($previousAuthors, 'author_id')));
        } elseif ($entityType === 'activity' && $this->db->tableExists('activity_events')) {
            $previousAuthors = $this->db->table('activity_events')
                ->select('actor_id')
                ->distinct()
                ->where('organization_id', $organizationId)
                ->where('activity_id', $entityId)
                ->where('event_type', 'comment')
                ->where('actor_id IS NOT NULL', null, false)
                ->get()
                ->getResultArray();
            $stakeholders = array_merge($stakeholders, array_map('intval', array_column($previousAuthors, 'actor_id')));
        }

        $label = (string) ($entity[$source['label']] ?? '') ?: (ucfirst(str_replace('_', ' ', $entityType)) . ' #' . $entityId);
        $entityTitle = (string) ($entity['title'] ?? '');
        $link = $source['link'] . $entityId;
        $authorName = $this->personName($authorId);
        $preview = mb_strimwidth($comment, 0, 160, '...');

        $mentioned = array_diff($this->resolveMentions($organizationId, $comment), [$authorId]);
        $mentionedNotified = $this->notifyMany(
            $organizationId,
            $mentioned,
            $authorId,
            $source['category'],
            sprintf('%s mentioned you on %s', $authorName, $label),
            $preview,
            'warning',
            $link,
            $entityType,
            $entityId
        );

        $stakeholderNotified = $this->notifyMany(
            $organizationId,
            array_diff(array_unique($stakeholders), $mentioned),
            $authorId,
            $source['category'],
            sprintf('New comment on %s%s', $label, $entityTitle !== '' ? ': ' . mb_strimwidth($entityTitle, 0, 60, '...') : ''),
            $authorName . ': ' . $preview,
            'info',
            $link,
            $entityType,
            $entityId
        );

        return ['stakeholders' => $stakeholderNotified, 'mentioned' => $mentionedNotified];
    }

    public function getCommentFeed(int $organizationId, int $personId, int $limit = 50): array
    {
        $feed = [];

        if ($this->db->tableExists('task_comments') && $this->db->tableExists('tasks')) {
            $rows = $this->db->table('task_comments')
                ->select('task_comments.comment, task_comments.created_at, task_comments.author_id, tasks.task_id AS entity_id, tasks.title AS entity_title, tasks.task_number AS entity_label, people.first_name, people.last_name')
                ->join('tasks', 'tasks.task_id = task_comments.task_id')
                ->join('people', 'people.person_id = task_comments.author_id', 'left')
                ->where('task_comments.organization_id', $organizationId)
                ->groupStart()
                    ->where('tasks.assigned_to', $personId)
                    ->orWhere('tasks.created_by', $personId)
                    ->orWhere('task_comments.author_id', $personId)
                ->groupEnd()
                ->orderBy('task_comments.comment_id', 'DESC')
                ->limit($limit)
                ->get()
                ->getResultArray();
            foreach ($rows as $row) {
                $feed[] = $row + ['entity_type' => 'task', 'link' => 'tasks?task_id=' . $row['entity_id']];
            }
        }

        if ($this->db->tableExists('request_comments') && $this->db->tableExists('universal_requests')) {
            $rows = $this->db->table('request_comments')
                ->select('request_comments.comment, request_comments.created_at, request_comments.author_id, universal_requests.request_id AS entity_id, universal_requests.title AS entity_title, universal_requests.reference AS entity_label, people.first_name, people.last_name')
                ->join('universal_requests', 'universal_requests.request_id = request_comments.request_id')
                ->join('people', 'people.person_id = request_comments.author_id', 'left')
                ->where('request_comments.organization_id', $organizationId)
                ->groupStart()
                    ->where('universal_requests.requester_id', $personId)
                    ->orWhere('request_comments.author_id', $personId)
                ->groupEnd()
                ->orderBy('request_comments.comment_id', 'DESC')
                ->limit($limit)
                ->get()
                ->getResultArray();
            foreach ($rows as $row) {
                $feed[] = $row + ['entity_type' => 'universal_request', 'link' => 'universal_requests?request_id=' . $row['entity_id']];
            }
        }

        if ($this->db->tableExists('activity_events') && $this->db->tableExists('activities')) {
            $rows = $this->db->table('activity_events')
                ->select('activity_events.details AS comment, activity_events.created_at, activity_events.actor_id AS author_id, activities.activity_id AS entity_id, activities.title AS entity_title, activities.reference AS entity_label, people.first_name, people.last_name')
                ->join('activities', 'activities.activity_id = activity_events.activity_id')
                ->join('people', 'people.person_id = activity_events.actor_id', 'left')
                ->where('activity_events.organization_id', $organizationId)
                ->where('activity_events.event_type', 'comment')
                ->groupStart()
                    ->where('activities.owner_employee_id', $personId)
                    ->orWhere('activities.created_by', $personId)
                    ->orWhere('activity_events.actor_id', $personId)
                ->groupEnd()
                ->orderBy('activity_events.event_id', 'DESC')
                ->limit($limit)
                ->get()
                ->getResultArray();
            foreach ($rows as $row) {
                $feed[] = $row + ['entity_type' => 'activity', 'link' => 'activities?activity_id=' . $row['entity_id']];
            }
        }

        usort($feed, static fn (array $a, array $b): int => strcmp((string) $b['created_at'], (string) $a['created_at']));

        return array_slice($feed, 0, $limit);
    }

    public function getNotificationCenter(int $organizationId, int $personId, ?string $category = null, bool $unreadOnly = false, int $limit = 100): array
    {
        if (! $this->db->tableExists('notifications')) {
            return [];
        }

        $builder = $this->db->table('notifications')
            ->where('deleted', 0)
            ->groupStart()
                ->where('person_id', $personId)
                ->orWhere('person_id IS NULL', null, false)
            ->groupEnd();

        if ($this->db->fieldExists('organization_id', 'notifications')) {
            $builder->groupStart()
                ->where('organization_id', $organizationId)
                ->orWhere('organization_id IS NULL', null, false)
            ->groupEnd();
        }
        if ($category !== null && $category !== '' && $this->db->fieldExists('category', 'notifications')) {
            $builder->where('category', $category);
        }
        if ($unreadOnly) {
            $builder->where('is_read', 0);
        }

        return $builder->orderBy('notification_id', 'DESC')->limit($limit)->get()->getResultArray();
    }

    public function personName(int $personId): string
    {
        if ($personId <= 0) {
            return 'System';
        }

        $row = $this->db->table('people')->select('first_name, last_name')->where('person_id', $personId)->get()->getRowArray();

        return $row !== null ? trim($row['first_name'] . ' ' . $row['last_name']) : ('User #' . $personId);
    }
}
