<?php

namespace App\Controllers;

use App\Libraries\CustomerWorkspaceService;
use App\Libraries\EnterpriseDocumentBuilder;
use App\Libraries\Mailchimp_lib;
use App\Libraries\TenantContext;
use App\Models\Customer;
use App\Models\Customer_rewards;
use App\Models\Tax_code;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\DownloadResponse;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use Config\OSPOS;
use Config\Services;
use DateTimeImmutable;
use stdClass;
use Throwable;

class Customers extends Persons
{
    private string $_list_id;
    private BaseConnection $db;
    private Mailchimp_lib $mailchimp_lib;
    private Customer_rewards $customer_rewards;
    private Customer $customer;
    private Tax_code $tax_code;
    private CustomerWorkspaceService $workspace;
    private array $config;

    public function __construct()
    {
        parent::__construct('customers');

        $this->db               = Database::connect();
        $this->mailchimp_lib    = new Mailchimp_lib();
        $this->customer_rewards = model(Customer_rewards::class);
        $this->customer         = model(Customer::class);
        $this->tax_code         = model(Tax_code::class);
        $this->workspace        = new CustomerWorkspaceService($this->db);
        $this->config           = config(OSPOS::class)->settings;

        $encrypter = Services::encrypter();

        $this->_list_id = ! empty($this->config['mailchimp_list_id'])
            ? $encrypter->decrypt($this->config['mailchimp_list_id'])
            : '';
    }

    private function currencySymbol(): string
    {
        return trim((string) ($this->config['currency_symbol'] ?? ''));
    }

    private function emptyStats(): stdClass
    {
        $stats               = new stdClass();
        $stats->total        = 0;
        $stats->min          = 0;
        $stats->max          = 0;
        $stats->average      = 0;
        $stats->avg_discount = 0;
        $stats->quantity     = 0;

        return $stats;
    }

