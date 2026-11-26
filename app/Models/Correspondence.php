<?php

namespace App\Models;

use App\Libraries\DomainEventBus;
use CodeIgniter\Model;

class Correspondence extends Model
{
    public const CORRESPONDENCE_TYPES = [
        'incoming_letter' => 'Incoming Letter',
        'outgoing_letter' => 'Outgoing Letter',
        'internal_memo'   => 'Internal Memo',
        'official_notice' => 'Official Notice',
    ];
    public const DIRECTION_TO_TYPE = [
        'incoming' => 'incoming_letter',
        'outgoing' => 'outgoing_letter',
        'memo'     => 'internal_memo',
        'notice'   => 'official_notice',
    ];
    public const TYPE_TO_DIRECTION = [
        'incoming_letter' => 'incoming',
        'outgoing_letter' => 'outgoing',
        'internal_memo'   => 'memo',
        'official_notice' => 'notice',
    ];
    public const TYPE_PREFIXES = [
        'incoming_letter' => 'INL',
        'outgoing_letter' => 'OUT',
        'internal_memo'   => 'MEM',
        'official_notice' => 'NTC',
    ];
    public const VALID_STATUSES = [
        'open',
        'in_progress',
        'routed',
        'acknowledged',
        'responded',
        'dispatched',
        'delivered',
        'published',
        'closed',
        'archived',
    ];
    public const DISPATCH_CHANNELS = [
        'courier'            => 'Courier',
        'postal'             => 'Postal Mail',
        'hand_delivery'      => 'Hand Delivery',
        'email'              => 'Official Email',
        'portal'             => 'Digital Portal',
        'internal_messenger' => 'Internal Messenger',
    ];
    public const DISPATCH_STATUSES = [
        'queued',
        'dispatched',
        'in_transit',
        'delivered',
        'returned',
        'failed',
    ];
    public const VALID_PRIORITIES        = ['low', 'normal', 'high', 'urgent'];
    public const VALID_CONFIDENTIALITIES = ['public', 'internal', 'confidential', 'restricted'];

    protected $table            = 'correspondence';
    protected $primaryKey       = 'correspondence_id';
    protected $useAutoIncrement = true;
    protected $allowedFields    = [
        'organization_id',
        'direction',
        'correspondence_type',
        'reference_no',
        'tracking_code',
        'subject',
        'body',
        'summary',
        'priority',
        'confidentiality',
        'sender',
        'recipient',
        'origin_department_id',
        'target_department_id',
        'sender_person_id',
        'recipient_person_id',
        'sender_organization',
        'recipient_organization',
        'assigned_to',
        'received_at',
        'letter_date',
        'effective_date',
        'due_date',
        'expires_at',
        'requires_response',
        'requires_acknowledgement',
        'parent_correspondence_id',
        'linked_document_id',
        'status',
        'acknowledged_at',
        'acknowledged_by',
        'responded_at',
        'closed_at',
        'closed_by',
        'created_by',
        'created_at',
        'updated_at',
    ];

    public function generateReferenceNumber(int $organizationId, string $correspondenceType): string
    {
        $prefix  = self::TYPE_PREFIXES[$correspondenceType] ?? 'COR';
        $year    = date('Y');
        $seqType = 'corr_' . strtolower($prefix);

        if ($this->db->tableExists('document_sequences')) {
            return (new DocumentSequence($this->db))->nextNumber($seqType, $organizationId, $year, $prefix . '-' . $year . '-', 4);
        }

        $next = $this->db->table($this->table)->where('organization_id', $organizationId)->countAllResults() + 1;

        return sprintf('%s-%s-%04d', $prefix, $year, $next);
    }

    public function generateTrackingCode(int $organizationId): string
    {
        $year = date('Y');
        if ($this->db->tableExists('document_sequences')) {
            return (new DocumentSequence($this->db))->nextNumber('corr_tracking', $organizationId, $year, 'TRK-' . $year . '-', 4);
        }

        $next = $this->db->table($this->table)->where('organization_id', $organizationId)->countAllResults() + 1;

        return sprintf('TRK-%s-%04d', $year, $next);
    }

    public function generateDispatchNumber(int $organizationId): string
    {
        $year = date('Y');
        if ($this->db->tableExists('document_sequences')) {
            return (new DocumentSequence($this->db))->nextNumber('corr_dispatch', $organizationId, $year, 'DSP-' . $year . '-', 4);
        }

        $count = $this->db->tableExists('correspondence_dispatches')
            ? $this->db->table('correspondence_dispatches')->where('organization_id', $organizationId)->countAllResults() + 1
            : 1;

        return sprintf('DSP-%s-%04d', $year, $count);
    }

