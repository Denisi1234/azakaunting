<?php

namespace App\Models;

use App\Libraries\CommunicationService;
use App\Libraries\DomainEventBus;
use CodeIgniter\Model;
use Throwable;

class VisitorVisit extends Model
{
    public const STATUSES = [
        'checked_in'        => 'Checked In (Lobby)',
        'host_notified'     => 'Host Notified',
        'host_acknowledged' => 'Host Confirmed',
        'checked_out'       => 'Checked Out',
    ];

    public const BADGE_STATUSES = [
        'active'   => 'Active On-Site',
        'returned' => 'Returned',
        'lost'     => 'Lost / Unreturned',
    ];

    protected $table = 'visitor_visits';
    protected $primaryKey = 'visit_id';
    protected $useAutoIncrement = true;
    protected $allowedFields = [
        'organization_id',
        'visit_reference',
        'visitor_id',
        'appointment_id',
        'branch_id',
        'department_id',
        'visitor_name',
        'visitor_phone',
        'visitor_email',
        'company_name',
        'host_employee_id',
        'visit_category',
        'purpose',
        'id_type',
        'id_number',
        'id_verified',
        'escort_required',
        'vehicle_plate',
        'belongings_note',
        'badge_no',
        'badge_status',
        'status',
        'host_notified_at',
        'host_acknowledged_at',
        'host_response_note',
        'checked_in_at',
        'checked_in_by',
        'checked_out_at',
        'checked_out_by',
        'checkout_notes',
        'duration_minutes',
        'updated_at',
    ];

