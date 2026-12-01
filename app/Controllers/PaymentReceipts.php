<?php

namespace App\Controllers;

use App\Libraries\TenantContext;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\PaymentReceipt;
use CodeIgniter\HTTP\Exceptions\RedirectException;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use Config\Services;
use DateTime;

class PaymentReceipts extends Secure_Controller
{
    private PaymentReceipt $receipt;
    private Customer $customer;

    public function __construct()
    {
        $personId = (int) session()->get('person_id');
        if (model(Employee::class)->has_grant('payments_receipts', $personId)) {
            parent::__construct('payments', 'payments_receipts');
        } else {
            parent::__construct('sales');
        }

        $this->receipt  = model(PaymentReceipt::class);
        $this->customer = model(Customer::class);
    }

    public function getIndex(): string
    {
        $filters = [
            'start_date'  => $this->request->getGet('start_date') ?? date('Y-m-01'),
            'end_date'    => $this->request->getGet('end_date') ?? date('Y-m-t'),
            'customer_id' => $this->request->getGet('customer_id') ?? '',
            'status'      => $this->request->getGet('status') ?? '',
        ];

        $receipts        = $this->receipt->get_receipts_list($filters);
        $customers       = $this->customer->get_all();
        $customerOptions = ['' => lang('Common.all') . ' ' . lang('Customers.customer')] + $this->buildCustomerOptions($customers->getResultArray());
        $statuses        = ['draft', 'confirmed', 'reversed', 'refunded'];

        return view('payment_receipts/index', [
            'filters'         => $filters,
            'receipts'        => $receipts,
            'customers'       => $customers,
            'customerOptions' => $customerOptions,
            'statuses'        => $statuses,
            'success'         => $this->session->getFlashdata('success'),
            'error'           => $this->session->getFlashdata('error'),
        ]);
    }

    public function getSearch(): ResponseInterface
    {
        $search = (string) $this->request->getGet('search');

        if (empty($search)) {
            return $this->response->setJSON(['error' => lang('Common.invalid_data')]);
        }

        $receipts = $this->receipt->search($search);

        return $this->response->setJSON(['receipts' => $receipts]);
    }

    public function getRow(int $receiptId): ResponseInterface
    {
        $receipt = $this->receipt->get_info($receiptId);

        if (empty($receipt->receipt_id)) {
            return $this->response->setJSON(['error' => lang('Common.record_not_found')]);
        }

        $actions = $this->receipt->get_receipt_actions($receiptId);

        return $this->response->setJSON([
            'receipt' => $receipt,
            'actions' => $actions,
        ]);
    }