    public function registerCorrespondence(array $data): false|int
    {
        $organizationId = (int) ($data['organization_id'] ?? 1);
        $subject        = trim((string) ($data['subject'] ?? ''));
        if ($subject === '') {
            return false;
        }

        $rawType = trim((string) ($data['correspondence_type'] ?? ''));
        $rawDir  = trim((string) ($data['direction'] ?? ''));
        if ($rawType !== '' && array_key_exists($rawType, self::CORRESPONDENCE_TYPES)) {
            $type      = $rawType;
            $direction = self::TYPE_TO_DIRECTION[$type];
        } elseif ($rawDir !== '' && array_key_exists($rawDir, self::DIRECTION_TO_TYPE)) {
            $direction = $rawDir;
            $type      = self::DIRECTION_TO_TYPE[$direction];
        } else {
            $type      = 'incoming_letter';
            $direction = 'incoming';
        }

        $referenceNo  = trim((string) ($data['reference_no'] ?? '')) ?: $this->generateReferenceNumber($organizationId, $type);
        $trackingCode = trim((string) ($data['tracking_code'] ?? '')) ?: $this->generateTrackingCode($organizationId);
        $priority     = in_array((string) ($data['priority'] ?? 'normal'), self::VALID_PRIORITIES, true)
            ? (string) ($data['priority'] ?? 'normal')
            : 'normal';
        $confidentiality = in_array((string) ($data['confidentiality'] ?? 'internal'), self::VALID_CONFIDENTIALITIES, true)
            ? (string) ($data['confidentiality'] ?? 'internal')
            : 'internal';

        $defaultStatus = $type === 'official_notice' ? 'published' : 'open';
        $status        = in_array((string) ($data['status'] ?? $defaultStatus), self::VALID_STATUSES, true)
            ? (string) ($data['status'] ?? $defaultStatus)
            : $defaultStatus;

        $originDeptId = ! empty($data['origin_department_id']) ? (int) $data['origin_department_id'] : null;
        $targetDeptId = ! empty($data['target_department_id']) ? (int) $data['target_department_id'] : null;
        $assignedTo   = ! empty($data['assigned_to']) ? (int) $data['assigned_to'] : null;
        $createdBy    = ! empty($data['created_by']) ? (int) $data['created_by'] : (! empty($data['sender_person_id']) ? (int) $data['sender_person_id'] : null);
        $parentId     = ! empty($data['parent_correspondence_id']) ? (int) $data['parent_correspondence_id'] : null;
        $linkedDocId  = ! empty($data['linked_document_id']) ? (int) $data['linked_document_id'] : null;
        $now          = date('Y-m-d H:i:s');

        $insertData = [
            'organization_id'          => $organizationId,
            'direction'                => $direction,
            'correspondence_type'      => $type,
            'reference_no'             => $referenceNo,
            'tracking_code'            => $trackingCode,
            'subject'                  => $subject,
            'body'                     => trim((string) ($data['body'] ?? '')) ?: null,
            'summary'                  => trim((string) ($data['summary'] ?? '')) ?: null,
            'priority'                 => $priority,
            'confidentiality'          => $confidentiality,
            'sender'                   => trim((string) ($data['sender'] ?? '')),
            'recipient'                => trim((string) ($data['recipient'] ?? '')),
            'origin_department_id'     => $originDeptId,
            'target_department_id'     => $targetDeptId,
            'sender_person_id'         => ! empty($data['sender_person_id']) ? (int) $data['sender_person_id'] : $createdBy,
            'recipient_person_id'      => ! empty($data['recipient_person_id']) ? (int) $data['recipient_person_id'] : null,
            'sender_organization'      => trim((string) ($data['sender_organization'] ?? '')) ?: null,
            'recipient_organization'   => trim((string) ($data['recipient_organization'] ?? '')) ?: null,
            'assigned_to'              => $assignedTo,
            'received_at'              => ! empty($data['received_at']) ? $this->normalizeDateTime((string) $data['received_at']) : ($type === 'incoming_letter' ? $now : null),
            'letter_date'              => ! empty($data['letter_date']) ? (string) $data['letter_date'] : date('Y-m-d'),
            'effective_date'           => ! empty($data['effective_date']) ? (string) $data['effective_date'] : ($type === 'official_notice' ? date('Y-m-d') : null),
            'due_date'                 => ! empty($data['due_date']) ? $this->normalizeDateTime((string) $data['due_date']) : null,
            'expires_at'               => ! empty($data['expires_at']) ? $this->normalizeDateTime((string) $data['expires_at']) : null,
            'requires_response'        => ! empty($data['requires_response']) ? 1 : 0,
            'requires_acknowledgement' => isset($data['requires_acknowledgement'])
                ? (int) (bool) $data['requires_acknowledgement']
                : (in_array($type, ['internal_memo', 'official_notice'], true) ? 1 : 0),
            'parent_correspondence_id' => $parentId,
            'linked_document_id'       => $linkedDocId,
            'status'                   => $status,
            'created_by'               => $createdBy,
            'created_at'               => $now,
            'updated_at'               => $now,
        ];

        if (! $this->insert($insertData)) {
            return false;
        }

        $correspondenceId = (int) $this->getInsertID();

        $this->populateRecipients($organizationId, $correspondenceId, $type, $subject, $referenceNo, $data, $targetDeptId, $createdBy);

        if ($assignedTo !== null && $assignedTo !== $createdBy) {
            $this->sendNotification(
                $assignedTo,
                'Correspondence Assigned: ' . $referenceNo,
                $subject . ' has been assigned to you for action.',
                'info',
                'correspondences?correspondence_id=' . $correspondenceId,
            );
        }

        $eventType = $type === 'official_notice' ? 'notice_published' : 'registered';
        $this->recordTrackingEvent(
            $organizationId,
            $correspondenceId,
            $eventType,
            $createdBy,
            $originDeptId,
            $targetDeptId,
            null,
            $status,
            null,
            self::CORRESPONDENCE_TYPES[$type] . ' registered (' . $referenceNo . ' / ' . $trackingCode . ')',
            ['correspondence_type' => $type, 'priority' => $priority, 'linked_document_id' => $linkedDocId],
        );

        if ($parentId !== null && $parentId > 0) {
            $parent = $this->asArray()->where('organization_id', $organizationId)->find($parentId);
            if ($parent !== null) {
                $this->update($parentId, [
                    'status'       => 'responded',
                    'responded_at' => $now,
                    'updated_at'   => $now,
                ]);
                $this->recordTrackingEvent(
                    $organizationId,
                    $parentId,
                    'responded',
                    $createdBy,
                    $originDeptId,
                    $parent['target_department_id'] ? (int) $parent['target_department_id'] : null,
                    (string) $parent['status'],
                    'responded',
                    null,
                    'Formal reply issued: ' . $referenceNo . ' (' . $subject . ')',
                    ['reply_correspondence_id' => $correspondenceId],
                );
            }
        }

        (new DomainEventBus($this->db))->publish($organizationId, 'CorrespondenceRegistered', [
            'correspondence_id'   => $correspondenceId,
            'correspondence_type' => $type,
            'reference_no'        => $referenceNo,
            'tracking_code'       => $trackingCode,
            'origin_department'   => $originDeptId,
            'target_department'   => $targetDeptId,
        ]);

        return $correspondenceId;
    }

