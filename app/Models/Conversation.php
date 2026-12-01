<?php

namespace App\Models;

use App\Libraries\CommunicationService;
use CodeIgniter\Model;

class Conversation extends Model
{
    public const TYPES = [
        'direct'     => 'One-to-One',
        'group'      => 'Group Discussion',
        'department' => 'Department Channel',
    ];
    public const MAX_BODY_LENGTH = 5000;

    protected $table            = 'conversations';
    protected $primaryKey       = 'conversation_id';
    protected $useAutoIncrement = true;
    protected $allowedFields    = [
        'organization_id',
        'type',
        'title',
        'description',
        'direct_key',
        'department_id',
        'created_by',
        'is_archived',
        'last_message_at',
        'created_at',
        'updated_at',
    ];

    public function getOrCreateDirect(int $organizationId, int $personA, int $personB): false|int
    {
        if ($personA <= 0 || $personB <= 0 || $personA === $personB) {
            return false;
        }
        if (! $this->isOrganizationMember($organizationId, $personB)) {
            return false;
        }

        $directKey = min($personA, $personB) . ':' . max($personA, $personB);
        $existing  = $this->asArray()
            ->where('organization_id', $organizationId)
            ->where('type', 'direct')
            ->where('direct_key', $directKey)
            ->first();

        if ($existing !== null) {
            $this->addParticipantRows($organizationId, (int) $existing['conversation_id'], [$personA, $personB]);

            return (int) $existing['conversation_id'];
        }

        $now = date('Y-m-d H:i:s');
        if (! $this->insert([
            'organization_id' => $organizationId,
            'type'            => 'direct',
            'direct_key'      => $directKey,
            'created_by'      => $personA,
            'created_at'      => $now,
            'updated_at'      => $now,
        ])) {
            return false;
        }

        $conversationId = (int) $this->getInsertID();
        $this->addParticipantRows($organizationId, $conversationId, [$personA, $personB]);

        return $conversationId;
    }

    public function createGroup(int $organizationId, int $createdBy, string $title, array $memberIds, ?string $description = null): false|int
    {
        $cleanTitle = trim($title);
        if ($createdBy <= 0 || $cleanTitle === '') {
            return false;
        }

        $members = array_filter(
            array_unique(array_map('intval', $memberIds)),
            fn (int $id): bool => $id > 0 && $id !== $createdBy && $this->isOrganizationMember($organizationId, $id),
        );
        if ($members === []) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        if (! $this->insert([
            'organization_id' => $organizationId,
            'type'            => 'group',
            'title'           => mb_substr($cleanTitle, 0, 150),
            'description'     => $description !== null && trim($description) !== '' ? mb_substr(trim($description), 0, 255) : null,
            'created_by'      => $createdBy,
            'created_at'      => $now,
            'updated_at'      => $now,
        ])) {
            return false;
        }

        $conversationId = (int) $this->getInsertID();
        $this->addParticipantRows($organizationId, $conversationId, [$createdBy], 'owner');
        $this->addParticipantRows($organizationId, $conversationId, $members);
        $this->postSystemMessage($organizationId, $conversationId, sprintf('%s created the group "%s".', $this->communication()->personName($createdBy), $cleanTitle));

        $this->communication()->notifyMany(
            $organizationId,
            $members,
            $createdBy,
            'messages',
            'Added to group: ' . $cleanTitle,
            $this->communication()->personName($createdBy) . ' added you to a group discussion.',
            'info',
            'communications?conversation_id=' . $conversationId,
            'conversation',
            $conversationId,
        );

        return $conversationId;
    }

