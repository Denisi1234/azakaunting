<?php

namespace App\Models;

use App\Libraries\CommunicationService;
use CodeIgniter\Model;

class Meeting extends Model
{
    public const MEETING_TYPES = [
        'in_person' => 'In Person',
        'virtual'   => 'Virtual / Video Call',
        'hybrid'    => 'Hybrid',
    ];

    public const RSVP_STATUSES = [
        'pending'   => 'Pending',
        'accepted'  => 'Accepted',
        'tentative' => 'Tentative',
        'declined'  => 'Declined',
    ];

    public const REMINDER_OPTIONS = [
        0    => 'No Automatic Reminder',
        15   => '15 Minutes Before',
        30   => '30 Minutes Before',
        60   => '1 Hour Before',
        1440 => '1 Day Before',
    ];

    public const VALID_STATUSES = ['scheduled', 'in_progress', 'completed', 'cancelled'];

    protected $table = 'meetings';
    protected $primaryKey = 'meeting_id';
    protected $useAutoIncrement = true;
    protected $allowedFields = [
        'organization_id',
        'title',
        'agenda',
        'scheduled_at',
        'ends_at',
        'meeting_type',
        'location',
        'meeting_link',
        'department_id',
        'room_id',
        'organizer_id',
        'minutes',
        'status',
        'reminder_minutes',
        'reminder_sent_at',
        'reschedule_count',
        'rescheduled_at',
        'reschedule_reason',
        'cancel_reason',
        'created_at',
        'updated_at',
    ];

    private ?string $lastError = null;

    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    public function createMeeting(array $data, array $participantIds = []): int|false
    {
        $this->lastError = null;
        $organizationId = (int) ($data['organization_id'] ?? 0);
        $organizerId = (int) ($data['organizer_id'] ?? 0);
        $title = trim((string) ($data['title'] ?? ''));
        $scheduledAt = $this->normalizeDateTime($data['scheduled_at'] ?? null);

        if ($organizationId <= 0 || $organizerId <= 0 || $title === '' || $scheduledAt === null) {
            $this->lastError = 'Title and scheduled date/time are required.';

            return false;
        }

        $endsAt = $this->normalizeDateTime($data['ends_at'] ?? null);
        if ($endsAt === null || $endsAt <= $scheduledAt) {
            $endsAt = date('Y-m-d H:i:s', strtotime($scheduledAt) + 3600);
        }

        $roomId = ! empty($data['room_id']) ? (int) $data['room_id'] : null;
        $location = ! empty($data['location']) ? mb_substr(trim((string) $data['location']), 0, 150) : null;

        if ($roomId !== null && $this->db->tableExists('meeting_rooms')) {
            $roomModel = model(MeetingRoom::class);
            $room = $roomModel->asArray()->where('organization_id', $organizationId)->find($roomId);
            if ($room === null || ! $roomModel->isAvailable($organizationId, $roomId, $scheduledAt, $endsAt)) {
                $this->lastError = 'Selected meeting room is unavailable or double-booked for that time window.';

                return false;
            }
            if ($location === null) {
                $location = (string) $room['name'];
            }
        }

        $now = date('Y-m-d H:i:s');
        $meetingType = array_key_exists((string) ($data['meeting_type'] ?? ''), self::MEETING_TYPES)
            ? (string) $data['meeting_type']
            : 'in_person';

        $insert = [
            'organization_id' => $organizationId,
            'title'           => mb_substr($title, 0, 200),
            'scheduled_at'    => $scheduledAt,
            'location'        => $location,
            'organizer_id'    => $organizerId,
            'status'          => 'scheduled',
            'created_at'      => $now,
        ];

        $optional = [
            'agenda'           => ! empty($data['agenda']) ? trim((string) $data['agenda']) : null,
            'ends_at'          => $endsAt,
            'meeting_type'     => $meetingType,
            'meeting_link'     => ! empty($data['meeting_link']) ? mb_substr(trim((string) $data['meeting_link']), 0, 255) : null,
            'department_id'    => ! empty($data['department_id']) ? (int) $data['department_id'] : null,
            'room_id'          => $roomId,
            'reminder_minutes' => isset($data['reminder_minutes']) ? max(0, (int) $data['reminder_minutes']) : 30,
            'reschedule_count' => 0,
            'updated_at'       => $now,
        ];
        foreach ($optional as $column => $value) {
            if ($this->db->fieldExists($column, $this->table)) {
                $insert[$column] = $value;
            }
        }

        if (! $this->insert($insert)) {
            $this->lastError = 'Could not save meeting record.';

            return false;
        }

        $meetingId = (int) $this->getInsertID();

        if ($roomId !== null && $this->db->tableExists('room_bookings')) {
            model(RoomBooking::class)->book([
                'organization_id' => $organizationId,
                'room_id'         => $roomId,
                'meeting_id'      => $meetingId,
                'booked_by'       => $organizerId,
                'title'           => $title,
                'starts_at'       => $scheduledAt,
                'ends_at'         => $endsAt,
            ]);
        }

        if ($this->db->tableExists('meeting_participants')) {
            $this->db->table('meeting_participants')->insert([
                'organization_id' => $organizationId,
                'meeting_id'      => $meetingId,
                'person_id'       => $organizerId,
                'is_required'     => 1,
                'rsvp_status'     => 'accepted',
                'invited_at'      => $now,
                'responded_at'    => $now,
            ]);

            if ($participantIds !== []) {
                $this->inviteParticipants($organizationId, $meetingId, $participantIds, $organizerId);
            }
        }

        return $meetingId;
    }