    public function routeCorrespondence(
        int $organizationId,
        int $correspondenceId,
        ?int $toDepartmentId,
        ?int $assignedTo,
        int $actorId,
        ?string $note = null,
        ?string $locationNote = null,
    ): bool {
        $existing = $this->asArray()->where('organization_id', $organizationId)->find($correspondenceId);
        if ($existing === null || in_array($existing['status'], ['closed', 'archived'], true)) {
            return false;
        }
        if (($toDepartmentId === null || $toDepartmentId <= 0) && ($assignedTo === null || $assignedTo <= 0)) {
            return false;
        }

        $now         = date('Y-m-d H:i:s');
        $fromDeptId  = ! empty($existing['target_department_id']) ? (int) $existing['target_department_id'] : null;
        $newDeptId   = $toDepartmentId !== null && $toDepartmentId > 0 ? $toDepartmentId : $fromDeptId;
        $newAssignee = $assignedTo !== null && $assignedTo > 0 ? $assignedTo : (! empty($existing['assigned_to']) ? (int) $existing['assigned_to'] : null);

        $saved = $this->update($correspondenceId, [
            'target_department_id' => $newDeptId,
            'assigned_to'          => $newAssignee,
            'status'               => 'routed',
            'updated_at'           => $now,
        ]);

        if (! $saved) {
            return false;
        }

        if ($newDeptId !== null && $this->db->tableExists('correspondence_recipients')) {
            $exists = $this->db->table('correspondence_recipients')
                ->where('organization_id', $organizationId)
                ->where('correspondence_id', $correspondenceId)
                ->where('recipient_type', 'department')
                ->where('department_id', $newDeptId)
                ->countAllResults() > 0;

            if (! $exists) {
                $this->db->table('correspondence_recipients')->insert([
                    'organization_id'   => $organizationId,
                    'correspondence_id' => $correspondenceId,
                    'recipient_type'    => 'department',
                    'department_id'     => $newDeptId,
                    'distribution_role' => 'action',
                    'status'            => 'pending',
                    'created_at'        => $now,
                ]);
            }

            $deptHead = $this->getDepartmentHead($organizationId, $newDeptId);
            if ($deptHead !== null && $deptHead !== $actorId) {
                $this->sendNotification(
                    $deptHead,
                    'Correspondence Routed to Your Department: ' . $existing['reference_no'],
                    $existing['subject'] . ($note ? ' — ' . $note : ''),
                    'info',
                    'correspondences?correspondence_id=' . $correspondenceId,
                );
            }
        }

        if ($newAssignee !== null && $newAssignee !== $actorId) {
            $this->sendNotification(
                $newAssignee,
                'Correspondence Assigned: ' . $existing['reference_no'],
                $existing['subject'] . ($note ? ' — ' . $note : ''),
                'info',
                'correspondences?correspondence_id=' . $correspondenceId,
            );
        }

        $summary = 'Routed for action' . ($note !== null && trim($note) !== '' ? ': ' . trim($note) : '');
        $this->recordTrackingEvent(
            $organizationId,
            $correspondenceId,
            'routed',
            $actorId,
            $fromDeptId,
            $newDeptId,
            (string) $existing['status'],
            'routed',
            $locationNote,
            $summary,
            ['assigned_to' => $newAssignee],
        );

        (new DomainEventBus($this->db))->publish($organizationId, 'CorrespondenceRouted', [
            'correspondence_id'  => $correspondenceId,
            'from_department_id' => $fromDeptId,
            'to_department_id'   => $newDeptId,
            'assigned_to'        => $newAssignee,
            'actor_id'           => $actorId,
        ]);

        return true;
    }

    public function acknowledge(int $correspondenceId, ?int $actorId = null, ?int $organizationId = null, ?string $note = null): bool
    {
        $builder = $this->asArray();
        if ($organizationId !== null) {
            $builder->where('organization_id', $organizationId);
        }
        $existing = $builder->find($correspondenceId);
        if ($existing === null) {
            return false;
        }

        $orgId  = (int) $existing['organization_id'];
        $now    = date('Y-m-d H:i:s');
        $update = [
            'status'          => 'acknowledged',
            'acknowledged_at' => $now,
        ];
        if ($this->db->fieldExists('acknowledged_by', $this->table) && $actorId !== null && $actorId > 0) {
            $update['acknowledged_by'] = $actorId;
        }
        if ($this->db->fieldExists('updated_at', $this->table)) {
            $update['updated_at'] = $now;
        }

        $saved = $this->update($correspondenceId, $update);
        if ($saved) {
            if ($actorId !== null && $actorId > 0 && $this->db->tableExists('correspondence_recipients')) {
                $this->acknowledgeRecipient($orgId, $correspondenceId, $actorId, null, $note);
            } else {
                $this->recordTrackingEvent(
                    $orgId,
                    $correspondenceId,
                    'acknowledged',
                    $actorId,
                    null,
                    ! empty($existing['target_department_id']) ? (int) $existing['target_department_id'] : null,
                    (string) $existing['status'],
                    'acknowledged',
                    null,
                    'Correspondence acknowledged' . ($note ? ': ' . $note : ''),
                );
            }
        }

        return $saved;
    }