    public function getEdit(int $receiptId = NEW_ENTRY): string
    {
        $receipt = $receiptId > 0 ? $this->receipt->get_info($receiptId) : null;

        $prefill = [
            'customer_id'       => (int) ($this->request->getGet('customer_id') ?? 0),
            'invoice_reference' => trim((string) ($this->request->getGet('invoice_reference', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? '')),
            'payment_amount'    => trim((string) ($this->request->getGet('payment_amount', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? '')),
        ];

        $customerOptions = ['' => lang('Common.none_selected_text')] + $this->buildCustomerOptions($this->customer->get_all()->getResultArray());

        return view('payment_receipts/form', [
            'receipt'         => is_array($receipt) ? (object) $receipt : $receipt,
            'paymentMethods'  => $this->getNonDuePaymentMethods(),
            'customerOptions' => $customerOptions,
            'openInvoices'    => $this->getRecentInvoices(),
            'prefill'         => $prefill,
            'success'         => $this->session->getFlashdata('success'),
            'error'           => $this->session->getFlashdata('error'),
        ]);
    }

    public function postSave(int $receiptId = NEW_ENTRY): ResponseInterface
    {
        $postedReceiptId = (int) ($this->request->getPost('receipt_id') ?: NEW_ENTRY);
        if ($receiptId === NEW_ENTRY && $postedReceiptId > 0) {
            $receiptId = $postedReceiptId;
        }
        $isNewReceipt = $receiptId === NEW_ENTRY;

        $customerId           = (int) $this->request->getPost('customer_id');
        $paymentDate          = trim((string) ($this->request->getPost('payment_date') ?: date('Y-m-d')));
        $invoiceReference     = trim((string) $this->request->getPost('invoice_reference', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $paymentAmount        = parse_decimals((string) $this->request->getPost('payment_amount'));
        $paymentMethod        = trim((string) $this->request->getPost('payment_method', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $transactionReference = trim((string) $this->request->getPost('transaction_reference', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $receivedBy           = (int) ($this->session->get('person_id') ?: 1);
        $depositAccount       = trim((string) $this->request->getPost('deposit_account', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $description          = trim((string) $this->request->getPost('description', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $attachment           = trim((string) $this->request->getPost('attachment', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $status               = trim((string) ($this->request->getPost('status', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: 'confirmed'));

        if (! in_array($status, ['draft', 'confirmed', 'reversed', 'refunded'], true)) {
            $status = 'confirmed';
        }

        $paymentMethods = array_values($this->getNonDuePaymentMethods());

        if (
            $customerId <= 0
            || ! $this->isValidDate($paymentDate)
            || $paymentAmount === false
            || (float) $paymentAmount <= 0
            || ! in_array($paymentMethod, $paymentMethods, true)
        ) {
            $this->session->setFlashdata('error', lang('Payments.invalid_payment_data'));

            return redirect()->to('payment_receipts/edit' . ($isNewReceipt ? '' : '/' . $receiptId));
        }

        $receiptData = [
            'customer_id'           => $customerId,
            'payment_date'          => $paymentDate,
            'invoice_reference'     => $invoiceReference === '' ? null : $invoiceReference,
            'payment_amount'        => round((float) $paymentAmount, 2),
            'payment_method'        => $paymentMethod,
            'transaction_reference' => $transactionReference === '' ? null : $transactionReference,
            'received_by'           => $receivedBy,
            'deposit_account'       => $depositAccount,
            'description'           => $description === '' ? null : $description,
            'attachment'            => $attachment === '' ? null : $attachment,
            'status'                => $status,
            'updated_by'            => $receivedBy,
        ];

        if ($isNewReceipt) {
            $receiptData['created_by'] = $receivedBy;
        } else {
            $receiptData['receipt_id'] = $receiptId;
        }

        if ($status === 'reversed' || $status === 'refunded') {
            $receiptData['reversal_receipt_id'] = ($status === 'reversed' && ! $isNewReceipt) ? $receiptId : null;
            $receiptData['refund_receipt_id']   = ($status === 'refunded' && ! $isNewReceipt) ? $receiptId : null;
        }

        $savedReceiptId = $this->receipt->save_value($receiptData);

        if ($savedReceiptId < 1) {
            $this->session->setFlashdata('error', lang('Payments.save_receipt_failed'));

            return redirect()->to('payment_receipts/edit' . ($isNewReceipt ? '' : '/' . $receiptId));
        }

        $this->session->setFlashdata('success', lang('Payments.save_receipt_success'));

        return redirect()->to('payment_receipts');
    }

    public function getReceipt(int $receiptId): string
    {
        $receipt = $this->receipt->get_info($receiptId);

        if (empty($receipt->receipt_id)) {
            throw new RedirectException('no_access/payments_receipts', 403);
        }

        return view('payment_receipts/receipt', [
            'receipt' => $receipt,
            'actions' => $this->receipt->get_receipt_actions($receiptId),
        ]);
    }

    public function getSendPdf(int $receiptId): ResponseInterface
    {
        $receipt = $this->receipt->get_info($receiptId);

        if (empty($receipt->receipt_id)) {
            return $this->response->setJSON(['error' => lang('Common.record_not_found')]);
        }

        $personId = $this->session->get('person_id');
        if (! $this->employee->has_grant('reports_payments', $personId)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => lang('Common.not_authorized')]);
        }

        $view = Services::renderer();
        $html = $view->setData(['receipt' => $receipt])->render('payment_receipts/receipt_pdf', $receipt);

        helper('dompdf');
        $filename = sys_get_temp_dir() . '/' . lang('Payments.receipt') . '-' . $receipt->receipt_number . '.pdf';

        if (file_put_contents($filename, create_pdf($html)) !== false) {
            $result = $this->email_lib->sendEmail($receipt->email, lang('Payments.receipt') . ' - ' . $receipt->receipt_number, '', $filename);
            unlink($filename);

            return $this->response->setJSON(['success' => $result]);
        }

        return $this->response->setJSON(['error' => lang('Common.failed_to_generate_pdf')]);
    }

    public function getPdf(int $receiptId): ResponseInterface
    {
        $receipt = $this->receipt->get_info($receiptId);

        if (empty($receipt->receipt_id)) {
            throw new RedirectException('no_access/payments_receipts', 403);
        }

        helper('dompdf');
        $html     = view('payment_receipts/receipt_pdf', ['receipt' => $receipt]);
        $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) ($receipt->receipt_number ?: ('receipt-' . $receiptId))) . '.pdf';

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
            ->setBody((string) create_pdf($html));
    }

    private function getNonDuePaymentMethods(): array
    {
        $methods = array_values(array_diff(array_values(get_payment_options()), [lang('Sales.due')]));
        if (! in_array('Mobile Money', $methods, true)) {
            $methods[] = 'Mobile Money';
        }

        return array_combine($methods, $methods);
    }

    private function buildCustomerOptions(array $customerRows): array
    {
        $options = [];

        foreach ($customerRows as $row) {
            $personId = (int) ($row['person_id'] ?? 0);
            if ($personId <= 0) {
                continue;
            }
            $name = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
            if (! empty($row['company_name'])) {
                $name .= ($name !== '' ? ' [' : '') . $row['company_name'] . ($name !== '' ? ']' : '');
            }
            $options[$personId] = $name !== '' ? $name : ('Customer #' . $personId);
        }

        return $options;
    }

    private function getRecentInvoices(): array
    {
        $db      = Database::connect();
        $builder = $db->table('sales AS s')
            ->select('s.sale_id, s.invoice_number, s.customer_id, p.first_name, p.last_name')
            ->join('people AS p', 'p.person_id = s.customer_id', 'left')
            ->where('s.sale_status', COMPLETED)
            ->where('s.invoice_number IS NOT NULL', null, false)
            ->where('s.invoice_number !=', '')
            ->orderBy('s.sale_id', 'DESC')
            ->limit(100);

        if ($db->fieldExists('organization_id', 'sales')) {
            $builder->where('s.organization_id', TenantContext::getOrganizationId());
        }

        return $builder->get()->getResultArray();
    }

    private function isValidDate(string $date): bool
    {
        $dateObject = DateTime::createFromFormat('!Y-m-d', $date);

        return $dateObject !== false && $dateObject->format('Y-m-d') === $date;
    }
}
