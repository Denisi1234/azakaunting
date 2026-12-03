<?php

declare(strict_types=1);

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use Config\Database;

class ProjectWorkspaceService
{
    private const AVATAR_TONES = ['plum', 'teal', 'amber', 'slate'];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    public static function sanitizeStatus(string $status): string
    {
        return in_array($status, ['planned', 'active', 'on_hold', 'completed', 'archived'], true)
            ? $status
            : 'active';
    }

    public static function formatStatusMeta(string $status, bool $isDeleted = false): array
    {
        if ($isDeleted || $status === 'archived') {
            return ['status' => 'archived', 'label' => 'Archived', 'tone' => 'cancelled'];
        }

        return match ($status) {
            'planned'   => ['status' => 'planned', 'label' => 'Planned', 'tone' => 'slate'],
            'on_hold'   => ['status' => 'on_hold', 'label' => 'On Hold', 'tone' => 'warning'],
            'completed' => ['status' => 'completed', 'label' => 'Completed', 'tone' => 'done'],
            default     => ['status' => 'active', 'label' => 'Active', 'tone' => 'done'],
        };
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function normalizeProjectRow(array $row): array
    {
        $projectId   = (int) ($row['project_id'] ?? 0);
        $projectName = trim((string) ($row['project_name'] ?? '')) ?: ('Project #' . max(0, $projectId));
        $projectNo   = trim((string) ($row['project_number'] ?? '')) ?: sprintf('PRJ-%04d', max(0, $projectId));
        $customer    = trim((string) ($row['customer_name'] ?? ''));
        $manager     = trim((string) ($row['manager_name'] ?? ''));
        $rawStatus   = strtolower(trim((string) ($row['status'] ?? 'active')));
        $isDeleted   = (int) ($row['deleted'] ?? 0) === 1;
        $statusMeta  = self::formatStatusMeta($rawStatus, $isDeleted);

        $budget      = round((float) ($row['budget_amount'] ?? 0.0), 2);
        $laborCost   = round((float) ($row['labor_cost'] ?? 0.0), 2);
        $expenseCost = round((float) ($row['expense_cost'] ?? 0.0), 2);
        $actualSpend = round($laborCost + $expenseCost, 2);
        $margin      = round($budget - $actualSpend, 2);
        $burnRate    = $budget > 0.0 ? round(($actualSpend / $budget) * 100.0, 1) : 0.0;
        $hoursLogged = round((float) ($row['hours_logged'] ?? 0.0), 2);
        $billableHrs = round((float) ($row['billable_hours'] ?? 0.0), 2);
        $unbilledVal = round((float) ($row['unbilled_value'] ?? 0.0), 2);
        $tasksTotal  = (int) ($row['tasks_total'] ?? 0);
        $tasksDone   = (int) ($row['tasks_done'] ?? 0);
        $tasksOpen   = max(0, $tasksTotal - $tasksDone);
        $startDate   = trim((string) ($row['start_date'] ?? ''));
        $endDate     = trim((string) ($row['end_date'] ?? ''));
        $isOverdue   = $endDate !== '' && $endDate < date('Y-m-d') && ! in_array($statusMeta['status'], ['completed', 'archived'], true);
        $tagsRaw     = trim((string) ($row['tags'] ?? ''));
        $tagList     = $tagsRaw !== '' ? array_values(array_filter(array_map('trim', explode(',', $tagsRaw)))) : [];

        return [
            'project_id'     => $projectId,
            'project_number' => $projectNo,
            'project_name'   => $projectName,
            'customer_id'    => (int) ($row['customer_id'] ?? 0),
            'customer_name'  => $customer !== '' ? $customer : 'Internal',
            'employee_id'    => (int) ($row['employee_id'] ?? 0),
            'manager_name'   => $manager !== '' ? $manager : 'Unassigned',
            'description'    => trim((string) ($row['description'] ?? '')),
            'status'         => $statusMeta['status'],
            'status_label'   => $statusMeta['label'],
            'status_tone'    => $statusMeta['tone'],
            'start_date'     => $startDate,
            'end_date'       => $endDate,
            'budget_amount'  => $budget,
            'labor_cost'     => $laborCost,
            'expense_cost'   => $expenseCost,
            'actual_spend'   => $actualSpend,
            'margin'         => $margin,
            'burn_rate'      => $burnRate,
            'hours_logged'   => $hoursLogged,
            'billable_hours' => $billableHrs,
            'unbilled_value' => $unbilledVal,
            'tasks_total'    => $tasksTotal,
            'tasks_done'     => $tasksDone,
            'tasks_open'     => $tasksOpen,
            'is_favorite'    => (int) ($row['is_favorite'] ?? 0) === 1,
            'email_alias'    => trim((string) ($row['email_alias'] ?? '')),
            'rating_avg'     => round((float) ($row['rating_avg'] ?? 0.0), 1),
            'tags'           => $tagsRaw,
            'tag_list'       => $tagList,
            'is_overdue'     => $isOverdue,
            'deleted'        => $isDeleted,
            'initials'       => CustomerWorkspaceService::computeInitials($projectName),
            'avatar_tone'    => self::AVATAR_TONES[abs($projectId) % count(self::AVATAR_TONES)],
        ];
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return array<string, mixed>
     */
    public function getPortfolioData(
        int $orgId,
        array $filters = [],
        int $page = 1,
        int $perPage = 24,
    ): array {
        $allActive = $this->fetchProjects($orgId, false);
        $archived  = $this->fetchProjects($orgId, true);

        $counts = [
            'all'         => count($allActive),
            'active'      => 0,
            'planned'     => 0,
            'on_hold'     => 0,
            'completed'   => 0,
            'favorites'   => 0,
            'overdue'     => 0,
            'archived'    => count($archived),
            'total_tasks' => 0,
        ];

        $totalBudget   = 0.0;
        $totalSpend    = 0.0;
        $totalUnbilled = 0.0;
        $totalHours    = 0.0;
        $billableHours = 0.0;

        foreach ($allActive as $proj) {
            $st = $proj['status'];
            if (isset($counts[$st])) {
                $counts[$st]++;
            }
            if ($proj['is_favorite']) {
                $counts['favorites']++;
            }
            if ($proj['is_overdue']) {
                $counts['overdue']++;
            }
            $counts['total_tasks'] += (int) $proj['tasks_total'];
            $totalBudget += (float) $proj['budget_amount'];
            $totalSpend += (float) $proj['actual_spend'];
            $totalUnbilled += (float) $proj['unbilled_value'];
            $totalHours += (float) $proj['hours_logged'];
            $billableHours += (float) $proj['billable_hours'];
        }

        $statusFilter = strtolower(trim((string) ($filters['status'] ?? '')));
        $searchQuery  = strtolower(trim((string) ($filters['q'] ?? '')));
        $sortKey      = strtolower(trim((string) ($filters['sort'] ?? 'recent')));

        $source   = $statusFilter === 'archived' ? $archived : $allActive;
        $filtered = [];

        foreach ($source as $proj) {
            if (in_array($statusFilter, ['active', 'planned', 'on_hold', 'completed'], true) && $proj['status'] !== $statusFilter) {
                continue;
            }
            if ($statusFilter === 'favorites' && ! $proj['is_favorite']) {
                continue;
            }
            if ($statusFilter === 'overdue' && ! $proj['is_overdue']) {
                continue;
            }
            if ($searchQuery !== '') {
                $hay = strtolower(implode(' ', [
                    $proj['project_number'],
                    $proj['project_name'],
                    $proj['customer_name'],
                    $proj['manager_name'],
                    $proj['tags'],
                    $proj['status_label'],
                ]));
                if (! str_contains($hay, $searchQuery)) {
                    continue;
                }
            }
            $filtered[] = $proj;
        }

        usort($filtered, static function (array $a, array $b) use ($sortKey): int {
            return match ($sortKey) {
                'name'   => strcasecmp($a['project_name'], $b['project_name']),
                'budget' => ($b['budget_amount'] <=> $a['budget_amount']) ?: strcasecmp($a['project_name'], $b['project_name']),
                'burn'   => ($b['burn_rate'] <=> $a['burn_rate']) ?: strcasecmp($a['project_name'], $b['project_name']),
                default  => ($b['is_favorite'] <=> $a['is_favorite']) ?: ($b['project_id'] <=> $a['project_id']),
            };
        });

        $byStatusMap = [];

        foreach ($filtered as $proj) {
            $lbl = $proj['status_label'];
            if (! isset($byStatusMap[$lbl])) {
                $byStatusMap[$lbl] = ['label' => $lbl, 'count' => 0, 'budget' => 0.0];
            }
            $byStatusMap[$lbl]['count']++;
            $byStatusMap[$lbl]['budget'] += (float) $proj['budget_amount'];
        }
        $byStatus = array_values($byStatusMap);

        $topBudgets = $filtered;
        usort($topBudgets, static fn (array $a, array $b): int => ($b['budget_amount'] <=> $a['budget_amount']) ?: ($b['actual_spend'] <=> $a['actual_spend']));
        $topBudgets = array_slice($topBudgets, 0, 8);

        $total     = count($filtered);
        $offset    = max(0, ($page - 1) * $perPage);
        $paginated = array_slice($filtered, $offset, $perPage);

        return [
            'projects'      => $paginated,
            'totalProjects' => $total,
            'counts'        => $counts,
            'kpis'          => [
                'total_projects'   => $counts['all'],
                'active_projects'  => $counts['active'],
                'total_budget'     => round($totalBudget, 2),
                'total_spend'      => round($totalSpend, 2),
                'portfolio_burn'   => $totalBudget > 0.0 ? round(($totalSpend / $totalBudget) * 100.0, 1) : 0.0,
                'unbilled_value'   => round($totalUnbilled, 2),
                'utilization_rate' => $totalHours > 0.0 ? round(($billableHours / $totalHours) * 100.0, 1) : 0.0,
            ],
            'byStatus'   => $byStatus,
            'topBudgets' => $topBudgets,
            'lookups'    => $this->getLookups($orgId),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function fetchProjects(int $orgId, bool $archived = false): array
    {
        if (! $this->db->tableExists('projects')) {
            return [];
        }

        $builder = $this->db->table('projects AS p')
            ->select('p.*, CONCAT(c.first_name, " ", c.last_name) AS customer_name, CONCAT(e.first_name, " ", e.last_name) AS manager_name')
            ->join('people AS c', 'c.person_id = p.customer_id', 'left')
            ->join('people AS e', 'e.person_id = p.employee_id', 'left')
            ->where('p.deleted', $archived ? 1 : 0)
            ->orderBy('p.project_id', 'DESC');

        if ($this->db->fieldExists('organization_id', 'projects')) {
            $builder->where('p.organization_id', $orgId);
        }

        $projects = $builder->get()->getResultArray();
        if ($projects === []) {
            return [];
        }

        $tsStats = [];
        if ($this->db->tableExists('project_timesheets')) {
            foreach ($this->db->table('project_timesheets')->select('project_id, hours, hourly_rate, is_billable, billed')->get()->getResultArray() as $ts) {
                $pid = (int) ($ts['project_id'] ?? 0);
                if (! isset($tsStats[$pid])) {
                    $tsStats[$pid] = ['hours' => 0.0, 'billable' => 0.0, 'labor' => 0.0, 'unbilled' => 0.0];
                }
                $hrs  = (float) ($ts['hours'] ?? 0.0);
                $cost = $hrs * (float) ($ts['hourly_rate'] ?? 0.0);
                $tsStats[$pid]['hours'] += $hrs;
                $tsStats[$pid]['labor'] += $cost;
                if ((int) ($ts['is_billable'] ?? 0) === 1) {
                    $tsStats[$pid]['billable'] += $hrs;
                    if ((int) ($ts['billed'] ?? 0) === 0) {
                        $tsStats[$pid]['unbilled'] += $cost;
                    }
                }
            }
        }

        $taskStats = [];
        if ($this->db->tableExists('project_tasks')) {
            $hasStage = $this->db->fieldExists('stage', 'project_tasks');

            foreach ($this->db->table('project_tasks')->select('project_id, status' . ($hasStage ? ', stage' : ''))->get()->getResultArray() as $task) {
                $pid = (int) ($task['project_id'] ?? 0);
                if (! isset($taskStats[$pid])) {
                    $taskStats[$pid] = ['total' => 0, 'done' => 0];
                }
                $taskStats[$pid]['total']++;
                $st = strtolower((string) ($task['status'] ?? ''));
                $sg = strtolower((string) ($task['stage'] ?? ''));
                if (in_array($st, ['completed', 'done'], true) || $sg === 'done') {
                    $taskStats[$pid]['done']++;
                }
            }
        }

        $expenseStats = [];
        if ($this->db->tableExists('expenses') && $this->db->fieldExists('project_id', 'expenses')) {
            $expB = $this->db->table('expenses')
                ->select('project_id, COALESCE(SUM(amount), 0) AS total', false)
                ->where('deleted', 0)
                ->where('project_id IS NOT NULL', null, false);
            if ($this->db->fieldExists('organization_id', 'expenses')) {
                $expB->where('organization_id', $orgId);
            }

            foreach ($expB->groupBy('project_id')->get()->getResultArray() as $ex) {
                $expenseStats[(int) ($ex['project_id'] ?? 0)] = (float) ($ex['total'] ?? 0.0);
            }
        }

        $normalized = [];

        foreach ($projects as $row) {
            $pid                   = (int) ($row['project_id'] ?? 0);
            $ts                    = $tsStats[$pid] ?? ['hours' => 0.0, 'billable' => 0.0, 'labor' => 0.0, 'unbilled' => 0.0];
            $tk                    = $taskStats[$pid] ?? ['total' => 0, 'done' => 0];
            $row['hours_logged']   = $ts['hours'];
            $row['billable_hours'] = $ts['billable'];
            $row['labor_cost']     = $ts['labor'];
            $row['unbilled_value'] = $ts['unbilled'];
            $row['expense_cost']   = $expenseStats[$pid] ?? 0.0;
            $row['tasks_total']    = $tk['total'];
            $row['tasks_done']     = $tk['done'];
            $normalized[]          = self::normalizeProjectRow($row);
        }

        return $normalized;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getProjectDetailData(int $orgId, int $projectId): ?array
    {
        $lookups = $this->getLookups($orgId);

        if ($projectId <= 0) {
            return [
                'isNew'   => true,
                'project' => self::normalizeProjectRow([
                    'project_id'     => -1,
                    'project_number' => $this->suggestNextProjectNumber($orgId),
                    'project_name'   => '',
                    'status'         => 'active',
                    'start_date'     => date('Y-m-d'),
                ]),
                'wbsTasks'   => [],
                'timesheets' => [],
                'expenses'   => [],
                'lookups'    => $lookups,
            ];
        }

        $builder = $this->db->table('projects AS p')
            ->select('p.*, CONCAT(c.first_name, " ", c.last_name) AS customer_name, CONCAT(e.first_name, " ", e.last_name) AS manager_name')
            ->join('people AS c', 'c.person_id = p.customer_id', 'left')
            ->join('people AS e', 'e.person_id = p.employee_id', 'left')
            ->where('p.project_id', $projectId);
        if ($this->db->fieldExists('organization_id', 'projects')) {
            $builder->where('p.organization_id', $orgId);
        }
        $raw = $builder->get()->getRowArray();
        if ($raw === null) {
            return null;
        }

        $wbsTasks = [];
        if ($this->db->tableExists('project_tasks')) {
            $hasEmpCol = $this->db->fieldExists('employee_id', 'project_tasks');
            $tb        = $this->db->table('project_tasks AS pt')
                ->select('pt.*' . ($hasEmpCol ? ', CONCAT(e.first_name, " ", e.last_name) AS assignee_name' : ', "" AS assignee_name'))
                ->where('pt.project_id', $projectId);
            if ($hasEmpCol) {
                $tb->join('people AS e', 'e.person_id = pt.employee_id', 'left');
            }
            $wbsTasks = $tb->orderBy('pt.task_id', 'DESC')->get()->getResultArray();
        }

        $timesheets    = [];
        $totalHours    = 0.0;
        $billableHours = 0.0;
        $laborCost     = 0.0;
        $unbilledValue = 0.0;

        if ($this->db->tableExists('project_timesheets')) {
            $timesheets = $this->db->table('project_timesheets AS pt')
                ->select('pt.*, t.task_name, CONCAT(e.first_name, " ", e.last_name) AS employee_name')
                ->join('project_tasks AS t', 't.task_id = pt.task_id', 'left')
                ->join('people AS e', 'e.person_id = pt.employee_id', 'left')
                ->where('pt.project_id', $projectId)
                ->orderBy('pt.work_date', 'DESC')
                ->get()
                ->getResultArray();

            foreach ($timesheets as $ts) {
                $hrs  = (float) ($ts['hours'] ?? 0.0);
                $rate = (float) ($ts['hourly_rate'] ?? 0.0);
                $cost = $hrs * $rate;
                $totalHours += $hrs;
                $laborCost += $cost;
                if ((int) ($ts['is_billable'] ?? 0) === 1) {
                    $billableHours += $hrs;
                    if ((int) ($ts['billed'] ?? 0) === 0) {
                        $unbilledValue += $cost;
                    }
                }
            }
        }

        $expenses     = [];
        $expenseTotal = 0.0;
        if ($this->db->tableExists('expenses') && $this->db->fieldExists('project_id', 'expenses')) {
            $exB = $this->db->table('expenses AS ex')
                ->select('ex.expense_id, ex.date, ex.amount, ex.description, s.company_name AS supplier_name')
                ->join('suppliers AS s', 's.person_id = ex.supplier_id', 'left')
                ->where('ex.project_id', $projectId)
                ->where('ex.deleted', 0);
            if ($this->db->fieldExists('organization_id', 'expenses')) {
                $exB->where('ex.organization_id', $orgId);
            }
            $expenses = $exB->orderBy('ex.date', 'DESC')->get()->getResultArray();

            foreach ($expenses as $ex) {
                $expenseTotal += (float) ($ex['amount'] ?? 0.0);
            }
        }

        $doneTasks = 0;

        foreach ($wbsTasks as $wt) {
            if (in_array(strtolower((string) ($wt['status'] ?? '')), ['completed', 'done'], true)) {
                $doneTasks++;
            }
        }

        $raw['hours_logged']   = $totalHours;
        $raw['billable_hours'] = $billableHours;
        $raw['labor_cost']     = $laborCost;
        $raw['unbilled_value'] = $unbilledValue;
        $raw['expense_cost']   = $expenseTotal;
        $raw['tasks_total']    = count($wbsTasks);
        $raw['tasks_done']     = $doneTasks;

        return [
            'isNew'      => false,
            'project'    => self::normalizeProjectRow($raw),
            'wbsTasks'   => $wbsTasks,
            'timesheets' => $timesheets,
            'expenses'   => $expenses,
            'lookups'    => $lookups,
        ];
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return array<string, mixed>
     */
    public function getTasksWorkspaceData(int $orgId, array $filters = [], int $currentUserId = 0): array
    {
        $stages    = ['Inbox', 'Today', 'This Week', 'This Month', 'Later', 'Done'];
        $scope     = (string) ($filters['scope'] ?? 'all');
        $projectId = (int) ($filters['project_id'] ?? 0);
        $search    = strtolower(trim((string) ($filters['q'] ?? '')));

        $projects = [];
        if ($this->db->tableExists('projects')) {
            $pb = $this->db->table('projects')
                ->select('project_id, project_name, project_number')
                ->where('deleted', 0);
            if ($this->db->fieldExists('organization_id', 'projects')) {
                $pb->where('organization_id', $orgId);
            }
            $projects = $pb->orderBy('project_name', 'ASC')->get()->getResultArray();
        }

        $tasks = [];
        if ($this->db->tableExists('project_tasks')) {
            $hasEmpCol = $this->db->fieldExists('employee_id', 'project_tasks');
            $builder   = $this->db->table('project_tasks AS pt')
                ->select('pt.*, p.project_name, p.project_number' . ($hasEmpCol ? ', CONCAT(e.first_name, " ", e.last_name) AS assignee_name' : ', "" AS assignee_name'))
                ->join('projects AS p', 'p.project_id = pt.project_id', 'inner');
            if ($hasEmpCol) {
                $builder->join('people AS e', 'e.person_id = pt.employee_id', 'left');
            }
            if ($this->db->fieldExists('organization_id', 'projects')) {
                $builder->where('p.organization_id', $orgId);
            }
            if ($projectId > 0) {
                $builder->where('pt.project_id', $projectId);
            }
            if ($scope === 'my' && $currentUserId > 0 && $hasEmpCol) {
                $builder->where('pt.employee_id', $currentUserId);
            }

            foreach ($builder->orderBy('pt.task_id', 'DESC')->limit(250)->get()->getResultArray() as $row) {
                $title = trim((string) ($row['title'] ?? ''))
                    ?: (trim((string) ($row['task_name'] ?? '')) ?: (trim((string) ($row['description'] ?? '')) ?: 'Task #' . (int) ($row['task_id'] ?? 0)));
                $row['display_title'] = $title;
                if ($search !== '') {
                    $hay = strtolower($title . ' ' . ($row['project_name'] ?? '') . ' ' . ($row['tags'] ?? '') . ' ' . ($row['assignee_name'] ?? ''));
                    if (! str_contains($hay, $search)) {
                        continue;
                    }
                }
                $tasks[] = $row;
            }
        }

        $pivot       = [];
        $stageCounts = array_fill_keys($stages, 0);

        foreach ($tasks as $t) {
            $pName = trim((string) ($t['project_name'] ?? '')) ?: 'Unassigned';
            $stage = in_array((string) ($t['stage'] ?? 'Inbox'), $stages, true) ? (string) $t['stage'] : 'Inbox';
            $pivot[$pName] ??= array_fill_keys($stages, 0);
            $pivot[$pName][$stage]++;
            $stageCounts[$stage]++;
        }

        return [
            'projects'    => $projects,
            'tasks'       => $tasks,
            'stages'      => $stages,
            'stageCounts' => $stageCounts,
            'pivot'       => $pivot,
            'lookups'     => $this->getLookups($orgId),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getTaskDetailData(int $orgId, int $taskId, int $defaultProjectId = 0, int $currentUserId = 0): array
    {
        $task = [
            'task_id'         => 0,
            'project_id'      => $defaultProjectId,
            'employee_id'     => $currentUserId,
            'task_name'       => '',
            'title'           => '',
            'description'     => '',
            'stage'           => 'Inbox',
            'status'          => 'open',
            'priority'        => 0,
            'deadline'        => '',
            'tags'            => '',
            'estimated_hours' => 0.0,
            'hours'           => 0.0,
            'hourly_rate'     => 0.0,
            'is_billable'     => 1,
            'task_date'       => date('Y-m-d'),
        ];

        if ($taskId > 0 && $this->db->tableExists('project_tasks')) {
            $row = $this->db->table('project_tasks AS pt')
                ->select('pt.*, p.project_name')
                ->join('projects AS p', 'p.project_id = pt.project_id', 'left')
                ->where('pt.task_id', $taskId)
                ->get()
                ->getRowArray();
            if ($row !== null) {
                $task = array_merge($task, $row);
            }
        }

        $task['display_title'] = trim((string) ($task['title'] ?? '')) ?: trim((string) ($task['task_name'] ?? ''));

        $messages = [];
        if ($taskId > 0 && $this->db->tableExists('project_task_messages')) {
            $messages = $this->db->table('project_task_messages AS m')
                ->select('m.*, CONCAT(e.first_name, " ", e.last_name) AS author_name')
                ->join('people AS e', 'e.person_id = m.employee_id', 'left')
                ->where('m.task_id', $taskId)
                ->orderBy('m.message_id', 'DESC')
                ->get()
                ->getResultArray();
        }

        $projects = [];
        if ($this->db->tableExists('projects')) {
            $pb = $this->db->table('projects')
                ->select('project_id, project_name, project_number')
                ->where('deleted', 0);
            if ($this->db->fieldExists('organization_id', 'projects')) {
                $pb->where('organization_id', $orgId);
            }
            $projects = $pb->orderBy('project_name', 'ASC')->get()->getResultArray();
        }

        return [
            'task'     => $task,
            'messages' => $messages,
            'projects' => $projects,
            'stages'   => ['Inbox', 'Today', 'This Week', 'This Month', 'Later', 'Done'],
            'statuses' => ['open', 'in_progress', 'completed', 'In Progress', 'Changes Requested', 'Approved', 'Done', 'Cancelled'],
            'lookups'  => $this->getLookups($orgId),
        ];
    }

    public function suggestNextProjectNumber(int $orgId): string
    {
        $maxSeq = 0;
        if ($this->db->tableExists('projects')) {
            $b = $this->db->table('projects')->select('project_id, project_number');
            if ($this->db->fieldExists('organization_id', 'projects')) {
                $b->where('organization_id', $orgId);
            }

            foreach ($b->get()->getResultArray() as $r) {
                $maxSeq = max($maxSeq, (int) ($r['project_id'] ?? 0));
                if (preg_match('/(\d+)\s*$/', (string) ($r['project_number'] ?? ''), $m)) {
                    $maxSeq = max($maxSeq, (int) $m[1]);
                }
            }
        }

        return sprintf('PRJ-%04d', $maxSeq + 1);
    }

    /**
     * @return array{customers: list<array<string, mixed>>, employees: list<array<string, mixed>>}
     */
    public function getLookups(int $orgId): array
    {
        $customers = [];
        if ($this->db->tableExists('customers') && $this->db->tableExists('people')) {
            $cb = $this->db->table('customers AS c')
                ->select('c.person_id, CONCAT(p.first_name, " ", p.last_name) AS full_name, c.company_name')
                ->join('people AS p', 'p.person_id = c.person_id', 'inner')
                ->where('c.deleted', 0);
            if ($this->db->fieldExists('organization_id', 'customers')) {
                $cb->where('c.organization_id', $orgId);
            }
            $customers = $cb->orderBy('p.first_name', 'ASC')->limit(200)->get()->getResultArray();
        }

        $employees = [];
        if ($this->db->tableExists('employees') && $this->db->tableExists('people')) {
            $eb = $this->db->table('employees AS e')
                ->select('e.person_id, CONCAT(p.first_name, " ", p.last_name) AS full_name')
                ->join('people AS p', 'p.person_id = e.person_id', 'inner')
                ->where('e.deleted', 0);
            if ($this->db->fieldExists('organization_id', 'employees')) {
                $eb->where('e.organization_id', $orgId);
            }
            $employees = $eb->orderBy('p.first_name', 'ASC')->limit(200)->get()->getResultArray();
        }

        return ['customers' => $customers, 'employees' => $employees];
    }
}