    public function acknowledgeRecipient(
        int $organizationId,
        int $correspondenceId,
        int $actorId,
        ?int $departmentId = null,
        ?string $note = null,
    ): bool {
        if (! $this->db->tableExists('correspondence_recipients')) {
            return false;
        }

        $existing = $this->asArray()->where('organization_id', $organizationId)->find($correspondenceId);
        if ($existing === null) {
            return false;
        }

        $now        = date('Y-m-d H:i:s');
        $actorDepts = $departmentId !== null && $departmentId > 0
            ? [$departmentId]
            : $this->getEmployeeDepartments($organizationId, $actorId);

        $rows = $this->db->table('correspondence_recipients')
            ->where('organization_id', $organizationId)
            ->where('correspondence_id', $correspondenceId)
            ->where('status !=', 'acknowledged')
            ->get()
            ->getResultArray();

        $matchedAny = false;

        foreach ($rows as $row) {
            $isMatch = ($row['recipient_type'] === 'person' && (int) ($row['person_id'] ?? 0) === $actorId)
                || ($row['recipient_type'] === 'department' && in_array((int) ($row['department_id'] ?? 0), $actorDepts, true))
                || $row['recipient_type'] === 'all_departments';

            if ($isMatch) {
                $this->db->table('correspondence_recipients')
                    ->where('recipient_row_id', (int) $row['recipient_row_id'])
                    ->update([
                        'status'          => 'acknowledged',
                        'read_at'         => $row['read_at'] ?? $now,
                        'acknowledged_at' => $now,
                        'acknowledged_by' => $actorId,
                        'note'            => $note !== null && trim($note) !== '' ? trim($note) : null,
                    ]);
                $matchedAny = true;
            }
        }

        if (! $matchedAny && $departmentId !== null && $departmentId > 0) {
            $this->db->table('correspondence_recipients')->insert([
                'organization_id'   => $organizationId,
                'correspondence_id' => $correspondenceId,
                'recipient_type'    => 'department',
                'department_id'     => $departmentId,
                'distribution_role' => 'to',
                'status'            => 'acknowledged',
                'read_at'           => $now,
                'acknowledged_at'   => $now,
                'acknowledged_by'   => $actorId,
                'note'              => $note !== null && trim($note) !== '' ? trim($note) : null,
                'created_at'        => $now,
            ]);
            $matchedAny = true;
        }

        if (! $matchedAny) {
            return false;
        }

        $pendingMandatory = $this->db->table('correspondence_recipients')
            ->where('organization_id', $organizationId)
            ->where('correspondence_id', $correspondenceId)
            ->whereIn('distribution_role', ['to', 'action'])
            ->where('status !=', 'acknowledged')
            ->countAllResults();

        if ($pendingMandatory === 0 && in_array($existing['status'], ['open', 'routed', 'published'], true)) {
            $this->update($correspondenceId, [
                'status'          => 'acknowledged',
                'acknowledged_at' => $now,
                'acknowledged_by' => $actorId,
                'updated_at'      => $now,
            ]);
        }

        $this->recordTrackingEvent(
            $organizationId,
            $correspondenceId,
            'acknowledged',
            $actorId,
            null,
            $departmentId ?: ($actorDepts[0] ?? null),
            (string) $existing['status'],
            $pendingMandatory === 0 ? 'acknowledged' : (string) $existing['status'],
            null,
            'Recipient acknowledged' . ($note !== null && trim($note) !== '' ? ': ' . trim($note) : ''),
        );

        return true;
    }

    public function closeCorrespondence(int $organizationId, int $correspondenceId, int $actorId, ?string $note = null): bool
    {
        $existing = $this->asArray()->where('organization_id', $organizationId)->find($correspondenceId);
        if ($existing === null || $existing['status'] === 'closed') {
            return false;
        }

        $now   = date('Y-m-d H:i:s');
        $saved = $this->update($correspondenceId, [
            'status'     => 'closed',
            'closed_at'  => $now,
            'closed_by'  => $actorId,
            'updated_at' => $now,
        ]);

        if ($saved) {
            $this->recordTrackingEvent(
                $organizationId,
                $correspondenceId,
                'closed',
                $actorId,
                null,
                null,
                (string) $existing['status'],
                'closed',
                null,
                'Correspondence closed' . ($note !== null && trim($note) !== '' ? ': ' . trim($note) : ''),
            );
        }

        return $saved;
    }

    public function linkDocument(int $organizationId, int $correspondenceId, int $documentId, int $actorId): bool
    {
        $existing = $this->asArray()->where('organization_id', $organizationId)->find($correspondenceId);
        if ($existing === null || $documentId <= 0) {
            return false;
        }

        $saved = $this->update($correspondenceId, [
            'linked_document_id' => $documentId,
            'updated_at'         => date('Y-m-d H:i:s'),
        ]);

        if ($saved) {
            $this->recordTrackingEvent(
                $organizationId,
                $correspondenceId,
                'document_linked',
                $actorId,
                null,
                null,
                (string) $existing['status'],
                (string) $existing['status'],
                null,
                'Linked controlled document #' . $documentId,
                ['document_id' => $documentId],
            );
        }

        return $saved;
    }

    public function createDispatch(array $data): false|int
    {
        if (! $this->db->tableExists('correspondence_dispatches')) {
            return false;
        }

        $organizationId = (int) ($data['organization_id'] ?? 1);
        $recipientName  = trim((string) ($data['recipient_name'] ?? ''));
        $dispatchedBy   = (int) ($data['dispatched_by'] ?? 0);
        if ($recipientName === '' || $dispatchedBy <= 0) {
            return false;
        }

        $channel = (string) ($data['channel'] ?? 'courier');
        if (! array_key_exists($channel, self::DISPATCH_CHANNELS)) {
            $channel = 'courier';
        }

        $status = (string) ($data['status'] ?? 'dispatched');
        if (! in_array($status, self::DISPATCH_STATUSES, true)) {
            $status = 'dispatched';
        }

        $correspondenceId = ! empty($data['correspondence_id']) ? (int) $data['correspondence_id'] : null;
        $documentId       = ! empty($data['document_id']) ? (int) $data['document_id'] : null;
        $fromDeptId       = ! empty($data['from_department_id']) ? (int) $data['from_department_id'] : null;
        $toDeptId         = ! empty($data['to_department_id']) ? (int) $data['to_department_id'] : null;

        $dispatchNumber = $this->generateDispatchNumber($organizationId);
        $now            = date('Y-m-d H:i:s');
        $dispatchedAt   = in_array($status, ['dispatched', 'in_transit', 'delivered'], true) ? $now : null;
        $deliveredAt    = $status === 'delivered' ? $now : null;

        $inserted = $this->db->table('correspondence_dispatches')->insert([
            'organization_id'    => $organizationId,
            'dispatch_number'    => $dispatchNumber,
            'correspondence_id'  => $correspondenceId,
            'document_id'        => $documentId,
            'from_department_id' => $fromDeptId,
            'to_department_id'   => $toDeptId,
            'recipient_name'     => $recipientName,
            'recipient_address'  => trim((string) ($data['recipient_address'] ?? '')) ?: null,
            'channel'            => $channel,
            'carrier_name'       => trim((string) ($data['carrier_name'] ?? '')) ?: null,
            'tracking_reference' => trim((string) ($data['tracking_reference'] ?? '')) ?: null,
            'status'             => $status,
            'dispatched_by'      => $dispatchedBy,
            'dispatched_at'      => $dispatchedAt,
            'delivered_at'       => $deliveredAt,
            'received_by_name'   => trim((string) ($data['received_by_name'] ?? '')) ?: null,
            'delivery_notes'     => trim((string) ($data['delivery_notes'] ?? '')) ?: null,
            'created_at'         => $now,
            'updated_at'         => $now,
        ]);

        if (! $inserted) {
            return false;
        }

        $dispatchId = (int) $this->db->insertID();

        if ($correspondenceId !== null) {
            $corr = $this->asArray()->where('organization_id', $organizationId)->find($correspondenceId);
            if ($corr !== null) {
                $mappedStatus = $status === 'delivered' ? 'delivered' : ($status === 'queued' ? (string) $corr['status'] : 'dispatched');
                $this->update($correspondenceId, ['status' => $mappedStatus, 'updated_at' => $now]);

                $this->recordTrackingEvent(
                    $organizationId,
                    $correspondenceId,
                    $status === 'delivered' ? 'delivered' : 'dispatched',
                    $dispatchedBy,
                    $fromDeptId,
                    $toDeptId,
                    (string) $corr['status'],
                    $mappedStatus,
                    trim((string) ($data['carrier_name'] ?? self::DISPATCH_CHANNELS[$channel])),
                    'Document dispatch ' . $dispatchNumber . ' (' . self::DISPATCH_CHANNELS[$channel] . ') to ' . $recipientName,
                    ['dispatch_id' => $dispatchId, 'dispatch_number' => $dispatchNumber, 'tracking_reference' => $data['tracking_reference'] ?? null],
                );
            }
        }

        if ($toDeptId !== null) {
            $headId = $this->getDepartmentHead($organizationId, $toDeptId);
            if ($headId !== null && $headId !== $dispatchedBy) {
                $this->sendNotification(
                    $headId,
                    'Incoming Document Dispatch: ' . $dispatchNumber,
                    'Dispatched to ' . $recipientName . ' via ' . self::DISPATCH_CHANNELS[$channel] . '.',
                    'info',
                    'correspondences/section/dispatches',
                );
            }
        }

        (new DomainEventBus($this->db))->publish($organizationId, 'DocumentDispatched', [
            'dispatch_id'       => $dispatchId,
            'dispatch_number'   => $dispatchNumber,
            'correspondence_id' => $correspondenceId,
            'document_id'       => $documentId,
            'channel'           => $channel,
            'status'            => $status,
        ]);

        return $dispatchId;
    }

