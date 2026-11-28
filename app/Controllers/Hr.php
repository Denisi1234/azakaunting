<?php

namespace App\Controllers;

use App\Libraries\TenantContext;
use CodeIgniter\HTTP\RedirectResponse;
use Config\Database;

class Hr extends Secure_Controller
{
    public function __construct()
    {
        parent::__construct('employees');
    }

    private function orgId(): int
    {
        return TenantContext::getOrganizationId();
    }

    private function employeesList($db): array
    {
        return $db->table('employees AS e')
            ->select('e.person_id, CONCAT(p.first_name, " ", p.last_name) AS full_name')
            ->join('people AS p', 'p.person_id = e.person_id', 'inner')
            ->where('e.deleted', 0)
            ->orderBy('p.first_name', 'ASC')
            ->get()
            ->getResultArray();
    }

    private function renderHr(string $section, array $extra = []): string
    {
        $db = Database::connect();

        return view('hr/index', array_merge([
            'section'   => $section,
            'employees' => $this->employeesList($db),
            'success'   => $this->session->getFlashdata('success'),
            'error'     => $this->session->getFlashdata('error'),
        ], $extra));
    }

    public function getIndex(): string
    {
        return $this->getAllowances();
    }

    public function getAllowances(): string
    {
        $db   = Database::connect();
        $rows = $db->tableExists('hr_allowances')
            ? $db->table('hr_allowances AS a')
                ->select('a.*, CONCAT(p.first_name, " ", p.last_name) AS employee_name')
                ->join('people AS p', 'p.person_id = a.employee_id', 'left')
                ->where('a.organization_id', $this->orgId())
                ->orderBy('a.allowance_id', 'DESC')
                ->get()
                ->getResultArray()
            : [];

        return $this->renderHr('allowances', ['rows' => $rows]);
    }

    public function postSaveAllowance(): RedirectResponse
    {
        Database::connect()->table('hr_allowances')->insert([
            'organization_id' => $this->orgId(),
            'employee_id'     => (int) $this->request->getPost('employee_id'),
            'allowance_type'  => trim((string) $this->request->getPost('allowance_type', FILTER_SANITIZE_FULL_SPECIAL_CHARS)),
            'amount'          => max(0.0, (float) $this->request->getPost('amount')),
            'frequency'       => (string) ($this->request->getPost('frequency') ?: 'monthly'),
            'effective_date'  => $this->request->getPost('effective_date') ?: date('Y-m-d'),
            'status'          => 'active',
            'notes'           => trim((string) $this->request->getPost('notes', FILTER_SANITIZE_FULL_SPECIAL_CHARS)) ?: null,
            'created_at'      => date('Y-m-d H:i:s'),
        ]);
        $this->session->setFlashdata('success', 'Allowance saved.');

        return redirect()->to('hr/allowances');
    }

    public function getDeductions(): string
    {
        $db   = Database::connect();
        $rows = $db->tableExists('hr_deductions')
            ? $db->table('hr_deductions AS d')
                ->select('d.*, CONCAT(p.first_name, " ", p.last_name) AS employee_name')
                ->join('people AS p', 'p.person_id = d.employee_id', 'left')
                ->where('d.organization_id', $this->orgId())
                ->orderBy('d.deduction_id', 'DESC')
                ->get()
                ->getResultArray()
            : [];

        return $this->renderHr('deductions', ['rows' => $rows]);
    }

    public function postSaveDeduction(): RedirectResponse
    {
        Database::connect()->table('hr_deductions')->insert([
            'organization_id' => $this->orgId(),
            'employee_id'     => (int) $this->request->getPost('employee_id'),
            'deduction_type'  => trim((string) $this->request->getPost('deduction_type', FILTER_SANITIZE_FULL_SPECIAL_CHARS)),
            'amount'          => max(0.0, (float) $this->request->getPost('amount')),
            'frequency'       => (string) ($this->request->getPost('frequency') ?: 'monthly'),
            'effective_date'  => $this->request->getPost('effective_date') ?: date('Y-m-d'),
            'status'          => 'active',
            'notes'           => trim((string) $this->request->getPost('notes', FILTER_SANITIZE_FULL_SPECIAL_CHARS)) ?: null,
            'created_at'      => date('Y-m-d H:i:s'),
        ]);
        $this->session->setFlashdata('success', 'Deduction saved.');

        return redirect()->to('hr/deductions');
    }

    public function getLoans(): string
    {
        $db   = Database::connect();
        $rows = $db->tableExists('hr_loans')
            ? $db->table('hr_loans AS l')
                ->select('l.*, CONCAT(p.first_name, " ", p.last_name) AS employee_name')
                ->join('people AS p', 'p.person_id = l.employee_id', 'left')
                ->where('l.organization_id', $this->orgId())
                ->orderBy('l.loan_id', 'DESC')
                ->get()
                ->getResultArray()
            : [];

        return $this->renderHr('loans', ['rows' => $rows]);
    }

