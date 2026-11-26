<?php

namespace App\Controllers;

use App\Models\Customer;
use App\Models\PaymentReceipt;
use CodeIgniter\HTTP\Exceptions\RedirectException;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;
use DateTime;

class PaymentReceipts extends Secure_Controller
{
    private PaymentReceipt $receipt;
    private Customer $customer;

    public function __construct()
    {
        parent::__construct('payments', 'payments_receipts');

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

        $receipts  = $this->receipt->get_receipts_list($filters);
        $customers = $this->customer->get_all();
        $statuses  = ['draft', 'confirmed', 'reversed', 'refunded'];

        return view('payment_receipts/index', [
            'filters'   => $filters,
            'receipts'  => $receipts,
            'customers' => $customers,
            'statuses'  => $statuses,
            'success'   => $this->session->getFlashdata('success'),
            'error'     => $this->session->getFlashdata('error'),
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

    public function postSave(int $receiptId = -1): ResponseInterface
    {
        $isNewReceipt = $receiptId === NEW_ENTRY;

        $customerId           = (int) $this->request->getPost('customer_id');
        $paymentDate          = (string) $this->request->getPost('payment_date');
        $invoiceReference     = (string) $this->request->getPost('invoice_reference', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $paymentAmount        = parse_decimals((string) $this->request->getPost('payment_amount'));
        $paymentMethod        = (string) $this->request->getPost('payment_method', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $transactionReference = (string) $this->request->getPost('transaction_reference', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $receivedBy           = (int) $this->session->get('person_id');
        $depositAccount       = (string) $this->request->getPost('deposit_account', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $description          = trim((string) $this->request->getPost('description', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $attachment           = (string) $this->request->getPost('attachment', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $status               = (string) $this->request->getPost('status', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

        $paymentMethods = array_values(array_diff(array_values(get_payment_options()), [lang('Sales.due')]));

        if (
            $customerId === 0
            || ! $this->isValidDate($paymentDate)
            || $paymentAmount === false
            || $paymentAmount <= 0
            || ! in_array($paymentMethod, $paymentMethods, true)
        ) {
            $this->session->setFlashdata('error', lang('Payments.invalid_payment_data'));

            return redirect()->to('payment_receipts' . ($isNewReceipt ? '' : '/' . $receiptId));
        }

        $receiptData = [
            'receipt_id'            => $receiptId === NEW_ENTRY ? NEW_ENTRY : $receiptId,
            'customer_id'           => $customerId,
            'payment_date'          => $paymentDate,
            'invoice_reference'     => $invoiceReference === '' ? null : $invoiceReference,
            'payment_amount'        => $paymentAmount,
            'payment_method'        => $paymentMethod,
            'transaction_reference' => $transactionReference === '' ? null : $transactionReference,
            'received_by'           => $receivedBy,
            'deposit_account'       => $depositAccount,
            'description'           => $description === '' ? null : $description,
            'attachment'            => $attachment === '' ? null : $attachment,
            'status'                => $status,
            'updated_by'            => $receivedBy,
        ];

        if ($status === 'reversed' || $status === 'refunded') {
            $receiptData['reversal_receipt_id'] = $status === 'reversed' ? $receiptId : null;
            $receiptData['refund_receipt_id']   = $status === 'refunded' ? $receiptId : null;
        }

        $savedReceiptId = $this->receipt->save_value($receiptData);

        if ($savedReceiptId === -1) {
            $this->session->setFlashdata('error', lang('Payments.save_receipt_failed'));

            return redirect()->to('payment_receipts' . ($isNewReceipt ? '' : '/' . $receiptId));
        }

        $this->session->setFlashdata('success', lang('Payments.save_receipt_success'));

        return redirect()->to('payment_receipts' . ($isNewReceipt ? '' : '/' . $savedReceiptId));
    }

    public function getReceipt(int $receiptId): ResponseInterface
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

    private function isValidDate(string $date): bool
    {
        $dateObject = DateTime::createFromFormat('!Y-m-d', $date);

        return $dateObject !== false && $dateObject->format('Y-m-d') === $date;
    }
}