    public function inviteParticipants(int $organizationId, int $meetingId, array $personIds, int $actorId, bool $required = true): int
    {
        if (! $this->db->tableExists('meeting_participants')) {
            return 0;
        }

        $meeting = $this->findForOrganization($organizationId, $meetingId);
        if ($meeting === null || $meeting['status'] === 'cancelled') {
            return 0;
        }

        $now = date('Y-m-d H:i:s');
        $added = [];

        foreach (array_unique(array_map('intval', $personIds)) as $personId) {
            if ($personId <= 0 || $personId === (int) $meeting['organizer_id']) {
                continue;
            }
            $isOrgPerson = $this->db->table('people')
                ->where('person_id', $personId)
                ->groupStart()
                    ->where('organization_id', $organizationId)
                    ->orWhere('organization_id IS NULL', null, false)
                ->groupEnd()
                ->countAllResults() > 0;
            if (! $isOrgPerson) {
                continue;
            }

            $existing = $this->db->table('meeting_participants')
                ->where('meeting_id', $meetingId)
                ->where('person_id', $personId)
                ->get()
                ->getRowArray();

            if ($existing === null) {
                $this->db->table('meeting_participants')->insert([
                    'organization_id' => $organizationId,
                    'meeting_id'      => $meetingId,
                    'person_id'       => $personId,
                    'is_required'     => $required ? 1 : 0,
                    'rsvp_status'     => 'pending',
                    'invited_at'      => $now,
                ]);
                $added[] = $personId;
            }
        }

        if ($added !== []) {
            $service = new CommunicationService($this->db);
            $organizerName = $service->personName((int) $meeting['organizer_id']);
            $when = (string) $meeting['scheduled_at'];
            $where = (string) ($meeting['location'] ?: ($meeting['meeting_link'] ?? 'TBD'));
            $summary = sprintf('%s invited you to "%s" on %s (%s).', $organizerName, $meeting['title'], $when, $where);
            $emailHtml = $this->buildInvitationEmailHtml($meeting, $organizerName);

            $service->notifyMany(
                $organizationId,
                $added,
                $actorId,
                'meetings',
                'Meeting Invitation: ' . $meeting['title'],
                $summary,
                'info',
                'meetings?meeting_id=' . $meetingId,
                'meeting',
                $meetingId,
                true,
                $emailHtml
            );
        }

        return count($added);
    }

