<?php

namespace App\Controllers;

use App\Libraries\AccountingPostingService;
use App\Libraries\EnterpriseDocumentBuilder;
use App\Libraries\ExpenseWorkspaceService;
use App\Libraries\FinanceControlService;
use App\Libraries\TenantContext;
use App\Models\Expense;
use App\Models\Expense_category;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use Config\OSPOS;
use DateTimeImmutable;
use Throwable;

class Expenses extends Secure_Controller
{
    private BaseConnection $db;
    private Expense $expense;
    private Expense_category $expense_category;
    private ExpenseWorkspaceService $workspace;

    public function __construct()
    {
        parent::__construct('expenses');

        $this->db               = Database::connect();
        $this->expense          = model(Expense::class);
        $this->expense_category = model(Expense_category::class);
        $this->workspace        = new ExpenseWorkspaceService($this->db);
    }

    private function currencySymbol(): string
    {
        $settings = config(OSPOS::class)->settings;

        return trim((string) ($settings['currency_symbol'] ?? ''));
    }

    private function canUserApprove(): bool
    {
        $personId = (int) ($this->employee->get_logged_in_employee_info()->person_id ?? 0);

        return $this->employee->has_grant('employees', $personId)
            || $this->employee->has_grant('accounting', $personId)
            || $this->employee->has_grant('config', $personId);
    }

    /**
     * @param array<string, mixed> $config
     */
    private function parseSubmittedDateTime(?string $rawDate, array $config): DateTimeImmutable
    {
        $val = trim((string) $rawDate);
        if ($val !== '') {
            $localFmt = trim((string) (($config['dateformat'] ?? 'm/d/Y') . ' ' . ($config['timeformat'] ?? 'H:i:s')));

            foreach (['Y-m-d\TH:i:s', 'Y-m-d\TH:i', 'Y-m-d H:i:s', 'Y-m-d', $localFmt] as $fmt) {
                $parsed = DateTimeImmutable::createFromFormat($fmt, $val);
                if ($parsed instanceof DateTimeImmutable) {
                    return $parsed;
                }
            }

            try {
                return new DateTimeImmutable($val);
            } catch (Throwable) {
            }
        }

        return new DateTimeImmutable();
    }

    /**
     * @return array<string, mixed>
     */
    private function readFilterParams(): array
    {
        return [
            'status'      => trim((string) ($this->request->getGet('status') ?? '')),
            'payment'     => trim((string) ($this->request->getGet('payment') ?? '')),
            'category_id' => (int) ($this->request->getGet('category_id') ?? 0),
            'period'      => trim((string) ($this->request->getGet('period') ?? 'all')),
            'q'           => trim((string) ($this->request->getGet('q') ?? '')),
        ];
    }

    public function getIndex(): string
    {
        $this->ensureDefaultCategories();

        $orgId      = TenantContext::getOrganizationId();
        $filters    = $this->readFilterParams();
        $page       = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage    = 25;
        $data       = $this->workspace->getWorkspaceData($orgId, $filters, $page, $perPage);
        $categories = $this->workspace->getCategoriesData($orgId)['all_categories'] ?? [];

        return view('expenses/manage', [
            'expenses'         => $data['expenses'],
            'totalExpenses'    => $data['totalExpenses'],
            'counts'           => $data['counts'],
            'sumNet'           => $data['sumNet'],
            'sumTax'           => $data['sumTax'],
            'sumTotal'         => $data['sumTotal'],
            'byCategory'       => $data['byCategory'],
            'byPayment'        => $data['byPayment'],
            'categories'       => $categories,
            'activeStatus'     => $filters['status'],
            'activePayment'    => $filters['payment'],
            'activeCategoryId' => $filters['category_id'],
            'periodKey'        => $filters['period'],
            'searchQuery'      => $filters['q'],
            'page'             => $page,
            'perPage'          => $perPage,
            'currencySymbol'   => $this->currencySymbol(),
            'canApprove'       => $this->canUserApprove(),
            'success'          => $this->session->getFlashdata('success'),
            'error'            => $this->session->getFlashdata('error'),
        ]);
    }

