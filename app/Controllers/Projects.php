<?php

namespace App\Controllers;

use App\Models\Project;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

class Projects extends Secure_Controller
{
    private Project $project;

    public function __construct()
    {
        parent::__construct('employees');

        $this->project = model(Project::class);
    }

    public function getIndex(): string
    {
        $db = Database::connect();

        $projects = $db->table('projects AS p')
            ->select('p.*, CONCAT(c.first_name, " ", c.last_name) AS customer_name, CONCAT(e.first_name, " ", e.last_name) AS manager_name')
            ->join('people AS c', 'c.person_id = p.customer_id', 'left')
            ->join('people AS e', 'e.person_id = p.employee_id', 'left')
            ->where('p.organization_id', 1)
            ->where('p.deleted', 0)
            ->orderBy('p.project_id', 'DESC')
            ->get()
            ->getResultArray();

        $tasks           = [];
        $taskStatsByProj = [];
        $resourceStats   = [];
        $unbilledTasks   = [];

        if ($db->tableExists('project_timesheets')) {
            $tasks = $db->table('project_timesheets AS pt')
                ->select('pt.timesheet_id, pt.project_id, pt.employee_id, pt.work_date AS task_date, pt.hours, pt.hourly_rate, pt.is_billable, pt.billed AS is_billed, pt.notes AS description, p.project_name, p.project_number, CONCAT(e.first_name, " ", e.last_name) AS employee_name')
                ->join('projects AS p', 'p.project_id = pt.project_id', 'left')
                ->join('people AS e', 'e.person_id = pt.employee_id', 'left')
                ->orderBy('pt.work_date', 'DESC')
                ->limit(100)
                ->get()
                ->getResultArray();

            foreach ($tasks as $task) {
                $pid    = (int) $task['project_id'];
                $hours  = (float) ($task['hours'] ?? 0);
                $rate   = (float) ($task['hourly_rate'] ?? 0);
                $cost   = $hours * $rate;
                $isBill = (int) ($task['is_billable'] ?? 0) === 1;
                $billed = (int) ($task['is_billed'] ?? 0) === 1;

                if (! isset($taskStatsByProj[$pid])) {
                    $taskStatsByProj[$pid] = [
                        'hours'          => 0.0,
                        'billable_hours' => 0.0,
                        'unbilled_hours' => 0.0,
                        'labor_cost'     => 0.0,
                        'unbilled_value' => 0.0,
                        'task_count'     => 0,
                    ];
                }
                $taskStatsByProj[$pid]['hours'] += $hours;
                $taskStatsByProj[$pid]['labor_cost'] += $cost;
                $taskStatsByProj[$pid]['task_count']++;

                if ($isBill) {
                    $taskStatsByProj[$pid]['billable_hours'] += $hours;
                    if (! $billed) {
                        $taskStatsByProj[$pid]['unbilled_hours'] += $hours;
                        $taskStatsByProj[$pid]['unbilled_value'] += $cost;
                        $unbilledTasks[] = $task;
                    }
                }

                $empKey = trim((string) ($task['employee_name'] ?? '')) ?: 'Unassigned';
                if (! isset($resourceStats[$empKey])) {
                    $resourceStats[$empKey] = [
                        'name'           => $empKey,
                        'total_hours'    => 0.0,
                        'billable_hours' => 0.0,
                        'projects'       => [],
                    ];
                }
                $resourceStats[$empKey]['total_hours'] += $hours;
                if ($isBill) {
                    $resourceStats[$empKey]['billable_hours'] += $hours;
                }
                if (! empty($task['project_name'])) {
                    $resourceStats[$empKey]['projects'][$pid] = $task['project_name'];
                }
            }
        }

        $expenseStatsByProj = [];
        $projectExpenses    = [];
        if ($db->tableExists('expenses') && $db->fieldExists('project_id', 'expenses')) {
            $projectExpenses = $db->table('expenses AS ex')
                ->select('ex.expense_id, ex.date, ex.amount, ex.description, s.company_name AS supplier_name, ex.project_id, p.project_name')
                ->join('projects AS p', 'p.project_id = ex.project_id', 'inner')
                ->join('suppliers AS s', 's.person_id = ex.supplier_id', 'left')
                ->where('ex.deleted', 0)
                ->orderBy('ex.date', 'DESC')
                ->limit(50)
                ->get()
                ->getResultArray();

            foreach ($projectExpenses as $expense) {
                $pid                      = (int) $expense['project_id'];
                $expenseStatsByProj[$pid] = ($expenseStatsByProj[$pid] ?? 0.0) + (float) ($expense['amount'] ?? 0);
            }
        }

        $risks = [];
        if ($db->tableExists('risk_register')) {
            $risks = $db->table('risk_register')
                ->where('organization_id', 1)
                ->orderBy('risk_id', 'DESC')
                ->limit(25)
                ->get()
                ->getResultArray();
        }

        $customers = $this->getCustomersList($db);
        $employees = $this->getEmployeesList($db);

        $totalBudget      = 0.0;
        $totalActualSpend = 0.0;
        $totalUnbilledVal = 0.0;
        $totalHours       = 0.0;
        $totalBillableHrs = 0.0;
        $activeCount      = 0;
        $today            = date('Y-m-d');

        foreach ($projects as &$proj) {
            $pid          = (int) $proj['project_id'];
            $tStats       = $taskStatsByProj[$pid] ?? ['hours' => 0.0, 'billable_hours' => 0.0, 'unbilled_hours' => 0.0, 'labor_cost' => 0.0, 'unbilled_value' => 0.0, 'task_count' => 0];
            $expenseTotal = $expenseStatsByProj[$pid] ?? 0.0;
            $budget       = (float) ($proj['budget_amount'] ?? 0);
            $actualSpend  = $tStats['labor_cost'] + $expenseTotal;
            $burnRate     = $budget > 0 ? round(($actualSpend / $budget) * 100, 1) : 0.0;
            $isOverdue    = ! empty($proj['end_date']) && $proj['end_date'] < $today && ! in_array($proj['status'], ['completed', 'archived'], true);

            $proj['hours_logged']   = $tStats['hours'];
            $proj['billable_hours'] = $tStats['billable_hours'];
            $proj['unbilled_value'] = $tStats['unbilled_value'];
            $proj['labor_cost']     = $tStats['labor_cost'];
            $proj['expense_cost']   = $expenseTotal;
            $proj['actual_spend']   = $actualSpend;
            $proj['burn_rate']      = $burnRate;
            $proj['margin_amount']  = $budget - $actualSpend;
            $proj['margin_pct']     = $budget > 0 ? round((($budget - $actualSpend) / $budget) * 100, 1) : 0.0;
            $proj['is_overdue']     = $isOverdue;

            $totalBudget += $budget;
            $totalActualSpend += $actualSpend;
            $totalUnbilledVal += $tStats['unbilled_value'];
            $totalHours += $tStats['hours'];
            $totalBillableHrs += $tStats['billable_hours'];

            if (($proj['status'] ?? '') === 'active') {
                $activeCount++;
            }
        }
        unset($proj);

        $kpis = [
            'total_projects'   => count($projects),
            'active_projects'  => $activeCount,
            'total_budget'     => $totalBudget,
            'total_spend'      => $totalActualSpend,
            'portfolio_burn'   => $totalBudget > 0 ? round(($totalActualSpend / $totalBudget) * 100, 1) : 0.0,
            'unbilled_value'   => $totalUnbilledVal,
            'utilization_rate' => $totalHours > 0 ? round(($totalBillableHrs / $totalHours) * 100, 1) : 0.0,
        ];

        return view('projects/index', [
            'projects'        => $projects,
            'tasks'           => $tasks,
            'projectExpenses' => $projectExpenses,
            'resourceStats'   => array_values($resourceStats),
            'risks'           => $risks,
            'customers'       => $customers,
            'employees'       => $employees,
            'kpis'            => $kpis,
            'success'         => $this->session->getFlashdata('success'),
            'error'           => $this->session->getFlashdata('error'),
        ]);
    }