    public function getOrCreateDepartmentChannel(int $organizationId, int $departmentId, int $actorId): false|int
    {
        $department = $this->db->table('departments')
            ->where('organization_id', $organizationId)
            ->where('department_id', $departmentId)
            ->get()
            ->getRowArray();

        if ($department === null) {
            return false;
        }

        $memberIds = $this->getDepartmentMemberIds($organizationId, $departmentId);
        if (! in_array($actorId, $memberIds, true)) {
            return false;
        }

        $existing = $this->asArray()
            ->where('organization_id', $organizationId)
            ->where('type', 'department')
            ->where('department_id', $departmentId)
            ->first();

        if ($existing !== null) {
            $conversationId = (int) $existing['conversation_id'];
        } else {
            $now = date('Y-m-d H:i:s');
            if (! $this->insert([
                'organization_id' => $organizationId,
                'type'            => 'department',
                'title'           => mb_substr($department['name'] . ' Department', 0, 150),
                'department_id'   => $departmentId,
                'created_by'      => $actorId,
                'created_at'      => $now,
                'updated_at'      => $now,
            ])) {
                return false;
            }
            $conversationId = (int) $this->getInsertID();
            $this->postSystemMessage($organizationId, $conversationId, 'Department channel opened for ' . $department['name'] . '.');
        }

        $this->addParticipantRows($organizationId, $conversationId, $memberIds);

        return $conversationId;
    }