    public function postSaveLoan(): RedirectResponse
    {
        $principal = max(0.0, (float) $this->request->getPost('principal_amount'));
        Database::connect()->table('hr_loans')->insert([
            'organization_id'     => $this->orgId(),
            'employee_id'         => (int) $this->request->getPost('employee_id'),
            'loan_type'           => trim((string) $this->request->getPost('loan_type', FILTER_SANITIZE_FULL_SPECIAL_CHARS)),
            'principal_amount'    => $principal,
            'monthly_installment' => max(0.0, (float) $this->request->getPost('monthly_installment')),
            'balance_amount'      => $principal,
            'start_date'          => $this->request->getPost('start_date') ?: date('Y-m-d'),
            'status'              => 'active',
            'notes'               => trim((string) $this->request->getPost('notes', FILTER_SANITIZE_FULL_SPECIAL_CHARS)) ?: null,
            'created_at'          => date('Y-m-d H:i:s'),
        ]);
        $this->session->setFlashdata('success', 'Loan / Salary Advance saved.');

        return redirect()->to('hr/loans');
    }

    public function getBulkRecovery(): string
    {
        $db   = Database::connect();
        $rows = $db->tableExists('hr_bulk_recoveries')
            ? $db->table('hr_bulk_recoveries')->where('organization_id', $this->orgId())->orderBy('recovery_id', 'DESC')->get()->getResultArray()
            : [];

        return $this->renderHr('bulk_recovery', ['rows' => $rows]);
    }

    public function postSaveBulkRecovery(): RedirectResponse
    {
        Database::connect()->table('hr_bulk_recoveries')->insert([
            'organization_id' => $this->orgId(),
            'batch_reference' => trim((string) $this->request->getPost('batch_reference', FILTER_SANITIZE_FULL_SPECIAL_CHARS)) ?: ('BR-' . date('YmdHis')),
            'recovery_type'   => (string) ($this->request->getPost('recovery_type') ?: 'deduction'),
            'pay_period'      => trim((string) $this->request->getPost('pay_period', FILTER_SANITIZE_FULL_SPECIAL_CHARS)) ?: date('Y-m'),
            'total_amount'    => max(0.0, (float) $this->request->getPost('total_amount')),
            'status'          => 'pending',
            'notes'           => trim((string) $this->request->getPost('notes', FILTER_SANITIZE_FULL_SPECIAL_CHARS)) ?: null,
            'created_at'      => date('Y-m-d H:i:s'),
        ]);
        $this->session->setFlashdata('success', 'Bulk recovery batch created.');

        return redirect()->to('hr/bulkRecovery');
    }

    public function postApproveBulkRecovery(): RedirectResponse
    {
        $id = (int) $this->request->getPost('recovery_id');
        if ($id > 0) {
            Database::connect()->table('hr_bulk_recoveries')->where('recovery_id', $id)->update(['status' => 'approved']);
            $this->session->setFlashdata('success', 'Bulk recovery approved.');
        }

        return redirect()->to('hr/bulkRecovery');
    }

    public function getStatusChanges(): string
    {
        $db   = Database::connect();
        $rows = $db->tableExists('hr_status_changes')
            ? $db->table('hr_status_changes AS s')
                ->select('s.*, CONCAT(p.first_name, " ", p.last_name) AS employee_name')
                ->join('people AS p', 'p.person_id = s.employee_id', 'left')
                ->where('s.organization_id', $this->orgId())
                ->orderBy('s.change_id', 'DESC')
                ->get()
                ->getResultArray()
            : [];

        return $this->renderHr('status_changes', ['rows' => $rows]);
    }

    public function postSaveStatusChange(): RedirectResponse
    {
        Database::connect()->table('hr_status_changes')->insert([
            'organization_id' => $this->orgId(),
            'employee_id'     => (int) $this->request->getPost('employee_id'),
            'change_type'     => (string) ($this->request->getPost('change_type') ?: 'new_hire'),
            'effective_date'  => $this->request->getPost('effective_date') ?: date('Y-m-d'),
            'reason'          => trim((string) $this->request->getPost('reason', FILTER_SANITIZE_FULL_SPECIAL_CHARS)) ?: null,
            'status'          => 'approved',
            'created_at'      => date('Y-m-d H:i:s'),
        ]);
        $this->session->setFlashdata('success', 'Staff status change recorded.');

        return redirect()->to('hr/statusChanges');
    }

