<?php

namespace App\Controllers;

use App\Libraries\EnterpriseDocumentBuilder;
use App\Libraries\ProjectWorkspaceService;
use App\Libraries\TenantContext;
use App\Models\Project;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use Config\OSPOS;

class Projects extends Secure_Controller
{
    private BaseConnection $db;
    private Project $project;
    private ProjectWorkspaceService $workspace;
    private array $config;

    public function __construct()
    {
        parent::__construct('employees');

        $this->db        = Database::connect();
        $this->project   = model(Project::class);
        $this->workspace = new ProjectWorkspaceService($this->db);
        $this->config    = config(OSPOS::class)->settings;
    }

    private function orgId(): int
    {
        return TenantContext::getOrganizationId();
    }

    private function currencySymbol(): string
    {
        return trim((string) ($this->config['currency_symbol'] ?? ''));
    }

    private function respondAction(bool $success, string $message, string $redirectPath, int $id = 0): ResponseInterface
    {
        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'success'  => $success,
                'message'  => $message,
                'id'       => $id,
                'redirect' => site_url($redirectPath),
            ]);
        }

        $this->session->setFlashdata($success ? 'success' : 'error', $message);

        return redirect()->to($redirectPath);
    }

    public function getIndex(): string
    {
        $orgId   = $this->orgId();
        $page    = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage = 24;
        $filters = [
            'status' => trim((string) ($this->request->getGet('status') ?? '')),
            'sort'   => trim((string) ($this->request->getGet('sort') ?? 'recent')),
            'q'      => trim((string) ($this->request->getGet('q') ?? '')),
        ];

        $initialView = strtolower(trim((string) ($this->request->getGet('view') ?? '')));
        if (! in_array($initialView, ['kanban', 'list', 'graph'], true)) {
            $initialView = 'kanban';
        }

        $data = $this->workspace->getPortfolioData($orgId, $filters, $page, $perPage);

        return view('projects/index', [
            'projects'       => $data['projects'],
            'totalProjects'  => $data['totalProjects'],
            'counts'         => $data['counts'],
            'kpis'           => $data['kpis'],
            'byStatus'       => $data['byStatus'],
            'topBudgets'     => $data['topBudgets'],
            'customers'      => $data['lookups']['customers'],
            'employees'      => $data['lookups']['employees'],
            'activeStatus'   => $filters['status'],
            'activeSort'     => $filters['sort'],
            'searchQuery'    => $filters['q'],
            'initialView'    => $initialView,
            'page'           => $page,
            'perPage'        => $perPage,
            'currencySymbol' => $this->currencySymbol(),
            'success'        => $this->session->getFlashdata('success'),
            'error'          => $this->session->getFlashdata('error'),
        ]);
    }

    public function getSearch(): ResponseInterface
    {
        $search = trim((string) ($this->request->getGet('search') ?? ''));
        $data   = $this->workspace->getPortfolioData($this->orgId(), ['q' => $search], 1, 100);

        return $this->response->setJSON([
            'total' => $data['totalProjects'],
            'rows'  => $data['projects'],
        ]);
    }

    public function getRow(int $rowId): ResponseInterface
    {
        $detail = $this->workspace->getProjectDetailData($this->orgId(), $rowId);

        return $this->response->setJSON($detail['project'] ?? []);
    }

    public function getView(int $projectId = NEW_ENTRY): ResponseInterface|string
    {
        $detail = $this->workspace->getProjectDetailData($this->orgId(), $projectId);
        if ($detail === null) {
            $this->session->setFlashdata('error', 'Project not found.');

            return redirect()->to('projects');
        }

        return view('projects/view', [
            'isNew'          => $detail['isNew'],
            'project'        => $detail['project'],
            'wbsTasks'       => $detail['wbsTasks'],
            'timesheets'     => $detail['timesheets'],
            'expenses'       => $detail['expenses'],
            'customers'      => $detail['lookups']['customers'],
            'employees'      => $detail['lookups']['employees'],
            'currencySymbol' => $this->currencySymbol(),
            'success'        => $this->session->getFlashdata('success'),
            'error'          => $this->session->getFlashdata('error'),
        ]);
    }

    public function postSave(int $projectId = NEW_ENTRY): ResponseInterface
    {
        return $this->saveProjectRecord($projectId);
    }

    public function postCreate(): ResponseInterface
    {
        return $this->saveProjectRecord(NEW_ENTRY);
    }

    public function postUpdate(int $projectId): ResponseInterface
    {
        return $this->saveProjectRecord($projectId);
    }

    private function saveProjectRecord(int $projectId): ResponseInterface
    {
        $orgId = $this->orgId();
        $isNew = $projectId <= 0;

        $rawName = $this->request->getPost('project_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS)
            ?? $this->request->getPost('name', FILTER_SANITIZE_FULL_SPECIAL_CHARS)
            ?? '';
        $name = trim((string) $rawName);

        if ($name === '') {
            $fallback = $isNew ? 'projects/view/-1' : 'projects/view/' . $projectId;

            return $this->respondAction(false, 'Project name is required.', $fallback);
        }

        $projectNumber = trim((string) ($this->request->getPost('project_number', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''));
        if ($projectNumber === '') {
            $projectNumber = $isNew
                ? $this->workspace->suggestNextProjectNumber($orgId)
                : sprintf('PRJ-%04d', $projectId);
        }

        $customerId = (int) ($this->request->getPost('customer_id') ?? 0);
        $managerId  = (int) ($this->request->getPost('employee_id') ?? 0);
        if ($isNew && $managerId <= 0) {
            $managerId = (int) $this->session->get('person_id');
        }

        $rawBudget = $this->request->getPost('budget_amount') ?? $this->request->getPost('budget') ?? 0;
        $endDate   = $this->request->getPost('end_date') ?? $this->request->getPost('due_date') ?? null;
        $startDate = $this->request->getPost('start_date') ?? null;

        $payload = [
            'project_number' => $projectNumber,
            'project_name'   => $name,
            'customer_id'    => $customerId > 0 ? $customerId : null,
            'employee_id'    => $managerId > 0 ? $managerId : null,
            'description'    => trim((string) ($this->request->getPost('description', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? '')) ?: null,
            'budget_amount'  => max(0.0, (float) $rawBudget),
            'start_date'     => $startDate !== '' ? $startDate : null,
            'end_date'       => $endDate !== '' ? $endDate : null,
            'status'         => ProjectWorkspaceService::sanitizeStatus((string) ($this->request->getPost('status') ?? 'active')),
        ];

        if ($this->db->fieldExists('tags', 'projects') && $this->request->getPost('tags') !== null) {
            $payload['tags'] = trim((string) ($this->request->getPost('tags', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? '')) ?: null;
        }
        if ($this->db->fieldExists('email_alias', 'projects') && $this->request->getPost('email_alias') !== null) {
            $payload['email_alias'] = trim((string) ($this->request->getPost('email_alias', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? '')) ?: null;
        }

        if ($isNew) {
            if ($this->db->fieldExists('organization_id', 'projects')) {
                $payload['organization_id'] = $orgId;
            }
            $newId   = (int) $this->project->insert($payload, true);
            $savedId = $newId > 0 ? $newId : 0;

            return $this->respondAction(
                $savedId > 0,
                $savedId > 0 ? 'Project created.' : 'Could not create project.',
                $savedId > 0 ? 'projects/view/' . $savedId : 'projects',
                $savedId,
            );
        }

        $this->project->update($projectId, $payload);

        return $this->respondAction(true, 'Project updated.', 'projects/view/' . $projectId, $projectId);
    }

    public function postDelete(int $projectId = 0): ResponseInterface
    {
        $rawIds = $this->request->getPost('ids');
        $ids    = [];
        if ($projectId > 0) {
            $ids[] = $projectId;
        } elseif ($rawIds !== null) {
            $parts = is_array($rawIds) ? $rawIds : explode(',', (string) $rawIds);
            $ids   = array_values(array_filter(array_map('intval', $parts), static fn (int $id): bool => $id > 0));
        }

        if ($ids === []) {
            return $this->respondAction(false, lang('Projects.none_selected'), 'projects');
        }

        $this->db->table('projects')->whereIn('project_id', $ids)->update(['deleted' => 1]);

        return $this->respondAction(true, count($ids) . ' project(s) archived.', 'projects');
    }

    public function postRestore(): ResponseInterface
    {
        $rawIds = $this->request->getPost('ids');
        $parts  = is_array($rawIds) ? $rawIds : explode(',', (string) ($rawIds ?? ''));
        $ids    = array_values(array_filter(array_map('intval', $parts), static fn (int $id): bool => $id > 0));

        if ($ids === []) {
            return $this->respondAction(false, lang('Projects.none_selected'), 'projects');
        }

        $this->db->table('projects')->whereIn('project_id', $ids)->update(['deleted' => 0]);

        return $this->respondAction(true, count($ids) . ' project(s) restored.', 'projects');
    }

    public function getPrint(int $projectId): RedirectResponse|string
    {
        $detail = $this->workspace->getProjectDetailData($this->orgId(), $projectId);
        if ($detail === null || $detail['isNew']) {
            $this->session->setFlashdata('error', 'Project not found.');

            return redirect()->to('projects');
        }

        return view('projects/project_doc', [
            'project'    => $detail['project'],
            'wbsTasks'   => $detail['wbsTasks'],
            'timesheets' => $detail['timesheets'],
            'expenses'   => $detail['expenses'],
            'config'     => $this->config,
        ]);
    }

    public function getPdf(int $projectId): ResponseInterface
    {
        $detail = $this->workspace->getProjectDetailData($this->orgId(), $projectId);
        if ($detail === null || $detail['isNew']) {
            $this->session->setFlashdata('error', 'Project not found.');

            return redirect()->to('projects');
        }

        $doc = EnterpriseDocumentBuilder::fromProjectProfile(
            $detail['project'],
            $detail['wbsTasks'],
            $detail['timesheets'],
            $detail['expenses'],
            $this->config,
        );

        helper('dompdf');
        $html     = view('partial/doc_templates/pdf_enterprise', ['doc' => $doc]);
        $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) (($doc['number'] ?? '') ?: 'project-' . $projectId)) . '.pdf';

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
            ->setBody((string) create_pdf($html));
    }

    public function postCreateWbsTask(int $projectId): ResponseInterface
    {
        $taskName = trim((string) ($this->request->getPost('task_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''));
        if ($projectId <= 0 || $taskName === '') {
            $this->session->setFlashdata('error', 'Task name is required.');

            return redirect()->to('projects/view/' . $projectId);
        }

        $row = [
            'project_id'      => $projectId,
            'task_name'       => $taskName,
            'description'     => trim((string) ($this->request->getPost('description', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? '')) ?: null,
            'estimated_hours' => max(0.0, (float) ($this->request->getPost('estimated_hours') ?? 0)),
            'hourly_rate'     => max(0.0, (float) ($this->request->getPost('hourly_rate') ?? 0)),
            'is_billable'     => $this->request->getPost('is_billable') ? 1 : 0,
            'status'          => 'open',
            'created_at'      => date('Y-m-d H:i:s'),
        ];
        if ($this->db->fieldExists('title', 'project_tasks')) {
            $row['title'] = $taskName;
        }
        if ($this->db->fieldExists('stage', 'project_tasks')) {
            $row['stage'] = 'Inbox';
        }
        if ($this->db->fieldExists('deadline', 'project_tasks') && $this->request->getPost('deadline')) {
            $row['deadline'] = (string) $this->request->getPost('deadline');
        }
        if ($this->db->fieldExists('employee_id', 'project_tasks') && (int) ($this->request->getPost('employee_id') ?? 0) > 0) {
            $row['employee_id'] = (int) $this->request->getPost('employee_id');
        }

        $this->db->table('project_tasks')->insert($row);
        $this->session->setFlashdata('success', 'Task added to project.');

        return redirect()->to('projects/view/' . $projectId);
    }

    public function postUpdateWbsTaskStatus(int $projectId): ResponseInterface
    {
        $taskId = (int) $this->request->getPost('task_id');
        $status = (string) $this->request->getPost('status');

        if ($taskId > 0 && in_array($status, ['open', 'in_progress', 'completed'], true)) {
            $update = ['status' => $status];
            if ($this->db->fieldExists('stage', 'project_tasks') && $status === 'completed') {
                $update['stage'] = 'Done';
            }
            $this->db->table('project_tasks')
                ->where('task_id', $taskId)
                ->where('project_id', $projectId)
                ->update($update);
            $this->session->setFlashdata('success', 'Task status updated.');
        }

        return redirect()->to('projects/view/' . $projectId);
    }

    public function postDeleteWbsTask(int $projectId): ResponseInterface
    {
        $taskId = (int) $this->request->getPost('task_id');
        if ($taskId > 0) {
            $this->db->table('project_tasks')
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

        $description = trim((string) ($this->request->getPost('description', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''));
        $hours       = max(0.0, (float) ($this->request->getPost('hours') ?? 0));
        $hourlyRate  = max(0.0, (float) ($this->request->getPost('hourly_rate') ?? 0));
        $employeeId  = (int) $this->request->getPost('employee_id') ?: (int) $this->session->get('person_id');
        $taskId      = (int) $this->request->getPost('task_id');
        $taskDate    = $this->request->getPost('task_date') ?: date('Y-m-d');
        $isBillable  = $this->request->getPost('is_billable') ? 1 : 0;

        if ($projectId <= 0 || $description === '') {
            $this->session->setFlashdata('error', 'Project and notes are required.');

            return redirect()->to($returnTo);
        }

        $this->db->table('project_timesheets')->insert([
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
        $builder     = $this->db->table('project_timesheets')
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
            $this->db->table('project_timesheets')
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
        $status    = ProjectWorkspaceService::sanitizeStatus((string) ($this->request->getPost('status') ?? 'active'));

        if ($projectId > 0) {
            $this->project->update($projectId, ['status' => $status]);

            return $this->respondAction(true, 'Project status updated.', 'projects/view/' . $projectId, $projectId);
        }

        return $this->respondAction(false, 'Project not found.', 'projects');
    }

    public function postToggleFavorite(int $projectId): ResponseInterface
    {
        if (! $this->db->fieldExists('is_favorite', 'projects')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Favorite column not migrated yet.']);
        }

        $row = $this->db->table('projects')->select('is_favorite')->where('project_id', $projectId)->get()->getRowArray();
        if (! $row) {
            return $this->response->setJSON(['success' => false, 'message' => 'Project not found.']);
        }

        $next = ((int) ($row['is_favorite'] ?? 0)) === 1 ? 0 : 1;
        $this->db->table('projects')->where('project_id', $projectId)->update(['is_favorite' => $next]);

        return $this->response->setJSON(['success' => true, 'is_favorite' => $next]);
    }

    public function getTasks(): string
    {
        $orgId      = $this->orgId();
        $scope      = (string) ($this->request->getGet('scope') ?: 'all');
        $viewType   = (string) ($this->request->getGet('view') ?: 'kanban');
        $projectId  = (int) ($this->request->getGet('project_id') ?: 0);
        $q          = trim((string) ($this->request->getGet('q') ?? ''));
        $employeeId = (int) (session()->get('person_id') ?? 0);

        if (! in_array($viewType, ['kanban', 'list', 'calendar', 'pivot', 'graph'], true)) {
            $viewType = 'kanban';
        }

        $data = $this->workspace->getTasksWorkspaceData($orgId, [
            'scope'      => $scope,
            'project_id' => $projectId,
            'q'          => $q,
        ], $employeeId);

        return view('projects/tasks', [
            'scope'       => $scope,
            'viewType'    => $viewType,
            'projectId'   => $projectId,
            'searchQuery' => $q,
            'projects'    => $data['projects'],
            'tasks'       => $data['tasks'],
            'employees'   => $data['lookups']['employees'],
            'stages'      => $data['stages'],
            'stageCounts' => $data['stageCounts'],
            'pivot'       => $data['pivot'],
            'success'     => $this->session->getFlashdata('success'),
            'error'       => $this->session->getFlashdata('error'),
        ]);
    }

    public function getTask(int $taskId = 0): string
    {
        $data = $this->workspace->getTaskDetailData(
            $this->orgId(),
            $taskId,
            (int) ($this->request->getGet('project_id') ?: 0),
            (int) (session()->get('person_id') ?? 0),
        );

        return view('projects/task_detail', [
            'task'      => $data['task'],
            'messages'  => $data['messages'],
            'projects'  => $data['projects'],
            'employees' => $data['lookups']['employees'],
            'stages'    => $data['stages'],
            'statuses'  => $data['statuses'],
            'success'   => $this->session->getFlashdata('success'),
            'error'     => $this->session->getFlashdata('error'),
        ]);
    }

    public function postSaveTask(): ResponseInterface
    {
        $taskId    = (int) ($this->request->getPost('task_id') ?: 0);
        $projectId = (int) ($this->request->getPost('project_id') ?: 0);
        $title     = trim((string) ($this->request->getPost('title', FILTER_SANITIZE_FULL_SPECIAL_CHARS)
            ?? $this->request->getPost('task_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS)
            ?? ''));

        if ($projectId <= 0 || $title === '') {
            $this->session->setFlashdata('error', 'Project and task title are required.');

            return redirect()->to(site_url('projects/task/' . $taskId . ($projectId > 0 ? '?project_id=' . $projectId : '')));
        }

        $hours = max(0.0, (float) ($this->request->getPost('hours') ?? $this->request->getPost('estimated_hours') ?? 0));
        $data  = [
            'project_id'      => $projectId,
            'task_name'       => $title,
            'description'     => trim((string) ($this->request->getPost('description', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? '')) ?: null,
            'estimated_hours' => $hours,
            'hourly_rate'     => max(0.0, (float) ($this->request->getPost('hourly_rate') ?? 0)),
            'is_billable'     => $this->request->getPost('is_billable') ? 1 : 0,
            'status'          => (string) ($this->request->getPost('status') ?: 'open'),
        ];

        $optional = [
            'title'       => $title,
            'employee_id' => (int) ($this->request->getPost('employee_id') ?: 0) ?: null,
            'task_date'   => (string) ($this->request->getPost('task_date') ?: date('Y-m-d')),
            'hours'       => $hours,
            'stage'       => (string) ($this->request->getPost('stage') ?: 'Inbox'),
            'priority'    => (int) ($this->request->getPost('priority') ?? 0),
            'deadline'    => $this->request->getPost('deadline') ?: null,
            'tags'        => trim((string) ($this->request->getPost('tags', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? '')) ?: null,
        ];

        foreach ($optional as $col => $val) {
            if ($this->db->fieldExists($col, 'project_tasks')) {
                $data[$col] = $val;
            }
        }

        if ($taskId > 0) {
            $this->db->table('project_tasks')->where('task_id', $taskId)->update($data);
        } else {
            $data['created_at'] = date('Y-m-d H:i:s');
            $this->db->table('project_tasks')->insert($data);
            $taskId = (int) $this->db->insertID();
        }

        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['success' => true, 'task_id' => $taskId]);
        }

        $this->session->setFlashdata('success', 'Task saved.');

        return redirect()->to(site_url('projects/task/' . $taskId));
    }

    public function postTaskMessage(int $taskId): ResponseInterface
    {
        if (! $this->db->tableExists('project_task_messages')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Messages table not migrated yet.']);
        }

        $body = trim((string) ($this->request->getPost('body', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''));
        if ($body === '') {
            $this->session->setFlashdata('error', 'Message cannot be empty.');

            return $this->request->isAJAX()
                ? $this->response->setJSON(['success' => false, 'message' => 'Message cannot be empty.'])
                : redirect()->to(site_url('projects/task/' . $taskId));
        }

        $this->db->table('project_task_messages')->insert([
            'task_id'           => $taskId,
            'employee_id'       => (int) (session()->get('person_id') ?? 0),
            'message_type'      => (string) ($this->request->getPost('message_type') ?: 'comment'),
            'activity_type'     => trim((string) ($this->request->getPost('activity_type', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? '')) ?: null,
            'activity_due_date' => $this->request->getPost('activity_due_date') ?: null,
            'body'              => $body,
            'created_at'        => date('Y-m-d H:i:s'),
        ]);

        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['success' => true]);
        }

        $this->session->setFlashdata('success', 'Activity posted.');

        return redirect()->to(site_url('projects/task/' . $taskId));
    }
}
