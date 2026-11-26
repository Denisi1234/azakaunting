<?php

namespace App\Models;

use App\Libraries\CommunicationService;
use App\Libraries\DomainEventBus;
use CodeIgniter\Model;
use Throwable;

class ServiceTicket extends Model
{
    public const TYPES = [
        'enquiry'        => 'Customer Enquiry',
        'complaint'      => 'Complaint',
        'support_ticket' => 'Support Ticket',
        'request'        => 'Service Request',
        'incident'       => 'Incident Report',
    ];

    public const PRIORITIES = [
        'low'    => 'Low',
        'normal' => 'Normal',
        'high'   => 'High',
        'urgent' => 'Urgent',
    ];

    public const SEVERITIES = [
        'minor'    => 'Minor',
        'moderate' => 'Moderate',
        'major'    => 'Major',
        'critical' => 'Critical',
    ];

    public const STATUSES = [
        'open'             => 'Open / New',
        'acknowledged'     => 'Acknowledged',
        'assigned'         => 'Assigned',
        'in_progress'      => 'In Progress',
        'pending_customer' => 'Awaiting Customer',
        'escalated'        => 'Escalated',
        'resolved'         => 'Resolved',
        'closed'           => 'Closed',
        'reopened'         => 'Reopened',
    ];

    public const CLOSED_STATUSES = ['resolved', 'closed'];

    public const CHANNELS = [
        'portal'   => 'Self-Service Portal',
        'walk_in'  => 'Reception / Walk-In',
        'phone'    => 'Phone Call',
        'email'    => 'Email',
        'whatsapp' => 'WhatsApp / Chat',
        'website'  => 'Web Contact Form',
        'internal' => 'Internal Desk',
    ];

    public const CATEGORIES = [
        'general'         => 'General Enquiry',
        'billing'         => 'Billing & Invoicing',
        'delivery'        => 'Delivery & Fulfillment',
        'product_quality' => 'Product Quality / Defect',
        'technical'       => 'Technical Support',
        'service_quality' => 'Customer Experience / Staff',
        'pricing_quote'   => 'Quotation & Pricing',
        'account'         => 'Account / Contract',
        'other'           => 'Other',
    ];

    public const PARTY_TYPES = [
        'customer' => 'Registered Customer',
        'visitor'  => 'Reception Visitor',
        'lead'     => 'Prospect / Lead',
        'external' => 'External Party',
        'internal' => 'Internal Staff',
    ];

    protected $table            = 'service_tickets';
    protected $primaryKey       = 'ticket_id';
    protected $useAutoIncrement = true;
    protected $allowedFields    = [
        'organization_id',
        'ticket_number',
        'tracking_code',
        'ticket_type',
        'party_type',
        'customer_id',
        'visitor_id',
        'visit_id',
        'lead_id',
        'sale_id',
        'requester_name',
        'requester_email',
        'requester_phone',
        'requester_company',
        'channel',
        'category',
        'severity',
        'subject',
        'description',
        'reporter_id',
        'department_id',
        'assigned_to',
        'assigned_by',
        'assigned_at',
        'priority',
        'status',
        'sla_policy_id',
        'first_response_due_at',
        'first_responded_at',
        'resolution_due_at',
        'sla_status',
        'sla_breached',
        'escalation_level',
        'escalated_to',
        'escalated_at',
        'root_cause',
        'resolution_summary',
        'preventive_action',
        'resolved_by',
        'created_at',
        'resolved_at',
        'closed_at',
        'closed_by',
        'reopened_count',
        'feedback_requested_at',
        'feedback_submitted_at',
        'csat_score',
        'updated_at',
    ];

    public function resolve(int $ticketId): bool
    {
        $row = $this->asArray()->find($ticketId);
        if ($row === null) {
            return false;
        }

        return $this->resolveTicket(
            (int) ($row['organization_id'] ?? 1),
            $ticketId,
            (int) ($row['assigned_to'] ?? $row['reporter_id'] ?? 0),
        );
    }