    public function getParticularChanges(): string
    {
        $db   = Database::connect();
        $rows = $db->tableExists('hr_particular_changes')
            ? $db->table('hr_particular_changes AS c')
                ->select('c.*, CONCAT(p.first_name, " ", p.last_name) AS employee_name')
                ->join('people AS p', 'p.person_id = c.employee_id', 'left')
                ->where('c.organization_id', $this->orgId())
                ->orderBy('c.particular_id', 'DESC')
                ->get()
                ->getResultArray()
            : [];

        return $this->renderHr('particular_changes', ['rows' => $rows]);
    }

    public function postSaveParticularChange(): RedirectResponse
    {
        Database::connect()->table('hr_particular_changes')->insert([
            'organization_id' => $this->orgId(),
            'employee_id'     => (int) $this->request->getPost('employee_id'),
            'change_category' => (string) ($this->request->getPost('change_category') ?: 'general_info'),
            'old_value'       => trim((string) $this->request->getPost('old_value', FILTER_SANITIZE_FULL_SPECIAL_CHARS)) ?: null,
            'new_value'       => trim((string) $this->request->getPost('new_value', FILTER_SANITIZE_FULL_SPECIAL_CHARS)),
            'effective_date'  => $this->request->getPost('effective_date') ?: date('Y-m-d'),
            'status'          => 'approved',
            'created_at'      => date('Y-m-d H:i:s'),
        ]);
        $this->session->setFlashdata('success', 'Staff particular change recorded.');

        return redirect()->to('hr/particularChanges');
    }

    public function getDepartments(): string
    {
        $db   = Database::connect();
        $rows = $db->tableExists('departments')
            ? $db->table('departments')->where('organization_id', $this->orgId())->orderBy('name', 'ASC')->get()->getResultArray()
            : [];

        return $this->renderHr('departments', ['rows' => $rows]);
    }

    public function postSaveDepartment(): RedirectResponse
    {
        $name = trim((string) $this->request->getPost('name', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        if ($name !== '') {
            Database::connect()->table('departments')->insert([
                'organization_id' => $this->orgId(),
                'name'            => $name,
                'code'            => strtoupper(trim((string) $this->request->getPost('code', FILTER_SANITIZE_FULL_SPECIAL_CHARS))) ?: null,
            ]);
            $this->session->setFlashdata('success', 'Department / Unit saved.');
        }

        return redirect()->to('hr/departments');
    }

    public function getDesignations(): string
    {
        $db   = Database::connect();
        $rows = $db->tableExists('hr_designations')
            ? $db->table('hr_designations')->where('organization_id', $this->orgId())->orderBy('title', 'ASC')->get()->getResultArray()
            : [];

        return $this->renderHr('designations', ['rows' => $rows]);
    }

    public function postSaveDesignation(): RedirectResponse
    {
        $title = trim((string) $this->request->getPost('title', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        if ($title !== '') {
            Database::connect()->table('hr_designations')->insert([
                'organization_id' => $this->orgId(),
                'title'           => $title,
                'grade'           => trim((string) $this->request->getPost('grade', FILTER_SANITIZE_FULL_SPECIAL_CHARS)) ?: null,
                'description'     => trim((string) $this->request->getPost('description', FILTER_SANITIZE_FULL_SPECIAL_CHARS)) ?: null,
                'created_at'      => date('Y-m-d H:i:s'),
            ]);
            $this->session->setFlashdata('success', 'Designation saved.');
        }

        return redirect()->to('hr/designations');
    }

    public function getStations(): string
    {
        $db   = Database::connect();
        $rows = $db->table('stock_locations')->where('deleted', 0)->orderBy('location_name', 'ASC')->get()->getResultArray();

        return $this->renderHr('stations', ['rows' => $rows]);
    }

    public function getBanks(): string
    {
        $db   = Database::connect();
        $rows = $db->tableExists('hr_banks')
            ? $db->table('hr_banks')->where('organization_id', $this->orgId())->orderBy('bank_name', 'ASC')->get()->getResultArray()
            : [];

        return $this->renderHr('banks', ['rows' => $rows]);
    }

    public function postSaveBank(): RedirectResponse
    {
        $name = trim((string) $this->request->getPost('bank_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        if ($name !== '') {
            Database::connect()->table('hr_banks')->insert([
                'organization_id' => $this->orgId(),
                'bank_name'       => $name,
                'bank_code'       => trim((string) $this->request->getPost('bank_code', FILTER_SANITIZE_FULL_SPECIAL_CHARS)) ?: null,
                'swift_code'      => trim((string) $this->request->getPost('swift_code', FILTER_SANITIZE_FULL_SPECIAL_CHARS)) ?: null,
                'branch_name'     => trim((string) $this->request->getPost('branch_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS)) ?: null,
                'created_at'      => date('Y-m-d H:i:s'),
            ]);
            $this->session->setFlashdata('success', 'Bank registered.');
        }

        return redirect()->to('hr/banks');
    }
}
