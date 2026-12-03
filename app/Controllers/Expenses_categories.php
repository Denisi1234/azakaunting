<?php

namespace App\Controllers;

use App\Libraries\ExpenseWorkspaceService;
use App\Libraries\TenantContext;
use App\Models\Expense_category;
use CodeIgniter\HTTP\ResponseInterface;
use Config\OSPOS;

class Expenses_categories extends Secure_Controller
{
    private Expense_category $expense_category;
    private ExpenseWorkspaceService $workspace;

    public function __construct()
    {
        parent::__construct('expenses_categories');

        $this->expense_category = model(Expense_category::class);
        $this->workspace        = new ExpenseWorkspaceService();
    }

    private function currencySymbol(): string
    {
        $settings = config(OSPOS::class)->settings;

        return trim((string) ($settings['currency_symbol'] ?? ''));
    }

    public function getIndex(): string
    {
        $orgId       = TenantContext::getOrganizationId();
        $searchQuery = trim((string) ($this->request->getGet('q') ?? ''));
        $page        = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage     = 30;
        $data        = $this->workspace->getCategoriesData($orgId, $searchQuery, $page, $perPage);

        return view('expenses_categories/manage', [
            'categories'      => $data['categories'],
            'totalCategories' => $data['totalCategories'],
            'totalSpend'      => $data['totalSpend'],
            'searchQuery'     => $searchQuery,
            'page'            => $page,
            'perPage'         => $perPage,
            'currencySymbol'  => $this->currencySymbol(),
            'success'         => $this->session->getFlashdata('success'),
            'error'           => $this->session->getFlashdata('error'),
        ]);
    }

    public function getSearch(): ResponseInterface
    {
        $search             = (string) ($this->request->getGet('search') ?? '');
        $limit              = $this->request->getGet('limit', FILTER_SANITIZE_NUMBER_INT);
        $offset             = $this->request->getGet('offset', FILTER_SANITIZE_NUMBER_INT);
        $sort               = $this->sanitizeSortColumn(expense_category_headers(), $this->request->getGet('sort', FILTER_SANITIZE_FULL_SPECIAL_CHARS), 'expense_category_id');
        $order              = $this->request->getGet('order', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $expense_categories = $this->expense_category->search($search, $limit, $offset, $sort, $order);
        $total_rows         = $this->expense_category->get_found_rows($search);

        $data_rows = [];

        foreach ($expense_categories->getResult() as $expense_category) {
            $data_rows[] = get_expense_category_data_row($expense_category);
        }

        return $this->response->setJSON(['total' => $total_rows, 'rows' => $data_rows]);
    }

    public function getRow(int $row_id): ResponseInterface
    {
        $data_row = get_expense_category_data_row($this->expense_category->get_info($row_id));

        return $this->response->setJSON($data_row);
    }

    public function getView(int $expense_category_id = NEW_ENTRY): string
    {
        $categoryInfo = $this->expense_category->get_info($expense_category_id);
        $isNew        = (int) ($categoryInfo->expense_category_id ?? 0) <= 0;

        return view('expenses_categories/form', [
            'isNew'         => $isNew,
            'category_info' => $categoryInfo,
            'success'       => $this->session->getFlashdata('success'),
            'error'         => $this->session->getFlashdata('error'),
        ]);
    }

    public function postSave(int $expense_category_id = NEW_ENTRY): ResponseInterface
    {
        $categoryName = trim((string) ($this->request->getPost('category_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''));
        $description  = trim((string) ($this->request->getPost('category_description', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''));

        if ($categoryName === '') {
            $msg = lang('Expenses_categories.category_name_required');
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['success' => false, 'message' => $msg, 'id' => NEW_ENTRY]);
            }
            $this->session->setFlashdata('error', $msg);

            return redirect()->to($expense_category_id === NEW_ENTRY ? 'expenses_categories/view/-1' : "expenses_categories/view/{$expense_category_id}");
        }

        $categoryData = [
            'category_name'        => $categoryName,
            'category_description' => $description,
        ];

        if ($this->expense_category->save_value($categoryData, $expense_category_id)) {
            $savedId = $expense_category_id === NEW_ENTRY ? (int) $categoryData['expense_category_id'] : $expense_category_id;
            $msg     = lang($expense_category_id === NEW_ENTRY ? 'Expenses_categories.successful_adding' : 'Expenses_categories.successful_updating');

            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['success' => true, 'message' => $msg, 'id' => $savedId]);
            }
            $this->session->setFlashdata('success', $msg);

            return redirect()->to('expenses_categories');
        }

        $errMsg = lang('Expenses_categories.error_adding_updating') . ' ' . $categoryName;
        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['success' => false, 'message' => $errMsg, 'id' => NEW_ENTRY]);
        }
        $this->session->setFlashdata('error', $errMsg);

        return redirect()->to('expenses_categories');
    }

    public function postDelete(): ResponseInterface
    {
        $rawIds = $this->request->getPost('ids');
        $ids    = is_array($rawIds) ? $rawIds : explode(',', (string) $rawIds);
        $ids    = array_values(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0));

        if ($ids !== [] && $this->expense_category->delete_list($ids)) {
            return $this->response->setJSON([
                'success' => true,
                'message' => lang('Expenses_categories.successful_deleted') . ' ' . count($ids) . ' ' . lang('Expenses_categories.one_or_multiple'),
            ]);
        }

        return $this->response->setJSON(['success' => false, 'message' => lang('Expenses_categories.cannot_be_deleted')]);
    }
}