    public function removeParticipant(int $organizationId, int $meetingId, int $personId): bool
    {
        $meeting = $this->findForOrganization($organizationId, $meetingId);
        if ($meeting === null || (int) $meeting['organizer_id'] === $personId || ! $this->db->tableExists('meeting_participants')) {
            return false;
        }

        $this->db->table('meeting_participants')
            ->where('organization_id', $organizationId)
            ->where('meeting_id', $meetingId)
            ->where('person_id', $personId)
            ->delete();

        return $this->db->affectedRows() > 0;
    }

    public function respondToInvitation(int $organizationId, int $meetingId, int $personId, string $rsvpStatus, ?string $note = null): bool
    {
        if (! $this->db->tableExists('meeting_participants') || ! in_array($rsvpStatus, ['accepted', 'declined', 'tentative'], true)) {
            return false;
        }

        $meeting = $this->findForOrganization($organizationId, $meetingId);
        if ($meeting === null || $meeting['status'] === 'cancelled') {
            return false;
        }

        $participant = $this->db->table('meeting_participants')
            ->where('organization_id', $organizationId)
            ->where('meeting_id', $meetingId)
            ->where('person_id', $personId)
            ->get()
            ->getRowArray();

        if ($participant === null) {
            return false;
        }

        $cleanNote = $note !== null && trim($note) !== '' ? mb_substr(trim($note), 0, 255) : null;
        $updated = $this->db->table('meeting_participants')
            ->where('participant_id', $participant['participant_id'])
            ->update([
                'rsvp_status'  => $rsvpStatus,
                'rsvp_note'    => $cleanNote,
                'responded_at' => date('Y-m-d H:i:s'),
            ]);

        if ($updated && (int) $meeting['organizer_id'] !== $personId) {
            $service = new CommunicationService($this->db);
            $responder = $service->personName($personId);
            $service->notify(
                $organizationId,
                (int) $meeting['organizer_id'],
                'meetings',
                sprintf('RSVP %s: %s', ucfirst($rsvpStatus), $meeting['title']),
                sprintf('%s marked "%s" as %s%s.', $responder, $meeting['title'], $rsvpStatus, $cleanNote ? ' (' . $cleanNote . ')' : ''),
                $rsvpStatus === 'declined' ? 'warning' : 'success',
                'meetings?meeting_id=' . $meetingId,
                'meeting',
                $meetingId
            );
        }

        return $updated;
    }