    public function getView(int $projectId = -1): ResponseInterface|string
    {
        $db      = Database::connect();
        $project = $db->table('projects AS p')
            ->select('p.*, CONCAT(c.first_name, " ", c.last_name) AS customer_name, CONCAT(e.first_name, " ", e.last_name) AS manager_name')
            ->join('people AS c', 'c.person_id = p.customer_id', 'left')
            ->join('people AS e', 'e.person_id = p.employee_id', 'left')
            ->where('p.project_id', $projectId)
            ->where('p.deleted', 0)
            ->get()
            ->getRowArray();

        if ($project === null) {
            $this->session->setFlashdata('error', 'Project not found.');

            return redirect()->to('projects');
        }

        $wbsTasks = [];
        if ($db->tableExists('project_tasks')) {
            $wbsTasks = $db->table('project_tasks')
                ->where('project_id', $projectId)
                ->orderBy('task_id', 'DESC')
                ->get()
                ->getResultArray();
        }

        $timesheets    = [];
        $totalHours    = 0.0;
        $billableHours = 0.0;
        $laborCost     = 0.0;
        $unbilledValue = 0.0;

        if ($db->tableExists('project_timesheets')) {
            $timesheets = $db->table('project_timesheets AS pt')
                ->select('pt.*, t.task_name, CONCAT(e.first_name, " ", e.last_name) AS employee_name')
                ->join('project_tasks AS t', 't.task_id = pt.task_id', 'left')
                ->join('people AS e', 'e.person_id = pt.employee_id', 'left')
                ->where('pt.project_id', $projectId)
                ->orderBy('pt.work_date', 'DESC')
                ->get()
                ->getResultArray();

            foreach ($timesheets as $ts) {
                $hrs  = (float) ($ts['hours'] ?? 0);
                $rate = (float) ($ts['hourly_rate'] ?? 0);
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
        if ($db->tableExists('expenses') && $db->fieldExists('project_id', 'expenses')) {
            $expenses = $db->table('expenses AS ex')
                ->select('ex.expense_id, ex.date, ex.amount, ex.description, s.company_name AS supplier_name')
                ->join('suppliers AS s', 's.person_id = ex.supplier_id', 'left')
                ->where('ex.project_id', $projectId)
                ->where('ex.deleted', 0)
                ->orderBy('ex.date', 'DESC')
                ->get()
                ->getResultArray();

            foreach ($expenses as $ex) {
                $expenseTotal += (float) ($ex['amount'] ?? 0);
            }
        }

        $budget      = (float) ($project['budget_amount'] ?? 0);
        $actualSpend = $laborCost + $expenseTotal;
        $summary     = [
            'budget'         => $budget,
            'labor_cost'     => $laborCost,
            'expense_cost'   => $expenseTotal,
            'actual_spend'   => $actualSpend,
            'margin'         => $budget - $actualSpend,
            'burn_rate'      => $budget > 0 ? round(($actualSpend / $budget) * 100, 1) : 0.0,
            'total_hours'    => $totalHours,
            'billable_hours' => $billableHours,
            'unbilled_value' => $unbilledValue,
        ];

        return view('projects/view', [
            'project'    => $project,
            'wbsTasks'   => $wbsTasks,
            'timesheets' => $timesheets,
            'expenses'   => $expenses,
            'summary'    => $summary,
            'customers'  => $this->getCustomersList($db),
            'employees'  => $this->getEmployeesList($db),
            'success'    => $this->session->getFlashdata('success'),
            'error'      => $this->session->getFlashdata('error'),
        ]);
    }

    public function postCreate(): ResponseInterface
    {
        $name = trim((string) $this->request->getPost('name', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        if ($name === '') {
            $this->session->setFlashdata('error', 'Project name is required.');

            return redirect()->to('projects');
        }

        $projectNumber = trim((string) $this->request->getPost('project_number', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        if ($projectNumber === '') {
            $projectNumber = 'PRJ-' . date('YmdHis') . '-' . random_int(100, 999);
        }

        $customerId = (int) $this->request->getPost('customer_id');
        $managerId  = (int) $this->request->getPost('employee_id') ?: (int) $this->session->get('person_id');
        $status     = $this->sanitizeStatus((string) $this->request->getPost('status'));

        $newId = $this->project->insert([
            'organization_id' => 1,
            'project_number'  => $projectNumber,
            'project_name'    => $name,
            'customer_id'     => $customerId > 0 ? $customerId : null,
            'employee_id'     => $managerId > 0 ? $managerId : null,
            'description'     => trim((string) $this->request->getPost('description', FILTER_SANITIZE_FULL_SPECIAL_CHARS)) ?: null,
            'budget_amount'   => max(0.0, (float) $this->request->getPost('budget')),
            'start_date'      => $this->request->getPost('start_date') ?: null,
            'end_date'        => $this->request->getPost('due_date') ?: null,
            'status'          => $status,
        ]);

        $this->session->setFlashdata('success', 'Project created.');

        return redirect()->to($newId ? 'projects/view/' . $newId : 'projects');
    }

    public function postUpdate(int $projectId): ResponseInterface
    {
        $name = trim((string) $this->request->getPost('name', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        if ($name === '') {
            $this->session->setFlashdata('error', 'Project name is required.');

            return redirect()->to('projects/view/' . $projectId);
        }

        $customerId = (int) $this->request->getPost('customer_id');
        $managerId  = (int) $this->request->getPost('employee_id');

        $this->project->update($projectId, [
            'project_number' => trim((string) $this->request->getPost('project_number', FILTER_SANITIZE_FULL_SPECIAL_CHARS)),
            'project_name'   => $name,
            'customer_id'    => $customerId > 0 ? $customerId : null,
            'employee_id'    => $managerId > 0 ? $managerId : null,
            'description'    => trim((string) $this->request->getPost('description', FILTER_SANITIZE_FULL_SPECIAL_CHARS)) ?: null,
            'budget_amount'  => max(0.0, (float) $this->request->getPost('budget')),
            'start_date'     => $this->request->getPost('start_date') ?: null,
            'end_date'       => $this->request->getPost('due_date') ?: null,
            'status'         => $this->sanitizeStatus((string) $this->request->getPost('status')),
        ]);

        $this->session->setFlashdata('success', 'Project updated.');

        return redirect()->to('projects/view/' . $projectId);
    }

    public function postDelete(int $projectId = 0): ResponseInterface
    {
        if ($projectId > 0) {
            $this->project->update($projectId, ['deleted' => 1]);
            $this->session->setFlashdata('success', 'Project archived/deleted.');
        }

        return redirect()->to('projects');
    }

    public function postCreateWbsTask(int $projectId): ResponseInterface
    {
        $taskName = trim((string) $this->request->getPost('task_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        if ($projectId <= 0 || $taskName === '') {
            $this->session->setFlashdata('error', 'Task name is required.');

            return redirect()->to('projects/view/' . $projectId);
        }

        $db = Database::connect();
        $db->table('project_tasks')->insert([
            'project_id'      => $projectId,
            'task_name'       => $taskName,
            'description'     => trim((string) $this->request->getPost('description', FILTER_SANITIZE_FULL_SPECIAL_CHARS)) ?: null,
            'estimated_hours' => max(0.0, (float) $this->request->getPost('estimated_hours')),
            'hourly_rate'     => max(0.0, (float) $this->request->getPost('hourly_rate')),
            'is_billable'     => $this->request->getPost('is_billable') ? 1 : 0,
            'status'          => 'open',
            'created_at'      => date('Y-m-d H:i:s'),
        ]);

        $this->session->setFlashdata('success', 'WBS task added.');

        return redirect()->to('projects/view/' . $projectId);
    }

    public function postUpdateWbsTaskStatus(int $projectId): ResponseInterface
    {
        $taskId = (int) $this->request->getPost('task_id');
        $status = (string) $this->request->getPost('status');

        if ($taskId > 0 && in_array($status, ['open', 'in_progress', 'completed'], true)) {
            Database::connect()->table('project_tasks')
                ->where('task_id', $taskId)
                ->where('project_id', $projectId)
                ->update(['status' => $status]);
            $this->session->setFlashdata('success', 'Task status updated.');
        }

        return redirect()->to('projects/view/' . $projectId);
    }

    public function postDeleteWbsTask(int $projectId): ResponseInterface
    {
        $taskId = (int) $this->request->getPost('task_id');
        if ($taskId > 0) {
            Database::connect()->table('project_tasks')
                ->where('task_id', $taskId)
                ->where('project_id', $projectId)
                ->delete();
            $this->session->setFlashdata('success', 'Task deleted.');
        }

        return redirect()->to('projects/view/' . $projectId);
    }

    public function postAddTask(): ResponseInterface
    {
        $projectId = (int) $this->request->getPost('project_id');
        $returnTo  = $this->request->getPost('return_to') === 'view' && $projectId > 0
            ? 'projects/view/' . $projectId
            : 'projects';

        $description = trim((string) $this->request->getPost('description', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $hours       = max(0.0, (float) $this->request->getPost('hours'));
        $hourlyRate  = max(0.0, (float) $this->request->getPost('hourly_rate'));
        $employeeId  = (int) $this->request->getPost('employee_id') ?: (int) $this->session->get('person_id');
        $taskId      = (int) $this->request->getPost('task_id');
        $taskDate    = $this->request->getPost('task_date') ?: date('Y-m-d');
        $isBillable  = $this->request->getPost('is_billable') ? 1 : 0;

        if ($projectId <= 0 || $description === '') {
            $this->session->setFlashdata('error', 'Project and notes are required.');

            return redirect()->to($returnTo);
        }

        Database::connect()->table('project_timesheets')->insert([
            'project_id'  => $projectId,
            'task_id'     => $taskId > 0 ? $taskId : null,
            'employee_id' => $employeeId,
            'work_date'   => $taskDate,
            'hours'       => $hours,
            'hourly_rate' => $hourlyRate,
            'is_billable' => $isBillable,
            'billed'      => 0,
            'notes'       => $description,
            'created_by'  => (int) $this->session->get('person_id') ?: null,
            'created_at'  => date('Y-m-d H:i:s'),
        ]);

        $this->session->setFlashdata('success', 'Timesheet entry logged.');

        return redirect()->to($returnTo);
    }

    public function postMarkBilled(int $projectId): ResponseInterface
    {
        $timesheetId = (int) $this->request->getPost('timesheet_id');
        $builder     = Database::connect()->table('project_timesheets')
            ->where('project_id', $projectId)
            ->where('is_billable', 1);

        if ($timesheetId > 0) {
            $builder->where('timesheet_id', $timesheetId);
        }

        $builder->update(['billed' => 1]);
        $this->session->setFlashdata('success', 'Billable timesheet(s) marked as billed.');

        return redirect()->to('projects/view/' . $projectId);
    }

    public function postDeleteTimesheet(int $projectId): ResponseInterface
    {
        $timesheetId = (int) $this->request->getPost('timesheet_id');
        if ($timesheetId > 0) {
            Database::connect()->table('project_timesheets')
                ->where('timesheet_id', $timesheetId)
                ->where('project_id', $projectId)
                ->delete();
            $this->session->setFlashdata('success', 'Timesheet entry deleted.');
        }

        return redirect()->to('projects/view/' . $projectId);
    }

    public function postUpdateStatus(): ResponseInterface
    {
        $projectId = (int) $this->request->getPost('project_id');
        $status    = $this->sanitizeStatus((string) $this->request->getPost('status'));

        if ($projectId > 0) {
            $this->project->update($projectId, ['status' => $status]);
            $this->session->setFlashdata('success', 'Project status updated.');
        }

        return redirect()->to('projects');
    }

    private function sanitizeStatus(string $status): string
    {
        return in_array($status, ['planned', 'active', 'on_hold', 'completed', 'archived'], true)
            ? $status
            : 'active';
    }

    private function getCustomersList($db): array
    {
        return $db->table('customers AS c')
            ->select('c.person_id, CONCAT(p.first_name, " ", p.last_name) AS full_name, c.company_name')
            ->join('people AS p', 'p.person_id = c.person_id', 'inner')
            ->where('c.deleted', 0)
            ->orderBy('p.first_name', 'ASC')
            ->limit(200)
            ->get()
            ->getResultArray();
    }

    private function getEmployeesList($db): array
    {
        return $db->table('employees AS e')
            ->select('e.person_id, CONCAT(p.first_name, " ", p.last_name) AS full_name')
            ->join('people AS p', 'p.person_id = e.person_id', 'inner')
            ->where('e.deleted', 0)
            ->orderBy('p.first_name', 'ASC')
            ->limit(200)
            ->get()
            ->getResultArray();
    }
}
