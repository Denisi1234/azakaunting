<?php

namespace App\Controllers;

use App\Libraries\PayrollWorkspaceService;
use App\Libraries\TenantContext;
use App\Models\Employee;
use App\Models\Salary_structure;
use CodeIgniter\HTTP\RedirectResponse;
use Config\OSPOS;

class Salary_structures extends Secure_Controller
{
    private Salary_structure $salaryStructure;
    private PayrollWorkspaceService $workspace;
    protected Employee $employee;

    public function __construct()
    {
        parent::__construct('payroll');

        $this->salaryStructure = model(Salary_structure::class);
        $this->employee        = model(Employee::class);
        $this->workspace       = new PayrollWorkspaceService();
    }

    public function getIndex(): string
    {
        $orgId      = TenantContext::getOrganizationId();
        $structures = $this->workspace->getSalaryStructuresList($orgId);
        $settings   = config(OSPOS::class)->settings;

        return view('payroll/salary_structures', [
            'structures'     => $structures,
            'currencySymbol' => trim((string) ($settings['currency_symbol'] ?? '')),
            'success'        => $this->session->getFlashdata('success'),
            'error'          => $this->session->getFlashdata('error'),
        ]);
    }

    public function getView(int $employeeId = NEW_ENTRY): string
    {
        $emp      = $this->employee->get_info($employeeId);
        $settings = config(OSPOS::class)->settings;
        $empName  = $emp ? trim(($emp->first_name ?? '') . ' ' . ($emp->last_name ?? '')) : '';

        return view('payroll/salary_structure_form', [
            'employee_id'    => $employeeId,
            'employee'       => $emp,
            'structure'      => $this->salaryStructure->get_info($employeeId),
            'employee_name'  => $empName !== '' ? $empName : ($emp->username ?? 'Employee'),
            'currencySymbol' => trim((string) ($settings['currency_symbol'] ?? '')),
        ]);
    }

    public function postSave(int $employeeId = NEW_ENTRY): RedirectResponse
    {
        $data = [
            'employee_id'  => $employeeId,
            'pay_type'     => $this->request->getPost('pay_type', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? 'monthly',
            'basic_salary' => parse_decimals($this->request->getPost('basic_salary')),
            'hourly_rate'  => parse_decimals($this->request->getPost('hourly_rate')),
            'allowances'   => parse_decimals($this->request->getPost('allowances')),
            'deductions'   => parse_decimals($this->request->getPost('deductions')),
            'notes'        => $this->request->getPost('notes', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
        ];

        $this->salaryStructure->save_value($data);
        $this->session->setFlashdata('success', 'Employee salary structure updated.');

        return redirect()->to('payroll/salaryStructures');
    }
}