    public function reschedule(
        int $organizationId,
        int $meetingId,
        int $actorId,
        string $newStart,
        ?string $newEnd = null,
        ?int $newRoomId = null,
        ?string $newLocation = null,
        ?string $reason = null
    ): array {
        $meeting = $this->findForOrganization($organizationId, $meetingId);
        if ($meeting === null || $meeting['status'] === 'cancelled' || $meeting['status'] === 'completed') {
            return ['success' => false, 'message' => 'Only scheduled meetings can be rescheduled.'];
        }

        $startsAt = $this->normalizeDateTime($newStart);
        if ($startsAt === null) {
            return ['success' => false, 'message' => 'Valid new start date/time is required.'];
        }

        $endsAt = $this->normalizeDateTime($newEnd);
        if ($endsAt === null || $endsAt <= $startsAt) {
            $oldDuration = ! empty($meeting['ends_at'])
                ? max(1800, strtotime((string) $meeting['ends_at']) - strtotime((string) $meeting['scheduled_at']))
                : 3600;
            $endsAt = date('Y-m-d H:i:s', strtotime($startsAt) + $oldDuration);
        }

        $effectiveRoomId = $newRoomId !== null ? ($newRoomId > 0 ? $newRoomId : null) : (! empty($meeting['room_id']) ? (int) $meeting['room_id'] : null);
        $roomSync = model(RoomBooking::class)->syncForMeeting(
            $organizationId,
            $meetingId,
            $effectiveRoomId,
            $actorId,
            (string) $meeting['title'],
            $startsAt,
            $endsAt
        );
        if (! ($roomSync['success'] ?? false)) {
            return $roomSync;
        }

        $location = $newLocation !== null && trim($newLocation) !== '' ? mb_substr(trim($newLocation), 0, 150) : $meeting['location'];
        if (! empty($roomSync['room']['name'])) {
            $location = (string) $roomSync['room']['name'];
        }

        $now = date('Y-m-d H:i:s');
        $cleanReason = $reason !== null && trim($reason) !== '' ? mb_substr(trim($reason), 0, 255) : 'Schedule updated';
        $newCount = (int) ($meeting['reschedule_count'] ?? 0) + 1;

        $update = [
            'scheduled_at' => $startsAt,
            'location'     => $location,
        ];
        $optional = [
            'ends_at'           => $endsAt,
            'room_id'           => $effectiveRoomId,
            'reminder_sent_at'  => null,
            'reschedule_count'  => $newCount,
            'rescheduled_at'    => $now,
            'reschedule_reason' => $cleanReason,
            'updated_at'        => $now,
        ];
        foreach ($optional as $column => $value) {
            if ($this->db->fieldExists($column, $this->table)) {
                $update[$column] = $value;
            }
        }

        $this->update($meetingId, $update);

        if ($this->db->tableExists('meeting_participants')) {
            $this->db->table('meeting_participants')
                ->where('meeting_id', $meetingId)
                ->where('person_id !=', (int) $meeting['organizer_id'])
                ->update(['rsvp_status' => 'pending', 'responded_at' => null]);

            $invitees = $this->db->table('meeting_participants')
                ->select('person_id')
                ->where('meeting_id', $meetingId)
                ->where('person_id !=', $actorId)
                ->get()
                ->getResultArray();
            $ids = array_map('intval', array_column($invitees, 'person_id'));
            if ($ids !== []) {
                (new CommunicationService($this->db))->notifyMany(
                    $organizationId,
                    $ids,
                    $actorId,
                    'meetings',
                    'Meeting Rescheduled: ' . $meeting['title'],
                    sprintf('Moved from %s to %s (%s). Reason: %s', $meeting['scheduled_at'], $startsAt, $location ?: 'TBD', $cleanReason),
                    'warning',
                    'meetings?meeting_id=' . $meetingId,
                    'meeting',
                    $meetingId
                );
            }
        }

        return [
            'success'          => true,
            'scheduled_at'     => $startsAt,
            'ends_at'          => $endsAt,
            'reschedule_count' => $newCount,
        ];
    }

    public function sendReminderNow(int $organizationId, int $meetingId, ?int $actorId = null): int
    {
        $meeting = $this->findForOrganization($organizationId, $meetingId);
        if ($meeting === null || $meeting['status'] === 'cancelled') {
            return 0;
        }

        $recipientIds = [(int) $meeting['organizer_id']];
        if ($this->db->tableExists('meeting_participants')) {
            $rows = $this->db->table('meeting_participants')
                ->select('person_id')
                ->where('meeting_id', $meetingId)
                ->where('rsvp_status !=', 'declined')
                ->get()
                ->getResultArray();
            $recipientIds = array_merge($recipientIds, array_map('intval', array_column($rows, 'person_id')));
        }

        $notified = (new CommunicationService($this->db))->notifyMany(
            $organizationId,
            $recipientIds,
            null,
            'meetings',
            'Meeting Reminder: ' . $meeting['title'],
            sprintf('Starts at %s (%s).', $meeting['scheduled_at'], $meeting['location'] ?: ($meeting['meeting_link'] ?? 'Check link')),
            'warning',
            'meetings?meeting_id=' . $meetingId,
            'meeting',
            $meetingId
        );

        if ($this->db->fieldExists('reminder_sent_at', $this->table)) {
            $this->update($meetingId, ['reminder_sent_at' => date('Y-m-d H:i:s')]);
        }

        return count($notified);
    }

