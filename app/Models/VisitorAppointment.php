<?php

namespace App\Models;

use App\Libraries\CommunicationService;
use CodeIgniter\Model;
use Throwable;

class VisitorAppointment extends Model
{
    public const STATUSES = [
        'scheduled'   => 'Scheduled (Unverified)',
        'verified'    => 'Verified for Arrival',
        'checked_in'  => 'Checked In',
        'completed'   => 'Completed',
        'cancelled'   => 'Cancelled',
        'no_show'     => 'No Show',
    ];

    public const VISIT_CATEGORIES = [
        'meeting'               => 'Business Meeting',
        'client_visit'          => 'Client Consultation',
        'interview'             => 'Candidate Interview',
        'delivery'              => 'Delivery / Courier',
        'contractor'            => 'Contractor / Maintenance',
        'government_inspection' => 'Audit / Inspection',
        'walk_in'               => 'Walk-In Visit',
        'other'                 => 'Other',
    ];

    protected $table = 'visitor_appointments';
    protected $primaryKey = 'appointment_id';
    protected $useAutoIncrement = true;
    protected $allowedFields = [
        'organization_id',
        'reference',
        'pass_code',
        'visitor_id',
        'visitor_name',
        'visitor_phone',
        'visitor_email',
        'company_name',
        'host_employee_id',
        'department_id',
        'branch_id',
        'meeting_id',
        'room_id',
        'visit_category',
        'purpose',
        'scheduled_start',
        'scheduled_end',
        'status',
        'verified_by',
        'verified_at',
        'verification_notes',
        'reminder_minutes',
        'reminder_sent_at',
        'reschedule_count',
        'cancel_reason',
        'created_by',
        'created_at',
        'updated_at',
    ];

