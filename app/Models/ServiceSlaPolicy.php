<?php

namespace App\Models;

use CodeIgniter\Model;

class ServiceSlaPolicy extends Model
{
    private const DEFAULT_POLICIES = [
        [
            'code'                     => 'SLA-URGENT',
            'name'                     => 'Urgent Priority SLA',
            'case_type'                => null,
            'priority'                 => 'urgent',
            'first_response_minutes'   => 30,
            'resolution_minutes'       => 240,
            'escalation_after_minutes' => 120,
            'is_default'               => 0,
        ],
        [
            'code'                     => 'SLA-HIGH',
            'name'                     => 'High Priority SLA',
            'case_type'                => null,
            'priority'                 => 'high',
            'first_response_minutes'   => 60,
            'resolution_minutes'       => 480,
            'escalation_after_minutes' => 300,
            'is_default'               => 0,
        ],
        [
            'code'                     => 'SLA-COMPLAINT',
            'name'                     => 'Customer Complaint SLA',
            'case_type'                => 'complaint',
            'priority'                 => null,
            'first_response_minutes'   => 60,
            'resolution_minutes'       => 720,
            'escalation_after_minutes' => 360,
            'is_default'               => 0,
        ],
        [
            'code'                     => 'SLA-STANDARD',
            'name'                     => 'Standard Customer Service SLA',
            'case_type'                => null,
            'priority'                 => null,
            'first_response_minutes'   => 120,
            'resolution_minutes'       => 1440,
            'escalation_after_minutes' => 960,
            'is_default'               => 1,
        ],
    ];

    protected $table            = 'service_sla_policies';
    protected $primaryKey       = 'sla_policy_id';
    protected $useAutoIncrement = true;
    protected $allowedFields    = [
        'organization_id',
        'code',
        'name',
        'case_type',
        'priority',
        'first_response_minutes',
        'resolution_minutes',
        'escalation_after_minutes',
        'default_department_id',
        'default_escalation_to',
        'business_hours_only',
        'is_default',
        'is_active',
        'created_by',
        'created_at',
        'updated_at',
    ];

    public function ensureDefaultPolicies(int $organizationId, ?int $actorId = null): void
    {
        if ($organizationId <= 0 || ! $this->db->tableExists($this->table)) {
            return;
        }

        $count = $this->db->table($this->table)->where('organization_id', $organizationId)->countAllResults();
        if ($count > 0) {
            return;
        }

        $now = date('Y-m-d H:i:s');

        foreach (self::DEFAULT_POLICIES as $policy) {
            $this->insert([
                'organization_id'          => $organizationId,
                'code'                     => $policy['code'],
                'name'                     => $policy['name'],
                'case_type'                => $policy['case_type'],
                'priority'                 => $policy['priority'],
                'first_response_minutes'   => $policy['first_response_minutes'],
                'resolution_minutes'       => $policy['resolution_minutes'],
                'escalation_after_minutes' => $policy['escalation_after_minutes'],
                'default_department_id'    => null,
                'default_escalation_to'    => null,
                'business_hours_only'      => 0,
                'is_default'               => $policy['is_default'],
                'is_active'                => 1,
                'created_by'               => $actorId,
                'created_at'               => $now,
                'updated_at'               => $now,
            ]);
        }
    }