    public function dispatchDueReminders(int $organizationId, ?string $referenceNow = null): array
    {
        if (! $this->db->fieldExists('reminder_minutes', $this->table) || ! $this->db->fieldExists('reminder_sent_at', $this->table)) {
            return [];
        }

        $now = $referenceNow ?? date('Y-m-d H:i:s');
        $nowTs = strtotime($now);
        $candidates = $this->asArray()
            ->where('organization_id', $organizationId)
            ->where('status', 'scheduled')
            ->where('reminder_sent_at IS NULL', null, false)
            ->where('reminder_minutes >', 0)
            ->where('scheduled_at >=', $now)
            ->findAll();

        $dispatched = [];
        foreach ($candidates as $meeting) {
            $triggerTs = strtotime((string) $meeting['scheduled_at']) - ((int) $meeting['reminder_minutes'] * 60);
            if ($triggerTs <= $nowTs) {
                $count = $this->sendReminderNow($organizationId, (int) $meeting['meeting_id']);
                $dispatched[] = [
                    'type'          => 'meeting',
                    'id'            => (int) $meeting['meeting_id'],
                    'title'         => $meeting['title'],
                    'notified_count' => $count,
                ];
            }
        }

        return $dispatched;
    }

    public function updateMinutes(int $organizationId, int $meetingId, int $actorId, string $minutes, ?string $status = null): bool
    {
        $meeting = $this->findForOrganization($organizationId, $meetingId);
        if ($meeting === null) {
            return false;
        }

        $update = ['minutes' => trim($minutes)];
        if ($status !== null && in_array($status, self::VALID_STATUSES, true) && $status !== 'cancelled') {
            $update['status'] = $status;
        }
        if ($this->db->fieldExists('updated_at', $this->table)) {
            $update['updated_at'] = date('Y-m-d H:i:s');
        }

        return $this->update($meetingId, $update);
    }

    public function cancelMeeting(int $organizationId, int $meetingId, int $actorId, ?string $reason = null): bool
    {
        $meeting = $this->findForOrganization($organizationId, $meetingId);
        if ($meeting === null || $meeting['status'] === 'cancelled' || (int) $meeting['organizer_id'] !== $actorId) {
            return false;
        }

        $cleanReason = $reason !== null && trim($reason) !== '' ? mb_substr(trim($reason), 0, 255) : 'Cancelled by organizer';
        $update = ['status' => 'cancelled'];
        if ($this->db->fieldExists('cancel_reason', $this->table)) {
            $update['cancel_reason'] = $cleanReason;
        }
        if ($this->db->fieldExists('updated_at', $this->table)) {
            $update['updated_at'] = date('Y-m-d H:i:s');
        }

        if (! $this->update($meetingId, $update)) {
            return false;
        }

        model(RoomBooking::class)->cancelForSource($organizationId, 'meeting_id', $meetingId, 'Meeting cancelled: ' . $cleanReason);

        if ($this->db->tableExists('meeting_participants')) {
            $invitees = $this->db->table('meeting_participants')
                ->select('person_id')
                ->where('meeting_id', $meetingId)
                ->where('person_id !=', $actorId)
                ->get()
                ->getResultArray();
            $ids = array_map('intval', array_column($invitees, 'person_id'));
            if ($ids !== []) {
                (new CommunicationService($this->db))->notifyMany(
                    $organizationId,
                    $ids,
                    $actorId,
                    'meetings',
                    'Meeting Cancelled: ' . $meeting['title'],
                    sprintf('"%s" scheduled for %s was cancelled. Reason: %s', $meeting['title'], $meeting['scheduled_at'], $cleanReason),
                    'danger',
                    'meetings?meeting_id=' . $meetingId,
                    'meeting',
                    $meetingId
                );
            }
        }

        return true;
    }