    public function updateDispatchStatus(
        int $organizationId,
        int $dispatchId,
        string $status,
        int $actorId,
        array $details = [],
    ): bool {
        if (! $this->db->tableExists('correspondence_dispatches') || ! in_array($status, self::DISPATCH_STATUSES, true)) {
            return false;
        }

        $dispatch = $this->db->table('correspondence_dispatches')
            ->where('organization_id', $organizationId)
            ->where('dispatch_id', $dispatchId)
            ->get(1)
            ->getRowArray();

        if ($dispatch === null) {
            return false;
        }

        $now    = date('Y-m-d H:i:s');
        $update = [
            'status'     => $status,
            'updated_at' => $now,
        ];

        if (in_array($status, ['dispatched', 'in_transit'], true) && empty($dispatch['dispatched_at'])) {
            $update['dispatched_at'] = $now;
        }
        if ($status === 'delivered') {
            $update['dispatched_at'] = $dispatch['dispatched_at'] ?? $now;
            $update['delivered_at']  = $now;
        }
        if (! empty($details['tracking_reference'])) {
            $update['tracking_reference'] = trim((string) $details['tracking_reference']);
        }
        if (! empty($details['received_by_name'])) {
            $update['received_by_name'] = trim((string) $details['received_by_name']);
        }
        if (array_key_exists('delivery_notes', $details) && trim((string) $details['delivery_notes']) !== '') {
            $update['delivery_notes'] = trim((string) $details['delivery_notes']);
        }

        $updated = (bool) $this->db->table('correspondence_dispatches')
            ->where('dispatch_id', $dispatchId)
            ->update($update);

        if (! $updated) {
            return false;
        }

        if (! empty($dispatch['correspondence_id'])) {
            $corrId = (int) $dispatch['correspondence_id'];
            $corr   = $this->asArray()->where('organization_id', $organizationId)->find($corrId);
            if ($corr !== null) {
                $corrStatus = match ($status) {
                    'delivered'                => 'delivered',
                    'dispatched', 'in_transit' => 'dispatched',
                    default                    => (string) $corr['status'],
                };
                if ($corrStatus !== $corr['status']) {
                    $this->update($corrId, ['status' => $corrStatus, 'updated_at' => $now]);
                }

                $summary = 'Dispatch ' . $dispatch['dispatch_number'] . ' status -> ' . $status;
                if (! empty($update['received_by_name'])) {
                    $summary .= ' (received by ' . $update['received_by_name'] . ')';
                }
                $this->recordTrackingEvent(
                    $organizationId,
                    $corrId,
                    $status === 'delivered' ? 'delivered' : ($status === 'dispatched' ? 'dispatched' : 'status_changed'),
                    $actorId,
                    ! empty($dispatch['from_department_id']) ? (int) $dispatch['from_department_id'] : null,
                    ! empty($dispatch['to_department_id']) ? (int) $dispatch['to_department_id'] : null,
                    (string) $corr['status'],
                    $corrStatus,
                    $dispatch['carrier_name'] ?? null,
                    $summary,
                    ['dispatch_id' => $dispatchId, 'dispatch_status' => $status],
                );
            }
        }

        if (in_array($status, ['delivered', 'failed', 'returned'], true) && ! empty($dispatch['dispatched_by']) && (int) $dispatch['dispatched_by'] !== $actorId) {
            $this->sendNotification(
                (int) $dispatch['dispatched_by'],
                'Dispatch ' . ucfirst($status) . ': ' . $dispatch['dispatch_number'],
                'Dispatch to ' . $dispatch['recipient_name'] . ' is now ' . $status . (! empty($update['received_by_name']) ? (' (signed by ' . $update['received_by_name'] . ')') : '') . '.',
                $status === 'delivered' ? 'success' : 'warning',
                'correspondences/section/dispatches',
            );
        }

        (new DomainEventBus($this->db))->publish($organizationId, 'DocumentDispatchUpdated', [
            'dispatch_id'     => $dispatchId,
            'dispatch_number' => $dispatch['dispatch_number'],
            'status'          => $status,
        ]);

        return true;
    }