    public function getDepartmentMemberIds(int $organizationId, int $departmentId): array
    {
        $ids = [];

        if ($this->db->tableExists('employee_assignments') && $this->db->fieldExists('department_id', 'employee_assignments')) {
            $builder = $this->db->table('employee_assignments')
                ->select('employee_id')
                ->where('organization_id', $organizationId)
                ->where('department_id', $departmentId);
            if ($this->db->fieldExists('status', 'employee_assignments')) {
                $builder->where('status', 'active');
            }
            $ids = array_map('intval', array_column($builder->get()->getResultArray(), 'employee_id'));
        }

        $department = $this->db->table('departments')
            ->select('head_employee_id')
            ->where('organization_id', $organizationId)
            ->where('department_id', $departmentId)
            ->get()
            ->getRowArray();
        if (! empty($department['head_employee_id'])) {
            $ids[] = (int) $department['head_employee_id'];
        }

        return array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id > 0)));
    }

    public function addParticipants(int $organizationId, int $conversationId, int $actorId, array $personIds): int
    {
        $conversation = $this->findForOrganization($organizationId, $conversationId);
        if ($conversation === null || $conversation['type'] !== 'group' || ! $this->isParticipant($organizationId, $conversationId, $actorId)) {
            return 0;
        }

        $newIds = array_filter(
            array_unique(array_map('intval', $personIds)),
            fn (int $id): bool => $id > 0 && ! $this->isParticipant($organizationId, $conversationId, $id) && $this->isOrganizationMember($organizationId, $id),
        );
        if ($newIds === []) {
            return 0;
        }

        $this->addParticipantRows($organizationId, $conversationId, $newIds);
        $names = implode(', ', array_map(fn (int $id): string => $this->communication()->personName($id), $newIds));
        $this->postSystemMessage($organizationId, $conversationId, sprintf('%s added %s.', $this->communication()->personName($actorId), $names));

        $this->communication()->notifyMany(
            $organizationId,
            $newIds,
            $actorId,
            'messages',
            'Added to group: ' . $conversation['title'],
            $this->communication()->personName($actorId) . ' added you to a group discussion.',
            'info',
            'communications?conversation_id=' . $conversationId,
            'conversation',
            $conversationId,
        );

        return count($newIds);
    }

    public function leave(int $organizationId, int $conversationId, int $personId): bool
    {
        $conversation = $this->findForOrganization($organizationId, $conversationId);
        if ($conversation === null || $conversation['type'] === 'direct' || ! $this->isParticipant($organizationId, $conversationId, $personId)) {
            return false;
        }

        $this->db->table('conversation_participants')
            ->where('conversation_id', $conversationId)
            ->where('person_id', $personId)
            ->update(['left_at' => date('Y-m-d H:i:s')]);

        $this->postSystemMessage($organizationId, $conversationId, $this->communication()->personName($personId) . ' left the conversation.');

        return true;
    }

    public function setMuted(int $organizationId, int $conversationId, int $personId, bool $muted): bool
    {
        if (! $this->isParticipant($organizationId, $conversationId, $personId)) {
            return false;
        }

        return $this->db->table('conversation_participants')
            ->where('conversation_id', $conversationId)
            ->where('person_id', $personId)
            ->update(['is_muted' => $muted ? 1 : 0]);
    }

    public function isParticipant(int $organizationId, int $conversationId, int $personId): bool
    {
        if ($personId <= 0) {
            return false;
        }

        return $this->db->table('conversation_participants')
            ->where('organization_id', $organizationId)
            ->where('conversation_id', $conversationId)
            ->where('person_id', $personId)
            ->where('left_at IS NULL', null, false)
            ->countAllResults() > 0;
    }

    public function postMessage(int $organizationId, int $conversationId, int $senderId, string $body, ?int $parentMessageId = null): false|int
    {
        $text = trim($body);
        if ($text === '' || mb_strlen($text) > self::MAX_BODY_LENGTH) {
            return false;
        }

        $conversation = $this->findForOrganization($organizationId, $conversationId);
        if ($conversation === null || (int) $conversation['is_archived'] === 1 || ! $this->isParticipant($organizationId, $conversationId, $senderId)) {
            return false;
        }

        if ($parentMessageId !== null && $parentMessageId > 0) {
            $parentExists = $this->db->table('conversation_messages')
                ->where('conversation_id', $conversationId)
                ->where('message_id', $parentMessageId)
                ->countAllResults() > 0;
            if (! $parentExists) {
                $parentMessageId = null;
            }
        } else {
            $parentMessageId = null;
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('conversation_messages')->insert([
            'organization_id'   => $organizationId,
            'conversation_id'   => $conversationId,
            'sender_id'         => $senderId,
            'parent_message_id' => $parentMessageId,
            'body'              => $text,
            'is_system'         => 0,
            'created_at'        => $now,
        ]);
        $messageId = (int) $this->db->insertID();

        $this->update($conversationId, ['last_message_at' => $now, 'updated_at' => $now]);
        $this->markRead($organizationId, $conversationId, $senderId, $messageId);

        $recipients = $this->db->table('conversation_participants')
            ->select('person_id')
            ->where('conversation_id', $conversationId)
            ->where('left_at IS NULL', null, false)
            ->where('is_muted', 0)
            ->where('person_id !=', $senderId)
            ->get()
            ->getResultArray();

        $recipientIds = array_map('intval', array_column($recipients, 'person_id'));
        $mentioned    = array_intersect($this->communication()->resolveMentions($organizationId, $text), $this->getParticipantIds($conversationId));
        $senderName   = $this->communication()->personName($senderId);
        $headline     = $conversation['type'] === 'direct'
            ? 'New message from ' . $senderName
            : sprintf('%s in %s', $senderName, $conversation['title'] ?: self::TYPES[$conversation['type']]);
        $link    = 'communications?conversation_id=' . $conversationId;
        $preview = mb_strimwidth($text, 0, 160, '...');

        $this->communication()->notifyMany($organizationId, $mentioned, $senderId, 'messages', $senderName . ' mentioned you', $preview, 'warning', $link, 'conversation', $conversationId);
        $this->communication()->notifyMany($organizationId, array_diff($recipientIds, $mentioned), $senderId, 'messages', $headline, $preview, 'info', $link, 'conversation', $conversationId);

        return $messageId;
    }

    public function deleteMessage(int $organizationId, int $messageId, int $actorId): bool
    {
        $message = $this->db->table('conversation_messages')
            ->where('organization_id', $organizationId)
            ->where('message_id', $messageId)
            ->get()
            ->getRowArray();

        if ($message === null || (int) $message['sender_id'] !== $actorId || $message['deleted_at'] !== null) {
            return false;
        }

        return $this->db->table('conversation_messages')
            ->where('message_id', $messageId)
            ->update(['deleted_at' => date('Y-m-d H:i:s')]);
    }

    public function markRead(int $organizationId, int $conversationId, int $personId, ?int $upToMessageId = null): void
    {
        if ($upToMessageId === null) {
            $latest = $this->db->table('conversation_messages')
                ->selectMax('message_id')
                ->where('conversation_id', $conversationId)
                ->get()
                ->getRowArray();
            $upToMessageId = (int) ($latest['message_id'] ?? 0);
        }

        $this->db->table('conversation_participants')
            ->where('organization_id', $organizationId)
            ->where('conversation_id', $conversationId)
            ->where('person_id', $personId)
            ->where('last_read_message_id <', $upToMessageId)
            ->update(['last_read_message_id' => $upToMessageId]);
    }

    public function getInbox(int $organizationId, int $personId, ?string $type = null): array
    {
        if (! $this->db->tableExists('conversations')) {
            return [];
        }

        $builder = $this->db->table('conversations')
            ->select('conversations.*, conversation_participants.last_read_message_id, conversation_participants.is_muted, departments.name AS department_name')
            ->join('conversation_participants', 'conversation_participants.conversation_id = conversations.conversation_id')
            ->join('departments', 'departments.department_id = conversations.department_id', 'left')
            ->where('conversations.organization_id', $organizationId)
            ->where('conversation_participants.person_id', $personId)
            ->where('conversation_participants.left_at IS NULL', null, false)
            ->where('conversations.is_archived', 0);

        if ($type !== null && array_key_exists($type, self::TYPES)) {
            $builder->where('conversations.type', $type);
        }

        $rows = $builder
            ->orderBy('conversations.last_message_at IS NULL', 'ASC', false)
            ->orderBy('conversations.last_message_at', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($rows as &$row) {
            $conversationId       = (int) $row['conversation_id'];
            $row['display_title'] = $this->resolveTitle($row, $personId);
            $row['unread_count']  = $this->db->table('conversation_messages')
                ->where('conversation_id', $conversationId)
                ->where('message_id >', (int) $row['last_read_message_id'])
                ->where('deleted_at IS NULL', null, false)
                ->groupStart()
                ->where('sender_id !=', $personId)
                ->orWhere('sender_id IS NULL', null, false)
                ->groupEnd()
                ->countAllResults();

            $last = $this->db->table('conversation_messages')
                ->select('conversation_messages.body, conversation_messages.is_system, conversation_messages.deleted_at, people.first_name')
                ->join('people', 'people.person_id = conversation_messages.sender_id', 'left')
                ->where('conversation_messages.conversation_id', $conversationId)
                ->orderBy('conversation_messages.message_id', 'DESC')
                ->get(1)
                ->getRowArray();
            $row['last_preview'] = $last === null
                ? ''
                : ($last['deleted_at'] !== null ? 'Message deleted' : (((int) $last['is_system'] === 1 || empty($last['first_name'])) ? '' : $last['first_name'] . ': ') . mb_strimwidth((string) $last['body'], 0, 70, '...'));
        }
        unset($row);

        return $rows;
    }

    public function getConversation(int $organizationId, int $conversationId, int $personId, int $limit = 200): ?array
    {
        $conversation = $this->findForOrganization($organizationId, $conversationId);
        if ($conversation === null || ! $this->isParticipant($organizationId, $conversationId, $personId)) {
            return null;
        }

        $conversation['display_title'] = $this->resolveTitle($conversation, $personId);
        $conversation['participants']  = $this->db->table('conversation_participants')
            ->select('conversation_participants.*, people.first_name, people.last_name, people.email')
            ->join('people', 'people.person_id = conversation_participants.person_id', 'left')
            ->where('conversation_participants.conversation_id', $conversationId)
            ->where('conversation_participants.left_at IS NULL', null, false)
            ->orderBy('people.first_name', 'ASC')
            ->get()
            ->getResultArray();

        $messages = $this->db->table('conversation_messages')
            ->select('conversation_messages.*, people.first_name, people.last_name, parent.body AS parent_body')
            ->join('people', 'people.person_id = conversation_messages.sender_id', 'left')
            ->join('conversation_messages AS parent', 'parent.message_id = conversation_messages.parent_message_id', 'left')
            ->where('conversation_messages.organization_id', $organizationId)
            ->where('conversation_messages.conversation_id', $conversationId)
            ->orderBy('conversation_messages.message_id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
        $conversation['messages'] = array_reverse($messages);

        $me                       = array_values(array_filter($conversation['participants'], static fn (array $p): bool => (int) $p['person_id'] === $personId));
        $conversation['is_muted'] = $me !== [] && (int) $me[0]['is_muted'] === 1;

        $this->markRead($organizationId, $conversationId, $personId);

        return $conversation;
    }

    public function getUnreadTotal(int $organizationId, int $personId): int
    {
        if (! $this->db->tableExists('conversation_participants')) {
            return 0;
        }

        $row = $this->db->query(
            'SELECT COUNT(*) AS total FROM ' . $this->db->prefixTable('conversation_messages') . ' m'
            . ' JOIN ' . $this->db->prefixTable('conversation_participants') . ' p ON p.conversation_id = m.conversation_id'
            . ' WHERE p.organization_id = ? AND p.person_id = ? AND p.left_at IS NULL AND m.message_id > p.last_read_message_id'
            . ' AND m.deleted_at IS NULL AND (m.sender_id IS NULL OR m.sender_id <> ?)',
            [$organizationId, $personId, $personId],
        )->getRowArray();

        return (int) ($row['total'] ?? 0);
    }

    public function getParticipantIds(int $conversationId): array
    {
        $rows = $this->db->table('conversation_participants')
            ->select('person_id')
            ->where('conversation_id', $conversationId)
            ->where('left_at IS NULL', null, false)
            ->get()
            ->getResultArray();

        return array_map('intval', array_column($rows, 'person_id'));
    }

    private function findForOrganization(int $organizationId, int $conversationId): ?array
    {
        return $this->asArray()
            ->where('organization_id', $organizationId)
            ->where('conversation_id', $conversationId)
            ->first();
    }

    private function resolveTitle(array $conversation, int $viewerId): string
    {
        if ($conversation['type'] !== 'direct') {
            return (string) ($conversation['title'] ?: self::TYPES[$conversation['type']] ?? 'Conversation');
        }

        $other = $this->db->table('conversation_participants')
            ->select('people.first_name, people.last_name')
            ->join('people', 'people.person_id = conversation_participants.person_id', 'left')
            ->where('conversation_participants.conversation_id', $conversation['conversation_id'])
            ->where('conversation_participants.person_id !=', $viewerId)
            ->get(1)
            ->getRowArray();

        return $other !== null ? trim($other['first_name'] . ' ' . $other['last_name']) : 'Direct Message';
    }

    private function addParticipantRows(int $organizationId, int $conversationId, array $personIds, string $role = 'member'): void
    {
        $now = date('Y-m-d H:i:s');

        foreach (array_unique(array_map('intval', $personIds)) as $personId) {
            if ($personId <= 0) {
                continue;
            }

            $existing = $this->db->table('conversation_participants')
                ->where('conversation_id', $conversationId)
                ->where('person_id', $personId)
                ->get()
                ->getRowArray();

            if ($existing === null) {
                $this->db->table('conversation_participants')->insert([
                    'organization_id'      => $organizationId,
                    'conversation_id'      => $conversationId,
                    'person_id'            => $personId,
                    'role'                 => $role,
                    'last_read_message_id' => 0,
                    'is_muted'             => 0,
                    'joined_at'            => $now,
                ]);
            } elseif ($existing['left_at'] !== null) {
                $this->db->table('conversation_participants')
                    ->where('participant_id', $existing['participant_id'])
                    ->update(['left_at' => null, 'joined_at' => $now]);
            }
        }
    }

    private function postSystemMessage(int $organizationId, int $conversationId, string $body): void
    {
        $now = date('Y-m-d H:i:s');
        $this->db->table('conversation_messages')->insert([
            'organization_id' => $organizationId,
            'conversation_id' => $conversationId,
            'sender_id'       => null,
            'body'            => $body,
            'is_system'       => 1,
            'created_at'      => $now,
        ]);
        $this->update($conversationId, ['last_message_at' => $now, 'updated_at' => $now]);
    }

    private function isOrganizationMember(int $organizationId, int $personId): bool
    {
        return $this->db->table('people')
            ->where('person_id', $personId)
            ->groupStart()
            ->where('organization_id', $organizationId)
            ->orWhere('organization_id IS NULL', null, false)
            ->groupEnd()
            ->countAllResults() > 0;
    }

    private function communication(): CommunicationService
    {
        return new CommunicationService($this->db);
    }
}