    public function getCalendarEvents(int $organizationId, string $monthYm, ?int $roomId = null, ?int $personId = null): array
    {
        $monthStart = $monthYm . '-01 00:00:00';
        $monthEnd = date('Y-m-t 23:59:59', strtotime($monthStart));
        $eventsByDay = [];

        $meetings = $this->db->table($this->table)
            ->select('meetings.*, organizer.first_name AS organizer_first_name, organizer.last_name AS organizer_last_name')
            ->join('people AS organizer', 'organizer.person_id = meetings.organizer_id', 'left')
            ->where('meetings.organization_id', $organizationId)
            ->where('meetings.scheduled_at >=', $monthStart)
            ->where('meetings.scheduled_at <=', $monthEnd);

        if ($roomId !== null && $roomId > 0 && $this->db->fieldExists('room_id', $this->table)) {
            $meetings->where('meetings.room_id', $roomId);
        }

        foreach ($meetings->orderBy('meetings.scheduled_at', 'ASC')->get()->getResultArray() as $m) {
            if ($personId !== null && $personId > 0 && $this->db->tableExists('meeting_participants')) {
                $isMember = (int) $m['organizer_id'] === $personId
                    || $this->db->table('meeting_participants')->where('meeting_id', $m['meeting_id'])->where('person_id', $personId)->countAllResults() > 0;
                if (! $isMember) {
                    continue;
                }
            }
            $day = substr((string) $m['scheduled_at'], 0, 10);
            $eventsByDay[$day][] = [
                'event_type' => 'meeting',
                'id'         => (int) $m['meeting_id'],
                'title'      => $m['title'],
                'time'       => substr((string) $m['scheduled_at'], 11, 5),
                'location'   => $m['location'] ?? '',
                'status'     => $m['status'],
                'link'       => 'meetings?meeting_id=' . $m['meeting_id'],
            ];
        }

        if ($this->db->tableExists('visitor_appointments')) {
            $apts = $this->db->table('visitor_appointments')
                ->where('organization_id', $organizationId)
                ->where('scheduled_start >=', $monthStart)
                ->where('scheduled_start <=', $monthEnd);
            if ($roomId !== null && $roomId > 0 && $this->db->fieldExists('room_id', 'visitor_appointments')) {
                $apts->where('room_id', $roomId);
            }
            if ($personId !== null && $personId > 0) {
                $apts->where('host_employee_id', $personId);
            }
            foreach ($apts->orderBy('scheduled_start', 'ASC')->get()->getResultArray() as $a) {
                $day = substr((string) $a['scheduled_start'], 0, 10);
                $eventsByDay[$day][] = [
                    'event_type' => 'visitor_appointment',
                    'id'         => (int) $a['appointment_id'],
                    'title'      => 'Visitor: ' . $a['visitor_name'],
                    'time'       => substr((string) $a['scheduled_start'], 11, 5),
                    'location'   => $a['reference'] . ' (' . $a['pass_code'] . ')',
                    'status'     => $a['status'],
                    'link'       => 'visitors?verify_code=' . urlencode((string) $a['pass_code']),
                ];
            }
        }

        foreach ($eventsByDay as &$list) {
            usort($list, static fn (array $x, array $y): int => strcmp($x['time'], $y['time']));
        }
        unset($list);

        return $eventsByDay;
    }

    public function getMeetingsForPerson(int $organizationId, int $personId, ?string $filter = null): array
    {
        $builder = $this->db->table($this->table)
            ->select('meetings.*, organizer.first_name AS organizer_first_name, organizer.last_name AS organizer_last_name')
            ->join('people AS organizer', 'organizer.person_id = meetings.organizer_id', 'left')
            ->where('meetings.organization_id', $organizationId);

        if ($this->db->fieldExists('department_id', $this->table)) {
            $builder->select('departments.name AS department_name')
                ->join('departments', 'departments.department_id = meetings.department_id', 'left');
        }
        if ($this->db->fieldExists('room_id', $this->table) && $this->db->tableExists('meeting_rooms')) {
            $builder->select('meeting_rooms.name AS room_name')
                ->join('meeting_rooms', 'meeting_rooms.room_id = meetings.room_id', 'left');
        }

        if ($this->db->tableExists('meeting_participants')) {
            $builder->select('mp.rsvp_status AS my_rsvp_status')
                ->join('meeting_participants AS mp', 'mp.meeting_id = meetings.meeting_id AND mp.person_id = ' . (int) $personId, 'left');
        }

        $now = date('Y-m-d H:i:s');
        if ($filter === 'upcoming') {
            $builder->where('meetings.scheduled_at >=', $now)->where('meetings.status !=', 'cancelled');
        } elseif ($filter === 'past') {
            $builder->where('meetings.scheduled_at <', $now);
        } elseif ($filter === 'invited' && $this->db->tableExists('meeting_participants')) {
            $builder->where('mp.person_id', $personId)->where('meetings.organizer_id !=', $personId);
        } elseif ($filter === 'organizing') {
            $builder->where('meetings.organizer_id', $personId);
        }

        $rows = $builder->orderBy('meetings.scheduled_at', 'DESC')->get()->getResultArray();

        foreach ($rows as &$row) {
            $row['rsvp_counts'] = $this->getRsvpCounts((int) $row['meeting_id']);
        }
        unset($row);

        return $rows;
    }

