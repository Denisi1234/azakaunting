<?php

namespace App\Controllers;

use App\Libraries\AccountingPostingService;
use App\Libraries\EnterpriseDocumentBuilder;
use App\Libraries\PayrollWorkspaceService;
use App\Libraries\TenantContext;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\Expense_category;
use App\Models\Payroll_item;
use App\Models\Payroll_run;
use App\Models\Salary_structure;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use Config\OSPOS;

class Payroll extends Secure_Controller
{
    private BaseConnection $db;
    private Payroll_run $payrollRun;
    private Payroll_item $payrollItem;
    private Salary_structure $salaryStructure;
    private Expense $expense;
    private Expense_category $expenseCategory;
    private PayrollWorkspaceService $workspace;
    protected Employee $employee;

    public function __construct()
    {
        parent::__construct('payroll');

        $this->db              = Database::connect();
        $this->payrollRun      = model(Payroll_run::class);
        $this->payrollItem     = model(Payroll_item::class);
        $this->salaryStructure = model(Salary_structure::class);
        $this->employee        = model(Employee::class);
        $this->expense         = model(Expense::class);
        $this->expenseCategory = model(Expense_category::class);
        $this->workspace       = new PayrollWorkspaceService($this->db);
    }

    private function currencySymbol(): string
    {
        $settings = config(OSPOS::class)->settings;

        return trim((string) ($settings['currency_symbol'] ?? ''));
    }

    public function getIndex(): string
    {
        $orgId = TenantContext::getOrganizationId();

        return view('payroll/dashboard', [
            'dashboard'      => $this->workspace->getDashboardData($orgId),
            'employees'      => $this->workspace->getSalaryStructuresList($orgId),
            'currencySymbol' => $this->currencySymbol(),
            'success'        => $this->session->getFlashdata('success'),
            'error'          => $this->session->getFlashdata('error'),
        ]);
    }

    public function getRuns(): string
    {
        $status      = trim((string) ($this->request->getGet('status') ?? ''));
        $searchQuery = trim((string) ($this->request->getGet('q') ?? ''));
        $page        = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage     = 25;
        $data        = $this->workspace->getRunsData($status, $searchQuery, $page, $perPage);

        return view('payroll/runs', [
            'activeStatus'   => $status,
            'searchQuery'    => $searchQuery,
            'runs'           => $data['runs'],
            'allRuns'        => $data['all_runs'],
            'totalRuns'      => $data['totalRuns'],
            'counts'         => $data['counts'],
            'sumGross'       => $data['sumGross'],
            'sumNet'         => $data['sumNet'],
            'page'           => $page,
            'perPage'        => $perPage,
            'currencySymbol' => $this->currencySymbol(),
            'success'        => $this->session->getFlashdata('success'),
            'error'          => $this->session->getFlashdata('error'),
        ]);
    }

    public function getPayslips(): string
    {
        $status      = trim((string) ($this->request->getGet('status') ?? ''));
        $searchQuery = trim((string) ($this->request->getGet('q') ?? ''));
        $runId       = max(0, (int) ($this->request->getGet('run_id') ?? 0));
        $page        = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage     = 30;
        $orgId       = TenantContext::getOrganizationId();
        $data        = $this->workspace->getPayslipsData($status, $searchQuery, $runId, $page, $perPage);

        return view('payroll/payslips', [
            'activeStatus'   => $status,
            'searchQuery'    => $searchQuery,
            'filterRunId'    => $runId,
            'payslips'       => $data['payslips'],
            'totalPayslips'  => $data['totalPayslips'],
            'counts'         => $data['counts'],
            'sumBasic'       => $data['sumBasic'],
            'sumAllowances'  => $data['sumAllowances'],
            'sumDeductions'  => $data['sumDeductions'],
            'sumTotalCost'   => $data['sumTotalCost'],
            'sumNet'         => $data['sumNet'],
            'page'           => $page,
            'perPage'        => $perPage,
            'employees'      => $this->workspace->getSalaryStructuresList($orgId),
            'currencySymbol' => $this->currencySymbol(),
            'success'        => $this->session->getFlashdata('success'),
            'error'          => $this->session->getFlashdata('error'),
        ]);
    }

    public function getWorkingDays(): string
    {
        $monthYm = trim((string) ($this->request->getGet('month') ?? date('Y-m')));
        $orgId   = TenantContext::getOrganizationId();

        return view('payroll/working_days', [
            'schedule' => $this->workspace->getWorkingDaysData($orgId, $monthYm),
        ]);
    }