    public function getByOrganization(int $organizationId, bool $activeOnly = false): array
    {
        if (! $this->db->tableExists($this->table)) {
            return [];
        }

        $this->ensureDefaultPolicies($organizationId);

        $builder = $this->db->table('service_sla_policies AS p')
            ->select('p.*, d.name AS department_name, emp.first_name AS esc_first_name, emp.last_name AS esc_last_name')
            ->join('departments AS d', 'd.department_id = p.default_department_id', 'left')
            ->join('people AS emp', 'emp.person_id = p.default_escalation_to', 'left')
            ->where('p.organization_id', $organizationId);

        if ($activeOnly) {
            $builder->where('p.is_active', 1);
        }

        return $builder->orderBy('p.is_default', 'DESC')
            ->orderBy('p.resolution_minutes', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function savePolicy(int $organizationId, int $actorId, array $data, ?int $policyId = null): false|int
    {
        if ($organizationId <= 0 || ! $this->db->tableExists($this->table)) {
            return false;
        }

        $code = strtoupper(trim((string) ($data['code'] ?? '')));
        $name = trim((string) ($data['name'] ?? ''));
        if ($code === '' || $name === '') {
            return false;
        }

        $firstResponse   = max(5, (int) ($data['first_response_minutes'] ?? 60));
        $resolution      = max($firstResponse, (int) ($data['resolution_minutes'] ?? 1440));
        $escalationAfter = isset($data['escalation_after_minutes']) && $data['escalation_after_minutes'] !== ''
            ? max(5, (int) $data['escalation_after_minutes'])
            : null;
        $isDefault = ! empty($data['is_default']) ? 1 : 0;

        if ($isDefault === 1) {
            $this->db->table($this->table)
                ->where('organization_id', $organizationId)
                ->update(['is_default' => 0]);
        }

        $now     = date('Y-m-d H:i:s');
        $payload = [
            'organization_id'          => $organizationId,
            'code'                     => mb_substr($code, 0, 40),
            'name'                     => mb_substr($name, 0, 150),
            'case_type'                => ! empty($data['case_type']) ? trim((string) $data['case_type']) : null,
            'priority'                 => ! empty($data['priority']) ? trim((string) $data['priority']) : null,
            'first_response_minutes'   => $firstResponse,
            'resolution_minutes'       => $resolution,
            'escalation_after_minutes' => $escalationAfter,
            'default_department_id'    => ! empty($data['default_department_id']) ? (int) $data['default_department_id'] : null,
            'default_escalation_to'    => ! empty($data['default_escalation_to']) ? (int) $data['default_escalation_to'] : null,
            'business_hours_only'      => ! empty($data['business_hours_only']) ? 1 : 0,
            'is_default'               => $isDefault,
            'is_active'                => array_key_exists('is_active', $data) ? (! empty($data['is_active']) ? 1 : 0) : 1,
            'updated_at'               => $now,
        ];

        $existing = $policyId !== null && $policyId > 0
            ? $this->db->table($this->table)->where('organization_id', $organizationId)->where('sla_policy_id', $policyId)->get()->getRowArray()
            : $this->db->table($this->table)->where('organization_id', $organizationId)->where('code', $payload['code'])->get()->getRowArray();

        if ($existing !== null) {
            $this->db->table($this->table)
                ->where('sla_policy_id', (int) $existing['sla_policy_id'])
                ->update($payload);

            return (int) $existing['sla_policy_id'];
        }

        $payload['created_by'] = $actorId > 0 ? $actorId : null;
        $payload['created_at'] = $now;

        return $this->insert($payload) ? (int) $this->getInsertID() : false;
    }

    public function resolveMatchingPolicy(int $organizationId, string $ticketType, string $priority): ?array
    {
        $policies = $this->getByOrganization($organizationId, true);
        if ($policies === []) {
            return null;
        }

        $bestScore  = -1;
        $bestPolicy = null;

        foreach ($policies as $policy) {
            $typeMatch     = $policy['case_type'] === null || $policy['case_type'] === '';
            $priorityMatch = $policy['priority'] === null  || $policy['priority'] === '';

            if (! $typeMatch && $policy['case_type'] !== $ticketType) {
                continue;
            }
            if (! $priorityMatch && $policy['priority'] !== $priority) {
                continue;
            }

            $score = ($policy['case_type'] === $ticketType ? 4 : 0)
                + ($policy['priority'] === $priority ? 3 : 0)
                + (! empty($policy['is_default']) ? 1 : 0);

            if ($score > $bestScore) {
                $bestScore  = $score;
                $bestPolicy = $policy;
            }
        }

        return $bestPolicy ?? $policies[0];
    }
}