    public function getMeetingDetails(int $organizationId, int $meetingId): ?array
    {
        $meeting = $this->findForOrganization($organizationId, $meetingId);
        if ($meeting === null) {
            return null;
        }

        $organizer = $this->db->table('people')->select('first_name, last_name')->where('person_id', $meeting['organizer_id'])->get()->getRowArray();
        $meeting['organizer_name'] = $organizer !== null ? trim($organizer['first_name'] . ' ' . $organizer['last_name']) : ('User #' . $meeting['organizer_id']);

        if (! empty($meeting['room_id']) && $this->db->tableExists('meeting_rooms')) {
            $meeting['room'] = model(MeetingRoom::class)->find((int) $meeting['room_id']);
        }

        $meeting['participants'] = $this->db->tableExists('meeting_participants')
            ? $this->db->table('meeting_participants')
                ->select('meeting_participants.*, people.first_name, people.last_name, people.email')
                ->join('people', 'people.person_id = meeting_participants.person_id', 'left')
                ->where('meeting_participants.organization_id', $organizationId)
                ->where('meeting_participants.meeting_id', $meetingId)
                ->orderBy('people.first_name', 'ASC')
                ->get()
                ->getResultArray()
            : [];

        $meeting['decisions'] = $this->db->tableExists('meeting_decisions')
            ? $this->db->table('meeting_decisions')
                ->select('meeting_decisions.*, people.first_name AS owner_first_name, people.last_name AS owner_last_name')
                ->join('people', 'people.person_id = meeting_decisions.owner_id', 'left')
                ->where('meeting_decisions.organization_id', $organizationId)
                ->where('meeting_decisions.meeting_id', $meetingId)
                ->orderBy('meeting_decisions.decision_id', 'ASC')
                ->get()
                ->getResultArray()
            : [];

        $meeting['rsvp_counts'] = $this->getRsvpCounts($meetingId);

        return $meeting;
    }

    public function buildIcsInvite(array $meeting): string
    {
        $start = gmdate('Ymd\THis\Z', strtotime((string) $meeting['scheduled_at']));
        $endTs = ! empty($meeting['ends_at']) ? strtotime((string) $meeting['ends_at']) : (strtotime((string) $meeting['scheduled_at']) + 3600);
        $end = gmdate('Ymd\THis\Z', $endTs);
        $stamp = gmdate('Ymd\THis\Z');
        $summary = str_replace(["\r", "\n"], ' ', (string) $meeting['title']);
        $location = str_replace(["\r", "\n"], ' ', (string) ($meeting['location'] ?: ($meeting['meeting_link'] ?? '')));
        $description = str_replace(["\r\n", "\r", "\n"], '\n', (string) ($meeting['agenda'] ?? ''));

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Aza Akaunting//Appointments & Meetings//EN',
            'METHOD:REQUEST',
            'BEGIN:VEVENT',
            'UID:meeting-' . (int) $meeting['meeting_id'] . '@aza-akaunting.local',
            'SEQUENCE:' . (int) ($meeting['reschedule_count'] ?? 0),
            'DTSTAMP:' . $stamp,
            'DTSTART:' . $start,
            'DTEND:' . $end,
            'SUMMARY:' . $summary,
            'LOCATION:' . $location,
            'DESCRIPTION:' . $description,
            'STATUS:' . ($meeting['status'] === 'cancelled' ? 'CANCELLED' : 'CONFIRMED'),
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        return implode("\r\n", $lines) . "\r\n";
    }