    public function getDispatches(int $organizationId, array $filters = []): array
    {
        if (! $this->db->tableExists('correspondence_dispatches')) {
            return [];
        }

        $builder = $this->db->table('correspondence_dispatches')
            ->select('correspondence_dispatches.*, correspondence.reference_no AS correspondence_ref, correspondence.subject AS correspondence_subject, documents.document_number, documents.title AS document_title, from_d.name AS from_department_name, to_d.name AS to_department_name, dispatcher.first_name AS dispatcher_first_name, dispatcher.last_name AS dispatcher_last_name')
            ->join('correspondence', 'correspondence.correspondence_id = correspondence_dispatches.correspondence_id', 'left')
            ->join('documents', 'documents.document_id = correspondence_dispatches.document_id', 'left')
            ->join('departments AS from_d', 'from_d.department_id = correspondence_dispatches.from_department_id', 'left')
            ->join('departments AS to_d', 'to_d.department_id = correspondence_dispatches.to_department_id', 'left')
            ->join('people AS dispatcher', 'dispatcher.person_id = correspondence_dispatches.dispatched_by', 'left')
            ->where('correspondence_dispatches.organization_id', $organizationId);

        if (! empty($filters['status'])) {
            $builder->where('correspondence_dispatches.status', (string) $filters['status']);
        }
        if (! empty($filters['correspondence_id'])) {
            $builder->where('correspondence_dispatches.correspondence_id', (int) $filters['correspondence_id']);
        }
        if (! empty($filters['channel'])) {
            $builder->where('correspondence_dispatches.channel', (string) $filters['channel']);
        }

        return $builder->orderBy('correspondence_dispatches.dispatch_id', 'DESC')->get()->getResultArray();
    }

    public function lookupByTrackingCode(int $organizationId, string $query): ?array
    {
        $code = trim($query);
        if ($code === '') {
            return null;
        }

        $row = $this->db->table($this->table)
            ->where('organization_id', $organizationId)
            ->groupStart()
            ->where('tracking_code', $code)
            ->orWhere('reference_no', $code)
            ->groupEnd()
            ->get(1)
            ->getRowArray();

        if ($row !== null) {
            return $this->getCorrespondenceDetails($organizationId, (int) $row['correspondence_id']);
        }

        if ($this->db->tableExists('correspondence_dispatches')) {
            $dispatch = $this->db->table('correspondence_dispatches')
                ->where('organization_id', $organizationId)
                ->groupStart()
                ->where('dispatch_number', $code)
                ->orWhere('tracking_reference', $code)
                ->groupEnd()
                ->get(1)
                ->getRowArray();

            if ($dispatch !== null && ! empty($dispatch['correspondence_id'])) {
                return $this->getCorrespondenceDetails($organizationId, (int) $dispatch['correspondence_id']);
            }
        }

        return null;
    }

    public function getFiltered(int $organizationId, array $filters = []): array
    {
        $recipientCorrIds = [];
        if (! empty($filters['department_id']) && $this->db->tableExists('correspondence_recipients')) {
            $rRows = $this->db->table('correspondence_recipients')
                ->select('correspondence_id')
                ->where('organization_id', $organizationId)
                ->where('department_id', (int) $filters['department_id'])
                ->get()
                ->getResultArray();

            foreach ($rRows as $rr) {
                $recipientCorrIds[] = (int) $rr['correspondence_id'];
            }
        }

        $builder = $this->db->table($this->table)
            ->select('correspondence.*, orig_d.name AS origin_department_name, target_d.name AS target_department_name, assignee.first_name AS assignee_first_name, assignee.last_name AS assignee_last_name')
            ->join('departments AS orig_d', 'orig_d.department_id = correspondence.origin_department_id', 'left')
            ->join('departments AS target_d', 'target_d.department_id = correspondence.target_department_id', 'left')
            ->join('people AS assignee', 'assignee.person_id = correspondence.assigned_to', 'left')
            ->where('correspondence.organization_id', $organizationId);

        if (! empty($filters['correspondence_type'])) {
            $builder->where('correspondence.correspondence_type', (string) $filters['correspondence_type']);
        }
        if (! empty($filters['direction'])) {
            $builder->where('correspondence.direction', (string) $filters['direction']);
        }
        if (! empty($filters['status'])) {
            $builder->where('correspondence.status', (string) $filters['status']);
        }
        if (! empty($filters['priority'])) {
            $builder->where('correspondence.priority', (string) $filters['priority']);
        }
        if (! empty($filters['overdue'])) {
            $builder->where('correspondence.requires_response', 1)
                ->where('correspondence.due_date !=', null)
                ->where('correspondence.due_date <', date('Y-m-d H:i:s'))
                ->whereNotIn('correspondence.status', ['responded', 'closed', 'archived']);
        }
        if (! empty($filters['department_id'])) {
            $deptId = (int) $filters['department_id'];
            $builder->groupStart()
                ->where('correspondence.origin_department_id', $deptId)
                ->orWhere('correspondence.target_department_id', $deptId);
            if ($recipientCorrIds !== []) {
                $builder->orWhereIn('correspondence.correspondence_id', $recipientCorrIds);
            }
            $builder->groupEnd();
        }
        if (! empty($filters['search'])) {
            $term = trim((string) $filters['search']);
            $builder->groupStart()
                ->like('correspondence.reference_no', $term)
                ->orLike('correspondence.tracking_code', $term)
                ->orLike('correspondence.subject', $term)
                ->orLike('correspondence.sender', $term)
                ->orLike('correspondence.recipient', $term)
                ->groupEnd();
        }

        $rows = $builder->orderBy('correspondence.correspondence_id', 'DESC')->get()->getResultArray();
        $now  = date('Y-m-d H:i:s');

        foreach ($rows as &$row) {
            $row['is_overdue'] = (int) ($row['requires_response'] ?? 0) === 1
                && ! empty($row['due_date'])
                && $row['due_date'] < $now
                && ! in_array($row['status'], ['responded', 'closed', 'archived'], true);
        }
        unset($row);

        return $rows;
    }