    public function schedule(array $data): int|false
    {
        if (! $this->db->tableExists($this->table)) {
            return false;
        }

        $organizationId = (int) ($data['organization_id'] ?? 0);
        $visitorName = trim((string) ($data['visitor_name'] ?? ''));
        $hostEmployeeId = (int) ($data['host_employee_id'] ?? 0);
        $purpose = trim((string) ($data['purpose'] ?? ''));
        $scheduledStart = $this->normalizeDateTime($data['scheduled_start'] ?? null);

        if ($organizationId <= 0 || $visitorName === '' || $hostEmployeeId <= 0 || $purpose === '' || $scheduledStart === null) {
            return false;
        }

        $scheduledEnd = $this->normalizeDateTime($data['scheduled_end'] ?? null);
        if ($scheduledEnd === null || $scheduledEnd <= $scheduledStart) {
            $scheduledEnd = date('Y-m-d H:i:s', strtotime($scheduledStart) + 3600);
        }

        $roomId = ! empty($data['room_id']) ? (int) $data['room_id'] : null;
        if ($roomId !== null && $this->db->tableExists('meeting_rooms')) {
            if (! model(MeetingRoom::class)->isAvailable($organizationId, $roomId, $scheduledStart, $scheduledEnd)) {
                return false;
            }
        }

        $visitorId = ! empty($data['visitor_id'])
            ? (int) $data['visitor_id']
            : (model(Visitor::class)->upsertProfile($organizationId, $data) ?: null);

        if ($visitorId !== null) {
            $profile = model(Visitor::class)->asArray()->find($visitorId);
            if ($profile !== null && (int) ($profile['is_blacklisted'] ?? 0) === 1) {
                return false;
            }
        }

        $departmentId = ! empty($data['department_id'])
            ? (int) $data['department_id']
            : $this->resolveHostDepartment($organizationId, $hostEmployeeId);
        $category = array_key_exists((string) ($data['visit_category'] ?? ''), self::VISIT_CATEGORIES)
            ? (string) $data['visit_category']
            : 'meeting';
        $reference = $this->generateReference($organizationId);
        $passCode = $this->generateUniquePassCode($organizationId);
        $now = date('Y-m-d H:i:s');

        $insert = [
            'organization_id'  => $organizationId,
            'reference'        => $reference,
            'pass_code'        => $passCode,
            'visitor_id'       => $visitorId,
            'visitor_name'     => mb_substr($visitorName, 0, 150),
            'visitor_phone'    => ! empty($data['visitor_phone']) ? mb_substr(trim((string) $data['visitor_phone']), 0, 40) : null,
            'visitor_email'    => ! empty($data['visitor_email']) ? mb_substr(trim((string) $data['visitor_email']), 0, 150) : null,
            'company_name'     => ! empty($data['company_name']) ? mb_substr(trim((string) $data['company_name']), 0, 150) : null,
            'host_employee_id' => $hostEmployeeId,
            'department_id'    => $departmentId,
            'branch_id'        => ! empty($data['branch_id']) ? (int) $data['branch_id'] : null,
            'meeting_id'       => ! empty($data['meeting_id']) ? (int) $data['meeting_id'] : null,
            'visit_category'   => $category,
            'purpose'          => mb_substr($purpose, 0, 255),
            'scheduled_start'  => $scheduledStart,
            'scheduled_end'    => $scheduledEnd,
            'status'           => 'scheduled',
            'created_by'       => (int) ($data['created_by'] ?? $hostEmployeeId),
            'created_at'       => $now,
            'updated_at'       => $now,
        ];

        $optional = [
            'room_id'          => $roomId,
            'reminder_minutes' => isset($data['reminder_minutes']) ? max(0, (int) $data['reminder_minutes']) : 30,
            'reschedule_count' => 0,
        ];
        foreach ($optional as $col => $val) {
            if ($this->db->fieldExists($col, $this->table)) {
                $insert[$col] = $val;
            }
        }

        if (! $this->insert($insert)) {
            return false;
        }

        $appointmentId = (int) $this->getInsertID();

        if ($roomId !== null && $this->db->tableExists('room_bookings')) {
            model(RoomBooking::class)->book([
                'organization_id' => $organizationId,
                'room_id'         => $roomId,
                'appointment_id'  => $appointmentId,
                'booked_by'       => (int) ($data['created_by'] ?? $hostEmployeeId),
                'title'           => 'Visitor Appt: ' . $visitorName,
                'starts_at'       => $scheduledStart,
                'ends_at'         => $scheduledEnd,
            ]);
        }

        $comm = new CommunicationService($this->db);

        if ((int) ($data['created_by'] ?? 0) !== $hostEmployeeId) {
            $comm->notify(
                $organizationId,
                $hostEmployeeId,
                'visitors',
                sprintf('Visitor Appointment Scheduled: %s', $visitorName),
                sprintf('Appointment %s (Code: %s) for %s at %s. Purpose: %s', $reference, $passCode, $visitorName, $scheduledStart, $purpose),
                'info',
                'visitors/section/appointments',
                'visitor_appointment',
                $appointmentId
            );
        }

        $visitorEmail = trim((string) ($data['visitor_email'] ?? ''));
        if ($visitorEmail !== '') {
            $hostName = $comm->personName($hostEmployeeId);
            $html = '<h3>Visitor Pre-Registration Confirmed</h3>'
                . '<p><strong>Reference:</strong> ' . esc($reference) . '</p>'
                . '<p><strong>Check-In Pass Code:</strong> <strong>' . esc($passCode) . '</strong></p>'
                . '<p><strong>Host:</strong> ' . esc($hostName) . '</p>'
                . '<p><strong>Scheduled Time:</strong> ' . esc($scheduledStart) . '</p>'
                . '<p><strong>Purpose:</strong> ' . esc($purpose) . '</p>';
            $comm->queueEmail($organizationId, null, $visitorEmail, 'Visitor Pass Code: ' . $passCode, $html, 'visitor_appointment', $appointmentId);
        }

        return $appointmentId;
    }

    public function lookupByCodeOrReference(int $organizationId, string $codeOrReference): ?array
    {
        $needle = strtoupper(trim($codeOrReference));
        if ($needle === '' || ! $this->db->tableExists($this->table)) {
            return null;
        }

        return $this->db->table($this->table)
            ->select('visitor_appointments.*, host.first_name AS host_first_name, host.last_name AS host_last_name, departments.name AS department_name, branches.name AS branch_name')
            ->join('people AS host', 'host.person_id = visitor_appointments.host_employee_id', 'left')
            ->join('departments', 'departments.department_id = visitor_appointments.department_id', 'left')
            ->join('branches', 'branches.branch_id = visitor_appointments.branch_id', 'left')
            ->where('visitor_appointments.organization_id', $organizationId)
            ->groupStart()
                ->where('UPPER(visitor_appointments.pass_code)', $needle)
                ->orWhere('UPPER(visitor_appointments.reference)', $needle)
            ->groupEnd()
            ->get()
            ->getRowArray();
    }