    public function getSearch(): ResponseInterface
    {
        $search = $this->request->getGet('search');
        $limit  = (int) ($this->request->getGet('limit', FILTER_SANITIZE_NUMBER_INT) ?? 20);
        $offset = (int) ($this->request->getGet('offset', FILTER_SANITIZE_NUMBER_INT) ?? 0);
        $sort   = $this->request->getGet('sort', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? 'payroll_run_id';
        $order  = $this->request->getGet('order', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? 'desc';

        $builder = $this->db->table('payroll_runs');
        if (! empty($search)) {
            $builder->groupStart()
                ->like('notes', $search)
                ->orLike('status', $search)
                ->groupEnd();
        }

        $total = $builder->countAllResults(false);
        $rows  = $builder->orderBy($sort, $order)->limit($limit, $offset)->get()->getResult();

        $dataRows = [];

        foreach ($rows as $r) {
            $stats = $this->db->table('payroll_items')
                ->selectCount('payroll_item_id', 'emp_count')
                ->selectSum('net_pay', 'total_net')
                ->where('payroll_run_id', $r->payroll_run_id)
                ->where('deleted', 0)
                ->get()
                ->getRow();

            $statusBadge = match ($r->status) {
                'paid'     => '<span class="label label-success">' . esc(strtoupper(lang('Payroll.paid'))) . '</span>',
                'approved' => '<span class="label label-info">' . esc(strtoupper(lang('Payroll.approved'))) . '</span>',
                default    => '<span class="label label-warning">' . esc(strtoupper(lang('Payroll.draft'))) . '</span>',
            };

            $actions = '<div class="btn-group">';
            $actions .= '<a href="' . site_url("payroll/items/{$r->payroll_run_id}") . '" class="btn btn-primary btn-xs" title="' . lang('Payroll.view_items') . '"><span class="glyphicon glyphicon-list"></span> ' . lang('Payroll.view_items') . '</a>';
            if ($r->status === 'draft') {
                $actions .= '<button onclick="runApprove(' . $r->payroll_run_id . ')" class="btn btn-info btn-xs"><span class="glyphicon glyphicon-ok"></span> ' . lang('Payroll.approve') . '</button>';
            } elseif ($r->status === 'approved') {
                $actions .= '<button onclick="runPay(' . $r->payroll_run_id . ')" class="btn btn-success btn-xs"><span class="glyphicon glyphicon-usd"></span> ' . lang('Payroll.mark_paid') . '</button>';
            }
            $actions .= '</div>';

            $dataRows[] = [
                'payroll_run_id'  => $r->payroll_run_id,
                'period'          => $r->period_start . ' &rarr; ' . $r->period_end,
                'employees_count' => (int) ($stats->emp_count ?? 0),
                'total_net'       => to_currency((float) ($stats->total_net ?? 0)),
                'status'          => $statusBadge,
                'notes'           => esc($r->notes ?? ''),
                'edit'            => $actions,
            ];
        }

        return $this->response->setJSON(['total' => $total, 'rows' => $dataRows]);
    }

    public function getView(int $runId = NEW_ENTRY): string
    {
        $runInfo = $this->payrollRun->get_info($runId);
        $isNew   = $runId === NEW_ENTRY || (int) ($runInfo->payroll_run_id ?? NEW_ENTRY) <= 0;

        return view('payroll/form', [
            'run_info'       => $runInfo,
            'isNew'          => $isNew,
            'runRef'         => $isNew ? 'New Pay Run' : PayrollWorkspaceService::formatRunReference((int) $runInfo->payroll_run_id, $runInfo->period_start ?? null),
            'currencySymbol' => $this->currencySymbol(),
        ]);
    }

    public function postSave(int $runId = NEW_ENTRY): RedirectResponse
    {
        $periodStart   = trim((string) $this->request->getPost('period_start', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $periodEnd     = trim((string) $this->request->getPost('period_end', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $notes         = trim((string) $this->request->getPost('notes', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $payTypeFilter = trim((string) ($this->request->getPost('pay_type_filter', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''));

        if ($periodStart === '') {
            $periodStart = date('Y-m-01');
        }
        if ($periodEnd === '') {
            $periodEnd = date('Y-m-t');
        }

        if ($runId === NEW_ENTRY) {
            $runData = [
                'period_start' => $periodStart,
                'period_end'   => $periodEnd,
                'notes'        => $notes,
                'status'       => 'draft',
                'created_by'   => session('person_id') ?? 1,
                'created_at'   => date('Y-m-d H:i:s'),
            ];

            $this->payrollRun->save_value($runData);
            $newRunId = (int) $runData['payroll_run_id'];

            $employees         = $this->employee->get_all()->getResult();
            $timeclockEmpCol   = $this->workspace->resolveTimeclockEmployeeColumn();
            $hasTimeclockTable = $this->db->tableExists('timeclocks');
            $hasTimeclockDel   = $hasTimeclockTable && $this->db->fieldExists('deleted', 'timeclocks');

            foreach ($employees as $emp) {
                if (! empty($emp->deleted)) {
                    continue;
                }

                $struct = $this->salaryStructure->get_info((int) $emp->person_id);
                if ($payTypeFilter !== '' && $payTypeFilter !== 'all' && $struct->pay_type !== $payTypeFilter) {
                    continue;
                }

                $basicSalary = (float) $struct->basic_salary;
                $allowances  = (float) $struct->allowances;
                $deductions  = (float) $struct->deductions;
                $totalHours  = 0.0;

                if ($struct->pay_type === 'hourly' && $hasTimeclockTable) {
                    $clockBuilder = $this->db->table('timeclocks')
                        ->where($timeclockEmpCol, $emp->person_id)
                        ->where('clock_in >=', $periodStart . ' 00:00:00')
                        ->where('clock_in <=', $periodEnd . ' 23:59:59')
                        ->where('clock_out IS NOT NULL', null, false);

                    if ($hasTimeclockDel) {
                        $clockBuilder->where('deleted', 0);
                    }

                    foreach ($clockBuilder->get()->getResult() as $clock) {
                        $diff = strtotime((string) $clock->clock_out) - strtotime((string) $clock->clock_in);
                        if ($diff > 0) {
                            $totalHours += ($diff / 3600);
                        }
                    }
                    $basicSalary = round($totalHours * (float) $struct->hourly_rate, 2);
                }

                $netPay = max(0.0, ($basicSalary + $allowances) - $deductions);

                $itemData = [
                    'payroll_run_id' => $newRunId,
                    'employee_id'    => (int) $emp->person_id,
                    'pay_type'       => $struct->pay_type,
                    'total_hours'    => round($totalHours, 2),
                    'basic_salary'   => $basicSalary,
                    'allowances'     => $allowances,
                    'deductions'     => $deductions,
                    'net_pay'        => $netPay,
                    'status'         => 'draft',
                    'notes'          => '',
                ];
                $this->payrollItem->save_value($itemData);
            }

            $this->session->setFlashdata('success', lang('Payroll.successful_adding'));

            return redirect()->to("payroll/items/{$newRunId}");
        }

        $updateData = [
            'period_start' => $periodStart,
            'period_end'   => $periodEnd,
            'notes'        => $notes,
        ];
        $this->payrollRun->save_value($updateData, $runId);
        $this->session->setFlashdata('success', lang('Payroll.successful_updating'));

        return redirect()->to("payroll/items/{$runId}");
    }

    /**
     * @return array<string, mixed>|null
     */
    private function buildRunContext(int $runId, bool $requireExisting = false): ?array
    {
        $runRaw = $this->db->table('payroll_runs')->where('payroll_run_id', $runId)->get()->getRowArray();
        if ($requireExisting && ! $runRaw) {
            return null;
        }

        $items         = $this->workspace->getRunPayslips($runId);
        $sumBasic      = 0.0;
        $sumAllowances = 0.0;
        $sumDeductions = 0.0;
        $sumNet        = 0.0;

        foreach ($items as $item) {
            $sumBasic += (float) $item['basic_salary'];
            $sumAllowances += (float) $item['allowances'];
            $sumDeductions += (float) $item['deductions'];
            $sumNet += (float) $item['net_pay'];
        }

        $runNormalized = PayrollWorkspaceService::normalizeRunRow(array_merge($runRaw ?? [
            'payroll_run_id' => $runId,
            'period_start'   => date('Y-m-01'),
            'period_end'     => date('Y-m-t'),
            'status'         => 'draft',
        ], [
            'employees_count'  => count($items),
            'total_basic'      => $sumBasic,
            'total_allowances' => $sumAllowances,
            'total_deductions' => $sumDeductions,
            'total_net'        => $sumNet,
        ]));

        return [
            'run'            => (object) $runNormalized,
            'runData'        => $runNormalized,
            'items'          => $items,
            'sumBasic'       => round($sumBasic, 2),
            'sumAllowances'  => round($sumAllowances, 2),
            'sumDeductions'  => round($sumDeductions, 2),
            'sumGross'       => round($sumBasic + $sumAllowances, 2),
            'sumNet'         => round($sumNet, 2),
            'currencySymbol' => $this->currencySymbol(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildReportContext(): array
    {
        $runsData = $this->workspace->getRunsData('', '', 1, 200);
        $runs     = $runsData['all_runs'];

        $totalPaidNet    = 0.0;
        $totalPendingNet = 0.0;
        $totalEmployees  = 0;

        foreach ($runs as $run) {
            if ($run['status'] === 'paid') {
                $totalPaidNet += (float) $run['total_net'];
            } else {
                $totalPendingNet += (float) $run['total_net'];
            }
            $totalEmployees += (int) $run['employees_count'];
        }

        return [
            'runs'            => $runs,
            'counts'          => $runsData['counts'],
            'sumGross'        => $runsData['sumGross'],
            'sumNet'          => $runsData['sumNet'],
            'totalPaidNet'    => round($totalPaidNet, 2),
            'totalPendingNet' => round($totalPendingNet, 2),
            'totalEmployees'  => $totalEmployees,
            'currencySymbol'  => $this->currencySymbol(),
        ];
    }

    /**
     * @param array<string, mixed> $doc
     */
    private function streamEnterprisePdf(array $doc, string $fallbackName): ResponseInterface
    {
        helper('dompdf');
        $html     = view('partial/doc_templates/pdf_enterprise', ['doc' => $doc]);
        $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) (($doc['number'] ?? '') ?: $fallbackName)) . '.pdf';

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
            ->setBody((string) create_pdf($html));
    }

    public function getItems(int $runId): string
    {
        $ctx = $this->buildRunContext($runId) ?? [];

        return view('payroll/items', array_merge($ctx, [
            'success' => $this->session->getFlashdata('success'),
            'error'   => $this->session->getFlashdata('error'),
        ]));
    }

    public function getRunPrint(int $runId): RedirectResponse|string
    {
        $ctx = $this->buildRunContext($runId, true);
        if ($ctx === null) {
            $this->session->setFlashdata('error', 'Pay run not found.');

            return redirect()->to('payroll/runs');
        }

        return view('payroll/run_doc', array_merge($ctx, [
            'config' => config(OSPOS::class)->settings,
        ]));
    }

    public function getRunPdf(int $runId): ResponseInterface
    {
        $ctx = $this->buildRunContext($runId, true);
        if ($ctx === null) {
            $this->session->setFlashdata('error', 'Pay run not found.');

            return redirect()->to('payroll/runs');
        }

        $doc = EnterpriseDocumentBuilder::fromPayRun(
            $ctx['runData'],
            $ctx['items'],
            (float) $ctx['sumBasic'],
            (float) $ctx['sumAllowances'],
            (float) $ctx['sumDeductions'],
            (float) $ctx['sumNet'],
            config(OSPOS::class)->settings,
        );

        return $this->streamEnterprisePdf($doc, 'pay-run-' . $runId);
    }

    public function getNewPayslip(): string
    {
        $orgId = TenantContext::getOrganizationId();
        $runs  = $this->workspace->getRunsData('draft', '', 1, 50)['runs'];

        return view('payroll/payslip', [
            'isNew' => true,
            'item'  => (object) [
                'payroll_item_id' => NEW_ENTRY,
                'payroll_run_id'  => 0,
                'employee_id'     => 0,
                'first_name'      => '',
                'last_name'       => '',
                'username'        => '',
                'email'           => '',
                'phone_number'    => '',
                'period_start'    => date('Y-m-01'),
                'period_end'      => date('Y-m-t'),
                'pay_type'        => 'monthly',
                'total_hours'     => 0.0,
                'basic_salary'    => 0.0,
                'allowances'      => 0.0,
                'deductions'      => 0.0,
                'net_pay'         => 0.0,
                'status'          => 'draft',
                'paid_date'       => '',
                'notes'           => '',
            ],
            'slip'           => null,
            'employees'      => $this->workspace->getSalaryStructuresList($orgId),
            'draftRuns'      => $runs,
            'currencySymbol' => $this->currencySymbol(),
            'success'        => $this->session->getFlashdata('success'),
            'error'          => $this->session->getFlashdata('error'),
        ]);
    }

    public function postSavePayslip(): RedirectResponse
    {
        $employeeId  = (int) $this->request->getPost('employee_id');
        $runId       = (int) $this->request->getPost('payroll_run_id');
        $periodStart = trim((string) ($this->request->getPost('period_start', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? date('Y-m-01')));
        $periodEnd   = trim((string) ($this->request->getPost('period_end', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? date('Y-m-t')));
        $notes       = trim((string) ($this->request->getPost('notes', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''));

        if ($employeeId <= 0) {
            $this->session->setFlashdata('error', 'Please select an employee for the payslip.');

            return redirect()->to('payroll/payslip/new');
        }

        $struct      = $this->salaryStructure->get_info($employeeId);
        $basicInput  = $this->request->getPost('basic_salary');
        $allowInput  = $this->request->getPost('allowances');
        $deductInput = $this->request->getPost('deductions');
        $hoursInput  = $this->request->getPost('total_hours');

        $totalHours  = ($hoursInput !== null && $hoursInput !== '') ? max(0.0, (float) $hoursInput) : ($struct->pay_type === 'hourly' ? 160.0 : 0.0);
        $basicSalary = ($basicInput !== null && $basicInput !== '')
            ? max(0.0, (float) $basicInput)
            : ($struct->pay_type === 'hourly' ? round($totalHours * (float) $struct->hourly_rate, 2) : (float) $struct->basic_salary);
        $allowances = ($allowInput !== null && $allowInput !== '') ? max(0.0, (float) $allowInput) : (float) $struct->allowances;
        $deductions = ($deductInput !== null && $deductInput !== '') ? max(0.0, (float) $deductInput) : (float) $struct->deductions;
        $netPay     = round(max(0.0, ($basicSalary + $allowances) - $deductions), 2);

        if ($runId <= 0) {
            $empInfo = $this->employee->get_info($employeeId);
            $empName = trim(($empInfo->first_name ?? '') . ' ' . ($empInfo->last_name ?? ''));
            $runData = [
                'period_start' => $periodStart ?: date('Y-m-01'),
                'period_end'   => $periodEnd ?: date('Y-m-t'),
                'status'       => 'draft',
                'created_by'   => session('person_id') ?? 1,
                'created_at'   => date('Y-m-d H:i:s'),
                'notes'        => 'Off-cycle payslip' . ($empName !== '' ? ' · ' . $empName : ''),
            ];
            $this->payrollRun->save_value($runData);
            $runId = (int) $runData['payroll_run_id'];
        }

        $itemData = [
            'payroll_run_id' => $runId,
            'employee_id'    => $employeeId,
            'pay_type'       => $struct->pay_type ?? 'monthly',
            'total_hours'    => round($totalHours, 2),
            'basic_salary'   => round($basicSalary, 2),
            'allowances'     => round($allowances, 2),
            'deductions'     => round($deductions, 2),
            'net_pay'        => $netPay,
            'status'         => 'draft',
            'notes'          => $notes,
        ];
        $this->payrollItem->save_value($itemData);
        $newItemId = (int) ($itemData['payroll_item_id'] ?? 0);
        $this->session->setFlashdata('success', 'Payslip created and computed.');

        return redirect()->to($newItemId > 0 ? "payroll/payslip/{$newItemId}" : 'payroll/payslips');
    }

    public function postSaveItem(int $itemId): RedirectResponse
    {
        $item = $this->payrollItem->get_info($itemId);
        if ((int) ($item->payroll_item_id ?? 0) <= 0) {
            $this->session->setFlashdata('error', 'Payslip not found.');

            return redirect()->to('payroll/payslips');
        }

        if (($item->status ?? 'draft') !== 'draft') {
            $this->session->setFlashdata('error', 'Validated or paid payslips cannot be modified.');

            return redirect()->to("payroll/payslip/{$itemId}");
        }

        $basicSalary = max(0.0, (float) $this->request->getPost('basic_salary'));
        $allowances  = max(0.0, (float) $this->request->getPost('allowances'));
        $deductions  = max(0.0, (float) $this->request->getPost('deductions'));
        $totalHours  = max(0.0, (float) $this->request->getPost('total_hours'));
        $notes       = trim((string) ($this->request->getPost('notes', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''));
        $netPay      = round(max(0.0, ($basicSalary + $allowances) - $deductions), 2);

        $updateData = [
            'total_hours'  => round($totalHours, 2),
            'basic_salary' => round($basicSalary, 2),
            'allowances'   => round($allowances, 2),
            'deductions'   => round($deductions, 2),
            'net_pay'      => $netPay,
            'notes'        => $notes,
        ];
        $this->payrollItem->save_value($updateData, $itemId);
        $this->session->setFlashdata('success', 'Payslip computation updated.');

        return redirect()->to("payroll/payslip/{$itemId}");
    }

    public function postApprove(int $runId): ResponseInterface
    {
        $data = ['status' => 'approved'];
        if ($this->db->fieldExists('approved_at', 'payroll_runs')) {
            $data['approved_at'] = date('Y-m-d H:i:s');
        }

        $this->db->transStart();
        $updated = $this->db->table('payroll_runs')
            ->where('payroll_run_id', $runId)
            ->where('status', 'draft')
            ->update($data);
        $changed = $updated && $this->db->affectedRows() === 1;
        if ($changed) {
            $this->db->table('payroll_items')->where('payroll_run_id', $runId)->update(['status' => 'approved']);
        }
        $committed = $this->db->transComplete();

        if (! $committed || ! $changed) {
            return $this->response->setJSON(['success' => false, 'message' => 'Run cannot be approved']);
        }

        return $this->response->setJSON(['success' => true, 'message' => lang('Payroll.successful_updating')]);
    }

    public function postPay(int $runId): ResponseInterface
    {
        $run  = $this->payrollRun->get_info($runId);
        $data = ['status' => 'paid'];
        if ($this->db->fieldExists('paid_at', 'payroll_runs')) {
            $data['paid_at'] = date('Y-m-d H:i:s');
        }

        $this->db->transStart();
        $updated = $this->db->table('payroll_runs')
            ->where('payroll_run_id', $runId)
            ->where('organization_id', TenantContext::getOrganizationId())
            ->where('status', 'approved')
            ->update($data);
        $changed = $updated && $this->db->affectedRows() === 1;
        if ($changed) {
            $itemData = ['status' => 'paid'];
            if ($this->db->fieldExists('paid_date', 'payroll_items')) {
                $itemData['paid_date'] = date('Y-m-d');
            }
            $this->db->table('payroll_items')->where('payroll_run_id', $runId)->update($itemData);

            $totalNet = $this->db->table('payroll_items')
                ->selectSum('net_pay', 'total')
                ->where('payroll_run_id', $runId)
                ->where('deleted', 0)
                ->get()
                ->getRow()->total ?? 0;

            if ($totalNet > 0) {
                $cat   = $this->db->table('expense_categories')->like('category_name', 'Payroll')->orLike('category_name', 'Wages')->get()->getRow();
                $catId = $cat->expense_category_id ?? 1;

                $actorId     = (int) (session('person_id') ?? 1);
                $periodLabel = "{$run->period_start} to {$run->period_end}";
                $expenseData = [
                    'date'                => date('Y-m-d H:i:s'),
                    'amount'              => $totalNet,
                    'payment_type'        => 'Cash',
                    'expense_category_id' => $catId,
                    'description'         => "Payroll Run #{$runId} ({$periodLabel})",
                    'employee_id'         => $actorId,
                    'deleted'             => 0,
                    '__skip_gl'           => true,
                ];
                $changed = $this->expense->save_value($expenseData);
                if ($changed) {
                    $postingService = new AccountingPostingService($this->db);
                    $journalId      = $postingService->postPayrollRun($runId, (float) $totalNet, $actorId, $periodLabel);
                    if ($postingService->isLedgerReady() && $journalId < 0) {
                        $this->db->transRollback();

                        return $this->response->setJSON([
                            'success' => false,
                            'message' => $postingService->getLastError() ?? 'Payroll GL posting failed.',
                        ]);
                    }
                } else {
                    $this->db->transRollback();

                    return $this->response->setJSON(['success' => false, 'message' => 'Payroll expense could not be saved.']);
                }
            }
        }
        $committed = $this->db->transComplete();

        if (! $committed || ! $changed) {
            return $this->response->setJSON(['success' => false, 'message' => 'Run cannot be marked as paid']);
        }

        return $this->response->setJSON(['success' => true, 'message' => lang('Payroll.successful_updating')]);
    }

    public function getPayslip(int $itemId): string
    {
        $item = $this->payrollItem->get_info($itemId);
        $slip = PayrollWorkspaceService::normalizePayslipRow((array) $item);

        return view('payroll/payslip', [
            'isNew'          => false,
            'item'           => $item,
            'slip'           => $slip,
            'employees'      => [],
            'draftRuns'      => [],
            'currencySymbol' => $this->currencySymbol(),
            'success'        => $this->session->getFlashdata('success'),
            'error'          => $this->session->getFlashdata('error'),
        ]);
    }

    public function getPayslipPrint(int $itemId): RedirectResponse|string
    {
        $item = $this->payrollItem->get_info($itemId);
        if ((int) ($item->payroll_item_id ?? 0) <= 0) {
            $this->session->setFlashdata('error', 'Payslip not found.');

            return redirect()->to('payroll/payslips');
        }

        $slip = PayrollWorkspaceService::normalizePayslipRow((array) $item);

        return view('payroll/payslip_doc', [
            'item'   => $item,
            'slip'   => $slip,
            'config' => config(OSPOS::class)->settings,
        ]);
    }

    public function getPayslipPdf(int $itemId): ResponseInterface
    {
        $item = $this->payrollItem->get_info($itemId);
        if ((int) ($item->payroll_item_id ?? 0) <= 0) {
            $this->session->setFlashdata('error', 'Payslip not found.');

            return redirect()->to('payroll/payslips');
        }

        $slip = PayrollWorkspaceService::normalizePayslipRow((array) $item);
        $doc  = EnterpriseDocumentBuilder::fromPayslip($item, $slip, config(OSPOS::class)->settings);

        return $this->streamEnterprisePdf($doc, 'payslip-' . $itemId);
    }

    public function postDelete(): ResponseInterface
    {
        $rawIds = $this->request->getPost('ids');
        $ids    = is_array($rawIds) ? $rawIds : explode(',', (string) $rawIds);
        $ids    = array_values(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0));

        if ($ids !== [] && $this->payrollRun->delete_list($ids)) {
            return $this->response->setJSON(['success' => true, 'message' => lang('Payroll.successful_deleted')]);
        }

        return $this->response->setJSON(['success' => false, 'message' => 'Could not delete']);
    }

    public function getReport(): string
    {
        return view('payroll/report', $this->buildReportContext());
    }

    public function getReportPrint(): string
    {
        return view('payroll/report_doc', array_merge($this->buildReportContext(), [
            'config' => config(OSPOS::class)->settings,
        ]));
    }

    public function getReportPdf(): ResponseInterface
    {
        $ctx = $this->buildReportContext();
        $doc = EnterpriseDocumentBuilder::fromPayrollReport(
            $ctx['runs'],
            $ctx['counts'],
            (float) $ctx['totalPaidNet'],
            (float) $ctx['totalPendingNet'],
            (float) $ctx['sumGross'],
            (float) $ctx['sumNet'],
            config(OSPOS::class)->settings,
        );

        return $this->streamEnterprisePdf($doc, 'payroll-summary');
    }

    public function getCompliance(): string
    {
        $organizationId = TenantContext::getOrganizationId();
        $rows           = [];
        if ($this->db->tableExists('payroll_compliance_settings')) {
            if ($this->db->table('payroll_compliance_settings')->where('organization_id', $organizationId)->countAllResults() === 0) {
                $now = date('Y-m-d H:i:s');
                $this->db->table('payroll_compliance_settings')->insertBatch([
                    ['organization_id' => $organizationId, 'code' => 'SDL', 'name' => 'Skills & Development Levy (SDL)', 'employee_rate_pct' => 0, 'employer_rate_pct' => 3.5, 'is_active' => 1, 'notes' => 'Employer statutory levy', 'updated_at' => $now],
                    ['organization_id' => $organizationId, 'code' => 'WCF', 'name' => 'Workers Compensation Fund (WCF)', 'employee_rate_pct' => 0, 'employer_rate_pct' => 0.5, 'is_active' => 1, 'notes' => 'Employer statutory contribution', 'updated_at' => $now],
                    ['organization_id' => $organizationId, 'code' => 'NSSF', 'name' => 'National Social Security Fund (NSSF)', 'employee_rate_pct' => 10, 'employer_rate_pct' => 10, 'is_active' => 1, 'notes' => 'Social security fund', 'updated_at' => $now],
                ]);
            }
            $rows = $this->db->table('payroll_compliance_settings')->where('organization_id', $organizationId)->orderBy('code', 'ASC')->get()->getResultArray();
        }

        return view('payroll/compliance', [
            'section'        => 'compliance',
            'rows'           => $rows,
            'currencySymbol' => $this->currencySymbol(),
            'success'        => $this->session->getFlashdata('success'),
            'error'          => $this->session->getFlashdata('error'),
        ]);
    }

    public function postSaveCompliance(): RedirectResponse
    {
        if (! $this->db->tableExists('payroll_compliance_settings')) {
            $this->session->setFlashdata('error', 'Apply the Payroll Compliance migration before saving compliance settings.');

            return redirect()->to('payroll/compliance');
        }

        $this->db->table('payroll_compliance_settings')->insert([
            'organization_id'   => TenantContext::getOrganizationId(),
            'code'              => strtoupper(trim((string) $this->request->getPost('code', FILTER_SANITIZE_FULL_SPECIAL_CHARS))),
            'name'              => trim((string) $this->request->getPost('name', FILTER_SANITIZE_FULL_SPECIAL_CHARS)),
            'employee_rate_pct' => max(0.0, (float) $this->request->getPost('employee_rate_pct')),
            'employer_rate_pct' => max(0.0, (float) $this->request->getPost('employer_rate_pct')),
            'is_active'         => 1,
            'notes'             => trim((string) $this->request->getPost('notes', FILTER_SANITIZE_FULL_SPECIAL_CHARS)) ?: null,
            'updated_at'        => date('Y-m-d H:i:s'),
        ]);
        $this->session->setFlashdata('success', 'Compliance setting saved.');

        return redirect()->to('payroll/compliance');
    }

    public function getPaye(): string
    {
        $organizationId = TenantContext::getOrganizationId();
        $rows           = [];
        if ($this->db->tableExists('payroll_paye_brackets')) {
            if ($this->db->table('payroll_paye_brackets')->where('organization_id', $organizationId)->countAllResults() === 0) {
                $this->db->table('payroll_paye_brackets')->insertBatch([
                    ['organization_id' => $organizationId, 'min_income' => 0, 'max_income' => 270000, 'fixed_amount' => 0, 'rate_pct' => 0, 'is_active' => 1],
                    ['organization_id' => $organizationId, 'min_income' => 270001, 'max_income' => 520000, 'fixed_amount' => 0, 'rate_pct' => 8, 'is_active' => 1],
                    ['organization_id' => $organizationId, 'min_income' => 520001, 'max_income' => 760000, 'fixed_amount' => 20000, 'rate_pct' => 20, 'is_active' => 1],
                    ['organization_id' => $organizationId, 'min_income' => 760001, 'max_income' => 1000000, 'fixed_amount' => 68000, 'rate_pct' => 25, 'is_active' => 1],
                    ['organization_id' => $organizationId, 'min_income' => 1000001, 'max_income' => null, 'fixed_amount' => 128000, 'rate_pct' => 30, 'is_active' => 1],
                ]);
            }
            $rows = $this->db->table('payroll_paye_brackets')->where('organization_id', $organizationId)->orderBy('min_income', 'ASC')->get()->getResultArray();
        }

        return view('payroll/compliance', [
            'section'        => 'paye',
            'rows'           => $rows,
            'currencySymbol' => $this->currencySymbol(),
            'success'        => $this->session->getFlashdata('success'),
            'error'          => $this->session->getFlashdata('error'),
        ]);
    }

    public function postSavePaye(): RedirectResponse
    {
        $organizationId = TenantContext::getOrganizationId();
        if (! $this->db->tableExists('payroll_paye_brackets')) {
            $this->session->setFlashdata('error', 'Apply the Payroll Compliance migration before saving PAYE brackets.');

            return redirect()->to('payroll/paye');
        }

        $maxRaw = $this->request->getPost('max_income');
        $this->db->table('payroll_paye_brackets')->insert([
            'organization_id' => $organizationId,
            'min_income'      => max(0.0, (float) $this->request->getPost('min_income')),
            'max_income'      => ($maxRaw !== null && $maxRaw !== '') ? max(0.0, (float) $maxRaw) : null,
            'fixed_amount'    => max(0.0, (float) $this->request->getPost('fixed_amount')),
            'rate_pct'        => max(0.0, (float) $this->request->getPost('rate_pct')),
            'is_active'       => 1,
        ]);
        $this->session->setFlashdata('success', 'PAYE bracket saved.');

        return redirect()->to('payroll/paye');
    }

    public function getHealthInsurance(): string
    {
        $organizationId = TenantContext::getOrganizationId();
        $rows           = [];
        if ($this->db->tableExists('payroll_health_schemes')) {
            if ($this->db->table('payroll_health_schemes')->where('organization_id', $organizationId)->countAllResults() === 0) {
                $this->db->table('payroll_health_schemes')->insert([
                    'organization_id'   => $organizationId,
                    'scheme_name'       => 'NHIF (National Health Insurance Fund)',
                    'employee_rate_pct' => 3.0,
                    'employer_rate_pct' => 3.0,
                    'fixed_amount'      => 0,
                    'is_active'         => 1,
                ]);
            }
            $rows = $this->db->table('payroll_health_schemes')->where('organization_id', $organizationId)->orderBy('scheme_name', 'ASC')->get()->getResultArray();
        }

        return view('payroll/compliance', [
            'section'        => 'health',
            'rows'           => $rows,
            'currencySymbol' => $this->currencySymbol(),
            'success'        => $this->session->getFlashdata('success'),
            'error'          => $this->session->getFlashdata('error'),
        ]);
    }

    public function postSaveHealthScheme(): RedirectResponse
    {
        $organizationId = TenantContext::getOrganizationId();
        if (! $this->db->tableExists('payroll_health_schemes')) {
            $this->session->setFlashdata('error', 'Apply the Payroll Compliance migration before saving health insurance schemes.');

            return redirect()->to('payroll/healthInsurance');
        }

        $this->db->table('payroll_health_schemes')->insert([
            'organization_id'   => $organizationId,
            'scheme_name'       => trim((string) $this->request->getPost('scheme_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS)),
            'employee_rate_pct' => max(0.0, (float) $this->request->getPost('employee_rate_pct')),
            'employer_rate_pct' => max(0.0, (float) $this->request->getPost('employer_rate_pct')),
            'fixed_amount'      => max(0.0, (float) $this->request->getPost('fixed_amount')),
            'is_active'         => 1,
        ]);
        $this->session->setFlashdata('success', 'Health insurance scheme saved.');

        return redirect()->to('payroll/healthInsurance');
    }

    public function getReturns(): string
    {
        $rows = $this->db->tableExists('payroll_statutory_returns')
            ? $this->db->table('payroll_statutory_returns')->where('organization_id', TenantContext::getOrganizationId())->orderBy('return_id', 'DESC')->get()->getResultArray()
            : [];

        return view('payroll/compliance', [
            'section'        => 'returns',
            'rows'           => $rows,
            'currencySymbol' => $this->currencySymbol(),
            'success'        => $this->session->getFlashdata('success'),
            'error'          => $this->session->getFlashdata('error'),
        ]);
    }

    public function postSaveReturn(): RedirectResponse
    {
        if (! $this->db->tableExists('payroll_statutory_returns')) {
            $this->session->setFlashdata('error', 'Apply the Payroll Compliance migration before saving payroll returns.');

            return redirect()->to('payroll/returns');
        }

        $this->db->table('payroll_statutory_returns')->insert([
            'organization_id' => TenantContext::getOrganizationId(),
            'return_type'     => (string) ($this->request->getPost('return_type') ?: 'PAYE'),
            'pay_period'      => (string) ($this->request->getPost('pay_period') ?: date('Y-m')),
            'total_amount'    => max(0.0, (float) $this->request->getPost('total_amount')),
            'reference_no'    => trim((string) $this->request->getPost('reference_no', FILTER_SANITIZE_FULL_SPECIAL_CHARS)) ?: null,
            'status'          => 'draft',
            'created_at'      => date('Y-m-d H:i:s'),
        ]);
        $this->session->setFlashdata('success', 'Payroll return saved.');

        return redirect()->to('payroll/returns');
    }

    public function postFileReturn(): RedirectResponse
    {
        $id = (int) $this->request->getPost('return_id');
        if ($id > 0 && $this->db->tableExists('payroll_statutory_returns')) {
            $this->db->table('payroll_statutory_returns')->where('return_id', $id)->where('organization_id', TenantContext::getOrganizationId())->update([
                'status'   => 'filed',
                'filed_at' => date('Y-m-d H:i:s'),
            ]);
            if ($this->db->affectedRows() > 0) {
                $this->session->setFlashdata('success', 'Statutory return marked as filed.');
            }
        }

        return redirect()->to('payroll/returns');
    }

    public function getAccountingSettings(): string
    {
        $rows = $this->db->tableExists('accounting_resource_settings')
            ? $this->db->table('accounting_resource_settings')
                ->where('organization_id', TenantContext::getOrganizationId())
                ->groupStart()
                ->like('resource_key', 'payroll')
                ->orLike('resource_key', 'tax')
                ->groupEnd()
                ->get()
                ->getResultArray()
            : [];
        $coa = $this->db->tableExists('chart_of_accounts')
            ? $this->db->table('chart_of_accounts')->orderBy('account_code', 'ASC')->get()->getResultArray()
            : [];

        return view('payroll/compliance', [
            'section'        => 'accounting',
            'rows'           => $rows,
            'coa_accounts'   => $coa,
            'currencySymbol' => $this->currencySymbol(),
            'success'        => $this->session->getFlashdata('success'),
            'error'          => $this->session->getFlashdata('error'),
        ]);
    }

    public function postSaveAccountingSetting(): RedirectResponse
    {
        $settingId = (int) $this->request->getPost('setting_id');
        if ($settingId > 0 && $this->db->tableExists('accounting_resource_settings')) {
            $defId = (int) $this->request->getPost('default_account_id');
            $this->db->table('accounting_resource_settings')
                ->where('setting_id', $settingId)
                ->where('organization_id', TenantContext::getOrganizationId())
                ->update([
                    'default_account_id' => $defId > 0 ? $defId : null,
                    'updated_at'         => date('Y-m-d H:i:s'),
                ]);
            $this->session->setFlashdata('success', 'Payroll GL account mapping saved.');
        }

        return redirect()->to('payroll/accountingSettings');
    }
}