    private function parseSubmittedDateTime(?string $rawDate): DateTimeImmutable
    {
        $val = trim((string) $rawDate);
        if ($val !== '') {
            $localFmt = trim((string) (($this->config['dateformat'] ?? 'm/d/Y') . ' ' . ($this->config['timeformat'] ?? 'H:i:s')));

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
    private function buildCustomerViewData(int $customerId): array
    {
        $orgId = TenantContext::getOrganizationId();
        $info  = $this->customer->get_info($customerId);

        foreach (get_object_vars($info) as $property => $value) {
            $info->{$property} = $value;
        }

        $isNew = (int) ($info->person_id ?? NEW_ENTRY) <= 0;
        if ($isNew) {
            $info->person_id = NEW_ENTRY;
            $info->credit_terms_days ??= 30;
            $info->discount ??= 0;
            $info->discount_type ??= PERCENT;
            $info->taxable = 1;
        }

        $outstandingSales   = $isNew ? [] : $this->customer->getOutstandingSales($customerId);
        $outstandingBalance = round(array_sum(array_column($outstandingSales, 'balance')), totals_decimals(), PHP_ROUND_HALF_UP);

        if (empty($info->person_id) || $isNew || empty($info->date) || empty($info->employee_id)) {
            $info->date        = date('Y-m-d H:i:s');
            $info->employee_id = $this->employee->get_logged_in_employee_info()->person_id;
        }

        $employeeInfo = $this->employee->get_info((int) $info->employee_id);
        $employeeName = trim(($employeeInfo->first_name ?? '') . ' ' . ($employeeInfo->last_name ?? ''));
        $taxCodeInfo  = $this->tax_code->get_info((int) ($info->sales_tax_code_id ?? 0));
        $taxCodeLabel = $taxCodeInfo->tax_code !== null ? ($taxCodeInfo->tax_code . ' ' . $taxCodeInfo->tax_code_name) : '';

        $packages = ['' => lang('Items.none')];

        foreach ($this->customer_rewards->get_all()->getResultArray() as $row) {
            $packages[$row['package_id']] = $row['package_name'];
        }

        $stats = $isNew ? null : $this->customer->get_stats($customerId);
        if (! empty($stats)) {
            foreach (get_object_vars($stats) as $property => $value) {
                $info->{$property} = $value;
            }
        }

        $mailchimpInfo     = null;
        $mailchimpActivity = null;
        if (! $isNew && ! empty($info->email)) {
            if (($mailchimp = $this->mailchimp_lib->getMemberInfo($this->_list_id, $info->email)) !== false) {
                $mailchimpInfo = $mailchimp;
                if (($activities = $this->mailchimp_lib->getMemberActivity($this->_list_id, $info->email)) !== false && array_key_exists('activity', $activities)) {
                    $open     = 0;
                    $unopen   = 0;
                    $click    = 0;
                    $total    = 0;
                    $lastopen = '';

                    foreach ($activities['activity'] as $activity) {
                        if ($activity['action'] === 'sent') {
                            $unopen++;
                        } elseif ($activity['action'] === 'open') {
                            if ($lastopen === '') {
                                $lastopen = substr($activity['timestamp'], 0, 10);
                            }
                            $open++;
                        } elseif ($activity['action'] === 'click') {
                            if ($lastopen === '') {
                                $lastopen = substr($activity['timestamp'], 0, 10);
                            }
                            $click++;
                        }
                        $total++;
                    }

                    $mailchimpActivity = [
                        'total'    => $total,
                        'open'     => $open,
                        'unopen'   => $unopen,
                        'click'    => $click,
                        'lastopen' => $lastopen,
                    ];
                }
            }
        }

        $recentSales                   = $isNew ? [] : $this->workspace->getCustomerRecentSales($orgId, $customerId);
        $rawRow                        = (array) $info;
        $rawRow['outstanding_balance'] = $outstandingBalance;
        $rawRow['sales_count']         = count($recentSales);
        $rawRow['total_spent']         = (float) ($stats->total ?? 0.0);
        if (! empty($info->package_id) && isset($packages[$info->package_id])) {
            $rawRow['package_name'] = $packages[$info->package_id];
        }
        $normalized = $isNew ? null : CustomerWorkspaceService::normalizeCustomerRow($rawRow);

        return [
            'isNew'                     => $isNew,
            'person_info'               => $info,
            'normalized'                => $normalized,
            'outstanding_sales'         => $outstandingSales,
            'outstanding_balance'       => $outstandingBalance,
            'recentSales'               => $recentSales,
            'employee'                  => $employeeName,
            'sales_tax_code_label'      => $taxCodeLabel,
            'packages'                  => $packages,
            'selected_package'          => $info->package_id,
            'use_destination_based_tax' => $this->config['use_destination_based_tax'],
            'stats'                     => $stats,
            'mailchimp_info'            => $mailchimpInfo,
            'mailchimp_activity'        => $mailchimpActivity,
            'currencySymbol'            => $this->currencySymbol(),
            'success'                   => $this->session->getFlashdata('success'),
            'error'                     => $this->session->getFlashdata('error'),
        ];
    }

    public function getIndex(): string
    {
        $orgId   = TenantContext::getOrganizationId();
        $page    = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage = 24;
        $filters = [
            'status'     => trim((string) ($this->request->getGet('status') ?? '')),
            'package_id' => (int) ($this->request->getGet('package_id') ?? 0),
            'sort'       => trim((string) ($this->request->getGet('sort') ?? 'name')),
            'q'          => trim((string) ($this->request->getGet('q') ?? '')),
        ];

        $data = $this->workspace->getWorkspaceData($orgId, $filters, $page, $perPage);

        return view('customers/manage', [
            'customers'      => $data['customers'],
            'totalCustomers' => $data['totalCustomers'],
            'counts'         => $data['counts'],
            'sumTotalSpent'  => $data['sumTotalSpent'],
            'sumReceivable'  => $data['sumReceivable'],
            'totalPoints'    => $data['totalPoints'],
            'byCity'         => $data['byCity'],
            'topSpenders'    => $data['topSpenders'],
            'packages'       => $data['packages'],
            'activeStatus'   => $filters['status'],
            'activePackage'  => $filters['package_id'],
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
        $person   = $this->customer->get_info($row_id);
        $stats    = $this->customer->get_stats((int) $person->person_id) ?? $this->emptyStats();
        $data_row = get_customer_data_row($person, $stats);

        return $this->response->setJSON($data_row);
    }

    public function getSearch(): ResponseInterface
    {
        $search = (string) ($this->request->getGet('search') ?? '');
        $limit  = $this->request->getGet('limit', FILTER_SANITIZE_NUMBER_INT);
        $offset = $this->request->getGet('offset', FILTER_SANITIZE_NUMBER_INT);
        $sort   = $this->sanitizeSortColumn(customer_headers(), $this->request->getGet('sort', FILTER_SANITIZE_FULL_SPECIAL_CHARS), 'people.person_id');
        $order  = $this->request->getGet('order', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

        $customers  = $this->customer->search($search, $limit, $offset, $sort, $order);
        $total_rows = $this->customer->get_found_rows($search);
        $data_rows  = [];

        foreach ($customers->getResult() as $person) {
            $stats       = $this->customer->get_stats((int) $person->person_id) ?? $this->emptyStats();
            $data_rows[] = get_customer_data_row($person, $stats);
        }

        return $this->response->setJSON(['total' => $total_rows, 'rows' => $data_rows]);
    }

    public function getSuggest(): ResponseInterface
    {
        $search      = (string) ($this->request->getGet('term') ?? '');
        $suggestions = $this->customer->get_search_suggestions($search);

        return $this->response->setJSON($suggestions);
    }

    public function suggest_search(): ResponseInterface
    {
        $search      = (string) ($this->request->getGet('term') ?? '');
        $suggestions = $this->customer->get_search_suggestions($search, 25, false);

        return $this->response->setJSON($suggestions);
    }

    public function getView(int $customer_id = NEW_ENTRY): string
    {
        $data = $this->buildCustomerViewData($customer_id);

        if ($this->request->isAJAX()) {
            return view('customers/modal_form', $data);
        }

        return view('customers/form', $data);
    }

    public function postSave(int $customer_id = NEW_ENTRY): ResponseInterface
    {
        $first_name = $this->nameize((string) ($this->request->getPost('first_name') ?? ''));
        $last_name  = $this->nameize((string) ($this->request->getPost('last_name') ?? ''));
        $email      = strtolower((string) ($this->request->getPost('email', FILTER_SANITIZE_EMAIL) ?? ''));

        if ($first_name === '' || $last_name === '') {
            $msg = lang('Common.first_name_required');
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['success' => false, 'message' => $msg, 'id' => NEW_ENTRY]);
            }
            $this->session->setFlashdata('error', $msg);

            return redirect()->to($customer_id === NEW_ENTRY ? 'customers/view/-1' : "customers/view/{$customer_id}");
        }

        if ($email !== '' && $this->customer->check_email_exists($email, $customer_id > 0 ? (string) $customer_id : '')) {
            $msg = lang('Customers.email_duplicate');
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['success' => false, 'message' => $msg, 'id' => NEW_ENTRY]);
            }
            $this->session->setFlashdata('error', $msg);

            return redirect()->to($customer_id === NEW_ENTRY ? 'customers/view/-1' : "customers/view/{$customer_id}");
        }

        $accountNumber = trim((string) ($this->request->getPost('account_number') ?? ''));
        if ($accountNumber !== '' && $this->customer->check_account_number_exists($accountNumber, $customer_id > 0 ? (string) $customer_id : '')) {
            $msg = lang('Customers.account_number_duplicate');
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['success' => false, 'message' => $msg, 'id' => NEW_ENTRY]);
            }
            $this->session->setFlashdata('error', $msg);

            return redirect()->to($customer_id === NEW_ENTRY ? 'customers/view/-1' : "customers/view/{$customer_id}");
        }

