<?php

declare(strict_types=1);

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use Config\Database;

class EmployeeWorkspaceService
{
    private const AVATAR_TONES = ['amber', 'plum', 'teal', 'slate'];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    public static function formatEmployeeReference(int $personId, ?string $employeeNumber = null): string
    {
        $empNo = trim((string) $employeeNumber);

        return $empNo !== '' ? $empNo : sprintf('EMP/%04d', max(0, $personId));
    }

    public static function formatEmploymentTypeLabel(?string $type): string
    {
        return match (strtolower(trim((string) $type))) {
            'full_time' => 'Full Time',
            'part_time' => 'Part Time',
            'contract'  => 'Contract',
            'intern'    => 'Intern',
            'temporary' => 'Temporary',
            default     => 'Unspecified',
        };
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function normalizeEmployeeRow(array $row): array
    {
        $personId  = (int) ($row['person_id'] ?? 0);
        $firstName = trim((string) ($row['first_name'] ?? ''));
        $lastName  = trim((string) ($row['last_name'] ?? ''));
        $username  = trim((string) ($row['username'] ?? ''));
        $fullName  = trim($firstName . ' ' . $lastName);
        if ($fullName === '') {
            $fullName = $username !== '' ? $username : ('Employee #' . max(0, $personId));
        }

        $employeeNumber = trim((string) ($row['employee_number'] ?? ''));
        $jobTitle       = trim((string) ($row['job_title'] ?? ''));
        $department     = trim((string) ($row['department'] ?? ''));
        $employmentType = trim((string) ($row['employment_type'] ?? ''));
        $rawStatus      = strtolower(trim((string) ($row['employment_status'] ?? 'active')));
        $isDeleted      = (int) ($row['deleted'] ?? 0) === 1;

        if ($isDeleted) {
            $statusKey   = 'archived';
            $statusLabel = 'Archived';
            $statusTone  = 'cancelled';
        } elseif ($rawStatus === 'suspended') {
            $statusKey   = 'suspended';
            $statusLabel = 'Suspended';
            $statusTone  = 'warning';
        } elseif ($rawStatus === 'terminated') {
            $statusKey   = 'terminated';
            $statusLabel = 'Terminated';
            $statusTone  = 'danger';
        } else {
            $statusKey   = 'active';
            $statusLabel = 'Active';
            $statusTone  = 'done';
        }

        $city           = trim((string) ($row['city'] ?? ''));
        $state          = trim((string) ($row['state'] ?? ''));
        $country        = trim((string) ($row['country'] ?? ''));
        $addressSummary = implode(', ', array_values(array_filter([$city, $state, $country], static fn (string $v): bool => $v !== '')));

        $hasLoginRaw = $row['has_login_account'] ?? 1;
        $hasLogin    = (int) $hasLoginRaw === 1 && $username !== '';

        return [
            'person_id'                  => $personId,
            'employee_number'            => $employeeNumber,
            'reference'                  => self::formatEmployeeReference($personId, $employeeNumber),
            'first_name'                 => $firstName,
            'last_name'                  => $lastName,
            'full_name'                  => $fullName,
            'username'                   => $username,
            'initials'                   => CustomerWorkspaceService::computeInitials($fullName),
            'avatar_tone'                => self::AVATAR_TONES[abs($personId) % count(self::AVATAR_TONES)],
            'email'                      => trim((string) ($row['email'] ?? '')),
            'phone_number'               => trim((string) ($row['phone_number'] ?? '')),
            'address_1'                  => trim((string) ($row['address_1'] ?? '')),
            'address_2'                  => trim((string) ($row['address_2'] ?? '')),
            'city'                       => $city,
            'state'                      => $state,
            'zip'                        => trim((string) ($row['zip'] ?? '')),
            'country'                    => $country,
            'address_summary'            => $addressSummary,
            'job_title'                  => $jobTitle,
            'department'                 => $department,
            'department_label'           => $department !== '' ? $department : 'Unassigned',
            'employment_type'            => $employmentType,
            'employment_type_label'      => self::formatEmploymentTypeLabel($employmentType),
            'hire_date'                  => trim((string) ($row['hire_date'] ?? '')),
            'hourly_rate'                => round((float) ($row['hourly_rate'] ?? 0.0), 2),
            'basic_salary'               => round((float) ($row['basic_salary'] ?? 0.0), 2),
            'emergency_contact_name'     => trim((string) ($row['emergency_contact_name'] ?? '')),
            'emergency_contact_phone'    => trim((string) ($row['emergency_contact_phone'] ?? '')),
            'emergency_contact_relation' => trim((string) ($row['emergency_contact_relation'] ?? '')),
            'has_login_account'          => $hasLogin,
            'status_key'                 => $statusKey,
            'status_label'               => $statusLabel,
            'status_tone'                => $statusTone,
            'deleted'                    => $isDeleted,
        ];
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return array<string, mixed>
     */
    public function getWorkspaceData(
        int $orgId,
        array $filters = [],
        int $page = 1,
        int $perPage = 24,
    ): array {
        $allActive = $this->fetchEmployees($orgId, false);
        $archived  = $this->fetchEmployees($orgId, true);

        $counts = [
            'all'        => count($allActive),
            'active'     => 0,
            'suspended'  => 0,
            'terminated' => 0,
            'with_login' => 0,
            'no_login'   => 0,
            'archived'   => count($archived),
        ];

        $departments = [];

        foreach ($allActive as $emp) {
            $deptKey               = $emp['department_label'];
            $departments[$deptKey] = ($departments[$deptKey] ?? 0) + 1;

            if ($emp['status_key'] === 'suspended') {
                $counts['suspended']++;
            } elseif ($emp['status_key'] === 'terminated') {
                $counts['terminated']++;
            } else {
                $counts['active']++;
            }

            if ($emp['has_login_account']) {
                $counts['with_login']++;
            } else {
                $counts['no_login']++;
            }
        }
        ksort($departments);

        $statusFilter = strtolower(trim((string) ($filters['status'] ?? '')));
        $deptFilter   = trim((string) ($filters['department'] ?? ''));
        $searchQuery  = strtolower(trim((string) ($filters['q'] ?? '')));
        $sortKey      = strtolower(trim((string) ($filters['sort'] ?? 'name')));

        $source   = $statusFilter === 'archived' ? $archived : $allActive;
        $filtered = [];

        foreach ($source as $emp) {
            if ($statusFilter === 'active' && $emp['status_key'] !== 'active') {
                continue;
            }
            if ($statusFilter === 'suspended' && $emp['status_key'] !== 'suspended') {
                continue;
            }
            if ($statusFilter === 'terminated' && $emp['status_key'] !== 'terminated') {
                continue;
            }
            if ($statusFilter === 'no_login' && $emp['has_login_account']) {
                continue;
            }
            if ($deptFilter !== '' && strcasecmp($emp['department_label'], $deptFilter) !== 0) {
                continue;
            }
            if ($searchQuery !== '') {
                $haystack = strtolower(implode(' ', [
                    $emp['reference'],
                    $emp['employee_number'],
                    $emp['full_name'],
                    $emp['username'],
                    $emp['job_title'],
                    $emp['department'],
                    $emp['email'],
                    $emp['phone_number'],
                    $emp['city'],
                ]));
                if (! str_contains($haystack, $searchQuery)) {
                    continue;
                }
            }
            $filtered[] = $emp;
        }

        usort($filtered, static function (array $a, array $b) use ($sortKey): int {
            return match ($sortKey) {
                'department' => strcasecmp($a['department_label'], $b['department_label']) ?: strcasecmp($a['full_name'], $b['full_name']),
                'hire_date'  => strcmp($b['hire_date'], $a['hire_date']) ?: strcasecmp($a['full_name'], $b['full_name']),
                'rate'       => ($b['hourly_rate'] <=> $a['hourly_rate']) ?: strcasecmp($a['full_name'], $b['full_name']),
                default      => strcasecmp($a['full_name'], $b['full_name']),
            };
        });

        $byDepartment = [];
        $byTypeMap    = [];

        foreach ($filtered as $emp) {
            $dLabel = $emp['department_label'];
            if (! isset($byDepartment[$dLabel])) {
                $byDepartment[$dLabel] = ['label' => $dLabel, 'count' => 0];
            }
            $byDepartment[$dLabel]['count']++;

            $tLabel = $emp['employment_type_label'];
            if (! isset($byTypeMap[$tLabel])) {
                $byTypeMap[$tLabel] = ['label' => $tLabel, 'count' => 0];
            }
            $byTypeMap[$tLabel]['count']++;
        }

        $deptBars = array_values($byDepartment);
        usort($deptBars, static fn (array $a, array $b): int => ($b['count'] <=> $a['count']) ?: strcasecmp($a['label'], $b['label']));

        $typeBars = array_values($byTypeMap);
        usort($typeBars, static fn (array $a, array $b): int => ($b['count'] <=> $a['count']) ?: strcasecmp($a['label'], $b['label']));

        $total     = count($filtered);
        $offset    = max(0, ($page - 1) * $perPage);
        $paginated = array_slice($filtered, $offset, $perPage);

        return [
            'employees'      => $paginated,
            'totalEmployees' => $total,
            'totalAll'       => $counts['all'],
            'counts'         => $counts,
            'departments'    => $departments,
            'byDepartment'   => $deptBars,
            'byType'         => $typeBars,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function fetchEmployees(int $orgId, bool $archived = false): array
    {
        if (! $this->db->tableExists('employees') || ! $this->db->tableExists('people')) {
            return [];
        }

        $hasOrg    = $this->db->fieldExists('organization_id', 'employees');
        $hasStatus = $this->db->fieldExists('employment_status', 'employees');
        $hasLogin  = $this->db->fieldExists('has_login_account', 'employees');
        $hasSalary = $this->db->tableExists('payroll_salary_structures');

        $selectParts = [
            'e.person_id',
            'e.username',
            'e.deleted',
            'e.employee_number',
            'e.job_title',
            'e.department',
            'e.hire_date',
            'e.employment_type',
            'e.hourly_rate',
            'e.emergency_contact_name',
            'e.emergency_contact_phone',
            'e.emergency_contact_relation',
            'p.first_name',
            'p.last_name',
            'p.email',
            'p.phone_number',
            'p.address_1',
            'p.address_2',
            'p.city',
            'p.state',
            'p.zip',
            'p.country',
        ];
        if ($hasStatus) {
            $selectParts[] = 'e.employment_status';
        }
        if ($hasLogin) {
            $selectParts[] = 'e.has_login_account';
        }

        $builder = $this->db->table('employees AS e')
            ->select(implode(', ', $selectParts), false)
            ->join('people AS p', 'p.person_id = e.person_id', 'inner')
            ->where('e.deleted', $archived ? 1 : 0);

        if ($hasOrg) {
            $builder->where('e.organization_id', $orgId);
        }

        $rows = $builder->get()->getResultArray();

        $salaryMap = [];
        if ($hasSalary && $rows !== []) {
            $salBuilder = $this->db->table('payroll_salary_structures')
                ->select('employee_id, basic_salary')
                ->orderBy('structure_id', 'DESC');
            if ($this->db->fieldExists('organization_id', 'payroll_salary_structures')) {
                $salBuilder->where('organization_id', $orgId);
            }
            if ($this->db->fieldExists('is_active', 'payroll_salary_structures')) {
                $salBuilder->where('is_active', 1);
            }

            foreach ($salBuilder->get()->getResultArray() as $sRow) {
                $eid = (int) ($sRow['employee_id'] ?? 0);
                if ($eid > 0 && ! isset($salaryMap[$eid])) {
                    $salaryMap[$eid] = (float) ($sRow['basic_salary'] ?? 0.0);
                }
            }
        }

        $normalized = [];

        foreach ($rows as $row) {
            $eid                 = (int) ($row['person_id'] ?? 0);
            $row['basic_salary'] = $salaryMap[$eid] ?? 0.0;
            $normalized[]        = self::normalizeEmployeeRow($row);
        }

        return $normalized;
    }

    /**
     * @return array{departments: list<string>, designations: list<string>, suggested_employee_number: string}
     */
    public function getOnboardingLookups(int $orgId): array
    {
        $departments  = [];
        $designations = [];

        if ($this->db->tableExists('departments')) {
            $b = $this->db->table('departments')->select('name');
            if ($this->db->fieldExists('organization_id', 'departments')) {
                $b->where('organization_id', $orgId);
            }

            foreach ($b->orderBy('name', 'ASC')->get()->getResultArray() as $r) {
                $val = trim((string) ($r['name'] ?? ''));
                if ($val !== '') {
                    $departments[$val] = true;
                }
            }
        }

        if ($this->db->tableExists('hr_designations')) {
            $b = $this->db->table('hr_designations')->select('title');
            if ($this->db->fieldExists('organization_id', 'hr_designations')) {
                $b->where('organization_id', $orgId);
            }

            foreach ($b->orderBy('title', 'ASC')->get()->getResultArray() as $r) {
                $val = trim((string) ($r['title'] ?? ''));
                if ($val !== '') {
                    $designations[$val] = true;
                }
            }
        }

        $maxSeq = 0;
        if ($this->db->tableExists('employees')) {
            $b = $this->db->table('employees')->select('person_id, department, job_title, employee_number');
            if ($this->db->fieldExists('organization_id', 'employees')) {
                $b->where('organization_id', $orgId);
            }

            foreach ($b->get()->getResultArray() as $r) {
                $dept = trim((string) ($r['department'] ?? ''));
                if ($dept !== '') {
                    $departments[$dept] = true;
                }
                $title = trim((string) ($r['job_title'] ?? ''));
                if ($title !== '') {
                    $designations[$title] = true;
                }
                $maxSeq = max($maxSeq, (int) ($r['person_id'] ?? 0));
                if (preg_match('/(\d+)\s*$/', (string) ($r['employee_number'] ?? ''), $m)) {
                    $maxSeq = max($maxSeq, (int) $m[1]);
                }
            }
        }

        $deptList = array_keys($departments);
        sort($deptList, SORT_NATURAL | SORT_FLAG_CASE);

        $desigList = array_keys($designations);
        sort($desigList, SORT_NATURAL | SORT_FLAG_CASE);

        return [
            'departments'               => $deptList,
            'designations'              => $desigList,
            'suggested_employee_number' => sprintf('EMP-%04d', $maxSeq + 1),
        ];
    }

    /**
     * @return array{
     *     salary_structure: array<string, mixed>|null,
     *     payslips: list<array<string, mixed>>,
     *     payslip_count: int,
     *     total_net_paid: float,
     *     status_changes: list<array<string, mixed>>,
     *     timeclock_count: int
     * }
     */
    public function getEmployeeProfileActivity(int $orgId, int $personId): array
    {
        $result = [
            'salary_structure' => null,
            'payslips'         => [],
            'payslip_count'    => 0,
            'total_net_paid'   => 0.0,
            'status_changes'   => [],
            'timeclock_count'  => 0,
        ];

        if ($personId <= 0) {
            return $result;
        }

        if ($this->db->tableExists('payroll_salary_structures')) {
            $b = $this->db->table('payroll_salary_structures')
                ->where('employee_id', $personId)
                ->orderBy('structure_id', 'DESC');
            if ($this->db->fieldExists('organization_id', 'payroll_salary_structures')) {
                $b->where('organization_id', $orgId);
            }
            $row = $b->get(1)->getRowArray();
            if ($row !== null) {
                $result['salary_structure'] = $row;
            }
        }

        if ($this->db->tableExists('payroll_payslips')) {
            $b = $this->db->table('payroll_payslips')
                ->select('payslip_id, period_label, gross_pay, total_deductions, net_pay, status, created_at')
                ->where('employee_id', $personId)
                ->orderBy('payslip_id', 'DESC');
            if ($this->db->fieldExists('organization_id', 'payroll_payslips')) {
                $b->where('organization_id', $orgId);
            }
            $rows = $b->get(12)->getResultArray();

            foreach ($rows as $ps) {
                $result['payslip_count']++;
                $result['total_net_paid'] += (float) ($ps['net_pay'] ?? 0.0);
                $result['payslips'][] = $ps;
            }
            $result['total_net_paid'] = round($result['total_net_paid'], 2);
        }

        if ($this->db->tableExists('hr_status_changes')) {
            $b = $this->db->table('hr_status_changes')
                ->where('employee_id', $personId)
                ->orderBy('change_id', 'DESC');
            if ($this->db->fieldExists('organization_id', 'hr_status_changes')) {
                $b->where('organization_id', $orgId);
            }
            $result['status_changes'] = $b->get(8)->getResultArray();
        }

        if ($this->db->tableExists('timeclocks')) {
            $b = $this->db->table('timeclocks')->where('person_id', $personId);
            if ($this->db->fieldExists('organization_id', 'timeclocks')) {
                $b->where('organization_id', $orgId);
            }
            $result['timeclock_count'] = $b->countAllResults();
        }

        return $result;
    }
}
