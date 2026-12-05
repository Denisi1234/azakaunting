<?php

namespace App\Controllers;

use App\Libraries\ContactWorkspaceService;
use App\Libraries\EnterpriseDocumentBuilder;
use App\Libraries\FinanceControlService;
use App\Libraries\TenantContext;
use App\Models\Supplier;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use Config\OSPOS;

class Suppliers extends Persons
{
    private BaseConnection $db;
    private Supplier $supplier;
    private ContactWorkspaceService $workspace;
    private array $config;

    public function __construct()
    {
        parent::__construct('suppliers');

        $this->db        = Database::connect();
        $this->supplier  = model(Supplier::class);
        $this->workspace = new ContactWorkspaceService($this->db);
        $this->config    = config(OSPOS::class)->settings;
    }

    private function currencySymbol(): string
    {
        return trim((string) ($this->config['currency_symbol'] ?? ''));
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSupplierViewData(int $supplierId): array
    {
        $orgId = TenantContext::getOrganizationId();
        $info  = $this->supplier->get_info($supplierId);

        foreach (get_object_vars($info) as $property => $value) {
            $info->{$property} = $value;
        }

        $isNew = (int) ($info->person_id ?? NEW_ENTRY) <= 0;
        if ($isNew) {
            $info->person_id = NEW_ENTRY;
            $info->category  = GOODS_SUPPLIER;
        }

        $recentActivity = $isNew ? [] : $this->workspace->getSupplierRecentActivity($orgId, $supplierId);
        $payableBalance = 0.0;
        if (! $isNew) {
            $ap = (new FinanceControlService())->getPayablesDetail($orgId, date('Y-m-d'));

            foreach ($ap['supplier_aging'] ?? [] as $apRow) {
                if ((int) ($apRow['supplier_id'] ?? 0) === $supplierId) {
                    $payableBalance = (float) ($apRow['total'] ?? 0.0);
                    break;
                }
            }
        }

        $totalPurchases = 0.0;

        foreach ($recentActivity as $act) {
            $totalPurchases += (float) ($act['amount'] ?? 0.0);
        }

        $rawRow                    = (array) $info;
        $rawRow['purchases_count'] = count($recentActivity);
        $rawRow['total_purchases'] = $totalPurchases;
        $rawRow['payable_balance'] = $payableBalance;
        $normalized                = $isNew ? null : ContactWorkspaceService::normalizeSupplierRow($rawRow);

        return [
            'isNew'          => $isNew,
            'person_info'    => $info,
            'normalized'     => $normalized,
            'recentActivity' => $recentActivity,
            'payableBalance' => round($payableBalance, 2),
            'categories'     => $this->supplier->get_categories(),
            'currencySymbol' => $this->currencySymbol(),
            'success'        => $this->session->getFlashdata('success'),
            'error'          => $this->session->getFlashdata('error'),
        ];
    }

    public function getIndex(): string
    {
        $orgId   = TenantContext::getOrganizationId();
        $page    = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage = 24;
        $filters = [
            'status' => trim((string) ($this->request->getGet('status') ?? '')),
            'sort'   => trim((string) ($this->request->getGet('sort') ?? 'name')),
            'q'      => trim((string) ($this->request->getGet('q') ?? '')),
        ];

        $data = $this->workspace->getSuppliersWorkspaceData($orgId, $filters, $page, $perPage);

        return view('suppliers/manage', [
            'suppliers'      => $data['suppliers'],
            'totalSuppliers' => $data['totalSuppliers'],
            'counts'         => $data['counts'],
            'sumPurchases'   => $data['sumPurchases'],
            'sumPayable'     => $data['sumPayable'],
            'byCity'         => $data['byCity'],
            'topSuppliers'   => $data['topSuppliers'],
            'activeStatus'   => $filters['status'],
            'activeSort'     => $filters['sort'],
            'searchQuery'    => $filters['q'],
            'page'           => $page,
            'perPage'        => $perPage,
            'currencySymbol' => $this->currencySymbol(),
            'success'        => $this->session->getFlashdata('success'),
            'error'          => $this->session->getFlashdata('error'),
        ]);
    }

    public function getRow(int $row_id): ResponseInterface
    {
        $data_row             = get_supplier_data_row($this->supplier->get_info($row_id));
        $data_row['category'] = $this->supplier->get_category_name((int) $data_row['category']);

        return $this->response->setJSON($data_row);
    }

    public function getSearch(): ResponseInterface
    {
        $search = (string) ($this->request->getGet('search') ?? '');
        $limit  = $this->request->getGet('limit', FILTER_SANITIZE_NUMBER_INT);
        $offset = $this->request->getGet('offset', FILTER_SANITIZE_NUMBER_INT);
        $sort   = $this->sanitizeSortColumn(supplier_headers(), $this->request->getGet('sort', FILTER_SANITIZE_FULL_SPECIAL_CHARS), 'people.person_id');
        $order  = $this->request->getGet('order', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

        $suppliers  = $this->supplier->search($search, $limit, $offset, $sort, $order);
        $total_rows = $this->supplier->get_found_rows($search);
        $data_rows  = [];

        foreach ($suppliers->getResult() as $supplier) {
            $row             = get_supplier_data_row($supplier);
            $row['category'] = $this->supplier->get_category_name((int) $row['category']);
            $data_rows[]     = $row;
        }

        return $this->response->setJSON(['total' => $total_rows, 'rows' => $data_rows]);
    }

    public function getSuggest(): ResponseInterface
    {
        $search      = (string) ($this->request->getGet('term') ?? '');
        $suggestions = $this->supplier->get_search_suggestions($search, 25, true);

        return $this->response->setJSON($suggestions);
    }

    public function suggest_search(): ResponseInterface
    {
        $search      = (string) ($this->request->getPost('term') ?? '');
        $suggestions = $this->supplier->get_search_suggestions($search, 25, false);

        return $this->response->setJSON($suggestions);
    }

    public function getView(int $supplier_id = NEW_ENTRY): string
    {
        $data = $this->buildSupplierViewData($supplier_id);

        if ($this->request->isAJAX()) {
            return view('suppliers/modal_form', $data);
        }

        return view('suppliers/form', $data);
    }

    public function postSave(int $supplier_id = NEW_ENTRY): ResponseInterface
    {
        $companyName = trim((string) ($this->request->getPost('company_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''));
        $first_name  = $this->nameize((string) ($this->request->getPost('first_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''));
        $last_name   = $this->nameize((string) ($this->request->getPost('last_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''));
        $email       = strtolower((string) ($this->request->getPost('email', FILTER_SANITIZE_EMAIL) ?? ''));

        if ($companyName === '' || $first_name === '' || $last_name === '') {
            $msg = $companyName === '' ? lang('Suppliers.company_name_required') : lang('Common.first_name_required');
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['success' => false, 'message' => $msg, 'id' => NEW_ENTRY]);
            }
            $this->session->setFlashdata('error', $msg);

            return redirect()->to($supplier_id === NEW_ENTRY ? 'suppliers/view/-1' : "suppliers/view/{$supplier_id}");
        }

        $person_data = [
            'first_name'   => $first_name,
            'last_name'    => $last_name,
            'gender'       => $this->request->getPost('gender'),
            'email'        => $email,
            'phone_number' => (string) ($this->request->getPost('phone_number', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''),
            'address_1'    => (string) ($this->request->getPost('address_1', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''),
            'address_2'    => (string) ($this->request->getPost('address_2', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''),
            'city'         => (string) ($this->request->getPost('city', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''),
            'state'        => (string) ($this->request->getPost('state', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''),
            'zip'          => (string) ($this->request->getPost('zip', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''),
            'country'      => (string) ($this->request->getPost('country', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''),
            'comments'     => (string) ($this->request->getPost('comments', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''),
        ];

        $accountNumber = trim((string) ($this->request->getPost('account_number', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''));
        $supplier_data = [
            'company_name'   => $companyName,
            'agency_name'    => (string) ($this->request->getPost('agency_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''),
            'category'       => (int) ($this->request->getPost('category', FILTER_SANITIZE_NUMBER_INT) ?? GOODS_SUPPLIER),
            'account_number' => $accountNumber === '' ? null : $accountNumber,
            'tax_id'         => (string) ($this->request->getPost('tax_id', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? ''),
            'deleted'        => $this->request->getPost('deleted') !== null ? 1 : 0,
        ];

        if ($this->supplier->save_supplier($person_data, $supplier_data, $supplier_id)) {
            $savedId = $supplier_id === NEW_ENTRY ? (int) $supplier_data['person_id'] : $supplier_id;
            $msg     = lang($supplier_id === NEW_ENTRY ? 'Suppliers.successful_adding' : 'Suppliers.successful_updating') . ' ' . $companyName;

            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['success' => true, 'message' => $msg, 'id' => $savedId]);
            }
            $this->session->setFlashdata('success', $msg);

            return redirect()->to("suppliers/view/{$savedId}");
        }

        $errMsg = lang('Suppliers.error_adding_updating') . ' ' . $companyName;
        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['success' => false, 'message' => $errMsg, 'id' => NEW_ENTRY]);
        }
        $this->session->setFlashdata('error', $errMsg);

        return redirect()->to($supplier_id === NEW_ENTRY ? 'suppliers/view/-1' : "suppliers/view/{$supplier_id}");
    }

    public function postDelete(): ResponseInterface
    {
        $rawIds = $this->request->getPost('ids');
        $ids    = is_array($rawIds) ? $rawIds : explode(',', (string) $rawIds);
        $ids    = array_values(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0));

        if ($ids !== [] && $this->supplier->delete_list($ids)) {
            return $this->response->setJSON([
                'success' => true,
                'message' => lang('Suppliers.successful_deleted') . ' ' . count($ids) . ' ' . lang('Suppliers.one_or_multiple'),
            ]);
        }

        return $this->response->setJSON(['success' => false, 'message' => lang('Suppliers.cannot_be_deleted')]);
    }

    public function postRestore(): ResponseInterface
    {
        $rawIds = $this->request->getPost('ids');
        $ids    = is_array($rawIds) ? $rawIds : explode(',', (string) $rawIds);
        $ids    = array_values(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0));

        if ($ids !== []) {
            $this->db->table('suppliers')
                ->whereIn('person_id', $this->supplier->restorablePeople($ids))
                ->where('deleted', 1)->update(['deleted' => 0]);
            $restored = $this->db->affectedRows();

            return $this->response->setJSON([
                'success' => $restored > 0,
                'message' => $restored > 0 ? $restored . ' supplier(s) restored.' : lang('Common.not_authorized'),
            ]);
        }

        return $this->response->setJSON(['success' => false, 'message' => lang('Suppliers.none_selected')]);
    }

    public function getPrint(int $supplierId): RedirectResponse|string
    {
        $data = $this->buildSupplierViewData($supplierId);
        if ($data['isNew']) {
            $this->session->setFlashdata('error', 'Supplier not found.');

            return redirect()->to('suppliers');
        }

        return view('suppliers/supplier_doc', [
            'personInfo'     => $data['person_info'],
            'normalized'     => $data['normalized'],
            'recentActivity' => $data['recentActivity'],
            'config'         => $this->config,
        ]);
    }

    public function getPdf(int $supplierId): ResponseInterface
    {
        $data = $this->buildSupplierViewData($supplierId);
        if ($data['isNew']) {
            $this->session->setFlashdata('error', 'Supplier not found.');

            return redirect()->to('suppliers');
        }

        $doc = EnterpriseDocumentBuilder::fromSupplierProfile(
            $data['person_info'],
            $data['normalized'],
            $data['recentActivity'],
            $this->config,
        );

        helper('dompdf');
        $html     = view('partial/doc_templates/pdf_enterprise', ['doc' => $doc]);
        $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) (($doc['number'] ?? '') ?: 'supplier-' . $supplierId)) . '.pdf';

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
            ->setBody((string) create_pdf($html));
    }
}
