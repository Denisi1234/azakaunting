<?php

namespace App\Controllers;

use App\Libraries\AccountingPostingService;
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

class Payroll extends Secure_Controller
{
    private BaseConnection $db;
    private Payroll_run $payrollRun;
    private Payroll_item $payrollItem;
    private Salary_structure $salaryStructure;
    private Expense $expense;
    private Expense_category $expenseCategory;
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
    }

    public function getIndex(): string
    {
        $data['table_headers']   = get_payroll_manage_table_headers();
        $data['controller_name'] = 'payroll';

        return view('payroll/manage', $data);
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
        $data['run_info'] = $this->payrollRun->get_info($runId);

        return view('payroll/form', $data);
    }

    public function postSave(int $runId = NEW_ENTRY): RedirectResponse
    {
        $periodStart = $this->request->getPost('period_start', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $periodEnd   = $this->request->getPost('period_end', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $notes       = $this->request->getPost('notes', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

        $runData = [
            'period_start' => $periodStart,
            'period_end'   => $periodEnd,
            'notes'        => $notes,
            'created_by'   => session('person_id') ?? 1,
            'created_at'   => date('Y-m-d H:i:s'),
        ];

        if ($runId === NEW_ENTRY) {
            $runData['status'] = 'draft';
            $this->payrollRun->save_value($runData);
            $newRunId = $runData['payroll_run_id'];

            // Auto-populate payslips from salary structures
            $employees = $this->employee->get_all()->getResult();

            foreach ($employees as $emp) {
                if ($emp->deleted) {
                    continue;
                }

                $struct      = $this->salaryStructure->get_info($emp->person_id);
                $basicSalary = (float) $struct->basic_salary;
                $allowances  = (float) $struct->allowances;
                $deductions  = (float) $struct->deductions;
                $totalHours  = 0.0;

                if ($struct->pay_type === 'hourly') {
                    // Pull approved worked hours from timeclocks if available
                    $clockRows = $this->db->table('timeclocks')
                        ->where('employee_id', $emp->person_id)
                        ->where('clock_in >=', $periodStart . ' 00:00:00')
                        ->where('clock_in <=', $periodEnd . ' 23:59:59')
                        ->where('clock_out IS NOT NULL')
                        ->get()
                        ->getResult();

                    foreach ($clockRows as $clock) {
                        $diff = strtotime($clock->clock_out) - strtotime($clock->clock_in);
                        if ($diff > 0) {
                            $totalHours += ($diff / 3600);
                        }
                    }
                    $basicSalary = round($totalHours * (float) $struct->hourly_rate, 2);
                }

                $netPay = max(0, ($basicSalary + $allowances) - $deductions);

                $itemData = [
                    'payroll_run_id' => $newRunId,
                    'employee_id'    => $emp->person_id,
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

            return redirect()->to("payroll/items/{$newRunId}");
        }

        $this->payrollRun->save_value($runData, $runId);

        return redirect()->to('payroll');
    }

    public function getItems(int $runId): string
    {
        $data['run']   = $this->payrollRun->get_info($runId);
        $data['items'] = $this->payrollItem->get_by_run($runId)->getResult();

        return view('payroll/items', $data);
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
            ->whereIn('status', ['approved', 'draft'])
            ->update($data);
        $changed = $updated && $this->db->affectedRows() === 1;
        if ($changed) {
            $itemData = ['status' => 'paid'];
            if ($this->db->fieldExists('paid_date', 'payroll_items')) {
                $itemData['paid_date'] = date('Y-m-d');
            }
            $this->db->table('payroll_items')->where('payroll_run_id', $runId)->update($itemData);

            // Auto-post total payroll to Expenses under 'Salaries & Wages'
            $totalNet = $this->db->table('payroll_items')
                ->selectSum('net_pay', 'total')
                ->where('payroll_run_id', $runId)
                ->where('deleted', 0)
                ->get()
                ->getRow()->total ?? 0;

            if ($totalNet > 0) {
                // Ensure Wages category exists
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
                    (new AccountingPostingService($this->db))->postPayrollRun($runId, (float) $totalNet, $actorId, $periodLabel);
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
        $data['item'] = $this->payrollItem->get_info($itemId);

        return view('payroll/payslip', $data);
    }

    public function postDelete(): ResponseInterface
    {
        $ids = $this->request->getPost('ids', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        if (! empty($ids) && $this->payrollRun->delete_list($ids)) {
            return $this->response->setJSON(['success' => true, 'message' => lang('Payroll.successful_deleted')]);
        }

        return $this->response->setJSON(['success' => false, 'message' => 'Could not delete']);
    }

    public function getReport(): string
    {
        $runs    = $this->payrollRun->orderBy('payroll_run_id', 'desc')->get()->getResult();
        $summary = [];

        foreach ($runs as $r) {
            $stats = $this->db->table('payroll_items')
                ->selectCount('payroll_item_id', 'emp_count')
                ->selectSum('net_pay', 'total_net')
                ->where('payroll_run_id', $r->payroll_run_id)
                ->where('deleted', 0)
                ->get()
                ->getRow();

            $summary[] = [
                'run'       => $r,
                'count'     => (int) ($stats->emp_count ?? 0),
                'total_net' => to_currency((float) ($stats->total_net ?? 0)),
            ];
        }

        $data['summary'] = $summary;

        return view('payroll/report', $data);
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
            'section' => 'compliance',
            'rows'    => $rows,
            'success' => $this->session->getFlashdata('success'),
            'error'   => $this->session->getFlashdata('error'),
        ]);
    }

    public function postSaveCompliance()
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
            'section' => 'paye',
            'rows'    => $rows,
            'success' => $this->session->getFlashdata('success'),
            'error'   => $this->session->getFlashdata('error'),
        ]);
    }

    public function postSavePaye()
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
            'section' => 'health',
            'rows'    => $rows,
            'success' => $this->session->getFlashdata('success'),
            'error'   => $this->session->getFlashdata('error'),
        ]);
    }

    public function postSaveHealthScheme()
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
            'section' => 'returns',
            'rows'    => $rows,
            'success' => $this->session->getFlashdata('success'),
            'error'   => $this->session->getFlashdata('error'),
        ]);
    }

    public function postSaveReturn()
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

    public function postFileReturn()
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
            'section'      => 'accounting',
            'rows'         => $rows,
            'coa_accounts' => $coa,
            'success'      => $this->session->getFlashdata('success'),
            'error'        => $this->session->getFlashdata('error'),
        ]);
    }
}
