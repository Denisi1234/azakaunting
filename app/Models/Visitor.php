<?php

namespace App\Models;

use CodeIgniter\Model;

class Visitor extends Model
{
    public const ID_TYPES = [
        'national_id'    => 'National ID Card',
        'passport'       => 'Passport',
        'driver_license' => 'Driver License',
        'company_id'     => 'Corporate / Contractor ID',
        'other'          => 'Other Official ID',
    ];

    protected $table = 'visitors';
    protected $primaryKey = 'visitor_id';
    protected $useAutoIncrement = true;
    protected $allowedFields = [
        'organization_id',
        'full_name',
        'phone',
        'email',
        'company_name',
        'id_type',
        'id_number',
        'id_issuing_country',
        'id_expiry_date',
        'is_blacklisted',
        'blacklist_reason',
        'notes',
        'visit_count',
        'last_visit_at',
        'created_at',
        'updated_at',
    ];

    public function upsertProfile(int $organizationId, array $data): int|false
    {
        if (! $this->db->tableExists($this->table)) {
            return false;
        }

        $fullName = trim((string) ($data['full_name'] ?? $data['visitor_name'] ?? ''));
        if ($fullName === '') {
            return false;
        }

        $phone = trim((string) ($data['phone'] ?? $data['visitor_phone'] ?? ''));
        $email = trim((string) ($data['email'] ?? $data['visitor_email'] ?? ''));
        $idType = trim((string) ($data['id_type'] ?? ''));
        $idNumber = trim((string) ($data['id_number'] ?? ''));
        $now = date('Y-m-d H:i:s');

        $existing = $this->findMatchingProfile($organizationId, $fullName, $phone, $email, $idNumber);
        $fields = [
            'full_name'          => mb_substr($fullName, 0, 150),
            'phone'              => $phone !== '' ? mb_substr($phone, 0, 40) : ($existing['phone'] ?? null),
            'email'              => $email !== '' ? mb_substr($email, 0, 150) : ($existing['email'] ?? null),
            'company_name'       => ! empty($data['company_name']) ? mb_substr(trim((string) $data['company_name']), 0, 150) : ($existing['company_name'] ?? null),
            'id_type'            => ($idType !== '' && array_key_exists($idType, self::ID_TYPES)) ? $idType : ($existing['id_type'] ?? null),
            'id_number'          => $idNumber !== '' ? mb_substr($idNumber, 0, 80) : ($existing['id_number'] ?? null),
            'id_issuing_country' => ! empty($data['id_issuing_country']) ? mb_substr(trim((string) $data['id_issuing_country']), 0, 80) : ($existing['id_issuing_country'] ?? null),
            'id_expiry_date'     => ! empty($data['id_expiry_date']) ? (string) $data['id_expiry_date'] : ($existing['id_expiry_date'] ?? null),
            'notes'              => array_key_exists('notes', $data) && trim((string) $data['notes']) !== '' ? trim((string) $data['notes']) : ($existing['notes'] ?? null),
            'updated_at'         => $now,
        ];

        if ($existing !== null) {
            $this->update((int) $existing['visitor_id'], $fields);

            return (int) $existing['visitor_id'];
        }

        $fields['organization_id'] = $organizationId;
        $fields['is_blacklisted'] = 0;
        $fields['visit_count'] = 0;
        $fields['created_at'] = $now;

        return $this->insert($fields) ? (int) $this->getInsertID() : false;
    }