    public function createCase(array $data): int|false
    {
        if (! $this->db->tableExists($this->table)) {
            return false;
        }

        $organizationId = (int) ($data['organization_id'] ?? 0);
        $subject = trim((string) ($data['subject'] ?? ''));
        if ($organizationId <= 0 || $subject === '') {
            return false;
        }

        $ticketType = array_key_exists((string) ($data['ticket_type'] ?? ''), self::TYPES)
            ? (string) $data['ticket_type']
            : 'enquiry';
        $priority = array_key_exists((string) ($data['priority'] ?? ''), self::PRIORITIES)
            ? (string) $data['priority']
            : ($ticketType === 'complaint' ? 'high' : 'normal');
        $severity = array_key_exists((string) ($data['severity'] ?? ''), self::SEVERITIES)
            ? (string) $data['severity']
            : ($ticketType === 'complaint' ? 'major' : 'moderate');
        $channel = array_key_exists((string) ($data['channel'] ?? ''), self::CHANNELS)
            ? (string) $data['channel']
            : 'portal';
        $category = array_key_exists((string) ($data['category'] ?? ''), self::CATEGORIES)
            ? (string) $data['category']
            : 'general';

        $customerId = ! empty($data['customer_id']) ? (int) $data['customer_id'] : null;
        $visitorId = ! empty($data['visitor_id']) ? (int) $data['visitor_id'] : null;
        $visitId = ! empty($data['visit_id']) ? (int) $data['visit_id'] : null;
        $leadId = ! empty($data['lead_id']) ? (int) $data['lead_id'] : null;
        $saleId = ! empty($data['sale_id']) ? (int) $data['sale_id'] : null;

        $requesterName = trim((string) ($data['requester_name'] ?? ''));
        $requesterEmail = strtolower(trim((string) ($data['requester_email'] ?? '')));
        $requesterPhone = trim((string) ($data['requester_phone'] ?? ''));
        $requesterCompany = trim((string) ($data['requester_company'] ?? ''));

        $resolvedParty = $this->resolveExternalPartyContext(
            $organizationId,
            $customerId,
            $visitorId,
            $visitId,
            $leadId,
            $requesterName,
            $requesterEmail,
            $requesterPhone,
            $requesterCompany,
            (string) ($data['party_type'] ?? ''),
        );
        $customerId = $resolvedParty['customer_id'];
        $visitorId = $resolvedParty['visitor_id'];
        $requesterName = $resolvedParty['requester_name'];
        $requesterEmail = $resolvedParty['requester_email'];
        $requesterPhone = $resolvedParty['requester_phone'];
        $requesterCompany = $resolvedParty['requester_company'];
        $partyType = $resolvedParty['party_type'];

        $slaPolicy = null;
        $slaPolicyId = ! empty($data['sla_policy_id']) ? (int) $data['sla_policy_id'] : null;
        if ($this->db->tableExists('service_sla_policies')) {
            $slaModel = model(ServiceSlaPolicy::class);
            if ($slaPolicyId !== null) {
                $slaPolicy = $this->db->table('service_sla_policies')
                    ->where('organization_id', $organizationId)
                    ->where('sla_policy_id', $slaPolicyId)
                    ->get()
                    ->getRowArray();
            }
            $slaPolicy ??= $slaModel->resolveMatchingPolicy($organizationId, $ticketType, $priority);
            $slaPolicyId = $slaPolicy !== null ? (int) $slaPolicy['sla_policy_id'] : null;
        }

        $now = date('Y-m-d H:i:s');
        $firstResponseMinutes = max(5, (int) ($slaPolicy['first_response_minutes'] ?? 120));
        $resolutionMinutes = max($firstResponseMinutes, (int) ($slaPolicy['resolution_minutes'] ?? 1440));

        $departmentId = ! empty($data['department_id'])
            ? (int) $data['department_id']
            : (! empty($slaPolicy['default_department_id']) ? (int) $slaPolicy['default_department_id'] : null);
        $assignedTo = ! empty($data['assigned_to']) ? (int) $data['assigned_to'] : null;
        $reporterId = ! empty($data['reporter_id']) ? (int) $data['reporter_id'] : ($customerId ?? 0);

        $ticketNumber = $this->generateTicketNumber($organizationId, $ticketType);
        $trackingCode = strtoupper(bin2hex(random_bytes(5)));
        $status = $assignedTo !== null ? 'assigned' : 'open';

        $row = [
            'organization_id' => $organizationId,
            'ticket_type'     => $ticketType,
            'subject'         => mb_substr($subject, 0, 200),
            'description'     => trim((string) ($data['description'] ?? '')),
            'reporter_id'     => $reporterId,
            'department_id'   => $departmentId,
            'assigned_to'     => $assignedTo,
            'priority'        => $priority,
            'status'          => $status,
            'created_at'      => $now,
        ];

        $extended = [
            'ticket_number'         => $ticketNumber,
            'tracking_code'         => $trackingCode,
            'party_type'            => $partyType,
            'customer_id'           => $customerId,
            'visitor_id'            => $visitorId,
            'visit_id'              => $visitId,
            'lead_id'               => $leadId,
            'sale_id'               => $saleId,
            'requester_name'        => $requesterName !== '' ? mb_substr($requesterName, 0, 150) : null,
            'requester_email'       => $requesterEmail !== '' ? mb_substr($requesterEmail, 0, 150) : null,
            'requester_phone'       => $requesterPhone !== '' ? mb_substr($requesterPhone, 0, 40) : null,
            'requester_company'     => $requesterCompany !== '' ? mb_substr($requesterCompany, 0, 150) : null,
            'channel'               => $channel,
            'category'              => $category,
            'severity'              => $severity,
            'sla_policy_id'         => $slaPolicyId,
            'first_response_due_at' => date('Y-m-d H:i:s', strtotime($now) + ($firstResponseMinutes * 60)),
            'resolution_due_at'     => date('Y-m-d H:i:s', strtotime($now) + ($resolutionMinutes * 60)),
            'sla_status'            => 'on_track',
            'sla_breached'          => 0,
            'assigned_by'           => $assignedTo !== null ? ($reporterId > 0 ? $reporterId : null) : null,
            'assigned_at'           => $assignedTo !== null ? $now : null,
            'escalation_level'      => 0,
            'updated_at'            => $now,
        ];

        foreach ($extended as $col => $val) {
            if ($this->db->fieldExists($col, $this->table)) {
                $row[$col] = $val;
            }
        }

        if (! $this->insert($row)) {
            return false;
        }

        $ticketId = (int) $this->getInsertID();
        $actorType = ! empty($data['actor_type']) ? (string) $data['actor_type'] : ($reporterId > 0 && $partyType === 'internal' ? 'staff' : $partyType);
        $actorLabel = $requesterName !== '' ? $requesterName : ($reporterId > 0 ? $this->personName($reporterId) : 'External Party');

        $this->appendJourneyUpdate($organizationId, $ticketId, [
            'actor_type'  => $actorType,
            'actor_id'    => $reporterId > 0 ? $reporterId : null,
            'actor_name'  => $actorLabel,
            'update_type' => $ticketType === 'enquiry' ? 'enquiry_received' : 'created',
            'is_internal' => 0,
            'status_from' => null,
            'status_to'   => $status,
            'body'        => trim((string) ($data['description'] ?? '')) !== ''
                ? trim((string) ($data['description'] ?? ''))
                : (self::TYPES[$ticketType] . ' logged via ' . (self::CHANNELS[$channel] ?? $channel)),
        ]);

        $this->syncCrmInteraction($organizationId, $customerId, $leadId, $reporterId > 0 ? $reporterId : ($assignedTo ?? 1), $ticketNumber, $subject, $channel, $row['description']);
        $this->notifyOnCaseCreated($organizationId, $ticketId, $ticketNumber, $trackingCode, $ticketType, $subject, $priority, $assignedTo, $departmentId, $requesterEmail, $requesterName);
        $this->publishEvent($organizationId, 'ServiceCaseCreated', [
            'ticket_id'     => $ticketId,
            'ticket_number' => $ticketNumber,
            'ticket_type'   => $ticketType,
            'priority'      => $priority,
            'party_type'    => $partyType,
        ]);

        return $ticketId;
    }

    public function assignTicket(
        int $organizationId,
        int $ticketId,
        ?int $departmentId,
        ?int $assignedTo,
        int $actorId,
        string $note = ''
    ): bool {
        $ticket = $this->findScoped($organizationId, $ticketId);
        if ($ticket === null) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $newStatus = $ticket['status'] === 'open' && $assignedTo !== null ? 'assigned' : $ticket['status'];
        $update = [
            'department_id' => $departmentId ?: $ticket['department_id'],
            'assigned_to'   => $assignedTo,
            'status'        => $newStatus,
            'assigned_by'   => $actorId > 0 ? $actorId : null,
            'assigned_at'   => $now,
            'updated_at'    => $now,
        ];

        $this->updateFiltered($ticketId, $update);

        $assigneeLabel = $assignedTo !== null ? $this->personName($assignedTo) : 'Unassigned';
        $body = 'Assigned to ' . $assigneeLabel . ($note !== '' ? ' — ' . $note : '');
        $this->appendJourneyUpdate($organizationId, $ticketId, [
            'actor_type'  => 'staff',
            'actor_id'    => $actorId > 0 ? $actorId : null,
            'actor_name'  => $this->personName($actorId),
            'update_type' => 'assigned',
            'is_internal' => 0,
            'status_from' => $ticket['status'],
            'status_to'   => $newStatus,
            'body'        => $body,
        ]);

        if ($assignedTo !== null && $assignedTo > 0) {
            $this->safeNotify(
                $organizationId,
                $assignedTo,
                'Assigned Case: ' . ($ticket['ticket_number'] ?? ('#' . $ticketId)),
                $ticket['subject'] . ($note !== '' ? ' — ' . $note : ''),
                'info',
                'service_tickets?ticket_id=' . $ticketId,
                'service_ticket',
                $ticketId,
            );
        }

        return true;
    }