    public function recordDecision(
        int $organizationId,
        int $meetingId,
        string $decisionText,
        int $ownerId,
        ?int $departmentId = null,
        ?string $dueDate = null
    ): int|false {
        $taskModel = model(Task::class);
        $taskId = $taskModel->createTask([
            'organization_id' => $organizationId,
            'source_type'     => 'meeting_decision',
            'source_id'       => $meetingId,
            'title'           => mb_substr($decisionText, 0, 200),
            'assigned_to'     => $ownerId,
            'department_id'   => $departmentId,
            'due_date'        => $dueDate,
        ]);

        $inserted = $this->db->table('meeting_decisions')->insert([
            'organization_id' => $organizationId,
            'meeting_id'      => $meetingId,
            'decision_text'   => $decisionText,
            'owner_id'        => $ownerId,
            'department_id'   => $departmentId,
            'due_date'        => $dueDate,
            'task_id'         => $taskId ?: null,
            'status'          => 'open',
            'created_at'      => date('Y-m-d H:i:s'),
        ]);

        if (! $inserted) {
            return false;
        }

        $decisionId = (int) $this->db->insertID();
        if ($ownerId > 0) {
            (new CommunicationService($this->db))->notify(
                $organizationId,
                $ownerId,
                'meetings',
                'Action Item Assigned from Meeting',
                mb_strimwidth($decisionText, 0, 180, '...'),
                'info',
                $taskId ? 'tasks?task_id=' . $taskId : 'meetings?meeting_id=' . $meetingId,
                'meeting_decision',
                $decisionId
            );
        }

        return $decisionId;
    }

    private function getRsvpCounts(int $meetingId): array
    {
        $counts = ['pending' => 0, 'accepted' => 0, 'tentative' => 0, 'declined' => 0];
        if (! $this->db->tableExists('meeting_participants')) {
            return $counts;
        }

        $rows = $this->db->table('meeting_participants')
            ->select('rsvp_status, COUNT(*) AS total')
            ->where('meeting_id', $meetingId)
            ->groupBy('rsvp_status')
            ->get()
            ->getResultArray();

        foreach ($rows as $row) {
            $counts[$row['rsvp_status']] = (int) $row['total'];
        }

        return $counts;
    }

    private function buildInvitationEmailHtml(array $meeting, string $organizerName): string
    {
        helper('url');
        $link = site_url('meetings?meeting_id=' . (int) $meeting['meeting_id']);
        $location = trim((string) ($meeting['location'] ?? ''));
        $videoLink = trim((string) ($meeting['meeting_link'] ?? ''));
        $agenda = trim((string) ($meeting['agenda'] ?? ''));

        $html = '<h3>Meeting Invitation: ' . esc((string) $meeting['title']) . '</h3>';
        $html .= '<p><strong>Organizer:</strong> ' . esc($organizerName) . '</p>';
        $html .= '<p><strong>When:</strong> ' . esc((string) $meeting['scheduled_at']) . '</p>';
        if ($location !== '') {
            $html .= '<p><strong>Location / Room:</strong> ' . esc($location) . '</p>';
        }
        if ($videoLink !== '') {
            $html .= '<p><strong>Online Link:</strong> ' . esc($videoLink) . '</p>';
        }
        if ($agenda !== '') {
            $html .= '<p><strong>Agenda:</strong><br>' . nl2br(esc($agenda)) . '</p>';
        }
        $html .= '<p><a href="' . esc($link, 'attr') . '">Respond / View Meeting Details</a></p>';

        return $html;
    }

    private function findForOrganization(int $organizationId, int $meetingId): ?array
    {
        return $this->asArray()
            ->where('organization_id', $organizationId)
            ->where('meeting_id', $meetingId)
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