    public function checkIn(array $data): int|false
    {
        $organizationId = (int) ($data['organization_id'] ?? 1);
        $visitorName = trim((string) ($data['visitor_name'] ?? ''));
        $purpose = trim((string) ($data['purpose'] ?? ''));
        if ($visitorName === '' || $purpose === '') {
            return false;
        }

        $now = $data['checked_in_at'] ?? date('Y-m-d H:i:s');
        $hostEmployeeId = (int) ($data['host_employee_id'] ?? 0);
        $appointmentId = ! empty($data['appointment_id']) ? (int) $data['appointment_id'] : null;

        $visitorModel = model(Visitor::class);
        $visitorId = ! empty($data['visitor_id'])
            ? (int) $data['visitor_id']
            : ($visitorModel->upsertProfile($organizationId, $data) ?: null);

        if ($visitorId !== null) {
            $profile = $visitorModel->asArray()->find($visitorId);
            if ($profile !== null && (int) ($profile['is_blacklisted'] ?? 0) === 1 && empty($data['allow_override'])) {
                return false;
            }
        }

        $badgeNo = trim((string) ($data['badge_no'] ?? ''));
        if ($badgeNo === '') {
            $badgeNo = $this->generateSequence($organizationId, 'visitor_badge', 'VIS', 4);
        }
        $visitRef = ! empty($data['visit_reference'])
            ? trim((string) $data['visit_reference'])
            : $this->generateSequence($organizationId, 'visitor_visit', 'VST', 4);

        $departmentId = ! empty($data['department_id'])
            ? (int) $data['department_id']
            : ($hostEmployeeId > 0 ? $this->resolveHostDepartment($organizationId, $hostEmployeeId) : null);

        $insert = [
            'organization_id'  => $organizationId,
            'visitor_name'     => mb_substr($visitorName, 0, 150),
            'visitor_phone'    => ! empty($data['visitor_phone']) ? mb_substr(trim((string) $data['visitor_phone']), 0, 40) : null,
            'company_name'     => ! empty($data['company_name']) ? mb_substr(trim((string) $data['company_name']), 0, 150) : null,
            'host_employee_id' => $hostEmployeeId,
            'purpose'          => mb_substr($purpose, 0, 255),
            'badge_no'         => $badgeNo,
            'checked_in_at'    => $now,
        ];

        $optional = [
            'visit_reference'  => $visitRef,
            'visitor_id'       => $visitorId,
            'appointment_id'   => $appointmentId,
            'branch_id'        => ! empty($data['branch_id']) ? (int) $data['branch_id'] : null,
            'department_id'    => $departmentId,
            'visitor_email'    => ! empty($data['visitor_email']) ? mb_substr(trim((string) $data['visitor_email']), 0, 150) : null,
            'visit_category'   => array_key_exists((string) ($data['visit_category'] ?? ''), VisitorAppointment::VISIT_CATEGORIES) ? (string) $data['visit_category'] : ($appointmentId ? 'meeting' : 'walk_in'),
            'id_type'          => ! empty($data['id_type']) ? trim((string) $data['id_type']) : null,
            'id_number'        => ! empty($data['id_number']) ? mb_substr(trim((string) $data['id_number']), 0, 80) : null,
            'id_verified'      => ! empty($data['id_verified']) ? 1 : 0,
            'escort_required'  => ! empty($data['escort_required']) ? 1 : 0,
            'vehicle_plate'    => ! empty($data['vehicle_plate']) ? mb_substr(trim((string) $data['vehicle_plate']), 0, 40) : null,
            'belongings_note'  => ! empty($data['belongings_note']) ? mb_substr(trim((string) $data['belongings_note']), 0, 255) : null,
            'badge_status'     => $badgeNo !== null ? 'active' : 'returned',
            'status'           => 'checked_in',
            'checked_in_by'    => ! empty($data['checked_in_by']) ? (int) $data['checked_in_by'] : null,
            'updated_at'       => $now,
        ];
        foreach ($optional as $column => $value) {
            if ($this->db->fieldExists($column, $this->table)) {
                $insert[$column] = $value;
            }
        }

        if (! $this->insert($insert)) {
            return false;
        }

        $visitId = (int) $this->getInsertID();
        if ($badgeNo === null && $this->db->fieldExists('badge_no', $this->table)) {
            $badgeNo = sprintf('VIS-%s-%04d', date('Y'), $visitId);
            $visitRef ??= sprintf('VST-%s-%04d', date('Y'), $visitId);
            $refUpdate = ['badge_no' => $badgeNo];
            if ($this->db->fieldExists('badge_status', $this->table)) {
                $refUpdate['badge_status'] = 'active';
            }
            if ($this->db->fieldExists('visit_reference', $this->table)) {
                $refUpdate['visit_reference'] = $visitRef;
            }
            $this->update($visitId, $refUpdate);
        }

        if ($visitorId !== null) {
            $visitorModel->recordVisitStats($visitorId, $now);
        }

        if ($appointmentId !== null && $this->db->tableExists('visitor_appointments')) {
            $this->db->table('visitor_appointments')
                ->where('organization_id', $organizationId)
                ->where('appointment_id', $appointmentId)
                ->update([
                    'status'     => 'checked_in',
                    'verified_by' => ! empty($data['checked_in_by']) ? (int) $data['checked_in_by'] : $hostEmployeeId,
                    'verified_at' => $now,
                    'updated_at' => $now,
                ]);
        }

        $actorId = ! empty($data['checked_in_by']) ? (int) $data['checked_in_by'] : ($hostEmployeeId ?: null);
        $this->recordEvent($organizationId, $visitId, $appointmentId, $actorId, 'checked_in', sprintf('Checked in %s (Badge %s)', $visitorName, $badgeNo), $purpose);

        if ($hostEmployeeId > 0) {
            $this->notifyHost($organizationId, $visitId, $actorId);
        }

        if ($this->db->tableExists('domain_events')) {
            (new DomainEventBus($this->db))->publish($organizationId, 'VisitorCheckedIn', [
                'visit_id'         => $visitId,
                'visitor_name'     => $visitorName,
                'host_employee_id' => $hostEmployeeId,
                'badge_no'         => $badgeNo,
            ]);
        }

        return $visitId;
    }