    public function addUpdate(int $organizationId, int $ticketId, array $data): int|false
    {
        $ticket = $this->findScoped($organizationId, $ticketId);
        if ($ticket === null) {
            return false;
        }

        $body = trim((string) ($data['body'] ?? ''));
        if ($body === '') {
            return false;
        }

        $isInternal = ! empty($data['is_internal']) ? 1 : 0;
        $actorType = (string) ($data['actor_type'] ?? 'staff');
        $actorId = ! empty($data['actor_id']) ? (int) $data['actor_id'] : null;
        $actorName = trim((string) ($data['actor_name'] ?? ''));
        if ($actorName === '' && $actorId !== null) {
            $actorName = $this->personName($actorId);
        }

        $nextStatus = trim((string) ($data['next_status'] ?? ''));
        $statusTo = $ticket['status'];
        if ($nextStatus !== '' && array_key_exists($nextStatus, self::STATUSES)) {
            $statusTo = $nextStatus;
        } elseif ($actorType === 'staff' && $isInternal === 0 && in_array($ticket['status'], ['open', 'acknowledged', 'assigned'], true)) {
            $statusTo = 'in_progress';
        } elseif ($actorType !== 'staff' && in_array($ticket['status'], ['pending_customer', 'resolved'], true)) {
            $statusTo = $ticket['status'] === 'resolved' ? 'reopened' : 'in_progress';
        }

        $updateType = (string) ($data['update_type'] ?? ($isInternal === 1
            ? 'internal_note'
            : ($actorType === 'staff' ? 'public_reply' : 'customer_reply')));

        $updateId = $this->appendJourneyUpdate($organizationId, $ticketId, [
            'actor_type'  => $actorType,
            'actor_id'    => $actorId,
            'actor_name'  => $actorName !== '' ? $actorName : 'Support Desk',
            'update_type' => $updateType,
            'is_internal' => $isInternal,
            'status_from' => $ticket['status'],
            'status_to'   => $statusTo,
            'body'        => $body,
        ]);

        $now = date('Y-m-d H:i:s');
        $ticketPatch = [
            'status'     => $statusTo,
            'updated_at' => $now,
        ];
        if ($actorType === 'staff' && $isInternal === 0 && empty($ticket['first_responded_at'])) {
            $ticketPatch['first_responded_at'] = $now;
        }
        if ($statusTo === 'reopened' && $ticket['status'] !== 'reopened') {
            $ticketPatch['reopened_count'] = (int) ($ticket['reopened_count'] ?? 0) + 1;
            $ticketPatch['resolved_at'] = null;
        }
        $this->updateFiltered($ticketId, $ticketPatch);

        $ticketRef = (string) ($ticket['ticket_number'] ?: ('#' . $ticketId));
        if ($actorType === 'staff' && $isInternal === 0 && ! empty($ticket['requester_email'])) {
            $this->queueCustomerUpdateEmail($organizationId, $ticketId, $ticketRef, (string) $ticket['tracking_code'], (string) $ticket['requester_email'], 'Update on ' . $ticketRef . ': ' . $ticket['subject'], $body);
        } elseif ($actorType !== 'staff' && ! empty($ticket['assigned_to'])) {
            $this->safeNotify(
                $organizationId,
                (int) $ticket['assigned_to'],
                'External Reply on ' . $ticketRef,
                mb_substr($body, 0, 180),
                'info',
                'service_tickets?ticket_id=' . $ticketId,
                'service_ticket',
                $ticketId,
            );
        }

        return $updateId;
    }

    public function escalateTicket(int $organizationId, int $ticketId, array $data): int|false
    {
        $ticket = $this->findScoped($organizationId, $ticketId);
        if ($ticket === null) {
            return false;
        }

        $reason = trim((string) ($data['reason'] ?? ''));
        if ($reason === '') {
            return false;
        }

        $fromLevel = (int) ($ticket['escalation_level'] ?? 0);
        $toLevel = isset($data['to_level']) && (int) $data['to_level'] > $fromLevel
            ? min(5, (int) $data['to_level'])
            : min(5, $fromLevel + 1);
        $escalatedTo = ! empty($data['escalated_to_employee_id']) ? (int) $data['escalated_to_employee_id'] : (! empty($data['escalated_to']) ? (int) $data['escalated_to'] : null);
        $escalatedDept = ! empty($data['escalated_to_department_id']) ? (int) $data['escalated_to_department_id'] : (! empty($data['department_id']) ? (int) $data['department_id'] : null);
        $escalatedBy = ! empty($data['escalated_by']) ? (int) $data['escalated_by'] : null;
        $triggerType = trim((string) ($data['trigger_type'] ?? 'manual')) ?: 'manual';
        $now = date('Y-m-d H:i:s');

        $escalationId = false;
        if ($this->db->tableExists('service_ticket_escalations')) {
            $inserted = $this->db->table('service_ticket_escalations')->insert([
                'organization_id'            => $organizationId,
                'ticket_id'                  => $ticketId,
                'from_level'                 => $fromLevel,
                'to_level'                   => $toLevel,
                'escalated_from_employee_id' => ! empty($ticket['assigned_to']) ? (int) $ticket['assigned_to'] : null,
                'escalated_to_employee_id'   => $escalatedTo,
                'escalated_to_department_id' => $escalatedDept,
                'trigger_type'               => $triggerType,
                'reason'                     => $reason,
                'escalated_by'               => $escalatedBy,
                'created_at'                 => $now,
            ]);
            $escalationId = $inserted ? (int) $this->db->insertID() : false;
        }

        $newPriority = match ($ticket['priority'] ?? 'normal') {
            'low'   => 'normal',
            'normal' => 'high',
            default => 'urgent',
        };

        $patch = [
            'escalation_level' => $toLevel,
            'escalated_to'     => $escalatedTo,
            'escalated_at'     => $now,
            'status'           => 'escalated',
            'priority'         => $newPriority,
            'updated_at'       => $now,
        ];
        if ($escalatedDept !== null) {
            $patch['department_id'] = $escalatedDept;
        }
        if ($escalatedTo !== null && ! empty($data['reassign_on_escalation'])) {
            $patch['assigned_to'] = $escalatedTo;
            $patch['assigned_at'] = $now;
        }
        if ($triggerType === 'sla_breach') {
            $patch['sla_breached'] = 1;
            $patch['sla_status'] = 'breached';
        }
        $this->updateFiltered($ticketId, $patch);

        $targetName = $escalatedTo !== null ? $this->personName($escalatedTo) : 'Escalation Desk';
        $this->appendJourneyUpdate($organizationId, $ticketId, [
            'actor_type'  => $triggerType === 'sla_breach' ? 'system' : 'staff',
            'actor_id'    => $escalatedBy,
            'actor_name'  => $escalatedBy !== null ? $this->personName($escalatedBy) : 'SLA Watchdog',
            'update_type' => 'escalated',
            'is_internal' => 0,
            'status_from' => $ticket['status'],
            'status_to'   => 'escalated',
            'body'        => 'Escalated to Level ' . $toLevel . ' (' . $targetName . '): ' . $reason,
        ]);

        if ($escalatedTo !== null && $escalatedTo > 0) {
            $ticketRef = (string) ($ticket['ticket_number'] ?: ('#' . $ticketId));
            $this->safeNotify(
                $organizationId,
                $escalatedTo,
                'Escalation L' . $toLevel . ': ' . $ticketRef,
                $ticket['subject'] . ' — ' . $reason,
                'danger',
                'service_tickets?ticket_id=' . $ticketId,
                'service_ticket',
                $ticketId,
            );
        }

        $this->publishEvent($organizationId, 'ServiceCaseEscalated', [
            'ticket_id'        => $ticketId,
            'escalation_level' => $toLevel,
            'trigger_type'     => $triggerType,
        ]);

        return $escalationId;
    }

    public function acknowledgeEscalation(int $organizationId, int $escalationId, int $actorId): bool
    {
        if (! $this->db->tableExists('service_ticket_escalations')) {
            return false;
        }

        return $this->db->table('service_ticket_escalations')
            ->where('organization_id', $organizationId)
            ->where('escalation_id', $escalationId)
            ->update([
                'acknowledged_at' => date('Y-m-d H:i:s'),
                'acknowledged_by' => $actorId > 0 ? $actorId : null,
            ]);
    }

