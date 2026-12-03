<?php

declare(strict_types=1);

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use Config\Database;

class PayrollWorkspaceService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    public static function formatPeriodLabel(?string $start, ?string $end): string
    {
        $startStr = trim((string) $start);
        $endStr   = trim((string) $end);

        if ($startStr === '' && $endStr === '') {
            return '—';
        }

        $startTs = $startStr !== '' ? strtotime($startStr) : false;
        $endTs   = $endStr !== '' ? strtotime($endStr) : false;

        if ($startTs === false || $endTs === false) {
            return trim($startStr . ' → ' . $endStr);
        }

        $sameYear = date('Y', $startTs) === date('Y', $endTs);
        $fmt      = $sameYear ? 'M j' : 'M j, Y';

        return date($fmt, $startTs) . ' → ' . date($fmt, $endTs);
    }

    public static function formatRunReference(int $runId, ?string $periodStart = null): string
    {
        $ts   = ($periodStart !== null && $periodStart !== '') ? strtotime($periodStart) : false;
        $year = $ts !== false ? date('Y', $ts) : date('Y');

        return sprintf('PR/%s/%04d', $year, max(0, $runId));
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function normalizeRunRow(array $row): array
    {
        $runId           = (int) ($row['payroll_run_id'] ?? 0);
        $status          = strtolower(trim((string) ($row['status'] ?? 'draft')));
        $periodStart     = (string) ($row['period_start'] ?? '');
        $periodEnd       = (string) ($row['period_end'] ?? '');
        $totalBasic      = round((float) ($row['total_basic'] ?? 0.0), 2);
        $totalAllowances = round((float) ($row['total_allowances'] ?? 0.0), 2);
        $totalDeductions = round((float) ($row['total_deductions'] ?? 0.0), 2);
        $totalGross      = round($totalBasic + $totalAllowances, 2);
        $totalNet        = round((float) ($row['total_net'] ?? 0.0), 2);

        $statusMeta = match ($status) {
            'paid'                  => ['label' => 'Paid', 'tone' => 'done'],
            'approved'              => ['label' => 'Approved', 'tone' => 'ready'],
            'canceled', 'cancelled' => ['label' => 'Cancelled', 'tone' => 'cancelled'],
            default                 => ['label' => 'Draft', 'tone' => 'draft'],
        };

        return [
            'payroll_run_id'   => $runId,
            'reference'        => self::formatRunReference($runId, $periodStart),
            'period_start'     => $periodStart,
            'period_end'       => $periodEnd,
            'period_label'     => self::formatPeriodLabel($periodStart, $periodEnd),
            'employees_count'  => (int) ($row['employees_count'] ?? 0),
            'total_basic'      => $totalBasic,
            'total_allowances' => $totalAllowances,
            'total_deductions' => $totalDeductions,
            'total_gross'      => $totalGross,
            'total_net'        => $totalNet,
            'status'           => $status,
            'status_label'     => $statusMeta['label'],
            'status_tone'      => $statusMeta['tone'],
            'notes'            => (string) ($row['notes'] ?? ''),
            'created_at'       => (string) ($row['created_at'] ?? ''),
            'approved_at'      => (string) ($row['approved_at'] ?? ''),
            'paid_at'          => (string) ($row['paid_at'] ?? ''),
        ];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function normalizePayslipRow(array $row): array
    {
        $itemId      = (int) ($row['payroll_item_id'] ?? 0);
        $runId       = (int) ($row['payroll_run_id'] ?? 0);
        $status      = strtolower(trim((string) ($row['status'] ?? 'draft')));
        $periodStart = (string) ($row['period_start'] ?? '');
        $periodEnd   = (string) ($row['period_end'] ?? '');
        $basic       = round((float) ($row['basic_salary'] ?? 0.0), 2);
        $allowances  = round((float) ($row['allowances'] ?? 0.0), 2);
        $deductions  = round((float) ($row['deductions'] ?? 0.0), 2);
        $netPay      = round((float) ($row['net_pay'] ?? max(0.0, ($basic + $allowances) - $deductions)), 2);
        $totalCost   = round($basic + $allowances, 2);
        $fullName    = trim(((string) ($row['first_name'] ?? '')) . ' ' . ((string) ($row['last_name'] ?? '')));

        if ($fullName === '') {
            $fullName = (string) ($row['username'] ?? ('Employee #' . (int) ($row['employee_id'] ?? 0)));
        }

        $statusMeta = match ($status) {
            'paid'                  => ['label' => 'Paid', 'tone' => 'done'],
            'approved'              => ['label' => 'Validated', 'tone' => 'ready'],
            'canceled', 'cancelled' => ['label' => 'Cancelled', 'tone' => 'cancelled'],
            default                 => ['label' => 'Draft', 'tone' => 'draft'],
        };

        return [
            'payroll_item_id' => $itemId,
            'payroll_run_id'  => $runId,
            'run_reference'   => self::formatRunReference($runId, $periodStart),
            'employee_id'     => (int) ($row['employee_id'] ?? 0),
            'employee_name'   => $fullName,
            'username'        => (string) ($row['username'] ?? ''),
            'period_start'    => $periodStart,
            'period_end'      => $periodEnd,
            'period_label'    => self::formatPeriodLabel($periodStart, $periodEnd),
            'pay_type'        => (string) ($row['pay_type'] ?? 'monthly'),
            'total_hours'     => round((float) ($row['total_hours'] ?? 0.0), 2),
            'basic_salary'    => $basic,
            'allowances'      => $allowances,
            'deductions'      => $deductions,
            'total_cost'      => $totalCost,
            'net_pay'         => $netPay,
            'status'          => $status,
            'status_label'    => $statusMeta['label'],
            'status_tone'     => $statusMeta['tone'],
            'paid_date'       => (string) ($row['paid_date'] ?? ''),
            'notes'           => (string) ($row['notes'] ?? ''),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getDashboardData(int $orgId): array
    {
        $employees          = $this->getSalaryStructuresList($orgId);
        $missingSalaryCount = 0;

        foreach ($employees as $emp) {
            if (! $emp['is_configured']) {
                $missingSalaryCount++;
            }
        }

        $bankCount = 0;
        if ($this->db->tableExists('hr_banks')) {
            $bankBuilder = $this->db->table('hr_banks');
            if ($this->db->fieldExists('organization_id', 'hr_banks')) {
                $bankBuilder->where('organization_id', $orgId);
            }
            $bankCount = (int) $bankBuilder->countAllResults();
        }

        $runsData = $this->getRunsData('', '', 1, 50);
        $runs     = $runsData['runs'];

        $draftRuns    = array_values(array_filter($runs, static fn (array $r): bool => $r['status'] === 'draft'));
        $approvedRuns = array_values(array_filter($runs, static fn (array $r): bool => $r['status'] === 'approved'));

        $pendingReturns = 0;
        if ($this->db->tableExists('payroll_statutory_returns')) {
            $retBuilder = $this->db->table('payroll_statutory_returns')->where('status !=', 'filed');
            if ($this->db->fieldExists('organization_id', 'payroll_statutory_returns')) {
                $retBuilder->where('organization_id', $orgId);
            }
            $pendingReturns = (int) $retBuilder->countAllResults();
        }

        $warnings = [];

        if ($bankCount === 0) {
            $warnings[] = [
                'key'         => 'missing_bank_account',
                'date_label'  => date('M j'),
                'title'       => '1 Missing Bank Account',
                'description' => 'Register at least one company or employee bank account for payroll disbursement.',
                'cta_label'   => 'Set Bank Details',
                'cta_url'     => 'hr/banks',
            ];
        }

        if ($missingSalaryCount > 0) {
            $warnings[] = [
                'key'         => 'missing_salary_structures',
                'date_label'  => date('M j'),
                'title'       => $missingSalaryCount . ' Missing Salary Structure' . ($missingSalaryCount === 1 ? '' : 's'),
                'description' => 'Configure base salary or hourly rate before generating payslips for active staff.',
                'cta_label'   => 'Set Salary Details',
                'cta_url'     => 'payroll/salaryStructures',
            ];
        }

        if ($draftRuns !== []) {
            $firstDraft = $draftRuns[0];
            $warnings[] = [
                'key'         => 'draft_pay_runs',
                'date_label'  => $firstDraft['period_end'] !== '' ? date('M j', strtotime($firstDraft['period_end'])) : date('M j'),
                'title'       => count($draftRuns) . ' Draft Pay Run' . (count($draftRuns) === 1 ? '' : 's') . ' Awaiting Validation',
                'description' => $firstDraft['reference'] . ' (' . $firstDraft['period_label'] . ') · ' . $firstDraft['employees_count'] . ' payslips ready to review.',
                'cta_label'   => 'Review Pay Run',
                'cta_url'     => 'payroll/items/' . $firstDraft['payroll_run_id'],
            ];
        }

        if ($approvedRuns !== []) {
            $firstApproved = $approvedRuns[0];
            $warnings[]    = [
                'key'         => 'approved_pay_runs',
                'date_label'  => $firstApproved['period_end'] !== '' ? date('M j', strtotime($firstApproved['period_end'])) : date('M j'),
                'title'       => count($approvedRuns) . ' Approved Pay Run' . (count($approvedRuns) === 1 ? '' : 's') . ' Ready for Payment',
                'description' => $firstApproved['reference'] . ' (' . $firstApproved['period_label'] . ') awaiting disbursement confirmation.',
                'cta_label'   => 'Open Pay Run',
                'cta_url'     => 'payroll/items/' . $firstApproved['payroll_run_id'],
            ];
        }

        if ($pendingReturns > 0) {
            $warnings[] = [
                'key'         => 'pending_statutory_returns',
                'date_label'  => date('M t'),
                'title'       => $pendingReturns . ' Unfiled Statutory Return' . ($pendingReturns === 1 ? '' : 's'),
                'description' => 'PAYE, NSSF, NHIF, SDL, or WCF statutory returns need filing confirmation.',
                'cta_label'   => 'File Returns',
                'cta_url'     => 'payroll/returns',
            ];
        }

        return [
            'month_label'      => date('F'),
            'year_label'       => date('Y'),
            'pay_day_label'    => date('M t'),
            'warnings'         => $warnings,
            'recent_runs'      => array_slice($runs, 0, 5),
            'employee_count'   => count($employees),
            'configured_count' => count($employees) - $missingSalaryCount,
            'counts'           => $runsData['counts'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getRunsData(
        string $statusFilter = '',
        string $searchQuery = '',
        int $page = 1,
        int $perPage = 25,
    ): array {
        $allRows = [];

        if ($this->db->tableExists('payroll_runs')) {
            $rows = $this->db->table('payroll_runs')
                ->orderBy('payroll_run_id', 'DESC')
                ->get()
                ->getResultArray();

            $statsByRun = [];

            if ($this->db->tableExists('payroll_items')) {
                $statRows = $this->db->table('payroll_items')
                    ->select(
                        'payroll_run_id, COUNT(payroll_item_id) AS emp_count, '
                        . 'COALESCE(SUM(basic_salary), 0) AS total_basic, '
                        . 'COALESCE(SUM(allowances), 0) AS total_allowances, '
                        . 'COALESCE(SUM(deductions), 0) AS total_deductions, '
                        . 'COALESCE(SUM(net_pay), 0) AS total_net',
                        false,
                    )
                    ->where('deleted', 0)
                    ->groupBy('payroll_run_id')
                    ->get()
                    ->getResultArray();

                foreach ($statRows as $sr) {
                    $statsByRun[(int) $sr['payroll_run_id']] = $sr;
                }
            }

            foreach ($rows as $r) {
                $rid                   = (int) $r['payroll_run_id'];
                $stats                 = $statsByRun[$rid] ?? [];
                $r['employees_count']  = (int) ($stats['emp_count'] ?? 0);
                $r['total_basic']      = (float) ($stats['total_basic'] ?? 0.0);
                $r['total_allowances'] = (float) ($stats['total_allowances'] ?? 0.0);
                $r['total_deductions'] = (float) ($stats['total_deductions'] ?? 0.0);
                $r['total_net']        = (float) ($stats['total_net'] ?? 0.0);
                $allRows[]             = self::normalizeRunRow($r);
            }
        }

        $counts = [
            'all'      => count($allRows),
            'draft'    => 0,
            'approved' => 0,
            'paid'     => 0,
        ];

        foreach ($allRows as $run) {
            if (isset($counts[$run['status']])) {
                $counts[$run['status']]++;
            }
        }

        $filtered = array_values(array_filter($allRows, static function (array $run) use ($statusFilter, $searchQuery): bool {
            if ($statusFilter !== '' && $statusFilter !== 'all' && $run['status'] !== $statusFilter) {
                return false;
            }

            if ($searchQuery !== '') {
                $hay = strtolower(implode(' ', [
                    $run['reference'],
                    $run['period_start'],
                    $run['period_end'],
                    $run['period_label'],
                    $run['status_label'],
                    $run['notes'],
                ]));

                return str_contains($hay, strtolower($searchQuery));
            }

            return true;
        }));

        $sumGross = 0.0;
        $sumNet   = 0.0;

        foreach ($filtered as $run) {
            $sumGross += (float) $run['total_gross'];
            $sumNet += (float) $run['total_net'];
        }

        $total  = count($filtered);
        $offset = max(0, ($page - 1) * $perPage);
        $paged  = array_slice($filtered, $offset, $perPage);

        return [
            'runs'      => $paged,
            'all_runs'  => $filtered,
            'totalRuns' => $total,
            'counts'    => $counts,
            'sumGross'  => round($sumGross, 2),
            'sumNet'    => round($sumNet, 2),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getPayslipsData(
        string $statusFilter = '',
        string $searchQuery = '',
        int $runId = 0,
        int $page = 1,
        int $perPage = 30,
    ): array {
        $allRows = [];

        if ($this->db->tableExists('payroll_items')) {
            $builder = $this->db->table('payroll_items AS pi')
                ->select('pi.*, p.first_name, p.last_name, e.username, pr.period_start, pr.period_end')
                ->join('people AS p', 'p.person_id = pi.employee_id', 'LEFT')
                ->join('employees AS e', 'e.person_id = pi.employee_id', 'LEFT')
                ->join('payroll_runs AS pr', 'pr.payroll_run_id = pi.payroll_run_id', 'LEFT')
                ->where('pi.deleted', 0);

            if ($runId > 0) {
                $builder->where('pi.payroll_run_id', $runId);
            }

            $rawRows = $builder->orderBy('pi.payroll_item_id', 'DESC')->get()->getResultArray();

            foreach ($rawRows as $r) {
                $allRows[] = self::normalizePayslipRow($r);
            }
        }

        $counts = [
            'all'      => count($allRows),
            'draft'    => 0,
            'approved' => 0,
            'paid'     => 0,
        ];

        foreach ($allRows as $slip) {
            if (isset($counts[$slip['status']])) {
                $counts[$slip['status']]++;
            }
        }

        $filtered = array_values(array_filter($allRows, static function (array $slip) use ($statusFilter, $searchQuery): bool {
            if ($statusFilter !== '' && $statusFilter !== 'all' && $slip['status'] !== $statusFilter) {
                return false;
            }

            if ($searchQuery !== '') {
                $hay = strtolower(implode(' ', [
                    $slip['employee_name'],
                    $slip['username'],
                    $slip['run_reference'],
                    $slip['period_label'],
                    $slip['status_label'],
                ]));

                return str_contains($hay, strtolower($searchQuery));
            }

            return true;
        }));

        $sumBasic      = 0.0;
        $sumAllowances = 0.0;
        $sumDeductions = 0.0;
        $sumTotalCost  = 0.0;
        $sumNet        = 0.0;

        foreach ($filtered as $slip) {
            $sumBasic += (float) $slip['basic_salary'];
            $sumAllowances += (float) $slip['allowances'];
            $sumDeductions += (float) $slip['deductions'];
            $sumTotalCost += (float) $slip['total_cost'];
            $sumNet += (float) $slip['net_pay'];
        }

        $total  = count($filtered);
        $offset = max(0, ($page - 1) * $perPage);

        return [
            'payslips'      => array_slice($filtered, $offset, $perPage),
            'totalPayslips' => $total,
            'counts'        => $counts,
            'sumBasic'      => round($sumBasic, 2),
            'sumAllowances' => round($sumAllowances, 2),
            'sumDeductions' => round($sumDeductions, 2),
            'sumTotalCost'  => round($sumTotalCost, 2),
            'sumNet'        => round($sumNet, 2),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getSalaryStructuresList(int $orgId): array
    {
        if (! $this->db->tableExists('employees') || ! $this->db->tableExists('people')) {
            return [];
        }

        $builder = $this->db->table('employees AS e')
            ->select('e.person_id, e.username, p.first_name, p.last_name, p.email, p.phone_number')
            ->join('people AS p', 'p.person_id = e.person_id', 'INNER')
            ->where('e.deleted', 0);

        if ($this->db->fieldExists('department', 'employees')) {
            $builder->select('e.department');
        }
        if ($this->db->fieldExists('job_title', 'employees')) {
            $builder->select('e.job_title');
        }
        if ($this->db->fieldExists('organization_id', 'employees')) {
            $builder->where('e.organization_id', $orgId);
        }

        $employees = $builder->orderBy('p.first_name', 'ASC')->get()->getResultArray();
        $structs   = [];

        if ($this->db->tableExists('salary_structures')) {
            foreach ($this->db->table('salary_structures')->get()->getResultArray() as $s) {
                $structs[(int) $s['employee_id']] = $s;
            }
        }

        $list = [];

        foreach ($employees as $emp) {
            $empId        = (int) $emp['person_id'];
            $struct       = $structs[$empId] ?? [];
            $payType      = (string) ($struct['pay_type'] ?? 'monthly');
            $basicSalary  = round((float) ($struct['basic_salary'] ?? 0.0), 2);
            $hourlyRate   = round((float) ($struct['hourly_rate'] ?? 0.0), 2);
            $allowances   = round((float) ($struct['allowances'] ?? 0.0), 2);
            $deductions   = round((float) ($struct['deductions'] ?? 0.0), 2);
            $baseEstimate = $payType === 'hourly' ? round($hourlyRate * 160, 2) : $basicSalary;
            $netEstimate  = round(max(0.0, ($baseEstimate + $allowances) - $deductions), 2);
            $fullName     = trim(((string) ($emp['first_name'] ?? '')) . ' ' . ((string) ($emp['last_name'] ?? '')));

            $list[] = [
                'employee_id'   => $empId,
                'name'          => $fullName !== '' ? $fullName : (string) ($emp['username'] ?? 'Employee'),
                'username'      => (string) ($emp['username'] ?? ''),
                'email'         => (string) ($emp['email'] ?? ''),
                'phone_number'  => (string) ($emp['phone_number'] ?? ''),
                'department'    => (string) ($emp['department'] ?? ''),
                'job_title'     => (string) ($emp['job_title'] ?? ''),
                'pay_type'      => $payType,
                'basic_salary'  => $basicSalary,
                'hourly_rate'   => $hourlyRate,
                'allowances'    => $allowances,
                'deductions'    => $deductions,
                'net_estimate'  => $netEstimate,
                'is_configured' => $basicSalary > 0 || $hourlyRate > 0,
                'notes'         => (string) ($struct['notes'] ?? ''),
            ];
        }

        return $list;
    }

    /**
     * @return array<string, mixed>
     */
    public function getWorkingDaysData(int $orgId, string $monthYm = ''): array
    {
        if (! preg_match('/^\d{4}-\d{2}$/', $monthYm)) {
            $monthYm = date('Y-m');
        }

        $firstDayTs  = strtotime($monthYm . '-01') ?: time();
        $daysInMonth = (int) date('t', $firstDayTs);
        $monthStart  = date('Y-m-01 00:00:00', $firstDayTs);
        $monthEnd    = date('Y-m-t 23:59:59', $firstDayTs);
        $prevMonth   = date('Y-m', strtotime('-1 month', $firstDayTs));
        $nextMonth   = date('Y-m', strtotime('+1 month', $firstDayTs));

        $employees = $this->getSalaryStructuresList($orgId);
        $hoursMap  = [];

        if ($this->db->tableExists('timeclocks')) {
            $personCol = $this->db->fieldExists('person_id', 'timeclocks') ? 'person_id' : 'employee_id';
            $builder   = $this->db->table('timeclocks')
                ->where('clock_in >=', $monthStart)
                ->where('clock_in <=', $monthEnd)
                ->where('clock_out IS NOT NULL', null, false);

            if ($this->db->fieldExists('deleted', 'timeclocks')) {
                $builder->where('deleted', 0);
            }

            foreach ($builder->get()->getResultArray() as $tc) {
                $empId = (int) ($tc[$personCol] ?? 0);
                $inTs  = strtotime((string) ($tc['clock_in'] ?? ''));
                $outTs = strtotime((string) ($tc['clock_out'] ?? ''));

                if ($empId <= 0 || $inTs === false || $outTs === false || $outTs <= $inTs) {
                    continue;
                }

                $day = (int) date('j', $inTs);
                $hrs = round(($outTs - $inTs) / 3600, 2);

                $hoursMap[$empId][$day] = round(($hoursMap[$empId][$day] ?? 0.0) + $hrs, 2);
            }
        }

        $rows       = [];
        $grandHours = 0.0;

        foreach ($employees as $emp) {
            $empId      = $emp['employee_id'];
            $daily      = $hoursMap[$empId] ?? [];
            $totalHours = round(array_sum($daily), 2);
            $grandHours += $totalHours;

            $rows[] = [
                'employee_id' => $empId,
                'name'        => $emp['name'],
                'department'  => $emp['department'],
                'pay_type'    => $emp['pay_type'],
                'total_hours' => $totalHours,
                'daily_hours' => $daily,
            ];
        }

        return [
            'month_ym'    => $monthYm,
            'month_label' => date('F Y', $firstDayTs),
            'prev_month'  => $prevMonth,
            'next_month'  => $nextMonth,
            'days_count'  => $daysInMonth,
            'rows'        => $rows,
            'grand_hours' => round($grandHours, 2),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getRunPayslips(int $runId): array
    {
        if ($runId <= 0 || ! $this->db->tableExists('payroll_items')) {
            return [];
        }

        $rows = $this->db->table('payroll_items AS pi')
            ->select('pi.*, p.first_name, p.last_name, e.username, pr.period_start, pr.period_end')
            ->join('people AS p', 'p.person_id = pi.employee_id', 'LEFT')
            ->join('employees AS e', 'e.person_id = pi.employee_id', 'LEFT')
            ->join('payroll_runs AS pr', 'pr.payroll_run_id = pi.payroll_run_id', 'LEFT')
            ->where('pi.payroll_run_id', $runId)
            ->where('pi.deleted', 0)
            ->orderBy('p.first_name', 'ASC')
            ->get()
            ->getResultArray();

        return array_map([self::class, 'normalizePayslipRow'], $rows);
    }

    public function resolveTimeclockEmployeeColumn(): string
    {
        if ($this->db->tableExists('timeclocks') && $this->db->fieldExists('person_id', 'timeclocks')) {
            return 'person_id';
        }

        return 'employee_id';
    }
}