    public function getOverdueCorrespondences(int $organizationId): array
    {
        return $this->getFiltered($organizationId, ['overdue' => true]);
    }

    public function getCorrespondenceDetails(int $organizationId, int $correspondenceId): ?array
    {
        $rows = $this->getFiltered($organizationId);
        $item = null;

        foreach ($rows as $row) {
            if ((int) $row['correspondence_id'] === $correspondenceId) {
                $item = $row;
                break;
            }
        }

        if ($item === null) {
            return null;
        }

        $item['recipients'] = $this->db->tableExists('correspondence_recipients')
            ? $this->db->table('correspondence_recipients')
                ->select('correspondence_recipients.*, departments.name AS department_name, person.first_name AS person_first_name, person.last_name AS person_last_name, ack.first_name AS ack_first_name, ack.last_name AS ack_last_name')
                ->join('departments', 'departments.department_id = correspondence_recipients.department_id', 'left')
                ->join('people AS person', 'person.person_id = correspondence_recipients.person_id', 'left')
                ->join('people AS ack', 'ack.person_id = correspondence_recipients.acknowledged_by', 'left')
                ->where('correspondence_recipients.organization_id', $organizationId)
                ->where('correspondence_recipients.correspondence_id', $correspondenceId)
                ->orderBy('correspondence_recipients.recipient_row_id', 'ASC')
                ->get()
                ->getResultArray()
            : [];

        $ackCount = 0;

        foreach ($item['recipients'] as $rec) {
            if ($rec['status'] === 'acknowledged') {
                $ackCount++;
            }
        }
        $item['acknowledged_recipients'] = $ackCount;
        $item['total_recipients']        = count($item['recipients']);

        $item['dispatches'] = $this->getDispatches($organizationId, ['correspondence_id' => $correspondenceId]);

        $item['tracking_events'] = $this->db->tableExists('correspondence_tracking_events')
            ? $this->db->table('correspondence_tracking_events')
                ->select('correspondence_tracking_events.*, actor.first_name AS actor_first_name, actor.last_name AS actor_last_name, from_d.name AS from_department_name, to_d.name AS to_department_name')
                ->join('people AS actor', 'actor.person_id = correspondence_tracking_events.actor_id', 'left')
                ->join('departments AS from_d', 'from_d.department_id = correspondence_tracking_events.from_department_id', 'left')
                ->join('departments AS to_d', 'to_d.department_id = correspondence_tracking_events.to_department_id', 'left')
                ->where('correspondence_tracking_events.organization_id', $organizationId)
                ->where('correspondence_tracking_events.correspondence_id', $correspondenceId)
                ->orderBy('correspondence_tracking_events.event_id', 'ASC')
                ->get()
                ->getResultArray()
            : [];

        $item['linked_document'] = (! empty($item['linked_document_id']) && $this->db->tableExists('documents'))
            ? model(Document::class)->asArray()->where('organization_id', $organizationId)->find((int) $item['linked_document_id'])
            : null;

        $item['attachments'] = $this->db->tableExists('documents')
            ? model(Document::class)->getForEntity($organizationId, 'correspondence', $correspondenceId)
            : [];

        $item['replies'] = $this->asArray()
            ->where('organization_id', $organizationId)
            ->where('parent_correspondence_id', $correspondenceId)
            ->orderBy('correspondence_id', 'ASC')
            ->findAll();

        return $item;
    }

    public function getDashboardCounts(int $organizationId): array
    {
        $rows   = $this->getFiltered($organizationId);
        $counts = [
            'total'                => count($rows),
            'incoming_letter'      => 0,
            'outgoing_letter'      => 0,
            'internal_memo'        => 0,
            'official_notice'      => 0,
            'overdue'              => 0,
            'dispatches_in_flight' => 0,
            'dispatches_delivered' => 0,
        ];

        foreach ($rows as $row) {
            $type = (string) ($row['correspondence_type'] ?? self::DIRECTION_TO_TYPE[$row['direction'] ?? 'incoming'] ?? 'incoming_letter');
            if (isset($counts[$type])) {
                $counts[$type]++;
            }
            if (! empty($row['is_overdue'])) {
                $counts['overdue']++;
            }
        }

        if ($this->db->tableExists('correspondence_dispatches')) {
            $dispatches = $this->db->table('correspondence_dispatches')
                ->select('status')
                ->where('organization_id', $organizationId)
                ->get()
                ->getResultArray();

            foreach ($dispatches as $d) {
                if (in_array($d['status'], ['queued', 'dispatched', 'in_transit'], true)) {
                    $counts['dispatches_in_flight']++;
                } elseif ($d['status'] === 'delivered') {
                    $counts['dispatches_delivered']++;
                }
            }
        }

        return $counts;
    }