    public function changeStatus(int $organizationId, int $ticketId, string $newStatus, int $actorId, string $note = ''): bool
    {
        if (! array_key_exists($newStatus, self::STATUSES)) {
            return false;
        }

        $ticket = $this->findScoped($organizationId, $ticketId);
        if ($ticket === null) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $patch = [
            'status'     => $newStatus,
            'updated_at' => $now,
        ];

        if ($newStatus === 'closed') {
            $patch['closed_at'] = $now;
            $patch['closed_by'] = $actorId > 0 ? $actorId : null;
            if (empty($ticket['resolved_at'])) {
                $patch['resolved_at'] = $now;
                $patch['resolved_by'] = $actorId > 0 ? $actorId : null;
            }
        } elseif ($newStatus === 'reopened') {
            $patch['reopened_count'] = (int) ($ticket['reopened_count'] ?? 0) + 1;
            $patch['resolved_at'] = null;
            $patch['closed_at'] = null;
        } elseif ($newStatus === 'acknowledged' && empty($ticket['first_responded_at'])) {
            $patch['first_responded_at'] = $now;
        }

        $this->updateFiltered($ticketId, $patch);
        $this->appendJourneyUpdate($organizationId, $ticketId, [
            'actor_type'  => 'staff',
            'actor_id'    => $actorId > 0 ? $actorId : null,
            'actor_name'  => $this->personName($actorId),
            'update_type' => $newStatus === 'closed' ? 'closed' : ($newStatus === 'reopened' ? 'reopened' : 'status_changed'),
            'is_internal' => 0,
            'status_from' => $ticket['status'],
            'status_to'   => $newStatus,
            'body'        => 'Status updated to ' . self::STATUSES[$newStatus] . ($note !== '' ? ': ' . $note : ''),
        ]);

        return true;
    }

    public function resolveTicket(int $organizationId, int $ticketId, int $actorId, array $data = []): bool
    {
        $ticket = $this->findScoped($organizationId, $ticketId);
        if ($ticket === null) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $breached = ! empty($ticket['sla_breached'])
            || (! empty($ticket['resolution_due_at']) && $now > $ticket['resolution_due_at']);

        $summary = trim((string) ($data['resolution_summary'] ?? 'Issue resolved.'));
        $rootCause = trim((string) ($data['root_cause'] ?? ''));
        $preventiveAction = trim((string) ($data['preventive_action'] ?? ''));

        $patch = [
            'status'                => 'resolved',
            'resolved_at'           => $now,
            'resolved_by'           => $actorId > 0 ? $actorId : null,
            'first_responded_at'    => $ticket['first_responded_at'] ?: $now,
            'root_cause'            => $rootCause !== '' ? mb_substr($rootCause, 0, 150) : ($ticket['root_cause'] ?? null),
            'resolution_summary'    => $summary !== '' ? $summary : null,
            'preventive_action'     => $preventiveAction !== '' ? $preventiveAction : null,
            'sla_breached'          => $breached ? 1 : 0,
            'sla_status'            => $breached ? 'breached_resolved' : 'met',
            'feedback_requested_at' => ! empty($ticket['requester_email']) ? $now : ($ticket['feedback_requested_at'] ?? null),
            'updated_at'            => $now,
        ];

        $this->updateFiltered($ticketId, $patch);
        $this->appendJourneyUpdate($organizationId, $ticketId, [
            'actor_type'  => 'staff',
            'actor_id'    => $actorId > 0 ? $actorId : null,
            'actor_name'  => $this->personName($actorId),
            'update_type' => 'resolved',
            'is_internal' => 0,
            'status_from' => $ticket['status'],
            'status_to'   => 'resolved',
            'body'        => 'Resolved: ' . $summary . ($rootCause !== '' ? ' | Root Cause: ' . $rootCause : ''),
        ]);

        if (! empty($ticket['requester_email'])) {
            $ticketRef = (string) ($ticket['ticket_number'] ?: ('#' . $ticketId));
            $this->queueCustomerUpdateEmail(
                $organizationId,
                $ticketId,
                $ticketRef,
                (string) ($ticket['tracking_code'] ?? ''),
                (string) $ticket['requester_email'],
                'Resolved: ' . $ticketRef . ' — Please share your feedback',
                'Your case has been marked resolved: ' . $summary . ' — Please rate your experience using the tracking link below.'
            );
        }

        $this->publishEvent($organizationId, 'ServiceCaseResolved', [
            'ticket_id'    => $ticketId,
            'sla_breached' => $breached,
        ]);

        return true;
    }

    public function evaluateSlaBreaches(int $organizationId, ?string $referenceNow = null): array
    {
        if (! $this->db->tableExists($this->table)) {
            return [];
        }

        $now = $referenceNow ?? date('Y-m-d H:i:s');
        $nowTs = strtotime($now);

        $tickets = $this->db->table('service_tickets AS t')
            ->select('t.*, p.escalation_after_minutes, p.default_escalation_to, p.default_department_id')
            ->join('service_sla_policies AS p', 'p.sla_policy_id = t.sla_policy_id', 'left')
            ->where('t.organization_id', $organizationId)
            ->whereNotIn('t.status', self::CLOSED_STATUSES)
            ->get()
            ->getResultArray();

        $flagged = [];
        foreach ($tickets as $ticket) {
            $ticketId = (int) $ticket['ticket_id'];
            $responseOverdue = empty($ticket['first_responded_at'])
                && ! empty($ticket['first_response_due_at'])
                && $now > $ticket['first_response_due_at'];
            $resolutionOverdue = ! empty($ticket['resolution_due_at']) && $now > $ticket['resolution_due_at'];

            if ($responseOverdue || $resolutionOverdue) {
                if (empty($ticket['sla_breached'])) {
                    $this->updateFiltered($ticketId, [
                        'sla_breached' => 1,
                        'sla_status'   => 'breached',
                        'updated_at'   => $now,
                    ]);
                    $this->appendJourneyUpdate($organizationId, $ticketId, [
                        'actor_type'  => 'system',
                        'actor_name'  => 'SLA Monitor',
                        'update_type' => 'sla_alert',
                        'is_internal' => 1,
                        'status_from' => $ticket['status'],
                        'status_to'   => $ticket['status'],
                        'body'        => $resolutionOverdue ? 'Resolution SLA deadline breached.' : 'First-response SLA deadline breached.',
                    ]);
                }

                $escalateAfter = (int) ($ticket['escalation_after_minutes'] ?? 0);
                $createdTs = strtotime((string) $ticket['created_at']);
                $shouldAutoEscalate = $escalateAfter > 0
                    && $createdTs !== false
                    && ($nowTs - $createdTs) >= ($escalateAfter * 60)
                    && (int) ($ticket['escalation_level'] ?? 0) === 0;

                if ($shouldAutoEscalate) {
                    $this->escalateTicket($organizationId, $ticketId, [
                        'escalated_to_employee_id'   => $ticket['default_escalation_to'] ?? null,
                        'escalated_to_department_id' => $ticket['default_department_id'] ?? $ticket['department_id'] ?? null,
                        'trigger_type'               => 'sla_breach',
                        'reason'                     => 'Automatic SLA escalation triggered after ' . $escalateAfter . ' minutes.',
                        'reassign_on_escalation'     => ! empty($ticket['default_escalation_to']),
                    ]);
                }

                $flagged[] = $ticketId;
                continue;
            }

            if (! empty($ticket['resolution_due_at']) && ! empty($ticket['created_at'])) {
                $createdTs = strtotime((string) $ticket['created_at']);
                $dueTs = strtotime((string) $ticket['resolution_due_at']);
                if ($createdTs !== false && $dueTs !== false && $dueTs > $createdTs) {
                    $remainingRatio = ($dueTs - $nowTs) / ($dueTs - $createdTs);
                    if ($remainingRatio <= 0.25 && ($ticket['sla_status'] ?? 'on_track') === 'on_track') {
                        $this->updateFiltered($ticketId, [
                            'sla_status' => 'at_risk',
                            'updated_at' => $now,
                        ]);
                    }
                }
            }
        }

        return $flagged;
    }