    public function notifyHost(int $organizationId, int $visitId, ?int $actorId = null): bool
    {
        $visit = $this->asArray()->where('organization_id', $organizationId)->find($visitId);
        if ($visit === null || empty($visit['host_employee_id']) || $visit['checked_out_at'] !== null) {
            return false;
        }

        $hostId = (int) $visit['host_employee_id'];
        $company = ! empty($visit['company_name']) ? ' from ' . $visit['company_name'] : '';
        $badge = ! empty($visit['badge_no']) ? ' [Badge ' . $visit['badge_no'] . ']' : '';
        $message = sprintf(
            '%s%s has checked in at reception to meet you%s. Purpose: %s.',
            $visit['visitor_name'],
            $company,
            $badge,
            $visit['purpose']
        );
        $emailHtml = '<h3>Visitor Waiting at Reception</h3>'
            . '<p><strong>Visitor:</strong> ' . esc((string) $visit['visitor_name']) . esc($company) . '</p>'
            . '<p><strong>Badge:</strong> ' . esc((string) ($visit['badge_no'] ?? '-')) . '</p>'
            . '<p><strong>Purpose:</strong> ' . esc((string) $visit['purpose']) . '</p>'
            . '<p><strong>Checked In At:</strong> ' . esc((string) $visit['checked_in_at']) . '</p>';

        $sent = (new CommunicationService($this->db))->notify(
            $organizationId,
            $hostId,
            'visitors',
            'Visitor Arrived: ' . $visit['visitor_name'],
            $message,
            'info',
            'host_visits/' . $visitId,
            'visitor_visit',
            $visitId,
            true,
            $emailHtml
        );

        if (! $sent) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $update = [];
        if ($this->db->fieldExists('host_notified_at', $this->table)) {
            $update['host_notified_at'] = $now;
        }
        if ($this->db->fieldExists('status', $this->table) && ($visit['status'] ?? 'checked_in') === 'checked_in') {
            $update['status'] = 'host_notified';
        }
        if ($update !== []) {
            $update['updated_at'] = $now;
            $this->update($visitId, $update);
        }

        $this->recordEvent($organizationId, $visitId, $visit['appointment_id'] ?? null, $actorId, 'host_notified', 'Host notified at reception');

        return true;
    }

    public function acknowledgeHost(int $organizationId, int $visitId, int $hostId, ?string $note = null): bool
    {
        $visit = $this->asArray()->where('organization_id', $organizationId)->find($visitId);
        if ($visit === null || (int) $visit['host_employee_id'] !== $hostId || $visit['checked_out_at'] !== null) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $cleanNote = $note !== null && trim($note) !== '' ? mb_substr(trim($note), 0, 255) : 'On the way to reception';
        $update = ['updated_at' => $now];
        if ($this->db->fieldExists('host_acknowledged_at', $this->table)) {
            $update['host_acknowledged_at'] = $now;
        }
        if ($this->db->fieldExists('host_response_note', $this->table)) {
            $update['host_response_note'] = $cleanNote;
        }
        if ($this->db->fieldExists('status', $this->table)) {
            $update['status'] = 'host_acknowledged';
        }

        $this->update($visitId, $update);
        $this->recordEvent($organizationId, $visitId, $visit['appointment_id'] ?? null, $hostId, 'host_acknowledged', 'Host confirmed arrival', $cleanNote);

        return true;
    }

    public function checkOut(
        int $visitId,
        ?int $organizationId = null,
        ?int $actorId = null,
        bool $badgeReturned = true,
        ?string $notes = null
    ): bool {
        $builder = $this->asArray()->where('visit_id', $visitId);
        if ($organizationId !== null && $organizationId > 0) {
            $builder->where('organization_id', $organizationId);
        }
        $existing = $builder->first();
        if ($existing === null || $existing['checked_out_at'] !== null) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $duration = max(0, (int) round((strtotime($now) - strtotime((string) $existing['checked_in_at'])) / 60));
        $update = ['checked_out_at' => $now];

        $optional = [
            'status'           => 'checked_out',
            'badge_status'     => $badgeReturned ? 'returned' : 'lost',
            'checked_out_by'   => $actorId,
            'checkout_notes'   => $notes !== null && trim($notes) !== '' ? mb_substr(trim($notes), 0, 255) : null,
            'duration_minutes' => $duration,
            'updated_at'       => $now,
        ];
        foreach ($optional as $column => $value) {
            if ($this->db->fieldExists($column, $this->table)) {
                $update[$column] = $value;
            }
        }

        if (! $this->update($visitId, $update)) {
            return false;
        }

        $orgId = (int) $existing['organization_id'];
        if (! empty($existing['appointment_id']) && $this->db->tableExists('visitor_appointments')) {
            $this->db->table('visitor_appointments')
                ->where('organization_id', $orgId)
                ->where('appointment_id', (int) $existing['appointment_id'])
                ->update(['status' => 'completed', 'updated_at' => $now]);
        }

        $this->recordEvent(
            $orgId,
            $visitId,
            $existing['appointment_id'] ?? null,
            $actorId,
            $badgeReturned ? 'checked_out' : 'badge_lost',
            sprintf('Checked out after %d min (%s)', $duration, $badgeReturned ? 'Badge returned' : 'Badge marked lost'),
            $notes
        );

        return true;
    }