    public function verify(int $organizationId, int $appointmentId, int $verifierId, ?string $notes = null): array
    {
        $appointment = $this->asArray()->where('organization_id', $organizationId)->find($appointmentId);
        if ($appointment === null) {
            return ['success' => false, 'message' => 'Appointment not found.'];
        }
        if (in_array($appointment['status'], ['cancelled', 'completed', 'checked_in'], true)) {
            return ['success' => false, 'message' => 'Appointment cannot be verified in status: ' . $appointment['status']];
        }

        $now = date('Y-m-d H:i:s');
        $cleanNote = $notes !== null && trim($notes) !== '' ? mb_substr(trim($notes), 0, 255) : 'Verified at reception';
        $this->update($appointmentId, [
            'status'             => 'verified',
            'verified_by'        => $verifierId,
            'verified_at'        => $now,
            'verification_notes' => $cleanNote,
            'updated_at'         => $now,
        ]);

        if ($this->db->tableExists('visitor_events')) {
            $this->db->table('visitor_events')->insert([
                'organization_id' => $organizationId,
                'appointment_id'  => $appointmentId,
                'actor_id'        => $verifierId,
                'event_type'      => 'appointment_verified',
                'summary'         => sprintf('Appointment %s verified (%s)', $appointment['reference'], $cleanNote),
                'created_at'      => $now,
            ]);
        }

        if ($verifierId !== (int) $appointment['host_employee_id']) {
            (new CommunicationService($this->db))->notify(
                $organizationId,
                (int) $appointment['host_employee_id'],
                'visitors',
                'Visitor Appointment Verified',
                sprintf('%s has arrived at reception for %s (%s).', $appointment['visitor_name'], $appointment['reference'], $cleanNote),
                'info',
                'visitors/section/appointments',
                'visitor_appointment',
                $appointmentId
            );
        }

        return ['success' => true, 'appointment' => $this->asArray()->find($appointmentId)];
    }

    public function reschedule(
        int $organizationId,
        int $appointmentId,
        int $actorId,
        string $newStart,
        ?string $newEnd = null,
        ?int $newRoomId = null,
        ?string $reason = null
    ): array {
        $appointment = $this->asArray()->where('organization_id', $organizationId)->find($appointmentId);
        if ($appointment === null || in_array($appointment['status'], ['checked_in', 'completed', 'cancelled'], true)) {
            return ['success' => false, 'message' => 'Only upcoming appointments can be rescheduled.'];
        }

        $startsAt = $this->normalizeDateTime($newStart);
        if ($startsAt === null) {
            return ['success' => false, 'message' => 'Valid new start date/time is required.'];
        }

        $endsAt = $this->normalizeDateTime($newEnd);
        if ($endsAt === null || $endsAt <= $startsAt) {
            $endsAt = date('Y-m-d H:i:s', strtotime($startsAt) + 3600);
        }

        $effectiveRoomId = $newRoomId !== null ? ($newRoomId > 0 ? $newRoomId : null) : (! empty($appointment['room_id']) ? (int) $appointment['room_id'] : null);
        $roomSync = model(RoomBooking::class)->syncForAppointment(
            $organizationId,
            $appointmentId,
            $effectiveRoomId,
            $actorId,
            'Visitor Appt: ' . $appointment['visitor_name'],
            $startsAt,
            $endsAt
        );
        if (! ($roomSync['success'] ?? false)) {
            return $roomSync;
        }

        $now = date('Y-m-d H:i:s');
        $newCount = (int) ($appointment['reschedule_count'] ?? 0) + 1;
        $update = [
            'scheduled_start' => $startsAt,
            'scheduled_end'   => $endsAt,
            'updated_at'      => $now,
        ];
        foreach ([
            'room_id'          => $effectiveRoomId,
            'reminder_sent_at' => null,
            'reschedule_count' => $newCount,
        ] as $col => $val) {
            if ($this->db->fieldExists($col, $this->table)) {
                $update[$col] = $val;
            }
        }
        $this->update($appointmentId, $update);

        $comm = new CommunicationService($this->db);
        if ($actorId !== (int) $appointment['host_employee_id']) {
            $comm->notify(
                $organizationId,
                (int) $appointment['host_employee_id'],
                'visitors',
                'Visitor Appointment Rescheduled: ' . $appointment['visitor_name'],
                sprintf('%s (%s) moved to %s. %s', $appointment['visitor_name'], $appointment['reference'], $startsAt, $reason ?: ''),
                'warning',
                'visitors/section/appointments',
                'visitor_appointment',
                $appointmentId
            );
        }
        if (! empty($appointment['visitor_email'])) {
            $comm->queueEmail(
                $organizationId,
                null,
                (string) $appointment['visitor_email'],
                'Appointment Rescheduled: ' . $appointment['reference'],
                '<p>Your visit (' . esc((string) $appointment['reference']) . ', code <strong>' . esc((string) $appointment['pass_code']) . '</strong>) has been rescheduled to <strong>' . esc($startsAt) . '</strong>.</p>',
                'visitor_appointment',
                $appointmentId
            );
        }

        return ['success' => true, 'scheduled_start' => $startsAt, 'reschedule_count' => $newCount];
    }