    public function recordFeedback(int $organizationId, int $ticketId, array $data): int|false
    {
        if (! $this->db->tableExists('service_ticket_feedback')) {
            return false;
        }

        $ticket = $this->findScoped($organizationId, $ticketId);
        if ($ticket === null) {
            return false;
        }

        $overall = max(1, min(5, (int) ($data['overall_rating'] ?? 0)));
        if ((int) ($data['overall_rating'] ?? 0) < 1) {
            return false;
        }

        $speed = isset($data['response_speed_rating']) && $data['response_speed_rating'] !== ''
            ? max(1, min(5, (int) $data['response_speed_rating']))
            : null;
        $quality = isset($data['resolution_quality_rating']) && $data['resolution_quality_rating'] !== ''
            ? max(1, min(5, (int) $data['resolution_quality_rating']))
            : null;
        $nps = isset($data['would_recommend']) && $data['would_recommend'] !== ''
            ? max(0, min(10, (int) $data['would_recommend']))
            : null;

        $resolvedSatisfactorily = array_key_exists('issue_resolved_satisfactorily', $data)
            ? (! empty($data['issue_resolved_satisfactorily']) ? 1 : 0)
            : ($overall >= 3 ? 1 : 0);
        $followUpRequired = ($overall <= 2 || $resolvedSatisfactorily === 0 || ! empty($data['follow_up_required'])) ? 1 : 0;

        $now = date('Y-m-d H:i:s');
        $respondentName = trim((string) ($data['respondent_name'] ?? ($ticket['requester_name'] ?? 'Customer')));
        $respondentEmail = trim((string) ($data['respondent_email'] ?? ($ticket['requester_email'] ?? '')));
        $comments = trim((string) ($data['comments'] ?? ''));

        $inserted = $this->db->table('service_ticket_feedback')->insert([
            'organization_id'               => $organizationId,
            'ticket_id'                     => $ticketId,
            'customer_id'                   => $ticket['customer_id'] ?? null,
            'visitor_id'                    => $ticket['visitor_id'] ?? null,
            'respondent_name'               => mb_substr($respondentName, 0, 150),
            'respondent_email'              => $respondentEmail !== '' ? mb_substr($respondentEmail, 0, 150) : null,
            'channel'                       => trim((string) ($data['channel'] ?? 'portal')) ?: 'portal',
            'overall_rating'                => $overall,
            'response_speed_rating'         => $speed,
            'resolution_quality_rating'     => $quality,
            'would_recommend'               => $nps,
            'issue_resolved_satisfactorily' => $resolvedSatisfactorily,
            'comments'                      => $comments !== '' ? $comments : null,
            'follow_up_required'            => $followUpRequired,
            'submitted_at'                  => $now,
            'created_at'                    => $now,
        ]);

        if (! $inserted) {
            return false;
        }

        $feedbackId = (int) $this->db->insertID();
        $this->updateFiltered($ticketId, [
            'csat_score'            => $overall,
            'feedback_submitted_at' => $now,
            'updated_at'            => $now,
        ]);

        $this->appendJourneyUpdate($organizationId, $ticketId, [
            'actor_type'  => $ticket['party_type'] ?? 'customer',
            'actor_id'    => $ticket['customer_id'] ?? null,
            'actor_name'  => $respondentName,
            'update_type' => 'feedback_submitted',
            'is_internal' => 0,
            'status_from' => $ticket['status'],
            'status_to'   => $ticket['status'],
            'body'        => 'Customer feedback recorded: ' . $overall . '/5 stars' . ($comments !== '' ? ' — "' . $comments . '"' : ''),
        ]);

        $notifyPersonId = (int) ($ticket['escalated_to'] ?? $ticket['assigned_to'] ?? 0);
        if ($notifyPersonId > 0) {
            $ticketRef = (string) ($ticket['ticket_number'] ?: ('#' . $ticketId));
            $this->safeNotify(
                $organizationId,
                $notifyPersonId,
                ($followUpRequired ? 'Low CSAT Alert: ' : 'Feedback Received: ') . $ticketRef . ' (' . $overall . '/5)',
                $comments !== '' ? $comments : 'Customer submitted satisfaction feedback.',
                $followUpRequired ? 'warning' : 'success',
                'service_tickets?ticket_id=' . $ticketId,
                'service_ticket',
                $ticketId,
            );
        }

        return $feedbackId;
    }

    public function completeFeedbackFollowUp(int $organizationId, int $feedbackId, string $notes, int $actorId): bool
    {
        if (! $this->db->tableExists('service_ticket_feedback')) {
            return false;
        }

        $row = $this->db->table('service_ticket_feedback')
            ->where('organization_id', $organizationId)
            ->where('feedback_id', $feedbackId)
            ->get()
            ->getRowArray();

        if ($row === null) {
            return false;
        }

        $this->db->table('service_ticket_feedback')
            ->where('feedback_id', $feedbackId)
            ->update([
                'follow_up_required' => 0,
                'follow_up_notes'    => trim($notes) !== '' ? trim($notes) : 'Follow-up completed.',
            ]);

        $this->appendJourneyUpdate($organizationId, (int) $row['ticket_id'], [
            'actor_type'  => 'staff',
            'actor_id'    => $actorId > 0 ? $actorId : null,
            'actor_name'  => $this->personName($actorId),
            'update_type' => 'internal_note',
            'is_internal' => 1,
            'body'        => 'Feedback service-recovery follow-up completed: ' . (trim($notes) !== '' ? trim($notes) : 'Resolved with customer.'),
        ]);

        return true;
    }