        $creditLimitInput = $this->request->getPost('credit_limit');
        $creditLimit      = ($creditLimitInput === '' || $creditLimitInput === null) ? null : parse_decimals((string) $creditLimitInput);
        $creditTermsRaw   = $this->request->getPost('credit_terms_days');
        $creditTermsDays  = ($creditTermsRaw === '' || $creditTermsRaw === null) ? 30 : filter_var($creditTermsRaw, FILTER_VALIDATE_INT);

        if (($creditLimit !== null && ($creditLimit === false || $creditLimit < 0))
            || $creditTermsDays === false
            || $creditTermsDays < 0
            || $creditTermsDays > 3650) {
            $msg = lang('Customers.credit_limit_invalid');
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['success' => false, 'message' => $msg, 'id' => NEW_ENTRY]);
            }
            $this->session->setFlashdata('error', $msg);

            return redirect()->to($customer_id === NEW_ENTRY ? 'customers/view/-1' : "customers/view/{$customer_id}");
        }

        $dateTime   = $this->parseSubmittedDateTime($this->request->getPost('date'));
        $employeeId = (int) ($this->request->getPost('employee_id', FILTER_SANITIZE_NUMBER_INT) ?: $this->employee->get_logged_in_employee_info()->person_id);

        $person_data = [
            'first_name'   => $first_name,
            'last_name'    => $last_name,
            'gender'       => $this->request->getPost('gender', FILTER_SANITIZE_NUMBER_INT),
            'email'        => $email,
            'phone_number' => (string) ($this->request->getPost('phone_number') ?? ''),
            'address_1'    => (string) ($this->request->getPost('address_1') ?? ''),
            'address_2'    => (string) ($this->request->getPost('address_2') ?? ''),
            'city'         => (string) ($this->request->getPost('city') ?? ''),
            'state'        => (string) ($this->request->getPost('state') ?? ''),
            'zip'          => (string) ($this->request->getPost('zip') ?? ''),
            'country'      => (string) ($this->request->getPost('country') ?? ''),
            'comments'     => (string) ($this->request->getPost('comments') ?? ''),
        ];

        $discountRaw   = (string) ($this->request->getPost('discount') ?? '');
        $customer_data = [
            'consent'           => $this->request->getPost('consent') !== null || empty($this->config['enforce_privacy']),
            'account_number'    => $accountNumber === '' ? null : $accountNumber,
            'tax_id'            => (string) ($this->request->getPost('tax_id') ?? ''),
            'company_name'      => trim((string) ($this->request->getPost('company_name') ?? '')) === '' ? null : trim((string) $this->request->getPost('company_name')),
            'discount'          => $discountRaw === '' ? 0.00 : parse_decimals($discountRaw),
            'discount_type'     => $this->request->getPost('discount_type') === null ? PERCENT : $this->request->getPost('discount_type', FILTER_SANITIZE_NUMBER_INT),
            'credit_limit'      => $creditLimit,
            'credit_terms_days' => $creditTermsDays,
            'package_id'        => ($this->request->getPost('package_id') ?? '') === '' ? null : $this->request->getPost('package_id'),
            'taxable'           => $this->request->getPost('taxable') !== null ? 1 : 0,
            'date'              => $dateTime->format('Y-m-d H:i:s'),
            'employee_id'       => $employeeId,
            'sales_tax_code_id' => ($this->request->getPost('sales_tax_code_id') ?? '') === '' ? null : $this->request->getPost('sales_tax_code_id', FILTER_SANITIZE_NUMBER_INT),
            'deleted'           => $this->request->getPost('deleted') !== null ? 1 : 0,
        ];

        if ($this->customer->save_customer($person_data, $customer_data, $customer_id)) {
            $mailchimp_status = $this->request->getPost('mailchimp_status');
            $this->mailchimp_lib->addOrUpdateMember(
                $this->_list_id,
                $email,
                $first_name,
                $last_name,
                $mailchimp_status === null ? '' : $mailchimp_status,
                ['vip' => $this->request->getPost('mailchimp_vip') !== null],
            );

            $savedId = $customer_id === NEW_ENTRY ? (int) $customer_data['person_id'] : $customer_id;
            $msg     = lang($customer_id === NEW_ENTRY ? 'Customers.successful_adding' : 'Customers.successful_updating') . ' ' . $first_name . ' ' . $last_name;

            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['success' => true, 'message' => $msg, 'id' => $savedId]);
            }
            $this->session->setFlashdata('success', $msg);

            return redirect()->to("customers/view/{$savedId}");
        }

        $errMsg = lang('Customers.error_adding_updating') . ' ' . $first_name . ' ' . $last_name;
        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['success' => false, 'message' => $errMsg, 'id' => NEW_ENTRY]);
        }
        $this->session->setFlashdata('error', $errMsg);

        return redirect()->to($customer_id === NEW_ENTRY ? 'customers/view/-1' : "customers/view/{$customer_id}");
    }

    public function postCheckEmail(): ResponseInterface
    {
        $email     = strtolower((string) ($this->request->getPost('email', FILTER_SANITIZE_EMAIL) ?? ''));
        $person_id = (string) ($this->request->getPost('person_id', FILTER_SANITIZE_NUMBER_INT) ?? '');

        $exists = $this->customer->check_email_exists($email, $person_id);

        return $this->response->setJSON(! $exists ? 'true' : 'false');
    }

    public function postCheckAccountNumber(): ResponseInterface
    {
        $exists = $this->customer->check_account_number_exists(
            (string) ($this->request->getPost('account_number') ?? ''),
            (string) ($this->request->getPost('person_id', FILTER_SANITIZE_NUMBER_INT) ?? ''),
        );

        return $this->response->setJSON(! $exists ? 'true' : 'false');
    }

    public function postDelete(): ResponseInterface
    {
        $rawIds = $this->request->getPost('ids');
        $ids    = is_array($rawIds) ? $rawIds : explode(',', (string) $rawIds);
        $ids    = array_values(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0));

        if ($ids === []) {
            return $this->response->setJSON(['success' => false, 'message' => lang('Customers.none_selected')]);
        }

        $customers_info = $this->customer->get_multiple_info($ids);
        $count          = 0;

        foreach ($customers_info->getResult() as $info) {
            if ($this->customer->delete($info->person_id)) {
                $this->mailchimp_lib->removeMember($this->_list_id, $info->email);
                $count++;
            }
        }

        if ($count === count($ids)) {
            return $this->response->setJSON([
                'success' => true,
                'message' => lang('Customers.successful_deleted') . ' ' . $count . ' ' . lang('Customers.one_or_multiple'),
            ]);
        }

        return $this->response->setJSON(['success' => false, 'message' => lang('Customers.cannot_be_deleted')]);
    }

    public function postRestore(): ResponseInterface
    {
        $rawIds = $this->request->getPost('ids');
        $ids    = is_array($rawIds) ? $rawIds : explode(',', (string) $rawIds);
        $ids    = array_values(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0));

        if ($ids !== []) {
            $this->db->table('customers')
                ->whereIn('person_id', $this->customer->restorablePeople($ids))
                ->where('deleted', 1)->update(['deleted' => 0]);
            $restored = $this->db->affectedRows();

            return $this->response->setJSON([
                'success' => $restored > 0,
                'message' => $restored > 0 ? $restored . ' customer(s) restored.' : lang('Common.not_authorized'),
            ]);
        }

        return $this->response->setJSON(['success' => false, 'message' => lang('Customers.none_selected')]);
    }

    public function getCsv(): DownloadResponse
    {
        $name = 'importCustomers.csv';
        $data = file_get_contents(WRITEPATH . "uploads/{$name}");

        return $this->response->download($name, $data);
    }

    public function getCsvImport(): string
    {
        return view('customers/form_csv_import');
    }

    public function postImportCsvFile(): ResponseInterface
    {
        if (empty($_FILES['file_path']) || $_FILES['file_path']['error'] !== UPLOAD_ERR_OK) {
            return $this->response->setJSON(['success' => false, 'message' => lang('Customers.csv_import_failed')]);
        }

        if (($handle = fopen($_FILES['file_path']['tmp_name'], 'rb')) !== false) {
            fgetcsv($handle);
            $i         = 1;
            $failCodes = [];

            while (($data = fgetcsv($handle)) !== false) {
                $consent = $data[3] === '' ? 0 : 1;

                if (count($data) >= 16 && $consent) {
                    $email = filter_var(strtolower($data[4]), FILTER_SANITIZE_EMAIL);

                    if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $failCodes[] = 'Row ' . $i . ': Invalid email format';
                        $i++;

                        continue;
                    }

                    $person_data = [
                        'first_name'   => $data[0],
                        'last_name'    => $data[1],
                        'gender'       => $data[2],
                        'email'        => $email,
                        'phone_number' => $data[5],
                        'address_1'    => $data[6],
                        'address_2'    => $data[7],
                        'city'         => $data[8],
                        'state'        => $data[9],
                        'zip'          => $data[10],
                        'country'      => $data[11],
                        'comments'     => $data[12],
                    ];

                    $customer_data = [
                        'consent'       => $consent,
                        'company_name'  => $data[13],
                        'discount'      => $data[15],
                        'discount_type' => $data[16],
                        'taxable'       => $data[17] === '' ? 0 : 1,
                        'date'          => date('Y-m-d H:i:s'),
                        'employee_id'   => $this->employee->get_logged_in_employee_info()->person_id,
                    ];
                    $account_number = $data[14];

                    $invalidated = $this->customer->check_email_exists($email);

                    if ($account_number !== '') {
                        $customer_data['account_number'] = $account_number;
                        $invalidated &= $this->customer->check_account_number_exists($account_number);
                    }
                } else {
                    $invalidated = true;
                }

                if ($invalidated) {
                    $failCodes[] = $i;
                    log_message('error', "Row {$i} was not imported: Either email or account number already exist or data was invalid.");
                } elseif ($this->customer->save_customer($person_data, $customer_data)) {
                    $this->mailchimp_lib->addOrUpdateMember($this->_list_id, $person_data['email'], $person_data['first_name'], '', $person_data['last_name']);
                } else {
                    $failCodes[] = $i;
                }

                $i++;
            }

            if (count($failCodes) > 0) {
                $message = lang('Customers.csv_import_partially_failed', [count($failCodes), implode(', ', $failCodes)]);

                return $this->response->setJSON(['success' => false, 'message' => $message]);
            }

            return $this->response->setJSON(['success' => true, 'message' => lang('Customers.csv_import_success')]);
        }

        return $this->response->setJSON(['success' => false, 'message' => lang('Customers.csv_import_nodata_wrongformat')]);
    }

    public function getPrint(int $customerId): RedirectResponse|string
    {
        $data = $this->buildCustomerViewData($customerId);
        if ($data['isNew']) {
            $this->session->setFlashdata('error', 'Customer not found.');

            return redirect()->to('customers');
        }

        return view('customers/customer_doc', [
            'personInfo'       => $data['person_info'],
            'normalized'       => $data['normalized'],
            'outstandingSales' => $data['outstanding_sales'],
            'stats'            => $data['stats'],
            'config'           => $this->config,
        ]);
    }

    public function getPdf(int $customerId): ResponseInterface
    {
        $data = $this->buildCustomerViewData($customerId);
        if ($data['isNew']) {
            $this->session->setFlashdata('error', 'Customer not found.');

            return redirect()->to('customers');
        }

        $doc = EnterpriseDocumentBuilder::fromCustomerProfile(
            $data['person_info'],
            $data['normalized'],
            $data['outstanding_sales'],
            $data['stats'],
            $this->config,
        );

        helper('dompdf');
        $html     = view('partial/doc_templates/pdf_enterprise', ['doc' => $doc]);
        $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) (($doc['number'] ?? '') ?: 'customer-' . $customerId)) . '.pdf';

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
            ->setBody((string) create_pdf($html));
    }
}