    public function sendReminderNow(int $organizationId, int $appointmentId): bool
    {
        $appointment = $this->asArray()->where('organization_id', $organizationId)->find($appointmentId);
        if ($appointment === null || ! in_array($appointment['status'], ['scheduled', 'verified'], true)) {
            return false;
        }

        $comm = new CommunicationService($this->db);
        $comm->notify(
            $organizationId,
            (int) $appointment['host_employee_id'],
            'visitors',
            'Upcoming Visitor Reminder: ' . $appointment['visitor_name'],
            sprintf('%s (%s) arrives at %s. Purpose: %s', $appointment['visitor_name'], $appointment['reference'], $appointment['scheduled_start'], $appointment['purpose']),
            'info',
            'visitors/section/appointments',
            'visitor_appointment',
            $appointmentId
        );

        if (! empty($appointment['visitor_email'])) {
            $comm->queueEmail(
                $organizationId,
                null,
                (string) $appointment['visitor_email'],
                'Visit Reminder — Pass Code ' . $appointment['pass_code'],
                '<p>Reminder for your scheduled visit at <strong>' . esc((string) $appointment['scheduled_start']) . '</strong>. Pass Code: <strong>' . esc((string) $appointment['pass_code']) . '</strong>.</p>',
                'visitor_appointment',
                $appointmentId
            );
        }

        if ($this->db->fieldExists('reminder_sent_at', $this->table)) {
            $this->update($appointmentId, ['reminder_sent_at' => date('Y-m-d H:i:s')]);
        }

        return true;
    }

    public function dispatchDueReminders(int $organizationId, ?string $referenceNow = null): array
    {
        if (! $this->db->tableExists($this->table) || ! $this->db->fieldExists('reminder_minutes', $this->table) || ! $this->db->fieldExists('reminder_sent_at', $this->table)) {
            return [];
        }

        $now = $referenceNow ?? date('Y-m-d H:i:s');
        $nowTs = strtotime($now);
        $candidates = $this->asArray()
            ->where('organization_id', $organizationId)
            ->whereIn('status', ['scheduled', 'verified'])
            ->where('reminder_sent_at IS NULL', null, false)
            ->where('reminder_minutes >', 0)
            ->where('scheduled_start >=', $now)
            ->findAll();

        $dispatched = [];
        foreach ($candidates as $apt) {
            $triggerTs = strtotime((string) $apt['scheduled_start']) - ((int) $apt['reminder_minutes'] * 60);
            if ($triggerTs <= $nowTs && $this->sendReminderNow($organizationId, (int) $apt['appointment_id'])) {
                $dispatched[] = [
                    'type'      => 'visitor_appointment',
                    'id'        => (int) $apt['appointment_id'],
                    'title'     => 'Visitor: ' . $apt['visitor_name'],
                    'reference' => $apt['reference'],
                ];
            }
        }

        return $dispatched;
    }