    public function getFiltered(int $organizationId, array $filters = []): array
    {
        $builder = $this->db->table($this->table)
            ->select('visitor_visits.*, host.first_name AS host_first_name, host.last_name AS host_last_name')
            ->join('people AS host', 'host.person_id = visitor_visits.host_employee_id', 'left')
            ->where('visitor_visits.organization_id', $organizationId);

        if ($this->db->fieldExists('department_id', $this->table)) {
            $builder->select('departments.name AS department_name')
                ->join('departments', 'departments.department_id = visitor_visits.department_id', 'left');
        }
        if ($this->db->fieldExists('branch_id', $this->table)) {
            $builder->select('branches.name AS branch_name')
                ->join('branches', 'branches.branch_id = visitor_visits.branch_id', 'left');
        }

        if (($filters['state'] ?? '') === 'on_site') {
            $builder->where('visitor_visits.checked_out_at', null);
        } elseif (($filters['state'] ?? '') === 'checked_out') {
            $builder->where('visitor_visits.checked_out_at !=', null);
        }

        if (! empty($filters['host_employee_id'])) {
            $builder->where('visitor_visits.host_employee_id', (int) $filters['host_employee_id']);
        }
        if (! empty($filters['department_id']) && $this->db->fieldExists('department_id', $this->table)) {
            $builder->where('visitor_visits.department_id', (int) $filters['department_id']);
        }
        if (! empty($filters['branch_id']) && $this->db->fieldExists('branch_id', $this->table)) {
            $builder->where('visitor_visits.branch_id', (int) $filters['branch_id']);
        }
        if (! empty($filters['visit_category']) && $this->db->fieldExists('visit_category', $this->table)) {
            $builder->where('visitor_visits.visit_category', (string) $filters['visit_category']);
        }
        if (! empty($filters['date_from'])) {
            $builder->where('visitor_visits.checked_in_at >=', (string) $filters['date_from'] . ' 00:00:00');
        }
        if (! empty($filters['date_to'])) {
            $builder->where('visitor_visits.checked_in_at <=', (string) $filters['date_to'] . ' 23:59:59');
        }
        if (! empty($filters['search'])) {
            $term = trim((string) $filters['search']);
            $builder->groupStart()
                ->like('visitor_visits.visitor_name', $term)
                ->orLike('visitor_visits.company_name', $term)
                ->orLike('visitor_visits.badge_no', $term)
                ->orLike('visitor_visits.purpose', $term)
            ->groupEnd();
        }

        return $builder->orderBy('visitor_visits.visit_id', 'DESC')->get()->getResultArray();
    }

    public function getVisitDetails(int $organizationId, int $visitId): ?array
    {
        $rows = $this->getFiltered($organizationId);
        $visit = null;
        foreach ($rows as $row) {
            if ((int) $row['visit_id'] === $visitId) {
                $visit = $row;
                break;
            }
        }
        if ($visit === null) {
            return null;
        }

        $visit['events'] = $this->db->tableExists('visitor_events')
            ? $this->db->table('visitor_events')
                ->select('visitor_events.*, people.first_name AS actor_first_name, people.last_name AS actor_last_name')
                ->join('people', 'people.person_id = visitor_events.actor_id', 'left')
                ->where('visitor_events.organization_id', $organizationId)
                ->where('visitor_events.visit_id', $visitId)
                ->orderBy('visitor_events.event_id', 'ASC')
                ->get()
                ->getResultArray()
            : [];

        if (! empty($visit['appointment_id']) && $this->db->tableExists('visitor_appointments')) {
            $visit['appointment'] = $this->db->table('visitor_appointments')
                ->where('appointment_id', (int) $visit['appointment_id'])
                ->get()
                ->getRowArray();
        }

        return $visit;
    }

    public function getDashboardCounts(int $organizationId): array
    {
        $todayStart = date('Y-m-d 00:00:00');
        $todayEnd = date('Y-m-d 23:59:59');

        $onSite = $this->db->table($this->table)
            ->where('organization_id', $organizationId)
            ->where('checked_out_at IS NULL', null, false)
            ->countAllResults();
        $checkedInToday = $this->db->table($this->table)
            ->where('organization_id', $organizationId)
            ->where('checked_in_at >=', $todayStart)
            ->where('checked_in_at <=', $todayEnd)
            ->countAllResults();
        $unreturnedBadges = $this->db->fieldExists('badge_status', $this->table)
            ? $this->db->table($this->table)
                ->where('organization_id', $organizationId)
                ->where('badge_status', 'lost')
                ->countAllResults()
            : 0;
        $todayAppointments = $this->db->tableExists('visitor_appointments')
            ? $this->db->table('visitor_appointments')
                ->where('organization_id', $organizationId)
                ->where('scheduled_start >=', $todayStart)
                ->where('scheduled_start <=', $todayEnd)
                ->whereNotIn('status', ['cancelled', 'no_show'])
                ->countAllResults()
            : 0;

        return [
            'on_site'            => $onSite,
            'checked_in_today'   => $checkedInToday,
            'unreturned_badges'  => $unreturnedBadges,
            'today_appointments' => $todayAppointments,
        ];
    }