    public function recordVisitStats(int $visitorId, string $visitedAt): void
    {
        if ($visitorId <= 0 || ! $this->db->tableExists($this->table)) {
            return;
        }

        $row = $this->asArray()->find($visitorId);
        if ($row === null) {
            return;
        }

        $this->update($visitorId, [
            'visit_count'   => (int) ($row['visit_count'] ?? 0) + 1,
            'last_visit_at' => $visitedAt,
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
    }

    public function setBlacklist(int $organizationId, int $visitorId, bool $blocked, ?string $reason = null): bool
    {
        $row = $this->asArray()->where('organization_id', $organizationId)->find($visitorId);
        if ($row === null) {
            return false;
        }

        return $this->update($visitorId, [
            'is_blacklisted'   => $blocked ? 1 : 0,
            'blacklist_reason' => $blocked ? (trim((string) $reason) ?: 'Restricted at reception') : null,
            'updated_at'       => date('Y-m-d H:i:s'),
        ]);
    }

    public function getDirectory(int $organizationId, ?string $search = null): array
    {
        if (! $this->db->tableExists($this->table)) {
            return [];
        }

        $builder = $this->db->table($this->table)->where('organization_id', $organizationId);
        if ($search !== null && trim($search) !== '') {
            $term = trim($search);
            $builder->groupStart()
                ->like('full_name', $term)
                ->orLike('company_name', $term)
                ->orLike('phone', $term)
                ->orLike('email', $term)
                ->orLike('id_number', $term)
            ->groupEnd();
        }

        return $builder->orderBy('last_visit_at IS NULL', 'ASC', false)
            ->orderBy('last_visit_at', 'DESC')
            ->orderBy('visitor_id', 'DESC')
            ->get()
            ->getResultArray();
    }

    public function getVisitorHistory(int $organizationId, int $visitorId): ?array
    {
        $profile = $this->asArray()->where('organization_id', $organizationId)->find($visitorId);
        if ($profile === null) {
            return null;
        }

        $profile['visits'] = $this->db->table('visitor_visits')
            ->select('visitor_visits.*, host.first_name AS host_first_name, host.last_name AS host_last_name, departments.name AS department_name, branches.name AS branch_name')
            ->join('people AS host', 'host.person_id = visitor_visits.host_employee_id', 'left')
            ->join('departments', 'departments.department_id = visitor_visits.department_id', 'left')
            ->join('branches', 'branches.branch_id = visitor_visits.branch_id', 'left')
            ->where('visitor_visits.organization_id', $organizationId)
            ->where('visitor_visits.visitor_id', $visitorId)
            ->orderBy('visitor_visits.visit_id', 'DESC')
            ->get()
            ->getResultArray();

        $profile['appointments'] = $this->db->tableExists('visitor_appointments')
            ? $this->db->table('visitor_appointments')
                ->select('visitor_appointments.*, host.first_name AS host_first_name, host.last_name AS host_last_name')
                ->join('people AS host', 'host.person_id = visitor_appointments.host_employee_id', 'left')
                ->where('visitor_appointments.organization_id', $organizationId)
                ->where('visitor_appointments.visitor_id', $visitorId)
                ->orderBy('visitor_appointments.scheduled_start', 'DESC')
                ->get()
                ->getResultArray()
            : [];

        $profile['tickets'] = $this->db->tableExists('service_tickets') && $this->db->fieldExists('visitor_id', 'service_tickets')
            ? $this->db->table('service_tickets')
                ->where('organization_id', $organizationId)
                ->where('visitor_id', $visitorId)
                ->orderBy('created_at', 'DESC')
                ->get()
                ->getResultArray()
            : [];

        return $profile;
    }

    private function findMatchingProfile(int $organizationId, string $fullName, string $phone, string $email, string $idNumber): ?array
    {
        if ($idNumber !== '') {
            $byId = $this->asArray()->where('organization_id', $organizationId)->where('id_number', $idNumber)->first();
            if ($byId !== null) {
                return $byId;
            }
        }
        if ($email !== '') {
            $byEmail = $this->asArray()->where('organization_id', $organizationId)->where('email', $email)->first();
            if ($byEmail !== null) {
                return $byEmail;
            }
        }
        if ($phone !== '') {
            $byPhone = $this->asArray()
                ->where('organization_id', $organizationId)
                ->where('phone', $phone)
                ->where('full_name', $fullName)
                ->first();
            if ($byPhone !== null) {
                return $byPhone;
            }
        }

        return null;
    }
}