    private function populateRecipients(
        int $organizationId,
        int $correspondenceId,
        string $type,
        string $subject,
        string $referenceNo,
        array $data,
        ?int $targetDeptId,
        ?int $createdBy,
    ): void {
        if (! $this->db->tableExists('correspondence_recipients')) {
            return;
        }

        $now        = date('Y-m-d H:i:s');
        $seenDepts  = [];
        $seenPeople = [];
        $notifyLink = 'correspondences?correspondence_id=' . $correspondenceId;
        $notifTitle = self::CORRESPONDENCE_TYPES[$type] . ': ' . $referenceNo;

        $broadcastAll = ! empty($data['broadcast_all_departments']);
        if ($broadcastAll && $this->db->tableExists('departments')) {
            $depts = $this->db->table('departments')
                ->where('organization_id', $organizationId)
                ->get()
                ->getResultArray();

            foreach ($depts as $dept) {
                $deptId = (int) $dept['department_id'];
                if (isset($seenDepts[$deptId])) {
                    continue;
                }
                $seenDepts[$deptId] = true;
                $this->db->table('correspondence_recipients')->insert([
                    'organization_id'   => $organizationId,
                    'correspondence_id' => $correspondenceId,
                    'recipient_type'    => 'department',
                    'department_id'     => $deptId,
                    'distribution_role' => 'to',
                    'status'            => 'pending',
                    'created_at'        => $now,
                ]);
                $headId = ! empty($dept['head_employee_id']) ? (int) $dept['head_employee_id'] : null;
                if ($headId !== null && $headId !== $createdBy) {
                    $this->sendNotification($headId, $notifTitle, $subject, 'info', $notifyLink);
                }
            }
        }

        $toDeptIds = array_filter(array_map('intval', (array) ($data['recipient_department_ids'] ?? [])));
        if ($targetDeptId !== null && $targetDeptId > 0) {
            $toDeptIds[] = $targetDeptId;
        }

        foreach (array_unique($toDeptIds) as $deptId) {
            if (isset($seenDepts[$deptId])) {
                continue;
            }
            $seenDepts[$deptId] = true;
            $this->db->table('correspondence_recipients')->insert([
                'organization_id'   => $organizationId,
                'correspondence_id' => $correspondenceId,
                'recipient_type'    => 'department',
                'department_id'     => $deptId,
                'distribution_role' => 'to',
                'status'            => 'pending',
                'created_at'        => $now,
            ]);
            $headId = $this->getDepartmentHead($organizationId, $deptId);
            if ($headId !== null && $headId !== $createdBy) {
                $this->sendNotification($headId, $notifTitle, $subject, 'info', $notifyLink);
            }
        }

        $ccDeptIds = array_filter(array_map('intval', (array) ($data['cc_department_ids'] ?? [])));

        foreach (array_unique($ccDeptIds) as $deptId) {
            if (isset($seenDepts[$deptId])) {
                continue;
            }
            $seenDepts[$deptId] = true;
            $this->db->table('correspondence_recipients')->insert([
                'organization_id'   => $organizationId,
                'correspondence_id' => $correspondenceId,
                'recipient_type'    => 'department',
                'department_id'     => $deptId,
                'distribution_role' => 'cc',
                'status'            => 'pending',
                'created_at'        => $now,
            ]);
        }

        $personIds = array_filter(array_map('intval', (array) ($data['recipient_person_ids'] ?? [])));
        if (! empty($data['recipient_person_id'])) {
            $personIds[] = (int) $data['recipient_person_id'];
        }

        foreach (array_unique($personIds) as $personId) {
            if (isset($seenPeople[$personId])) {
                continue;
            }
            $seenPeople[$personId] = true;
            $this->db->table('correspondence_recipients')->insert([
                'organization_id'   => $organizationId,
                'correspondence_id' => $correspondenceId,
                'recipient_type'    => 'person',
                'person_id'         => $personId,
                'distribution_role' => 'to',
                'status'            => 'pending',
                'created_at'        => $now,
            ]);
            if ($personId !== $createdBy) {
                $this->sendNotification($personId, $notifTitle, $subject, 'info', $notifyLink);
            }
        }
    }

    private function recordTrackingEvent(
        int $organizationId,
        int $correspondenceId,
        string $eventType,
        ?int $actorId,
        ?int $fromDepartmentId,
        ?int $toDepartmentId,
        ?string $fromStatus,
        ?string $toStatus,
        ?string $locationNote,
        string $summary,
        array $metadata = [],
    ): void {
        if (! $this->db->tableExists('correspondence_tracking_events')) {
            return;
        }

        $this->db->table('correspondence_tracking_events')->insert([
            'organization_id'    => $organizationId,
            'correspondence_id'  => $correspondenceId,
            'event_type'         => $eventType,
            'actor_id'           => $actorId,
            'from_department_id' => $fromDepartmentId,
            'to_department_id'   => $toDepartmentId,
            'from_status'        => $fromStatus,
            'to_status'          => $toStatus,
            'location_note'      => $locationNote !== null && trim($locationNote) !== '' ? substr(trim($locationNote), 0, 150) : null,
            'summary'            => substr($summary, 0, 255),
            'metadata_json'      => $metadata === [] ? null : json_encode($metadata),
            'created_at'         => date('Y-m-d H:i:s'),
        ]);
    }

    private function getDepartmentHead(int $organizationId, int $departmentId): ?int
    {
        if (! $this->db->tableExists('departments')) {
            return null;
        }

        $dept = $this->db->table('departments')
            ->select('head_employee_id')
            ->where('organization_id', $organizationId)
            ->where('department_id', $departmentId)
            ->get(1)
            ->getRowArray();

        return ! empty($dept['head_employee_id']) ? (int) $dept['head_employee_id'] : null;
    }

    private function getEmployeeDepartments(int $organizationId, int $personId): array
    {
        $depts = [];
        if ($this->db->tableExists('employee_assignments')) {
            $builder = $this->db->table('employee_assignments')
                ->select('department_id')
                ->where('organization_id', $organizationId)
                ->where('employee_id', $personId);
            if ($this->db->fieldExists('status', 'employee_assignments')) {
                $builder->where('status', 'active');
            }

            foreach ($builder->get()->getResultArray() as $row) {
                if (! empty($row['department_id'])) {
                    $depts[(int) $row['department_id']] = true;
                }
            }
        }
        if ($this->db->tableExists('departments')) {
            $headed = $this->db->table('departments')
                ->select('department_id')
                ->where('organization_id', $organizationId)
                ->where('head_employee_id', $personId)
                ->get()
                ->getResultArray();

            foreach ($headed as $row) {
                $depts[(int) $row['department_id']] = true;
            }
        }

        return array_keys($depts);
    }

    private function normalizeDateTime(string $raw): string
    {
        $clean = str_replace('T', ' ', trim($raw));
        if (strlen($clean) === 10) {
            return $clean . ' 23:59:59';
        }
        if (strlen($clean) === 16) {
            return $clean . ':00';
        }

        $ts = strtotime($clean);

        return $ts !== false ? date('Y-m-d H:i:s', $ts) : date('Y-m-d H:i:s');
    }

    private function sendNotification(int $personId, string $title, string $message, string $type = 'info', ?string $link = null): void
    {
        if ($personId <= 0 || ! $this->db->tableExists('notifications') || ! $this->db->tableExists('people')) {
            return;
        }

        $exists = $this->db->table('people')->where('person_id', $personId)->countAllResults() > 0;
        if (! $exists) {
            return;
        }

        (new Notification($this->db))->create($personId, $title, $message, $type, $link);
    }
}