    public function getSearch(): ResponseInterface
    {
        $search  = $this->request->getGet('search');
        $limit   = $this->request->getGet('limit', FILTER_SANITIZE_NUMBER_INT);
        $offset  = $this->request->getGet('offset', FILTER_SANITIZE_NUMBER_INT);
        $sort    = $this->sanitizeSortColumn(expense_headers(), $this->request->getGet('sort', FILTER_SANITIZE_FULL_SPECIAL_CHARS), 'expense_id');
        $order   = $this->request->getGet('order', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $filters = [
            'start_date'  => $this->request->getGet('start_date', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
            'end_date'    => $this->request->getGet('end_date', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
            'only_cash'   => false,
            'only_due'    => false,
            'only_check'  => false,
            'only_credit' => false,
            'only_debit'  => false,
            'is_deleted'  => false,
        ];

        $requestFilters = array_fill_keys($this->request->getGet('filters', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? [], true);
        $filters        = array_merge($filters, $requestFilters);
        $expenses       = $this->expense->search((string) $search, $filters, $limit, $offset, $sort, $order);
        $totalRows      = $this->expense->get_found_rows((string) $search, $filters);
        $payments       = $this->expense->get_payments_summary((string) $search, $filters);
        $paymentSummary = get_expenses_manage_payments_summary($payments, $expenses);
        $dataRows       = [];

        foreach ($expenses->getResult() as $expense) {
            $dataRows[] = get_expenses_data_row($expense);
        }

        if ($totalRows > 0) {
            $dataRows[] = get_expenses_data_last_row($expenses);
        }

        return $this->response->setJSON(['total' => $totalRows, 'rows' => $dataRows, 'payment_summary' => $paymentSummary]);
    }

    public function getView(int $expenseId = NEW_ENTRY): string
    {
        $this->ensureDefaultCategories();

        $orgId             = TenantContext::getOrganizationId();
        $expenseInfo       = $this->expense->get_info($expenseId);
        $resolvedId        = (int) ($expenseInfo->expense_id ?? NEW_ENTRY);
        $isNew             = $resolvedId <= 0;
        $currentEmployeeId = (int) $this->employee->get_logged_in_employee_info()->person_id;
        $canAssignEmployee = $this->employee->has_grant('employees', $currentEmployeeId);

        $employees = [];
        if ($canAssignEmployee) {
            foreach ($this->employee->get_all()->getResult() as $employee) {
                $employees[$employee->person_id] = trim($employee->first_name . ' ' . $employee->last_name);
            }
        } else {
            $storedEmployeeId             = $isNew ? $currentEmployeeId : (int) $expenseInfo->employee_id;
            $storedEmployee               = $this->employee->get_info($storedEmployeeId);
            $employees[$storedEmployeeId] = trim(($storedEmployee->first_name ?? '') . ' ' . ($storedEmployee->last_name ?? ''));
        }

        $expenseCategories = [];

        foreach ($this->expense_category->get_all(0, 0, true)->getResultArray() as $row) {
            $expenseCategories[$row['expense_category_id']] = $row['category_name'];
        }

        if ($isNew) {
            $expenseInfo->date            = date('Y-m-d H:i:s');
            $expenseInfo->employee_id     = $currentEmployeeId;
            $expenseInfo->approval_status = 'approved';
        }

        $normalized = $isNew ? null : ExpenseWorkspaceService::normalizeExpenseRow((array) $expenseInfo);
        $lookups    = $this->workspace->getEnterpriseFormLookups($orgId);

        return view('expenses/form', [
            'isNew'               => $isNew,
            'expenses_info'       => $expenseInfo,
            'normalized'          => $normalized,
            'employees'           => $employees,
            'can_assign_employee' => $canAssignEmployee,
            'canApprove'          => $this->canUserApprove(),
            'expense_categories'  => $expenseCategories,
            'payment_options'     => $this->expense->get_payment_options(),
            'departments'         => $lookups['departments'],
            'costCentres'         => $lookups['costCentres'],
            'cashAccounts'        => $lookups['cashAccounts'],
            'currencySymbol'      => $this->currencySymbol(),
            'success'             => $this->session->getFlashdata('success'),
            'error'               => $this->session->getFlashdata('error'),
        ]);
    }

    public function getRow(int $rowId): ResponseInterface
    {
        $expenseInfo = $this->expense->get_info($rowId);
        $dataRow     = get_expenses_data_row($expenseInfo);

        return $this->response->setJSON($dataRow);
    }

    public function postSave(int $expenseId = NEW_ENTRY): ResponseInterface
    {
        $config        = config(OSPOS::class)->settings;
        $dateTime      = $this->parseSubmittedDateTime($this->request->getPost('date', FILTER_SANITIZE_FULL_SPECIAL_CHARS), $config);
        $currentUserId = (int) $this->employee->get_logged_in_employee_info()->person_id;
        $submittedEmp  = (int) $this->request->getPost('employee_id', FILTER_SANITIZE_NUMBER_INT);

        if (! $this->employee->has_grant('employees', $currentUserId)) {
            if ($expenseId === NEW_ENTRY) {
                $employeeId = $currentUserId;
            } else {
                $existingExpense = $this->expense->get_info($expenseId);
                $employeeId      = (int) $existingExpense->employee_id;
            }
        } else {
            $employeeId = $submittedEmp > 0 ? $submittedEmp : $currentUserId;
        }

        $expenseCategoryId = (int) $this->request->getPost('expense_category_id', FILTER_SANITIZE_NUMBER_INT);
        $newCategoryName   = trim((string) $this->request->getPost('new_category_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS));

        if ($newCategoryName !== '') {
            $categoryData = [
                'category_name'        => $newCategoryName,
                'category_description' => '',
            ];
            if ($this->expense_category->save_value($categoryData, NEW_ENTRY)) {
                $expenseCategoryId = (int) $categoryData['expense_category_id'];
            }
        }

        $departmentId  = (int) $this->request->getPost('department_id', FILTER_SANITIZE_NUMBER_INT);
        $costCentreId  = (int) $this->request->getPost('cost_centre_id', FILTER_SANITIZE_NUMBER_INT);
        $cashAccountId = (int) $this->request->getPost('cash_account_id', FILTER_SANITIZE_NUMBER_INT);
        $expenseAmount = max(0.0, (float) parse_decimals($this->request->getPost('amount')));
        $taxAmount     = max(0.0, (float) parse_decimals($this->request->getPost('tax_amount')));

        if ($expenseCategoryId <= 0 || $expenseAmount <= 0.0) {
            $msg = $expenseCategoryId <= 0 ? lang('Expenses.category_required') : lang('Expenses.amount_required');
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['success' => false, 'message' => $msg, 'id' => NEW_ENTRY]);
            }
            $this->session->setFlashdata('error', $msg);

            return redirect()->to($expenseId === NEW_ENTRY ? 'expenses/view/-1' : "expenses/view/{$expenseId}");
        }

        $supplierIdRaw = $this->request->getPost('supplier_id');
        $supplierId    = ($supplierIdRaw !== null && $supplierIdRaw !== '' && (int) $supplierIdRaw > 0) ? (int) $supplierIdRaw : null;

        $expenseData = [
            'date'                => $dateTime->format('Y-m-d H:i:s'),
            'supplier_id'         => $supplierId,
            'supplier_tax_code'   => trim((string) ($this->request->getPost('supplier_tax_code', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? '')),
            'amount'              => $expenseAmount,
            'tax_amount'          => $taxAmount,
            'payment_type'        => trim((string) ($this->request->getPost('payment_type', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? 'Cash')) ?: 'Cash',
            'expense_category_id' => $expenseCategoryId,
            'description'         => trim((string) ($this->request->getPost('description', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? '')),
            'employee_id'         => $employeeId,
            'deleted'             => $this->request->getPost('deleted') !== null ? 1 : 0,
        ];

        $organizationId = TenantContext::currentOrganizationId();
        $financeControl = new FinanceControlService();

        if ($departmentId > 0 || $costCentreId > 0) {
            $budgetCheck = $financeControl->verifyBudget(
                $organizationId,
                $dateTime->format('Y-m-d'),
                $departmentId > 0 ? $departmentId : null,
                $costCentreId > 0 ? $costCentreId : null,
                null,
                $expenseAmount + $taxAmount,
            );
            if (! empty($budgetCheck['blocked'])) {
                if ($this->request->isAJAX()) {
                    return $this->response->setJSON(['success' => false, 'message' => $budgetCheck['note'], 'id' => NEW_ENTRY]);
                }
                $this->session->setFlashdata('error', (string) $budgetCheck['note']);

                return redirect()->to($expenseId === NEW_ENTRY ? 'expenses/view/-1' : "expenses/view/{$expenseId}");
            }
        }

        $limitCheck = $financeControl->evaluateSpendingLimit(
            $organizationId,
            'expense',
            $departmentId > 0 ? $departmentId : null,
            $expenseAmount + $taxAmount,
        );

        if ($this->db->fieldExists('department_id', 'expenses')) {
            $expenseData['department_id']   = $departmentId > 0 ? $departmentId : null;
            $expenseData['cost_centre_id']  = $costCentreId > 0 ? $costCentreId : null;
            $expenseData['cash_account_id'] = $cashAccountId > 0 ? $cashAccountId : null;
            if (! empty($limitCheck['requires_approval'])) {
                $expenseData['approval_status'] = 'pending_approval';
            }
        }

        if ($this->expense->save_value($expenseData, $expenseId)) {
            $savedId = $expenseId === NEW_ENTRY ? (int) $expenseData['expense_id'] : $expenseId;
            if (! empty($limitCheck['requires_approval'])) {
                $financeControl->requestPaymentAuthorization($organizationId, $employeeId, [
                    'source_type'     => 'expense',
                    'source_id'       => $savedId,
                    'cash_account_id' => $cashAccountId > 0 ? $cashAccountId : null,
                    'department_id'   => $departmentId > 0 ? $departmentId : null,
                    'cost_centre_id'  => $costCentreId > 0 ? $costCentreId : null,
                    'amount'          => $expenseAmount + $taxAmount,
                    'payment_method'  => (string) $expenseData['payment_type'],
                    'description'     => 'Expense #' . $savedId . ': ' . ($limitCheck['note'] ?? 'Approval required'),
                ]);
            }

            $msg = lang($expenseId === NEW_ENTRY ? 'Expenses.successful_adding' : 'Expenses.successful_updating');
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['success' => true, 'message' => $msg, 'id' => $savedId]);
            }
            $this->session->setFlashdata('success', $msg);

            return redirect()->to("expenses/view/{$savedId}");
        }

        $errMsg = lang('Expenses.error_adding_updating');
        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['success' => false, 'message' => $errMsg, 'id' => NEW_ENTRY]);
        }
        $this->session->setFlashdata('error', $errMsg);

        return redirect()->to($expenseId === NEW_ENTRY ? 'expenses/view/-1' : "expenses/view/{$expenseId}");
    }

    public function postApprove(int $expenseId): ResponseInterface
    {
        if (! $this->canUserApprove()) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => 'Not authorized to approve expenses.']);
        }

        $row = $this->db->table('expenses')->where('expense_id', $expenseId)->where('deleted', 0)->get()->getRowArray();
        if (! $row) {
            return $this->response->setJSON(['success' => false, 'message' => 'Expense not found.']);
        }

        if ($this->db->fieldExists('approval_status', 'expenses')) {
            $this->db->table('expenses')->where('expense_id', $expenseId)->update(['approval_status' => 'approved']);
        }

        $actorId = (int) ($this->employee->get_logged_in_employee_info()->person_id ?? 1);
        (new AccountingPostingService($this->db))->postExpense($expenseId, $actorId);

        return $this->response->setJSON(['success' => true, 'message' => 'Expense approved and posted to accounting.']);
    }