    public function cancel(int $organizationId, int $appointmentId, int $actorId, ?string $reason = null): bool
    {
        $appointment = $this->asArray()->where('organization_id', $organizationId)->find($appointmentId);
        if ($appointment === null || in_array($appointment['status'], ['checked_in', 'completed', 'cancelled'], true)) {
            return false;
        }

        $cleanReason = $reason !== null && trim($reason) !== '' ? mb_substr(trim($reason), 0, 255) : 'Cancelled';
        $update = ['status' => 'cancelled', 'updated_at' => date('Y-m-d H:i:s')];
        if ($this->db->fieldExists('cancel_reason', $this->table)) {
            $update['cancel_reason'] = $cleanReason;
        }

        if (! $this->update($appointmentId, $update)) {
            return false;
        }

        model(RoomBooking::class)->cancelForSource($organizationId, 'appointment_id', $appointmentId, 'Visitor appointment cancelled');

        $comm = new CommunicationService($this->db);
        if ($actorId !== (int) $appointment['host_employee_id']) {
            $comm->notify(
                $organizationId,
                (int) $appointment['host_employee_id'],
                'visitors',
                'Visitor Appointment Cancelled: ' . $appointment['visitor_name'],
                sprintf('%s (%s) scheduled for %s was cancelled (%s).', $appointment['visitor_name'], $appointment['reference'], $appointment['scheduled_start'], $cleanReason),
                'danger',
                'visitors/section/appointments',
                'visitor_appointment',
                $appointmentId
            );
        }
        if (! empty($appointment['visitor_email'])) {
            $comm->queueEmail(
                $organizationId,
                null,
                (string) $appointment['visitor_email'],
                'Appointment Cancelled: ' . $appointment['reference'],
                '<p>Your scheduled appointment (' . esc((string) $appointment['reference']) . ') for ' . esc((string) $appointment['scheduled_start']) . ' has been cancelled (' . esc($cleanReason) . ').</p>',
                'visitor_appointment',
                $appointmentId
            );
        }

        return true;
    }

    public function getFiltered(int $organizationId, array $filters = []): array
    {
        if (! $this->db->tableExists($this->table)) {
            return [];
        }

        $builder = $this->db->table($this->table)
            ->select('visitor_appointments.*, host.first_name AS host_first_name, host.last_name AS host_last_name, departments.name AS department_name, branches.name AS branch_name')
            ->join('people AS host', 'host.person_id = visitor_appointments.host_employee_id', 'left')
            ->join('departments', 'departments.department_id = visitor_appointments.department_id', 'left')
            ->join('branches', 'branches.branch_id = visitor_appointments.branch_id', 'left')
            ->where('visitor_appointments.organization_id', $organizationId);

        if (! empty($filters['status'])) {
            $builder->where('visitor_appointments.status', (string) $filters['status']);
        }
        if (! empty($filters['host_employee_id'])) {
            $builder->where('visitor_appointments.host_employee_id', (int) $filters['host_employee_id']);
        }
        if (! empty($filters['search'])) {
            $term = trim((string) $filters['search']);
            $builder->groupStart()
                ->like('visitor_appointments.reference', $term)
                ->orLike('visitor_appointments.pass_code', $term)
                ->orLike('visitor_appointments.visitor_name', $term)
                ->orLike('visitor_appointments.company_name', $term)
            ->groupEnd();
        }

        return $builder->orderBy('visitor_appointments.scheduled_start', 'DESC')->get()->getResultArray();
    }

    private function resolveHostDepartment(int $organizationId, int $hostEmployeeId): ?int
    {
        if (! $this->db->tableExists('employee_assignments') || ! $this->db->fieldExists('department_id', 'employee_assignments')) {
            return null;
        }

        $row = $this->db->table('employee_assignments')
            ->where('organization_id', $organizationId)
            ->where('employee_id', $hostEmployeeId)
            ->where('department_id IS NOT NULL', null, false)
            ->orderBy('is_primary', 'DESC')
            ->get()
            ->getRowArray();

        return $row !== null && ! empty($row['department_id']) ? (int) $row['department_id'] : null;
    }

    private function generateReference(int $organizationId): string
    {
        $year = date('Y');
        if ($this->db->tableExists('document_sequences')) {
            try {
                return model(DocumentSequence::class)->nextNumber('visitor_appointment', $organizationId, $year, 'APT-' . $year . '-', 4);
            } catch (Throwable) {
            }
        }

        return sprintf('APT-%s-%04d', $year, random_int(1000, 9999));
    }

    private function generateUniquePassCode(int $organizationId): string
    {
        do {
            $code = strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
            $exists = $this->asArray()
                ->where('organization_id', $organizationId)
                ->where('pass_code', $code)
                ->countAllResults() > 0;
        } while ($exists);

        return $code;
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