    public function getReportSummary(int $organizationId, array $filters = []): array
    {
        $visits = $this->getFiltered($organizationId, $filters);
        $total = count($visits);
        $completed = 0;
        $idVerified = 0;
        $appointmentLinked = 0;
        $lostBadges = 0;
        $durationSum = 0;

        $byHost = [];
        $byDepartment = [];
        $byCategory = [];
        $byDay = [];

        foreach ($visits as $visit) {
            if ($visit['checked_out_at'] !== null) {
                $completed++;
                $durationSum += (int) ($visit['duration_minutes'] ?? max(0, (int) round((strtotime((string) $visit['checked_out_at']) - strtotime((string) $visit['checked_in_at'])) / 60)));
            }
            if ((int) ($visit['id_verified'] ?? 0) === 1) {
                $idVerified++;
            }
            if (! empty($visit['appointment_id'])) {
                $appointmentLinked++;
            }
            if (($visit['badge_status'] ?? 'active') === 'lost') {
                $lostBadges++;
            }

            $hostName = trim(($visit['host_first_name'] ?? '') . ' ' . ($visit['host_last_name'] ?? '')) ?: 'Unassigned';
            $byHost[$hostName] = ($byHost[$hostName] ?? 0) + 1;

            $deptName = (string) ($visit['department_name'] ?? 'Unassigned');
            $byDepartment[$deptName] = ($byDepartment[$deptName] ?? 0) + 1;

            $cat = (string) ($visit['visit_category'] ?? 'walk_in');
            $byCategory[$cat] = ($byCategory[$cat] ?? 0) + 1;

            $day = substr((string) $visit['checked_in_at'], 0, 10);
            $byDay[$day] = ($byDay[$day] ?? 0) + 1;
        }

        arsort($byHost);
        arsort($byDepartment);
        arsort($byCategory);
        ksort($byDay);

        return [
            'total_visits'       => $total,
            'currently_on_site'  => $total - $completed,
            'completed_visits'   => $completed,
            'id_verified_count'  => $idVerified,
            'id_verified_rate'   => $total > 0 ? round(($idVerified / $total) * 100, 1) : 0.0,
            'appointment_count'  => $appointmentLinked,
            'walk_in_count'      => $total - $appointmentLinked,
            'lost_badges'        => $lostBadges,
            'avg_duration_min'   => $completed > 0 ? (int) round($durationSum / $completed) : 0,
            'by_host'            => $byHost,
            'by_department'      => $byDepartment,
            'by_category'        => $byCategory,
            'by_day'             => $byDay,
            'visits'             => $visits,
        ];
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

    private function generateSequence(int $organizationId, string $sequenceType, string $prefix, int $padding): ?string
    {
        if (! $this->db->tableExists('document_sequences')) {
            return null;
        }

        try {
            $year = date('Y');

            return model(DocumentSequence::class)->nextNumber($sequenceType, $organizationId, $year, $prefix . '-' . $year . '-', $padding);
        } catch (Throwable) {
            return null;
        }
    }

    private function recordEvent(
        int $organizationId,
        int $visitId,
        ?int $appointmentId,
        ?int $actorId,
        string $eventType,
        string $summary,
        ?string $details = null
    ): void {
        if (! $this->db->tableExists('visitor_events')) {
            return;
        }

        $this->db->table('visitor_events')->insert([
            'organization_id' => $organizationId,
            'visit_id'        => $visitId,
            'appointment_id'  => $appointmentId,
            'actor_id'        => $actorId,
            'event_type'      => $eventType,
            'summary'         => mb_substr($summary, 0, 255),
            'details'         => $details,
            'created_at'      => date('Y-m-d H:i:s'),
        ]);
    }
}