    public function postDelete(): ResponseInterface
    {
        $rawIds = $this->request->getPost('ids');
        $ids    = is_array($rawIds) ? $rawIds : explode(',', (string) $rawIds);
        $ids    = array_values(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0));

        if ($ids !== [] && $this->expense->delete_list($ids)) {
            return $this->response->setJSON(['success' => true, 'message' => lang('Expenses.successful_deleted') . ' ' . count($ids) . ' ' . lang('Expenses.one_or_multiple'), 'ids' => $ids]);
        }

        return $this->response->setJSON(['success' => false, 'message' => lang('Expenses.cannot_be_deleted'), 'ids' => $ids]);
    }

    public function postRestore(): ResponseInterface
    {
        $rawIds = $this->request->getPost('ids');
        $ids    = is_array($rawIds) ? $rawIds : explode(',', (string) $rawIds);
        $ids    = array_values(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0));

        if ($ids !== []) {
            $this->db->table('expenses')->whereIn('expense_id', $ids)->update(['deleted' => 0]);

            return $this->response->setJSON(['success' => true, 'message' => 'Expense(s) restored.', 'ids' => $ids]);
        }

        return $this->response->setJSON(['success' => false, 'message' => lang('Expenses.none_selected')]);
    }

    public function getReport(): string
    {
        $this->ensureDefaultCategories();

        $orgId      = TenantContext::getOrganizationId();
        $filters    = $this->readFilterParams();
        $data       = $this->workspace->getWorkspaceData($orgId, $filters, 1, 200);
        $categories = $this->workspace->getCategoriesData($orgId)['all_categories'] ?? [];

        return view('expenses/report', [
            'expenses'         => $data['all_filtered'],
            'counts'           => $data['counts'],
            'sumNet'           => $data['sumNet'],
            'sumTax'           => $data['sumTax'],
            'sumTotal'         => $data['sumTotal'],
            'byCategory'       => $data['byCategory'],
            'byPayment'        => $data['byPayment'],
            'categories'       => $categories,
            'activeCategoryId' => $filters['category_id'],
            'periodKey'        => $filters['period'],
            'currencySymbol'   => $this->currencySymbol(),
        ]);
    }

    public function getPrint(int $expenseId): RedirectResponse|string
    {
        $expenseInfo = $this->expense->get_info($expenseId);
        if ((int) ($expenseInfo->expense_id ?? 0) <= 0) {
            $this->session->setFlashdata('error', 'Expense not found.');

            return redirect()->to('expenses');
        }

        $normalized = ExpenseWorkspaceService::normalizeExpenseRow((array) $expenseInfo);

        return view('expenses/expense_doc', [
            'expenseInfo' => $expenseInfo,
            'normalized'  => $normalized,
            'config'      => config(OSPOS::class)->settings,
        ]);
    }

    public function getPdf(int $expenseId): ResponseInterface
    {
        $expenseInfo = $this->expense->get_info($expenseId);
        if ((int) ($expenseInfo->expense_id ?? 0) <= 0) {
            $this->session->setFlashdata('error', 'Expense not found.');

            return redirect()->to('expenses');
        }

        $normalized = ExpenseWorkspaceService::normalizeExpenseRow((array) $expenseInfo);
        $doc        = EnterpriseDocumentBuilder::fromExpense($expenseInfo, $normalized, config(OSPOS::class)->settings);

        return $this->streamEnterprisePdf($doc, 'expense-' . $expenseId);
    }

    public function getReportPrint(): string
    {
        $orgId   = TenantContext::getOrganizationId();
        $filters = $this->readFilterParams();
        $data    = $this->workspace->getWorkspaceData($orgId, $filters, 1, 250);

        return view('expenses/report_doc', [
            'expenses' => $data['all_filtered'],
            'counts'   => $data['counts'],
            'sumNet'   => $data['sumNet'],
            'sumTax'   => $data['sumTax'],
            'sumTotal' => $data['sumTotal'],
            'config'   => config(OSPOS::class)->settings,
        ]);
    }

    public function getReportPdf(): ResponseInterface
    {
        $orgId   = TenantContext::getOrganizationId();
        $filters = $this->readFilterParams();
        $data    = $this->workspace->getWorkspaceData($orgId, $filters, 1, 250);
        $doc     = EnterpriseDocumentBuilder::fromExpensesReport(
            $data['all_filtered'],
            $data['counts'],
            (float) $data['sumNet'],
            (float) $data['sumTax'],
            (float) $data['sumTotal'],
            config(OSPOS::class)->settings,
        );

        return $this->streamEnterprisePdf($doc, 'expense-register');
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

    private function ensureDefaultCategories(): void
    {
        if ($this->expense_category->get_total_rows() > 0) {
            return;
        }

        $defaults = [
            ['category_name' => 'General', 'category_description' => 'General business expenses'],
            ['category_name' => 'Rent & Lease', 'category_description' => 'Store and warehouse rent'],
            ['category_name' => 'Utilities', 'category_description' => 'Electricity, water, internet, and phone'],
            ['category_name' => 'Salaries & Wages', 'category_description' => 'Staff payroll and wages'],
            ['category_name' => 'Office & Store Supplies', 'category_description' => 'Packaging, stationery, and supplies'],
            ['category_name' => 'Transport & Delivery', 'category_description' => 'Fuel, shipping, and logistics'],
            ['category_name' => 'Maintenance & Repairs', 'category_description' => 'Equipment and facility maintenance'],
        ];

        foreach ($defaults as $categoryData) {
            $this->expense_category->save_value($categoryData, NEW_ENTRY);
        }
    }
}