    public function convertEnquiryToLead(int $organizationId, int $ticketId, int $actorId): int|false
    {
        $ticket = $this->findScoped($organizationId, $ticketId);
        if ($ticket === null || ! $this->db->tableExists('crm_leads')) {
            return false;
        }

        if (! empty($ticket['lead_id'])) {
            return (int) $ticket['lead_id'];
        }

        $leadId = model(CrmLead::class)->createLead([
            'organization_id' => $organizationId,
            'lead_name'       => trim((string) ($ticket['requester_name'] ?: $ticket['subject'])),
            'company_name'    => $ticket['requester_company'] ?? null,
            'email'           => $ticket['requester_email'] ?? null,
            'phone'           => $ticket['requester_phone'] ?? null,
            'source'          => 'support_enquiry',
            'stage'           => 'qualified',
            'assigned_to'     => $ticket['assigned_to'] ?? $actorId,
            'notes'           => 'Converted from Service Enquiry ' . ($ticket['ticket_number'] ?? ('#' . $ticketId)) . ': ' . ($ticket['description'] ?? ''),
            'created_by'      => $actorId,
        ]);

        if (! is_int($leadId) || $leadId <= 0) {
            return false;
        }

        $this->updateFiltered($ticketId, [
            'lead_id'    => $leadId,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $this->appendJourneyUpdate($organizationId, $ticketId, [
            'actor_type'  => 'staff',
            'actor_id'    => $actorId > 0 ? $actorId : null,
            'actor_name'  => $this->personName($actorId),
            'update_type' => 'internal_note',
            'is_internal' => 1,
            'body'        => 'Converted enquiry into CRM Lead #' . $leadId . '.',
        ]);

        return $leadId;
    }

    public function findByTracking(string $ticketNumber, string $trackingCode, ?int $organizationId = null): ?array
    {
        $number = strtoupper(trim($ticketNumber));
        $code = strtoupper(trim($trackingCode));
        if ($number === '' || $code === '' || ! $this->db->tableExists($this->table)) {
            return null;
        }

        $builder = $this->db->table($this->table)
            ->where('ticket_number', $number);
        if ($organizationId !== null && $organizationId > 0) {
            $builder->where('organization_id', $organizationId);
        }

        $row = $builder->get()->getRowArray();
        if ($row === null || empty($row['tracking_code'])) {
            return null;
        }

        if (! hash_equals(strtoupper((string) $row['tracking_code']), $code)) {
            return null;
        }

        return $this->getTicketDetails((int) $row['organization_id'], (int) $row['ticket_id'], true);
    }

    public function getVerifiedPartyOtherCases(int $organizationId, string $email, int $excludeTicketId): array
    {
        $cleanEmail = strtolower(trim($email));
        if ($cleanEmail === '' || ! $this->db->tableExists($this->table)) {
            return [];
        }

        return $this->db->table($this->table)
            ->select('ticket_id, ticket_number, tracking_code, ticket_type, subject, status, created_at')
            ->where('organization_id', $organizationId)
            ->where('requester_email', $cleanEmail)
            ->where('ticket_id !=', $excludeTicketId)
            ->orderBy('created_at', 'DESC')
            ->limit(10)
            ->get()
            ->getResultArray();
    }

    public function getForCustomerPortal(int $organizationId, int $customerId): array
    {
        if (! $this->db->tableExists($this->table)) {
            return [];
        }

        $builder = $this->db->table('service_tickets AS t')
            ->select('t.*, d.name AS department_name, ass.first_name AS assignee_first_name, ass.last_name AS assignee_last_name')
            ->join('departments AS d', 'd.department_id = t.department_id', 'left')
            ->join('people AS ass', 'ass.person_id = t.assigned_to', 'left')
            ->where('t.organization_id', $organizationId)
            ->where('t.customer_id', $customerId)
            ->orderBy('t.created_at', 'DESC')
            ->orderBy('t.ticket_id', 'DESC');

        return $builder->get()->getResultArray();
    }

    public function getTicketDetails(int $organizationId, int $ticketId, bool $publicOnly = false): ?array
    {
        if (! $this->db->tableExists($this->table)) {
            return null;
        }

        $ticket = $this->db->table('service_tickets AS t')
            ->select('t.*, p.name AS sla_policy_name, p.first_response_minutes, p.resolution_minutes, d.name AS department_name, ass.first_name AS assignee_first_name, ass.last_name AS assignee_last_name, esc.first_name AS escalated_first_name, esc.last_name AS escalated_last_name, cust_p.first_name AS customer_first_name, cust_p.last_name AS customer_last_name, c.company_name AS customer_company_name, v.full_name AS visitor_full_name, s.invoice_number AS sale_invoice_number')
            ->join('service_sla_policies AS p', 'p.sla_policy_id = t.sla_policy_id', 'left')
            ->join('departments AS d', 'd.department_id = t.department_id', 'left')
            ->join('people AS ass', 'ass.person_id = t.assigned_to', 'left')
            ->join('people AS esc', 'esc.person_id = t.escalated_to', 'left')
            ->join('people AS cust_p', 'cust_p.person_id = t.customer_id', 'left')
            ->join('customers AS c', 'c.person_id = t.customer_id', 'left')
            ->join('visitors AS v', 'v.visitor_id = t.visitor_id', 'left')
            ->join('sales AS s', 's.sale_id = t.sale_id', 'left')
            ->where('t.organization_id', $organizationId)
            ->where('t.ticket_id', $ticketId)
            ->get()
            ->getRowArray();

        if ($ticket === null) {
            return null;
        }

        $updates = [];
        if ($this->db->tableExists('service_ticket_updates')) {
            $upBuilder = $this->db->table('service_ticket_updates')
                ->where('organization_id', $organizationId)
                ->where('ticket_id', $ticketId);
            if ($publicOnly) {
                $upBuilder->where('is_internal', 0);
            }
            $updates = $upBuilder->orderBy('created_at', 'ASC')->orderBy('update_id', 'ASC')->get()->getResultArray();
        }

        $escalations = [];
        if (! $publicOnly && $this->db->tableExists('service_ticket_escalations')) {
            $escalations = $this->db->table('service_ticket_escalations AS e')
                ->select('e.*, tp.first_name AS to_first_name, tp.last_name AS to_last_name, fp.first_name AS from_first_name, fp.last_name AS from_last_name, bp.first_name AS by_first_name, bp.last_name AS by_last_name, d.name AS department_name')
                ->join('people AS tp', 'tp.person_id = e.escalated_to_employee_id', 'left')
                ->join('people AS fp', 'fp.person_id = e.escalated_from_employee_id', 'left')
                ->join('people AS bp', 'bp.person_id = e.escalated_by', 'left')
                ->join('departments AS d', 'd.department_id = e.escalated_to_department_id', 'left')
                ->where('e.organization_id', $organizationId)
                ->where('e.ticket_id', $ticketId)
                ->orderBy('e.created_at', 'DESC')
                ->get()
                ->getResultArray();
        }

        $feedback = [];
        if ($this->db->tableExists('service_ticket_feedback')) {
            $feedback = $this->db->table('service_ticket_feedback')
                ->where('organization_id', $organizationId)
                ->where('ticket_id', $ticketId)
                ->orderBy('submitted_at', 'DESC')
                ->get()
                ->getResultArray();
        }

        return [
            'ticket'      => $ticket,
            'updates'     => $updates,
            'escalations' => $escalations,
            'feedback'    => $feedback,
        ];
    }

    public function getFiltered(int $organizationId, array $filters = []): array
    {
        if (! $this->db->tableExists($this->table)) {
            return [];
        }

        $builder = $this->db->table('service_tickets AS t')
            ->select('t.*, p.name AS sla_policy_name, d.name AS department_name, ass.first_name AS assignee_first_name, ass.last_name AS assignee_last_name, cust_p.first_name AS customer_first_name, cust_p.last_name AS customer_last_name')
            ->join('service_sla_policies AS p', 'p.sla_policy_id = t.sla_policy_id', 'left')
            ->join('departments AS d', 'd.department_id = t.department_id', 'left')
            ->join('people AS ass', 'ass.person_id = t.assigned_to', 'left')
            ->join('people AS cust_p', 'cust_p.person_id = t.customer_id', 'left')
            ->where('t.organization_id', $organizationId);

        if (! empty($filters['ticket_type'])) {
            $builder->where('t.ticket_type', $filters['ticket_type']);
        }
        if (! empty($filters['status'])) {
            if ($filters['status'] === 'active') {
                $builder->whereNotIn('t.status', self::CLOSED_STATUSES);
            } else {
                $builder->where('t.status', $filters['status']);
            }
        }
        if (! empty($filters['priority'])) {
            $builder->where('t.priority', $filters['priority']);
        }
        if (! empty($filters['department_id'])) {
            $builder->where('t.department_id', (int) $filters['department_id']);
        }
        if (! empty($filters['assigned_to'])) {
            $builder->where('t.assigned_to', (int) $filters['assigned_to']);
        }
        if (! empty($filters['sla_state'])) {
            if ($filters['sla_state'] === 'breached') {
                $builder->where('t.sla_breached', 1);
            } elseif ($filters['sla_state'] === 'at_risk') {
                $builder->where('t.sla_status', 'at_risk');
            }
        }
        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $builder->groupStart()
                ->like('t.subject', $search)
                ->orLike('t.ticket_number', $search)
                ->orLike('t.requester_name', $search)
                ->orLike('t.requester_email', $search)
                ->orLike('t.requester_company', $search)
                ->groupEnd();
        }

        return $builder->orderBy('t.ticket_id', 'DESC')->limit(200)->get()->getResultArray();
    }

    public function getDashboardSummary(int $organizationId): array
    {
        $summary = [
            'total_cases'       => 0,
            'open_cases'        => 0,
            'enquiries'         => 0,
            'complaints'        => 0,
            'support_tickets'   => 0,
            'escalated'         => 0,
            'sla_breached'      => 0,
            'sla_compliance'    => 100.0,
            'avg_csat'          => 0.0,
            'feedback_count'    => 0,
            'pending_recovery'  => 0,
        ];

        if (! $this->db->tableExists($this->table)) {
            return $summary;
        }

        $rows = $this->db->table($this->table)->where('organization_id', $organizationId)->get()->getResultArray();
        $summary['total_cases'] = count($rows);

        $closedTotal = 0;
        $closedMet = 0;
        foreach ($rows as $row) {
            if (! in_array($row['status'], self::CLOSED_STATUSES, true)) {
                $summary['open_cases']++;
            } else {
                $closedTotal++;
                if (empty($row['sla_breached'])) {
                    $closedMet++;
                }
            }
            if ($row['ticket_type'] === 'enquiry') {
                $summary['enquiries']++;
            } elseif ($row['ticket_type'] === 'complaint') {
                $summary['complaints']++;
            } else {
                $summary['support_tickets']++;
            }
            if ($row['status'] === 'escalated' || (int) ($row['escalation_level'] ?? 0) > 0) {
                $summary['escalated']++;
            }
            if (! empty($row['sla_breached']) && ! in_array($row['status'], self::CLOSED_STATUSES, true)) {
                $summary['sla_breached']++;
            }
        }

        if ($closedTotal > 0) {
            $summary['sla_compliance'] = round(($closedMet / $closedTotal) * 100, 1);
        }

        if ($this->db->tableExists('service_ticket_feedback')) {
            $fbRow = $this->db->table('service_ticket_feedback')
                ->select('COUNT(*) AS cnt, AVG(overall_rating) AS avg_rating, SUM(follow_up_required) AS pending_rec')
                ->where('organization_id', $organizationId)
                ->get()
                ->getRowArray();
            $summary['feedback_count'] = (int) ($fbRow['cnt'] ?? 0);
            $summary['avg_csat'] = $summary['feedback_count'] > 0 ? round((float) ($fbRow['avg_rating'] ?? 0), 2) : 0.0;
            $summary['pending_recovery'] = (int) ($fbRow['pending_rec'] ?? 0);
        }

        return $summary;
    }

    public function getFeedbackList(int $organizationId): array
    {
        if (! $this->db->tableExists('service_ticket_feedback')) {
            return [];
        }

        return $this->db->table('service_ticket_feedback AS f')
            ->select('f.*, t.ticket_number, t.ticket_type, t.subject, t.status AS ticket_status')
            ->join('service_tickets AS t', 't.ticket_id = f.ticket_id')
            ->where('f.organization_id', $organizationId)
            ->orderBy('f.submitted_at', 'DESC')
            ->limit(150)
            ->get()
            ->getResultArray();
    }

    private function findScoped(int $organizationId, int $ticketId): ?array
    {
        $row = $this->db->table($this->table)
            ->where('organization_id', $organizationId)
            ->where('ticket_id', $ticketId)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    private function updateFiltered(int $ticketId, array $fields): void
    {
        $safe = [];
        foreach ($fields as $col => $val) {
            if ($this->db->fieldExists($col, $this->table)) {
                $safe[$col] = $val;
            }
        }
        if ($safe !== []) {
            $this->db->table($this->table)->where('ticket_id', $ticketId)->update($safe);
        }
    }

    private function appendJourneyUpdate(int $organizationId, int $ticketId, array $data): int|false
    {
        if (! $this->db->tableExists('service_ticket_updates')) {
            return false;
        }

        $inserted = $this->db->table('service_ticket_updates')->insert([
            'organization_id' => $organizationId,
            'ticket_id'       => $ticketId,
            'actor_type'      => (string) ($data['actor_type'] ?? 'staff'),
            'actor_id'        => ! empty($data['actor_id']) ? (int) $data['actor_id'] : null,
            'actor_name'      => mb_substr(trim((string) ($data['actor_name'] ?? 'Staff')), 0, 150),
            'update_type'     => (string) ($data['update_type'] ?? 'comment'),
            'is_internal'     => ! empty($data['is_internal']) ? 1 : 0,
            'status_from'     => $data['status_from'] ?? null,
            'status_to'       => $data['status_to'] ?? null,
            'body'            => trim((string) ($data['body'] ?? '')),
            'created_at'      => date('Y-m-d H:i:s'),
        ]);

        return $inserted ? (int) $this->db->insertID() : false;
    }

    private function resolveExternalPartyContext(
        int $organizationId,
        ?int $customerId,
        ?int $visitorId,
        ?int $visitId,
        ?int $leadId,
        string $requesterName,
        string $requesterEmail,
        string $requesterPhone,
        string $requesterCompany,
        string $partyTypeInput
    ): array {
        if ($customerId === null && $requesterEmail !== '') {
            $match = $this->db->table('customers AS c')
                ->select('c.person_id')
                ->join('people AS p', 'p.person_id = c.person_id')
                ->where('c.organization_id', $organizationId)
                ->where('c.deleted', 0)
                ->where('p.email', $requesterEmail)
                ->get()
                ->getRowArray();
            if ($match !== null) {
                $customerId = (int) $match['person_id'];
            }
        }

        if ($customerId !== null) {
            $cust = $this->db->table('customers AS c')
                ->select('c.company_name, p.first_name, p.last_name, p.email, p.phone_number')
                ->join('people AS p', 'p.person_id = c.person_id')
                ->where('c.person_id', $customerId)
                ->get()
                ->getRowArray();
            if ($cust !== null) {
                $requesterName = $requesterName ?: trim(($cust['first_name'] ?? '') . ' ' . ($cust['last_name'] ?? ''));
                $requesterEmail = $requesterEmail ?: (string) ($cust['email'] ?? '');
                $requesterPhone = $requesterPhone ?: (string) ($cust['phone_number'] ?? '');
                $requesterCompany = $requesterCompany ?: (string) ($cust['company_name'] ?? '');
            }
        }

        if ($visitId !== null && $visitorId === null && $this->db->tableExists('visitor_visits')) {
            $visit = $this->db->table('visitor_visits')
                ->where('organization_id', $organizationId)
                ->where('visit_id', $visitId)
                ->get()
                ->getRowArray();
            if ($visit !== null) {
                $visitorId = ! empty($visit['visitor_id']) ? (int) $visit['visitor_id'] : null;
                $requesterName = $requesterName ?: (string) ($visit['visitor_name'] ?? '');
                $requesterEmail = $requesterEmail ?: (string) ($visit['visitor_email'] ?? '');
                $requesterPhone = $requesterPhone ?: (string) ($visit['visitor_phone'] ?? '');
                $requesterCompany = $requesterCompany ?: (string) ($visit['company_name'] ?? '');
            }
        } elseif ($visitorId !== null && $this->db->tableExists('visitors')) {
            $visitor = $this->db->table('visitors')
                ->where('organization_id', $organizationId)
                ->where('visitor_id', $visitorId)
                ->get()
                ->getRowArray();
            if ($visitor !== null) {
                $requesterName = $requesterName ?: (string) ($visitor['full_name'] ?? '');
                $requesterEmail = $requesterEmail ?: (string) ($visitor['email'] ?? '');
                $requesterPhone = $requesterPhone ?: (string) ($visitor['phone'] ?? '');
                $requesterCompany = $requesterCompany ?: (string) ($visitor['company_name'] ?? '');
            }
        }

        $partyType = array_key_exists($partyTypeInput, self::PARTY_TYPES) ? $partyTypeInput : '';
        if ($partyType === '') {
            if ($customerId !== null) {
                $partyType = 'customer';
            } elseif ($visitorId !== null || $visitId !== null) {
                $partyType = 'visitor';
            } elseif ($leadId !== null) {
                $partyType = 'lead';
            } else {
                $partyType = 'external';
            }
        }

        return [
            'customer_id'       => $customerId,
            'visitor_id'        => $visitorId,
            'requester_name'    => $requesterName,
            'requester_email'   => $requesterEmail,
            'requester_phone'   => $requesterPhone,
            'requester_company' => $requesterCompany,
            'party_type'        => $partyType,
        ];
    }

    private function generateTicketNumber(int $organizationId, string $ticketType): string
    {
        $prefix = match ($ticketType) {
            'enquiry'   => 'ENQ',
            'complaint' => 'CMP',
            default     => 'TCK',
        };
        $year = date('Y');
        $baseCount = $this->db->table($this->table)
            ->where('organization_id', $organizationId)
            ->countAllResults() + 1;

        for ($i = 0; $i < 25; $i++) {
            $candidate = $prefix . '-' . $year . '-' . str_pad((string) ($baseCount + $i), 4, '0', STR_PAD_LEFT);
            $exists = $this->db->table($this->table)
                ->where('organization_id', $organizationId)
                ->where('ticket_number', $candidate)
                ->countAllResults();
            if ($exists === 0) {
                return $candidate;
            }
        }

        return $prefix . '-' . $year . '-' . strtoupper(bin2hex(random_bytes(3)));
    }

    private function syncCrmInteraction(
        int $organizationId,
        ?int $customerId,
        ?int $leadId,
        int $actorId,
        string $ticketNumber,
        string $subject,
        string $channel,
        string $description
    ): void {
        if (($customerId === null && $leadId === null) || ! $this->db->tableExists('crm_interactions')) {
            return;
        }

        try {
            model(CrmInteraction::class)->logInteraction([
                'organization_id' => $organizationId,
                'customer_id'     => $customerId,
                'lead_id'         => $leadId,
                'channel'         => 'support',
                'direction'       => 'inbound',
                'subject'         => '[' . $ticketNumber . '] ' . $subject,
                'summary'         => $description !== '' ? $description : ('Submitted via ' . $channel),
                'outcome'         => 'neutral',
                'assigned_to'     => $actorId,
                'created_by'      => $actorId > 0 ? $actorId : 1,
            ]);
        } catch (Throwable) {
        }
    }

    private function notifyOnCaseCreated(
        int $organizationId,
        int $ticketId,
        string $ticketNumber,
        string $trackingCode,
        string $ticketType,
        string $subject,
        string $priority,
        ?int $assignedTo,
        ?int $departmentId,
        string $requesterEmail,
        string $requesterName
    ): void {
        if ($assignedTo !== null && $assignedTo > 0) {
            $this->safeNotify(
                $organizationId,
                $assignedTo,
                'New ' . (self::TYPES[$ticketType] ?? 'Ticket') . ': ' . $ticketNumber,
                $subject . ' (Priority: ' . strtoupper($priority) . ')',
                $priority === 'urgent' ? 'danger' : 'info',
                'service_tickets?ticket_id=' . $ticketId,
                'service_ticket',
                $ticketId,
            );
        } elseif ($departmentId !== null && $this->db->tableExists('departments')) {
            $dept = $this->db->table('departments')->where('department_id', $departmentId)->get()->getRowArray();
            if (! empty($dept['manager_employee_id'])) {
                $this->safeNotify(
                    $organizationId,
                    (int) $dept['manager_employee_id'],
                    'Department Case: ' . $ticketNumber,
                    $subject . ' — Needs agent assignment.',
                    'warning',
                    'service_tickets?ticket_id=' . $ticketId,
                    'service_ticket',
                    $ticketId,
                );
            }
        }

        if ($requesterEmail !== '' && filter_var($requesterEmail, FILTER_VALIDATE_EMAIL) !== false) {
            $this->queueCustomerUpdateEmail(
                $organizationId,
                $ticketId,
                $ticketNumber,
                $trackingCode,
                $requesterEmail,
                'Case Received: ' . $ticketNumber . ' — ' . $subject,
                'Dear ' . ($requesterName !== '' ? $requesterName : 'Customer') . ', your ' . strtolower(self::TYPES[$ticketType] ?? 'request') . ' has been registered under reference ' . $ticketNumber . '. Tracking PIN: ' . $trackingCode . '.'
            );
        }
    }

    private function queueCustomerUpdateEmail(
        int $organizationId,
        int $ticketId,
        string $ticketNumber,
        string $trackingCode,
        string $toEmail,
        string $subject,
        string $messageText
    ): void {
        try {
            helper('url');
            $trackUrl = site_url('portal/support?ticket_number=' . rawurlencode($ticketNumber) . '&tracking_code=' . rawurlencode($trackingCode));
            $html = '<p>' . esc($messageText) . '</p>'
                . '<p><strong>Reference:</strong> ' . esc($ticketNumber) . ' | <strong>Tracking Code:</strong> ' . esc($trackingCode) . '</p>'
                . '<p><a href="' . esc($trackUrl, 'attr') . '">Track Case / Reply / Give Feedback</a></p>';

            (new CommunicationService($this->db))->queueEmail(
                $organizationId,
                null,
                $toEmail,
                $subject,
                $html,
                'service_ticket',
                $ticketId,
            );
        } catch (Throwable) {
        }
    }

    private function safeNotify(
        int $organizationId,
        int $personId,
        string $title,
        string $message,
        string $type,
        string $link,
        string $sourceType,
        int $sourceId
    ): void {
        try {
            (new CommunicationService($this->db))->notify(
                $organizationId,
                $personId,
                'service_desk',
                $title,
                $message,
                $type,
                $link,
                $sourceType,
                $sourceId,
                true,
            );
        } catch (Throwable) {
        }
    }

    private function publishEvent(int $organizationId, string $eventName, array $payload): void
    {
        if (! $this->db->tableExists('domain_events')) {
            return;
        }

        try {
            (new DomainEventBus($this->db))->publish($organizationId, $eventName, $payload);
        } catch (Throwable) {
        }
    }

    private function personName(int $personId): string
    {
        if ($personId <= 0) {
            return 'System';
        }

        $row = $this->db->table('people')->select('first_name, last_name')->where('person_id', $personId)->get()->getRowArray();
        $name = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));

        return $name !== '' ? $name : 'Staff #' . $personId;
    }
}
