<?php

namespace App\Controllers;

use App\Models\Customer;
use App\Models\DebitNote;
use App\Models\Supplier;
use CodeIgniter\HTTP\Exceptions\RedirectException;
use CodeIgniter\HTTP\ResponseInterface;
use DateTime;

class DebitNotes extends Secure_Controller
{
    private DebitNote $debitNote;
    private Customer $customer;
    private Supplier $supplier;

    public function __construct()
    {
        parent::__construct('accounting', 'debit_notes');

        $this->debitNote = model(DebitNote::class);
        $this->customer  = model(Customer::class);
        $this->supplier  = model(Supplier::class);
    }

    public function getIndex(): string
    {
        $filters = [
            'start_date'  => $this->request->getGet('start_date') ?? date('Y-m-01'),
            'end_date'    => $this->request->getGet('end_date') ?? date('Y-m-t'),
            'customer_id' => $this->request->getGet('customer_id') ?? '',
            'supplier_id' => $this->request->getGet('supplier_id') ?? '',
            'status'      => $this->request->getGet('status') ?? '',
        ];

        $debitNotes = $this->debitNote->get_debit_notes_list($filters);
        $customers  = $this->customer->get_all();
        $suppliers  = $this->supplier->get_all();
        $statuses   = ['draft', 'pending_approval', 'approved', 'issued', 'settled', 'cancelled'];

        return view('debit_notes/index', [
            'filters'    => $filters,
            'debitNotes' => $debitNotes,
            'customers'  => $customers,
            'suppliers'  => $suppliers,
            'statuses'   => $statuses,
            'success'    => $this->session->getFlashdata('success'),
            'error'      => $this->session->getFlashdata('error'),
        ]);
    }

    public function getSearch(): ResponseInterface
    {
        $search = (string) $this->request->getGet('search');

        if (empty($search)) {
            return $this->response->setJSON(['error' => lang('Common.invalid_data')]);
        }

        $debitNotes = $this->debitNote->search($search);

        return $this->response->setJSON(['debitNotes' => $debitNotes]);
    }

    public function getRow(int $debitNoteId): ResponseInterface
    {
        $debitNote = $this->debitNote->get_info($debitNoteId);

        if (empty($debitNote->debit_note_id)) {
            return $this->response->setJSON(['error' => lang('Common.record_not_found')]);
        }

        $actions = $this->debitNote->get_debit_note_actions($debitNoteId);

        return $this->response->setJSON([
            'debitNote' => $debitNote,
            'actions'   => $actions,
        ]);
    }

    public function postSave(int $debitNoteId = -1): ResponseInterface
    {
        $isNewDebitNote = $debitNoteId === NEW_ENTRY;

        $customerId            = (int) $this->request->getPost('customer_id') ?? null;
        $supplierId            = (int) $this->request->getPost('supplier_id') ?? null;
        $originalInvoiceId     = (int) $this->request->getPost('original_invoice_id') ?? null;
        $originalInvoiceNumber = (string) $this->request->getPost('original_invoice_number', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $debitNoteDate         = (string) $this->request->getPost('debit_note_date');
        $reasonCode            = (string) $this->request->getPost('reason_code', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $adjustmentReason      = (string) $this->request->getPost('adjustment_reason', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $additionalCharge      = parse_decimals((string) $this->request->getPost('additional_charge'));
        $quantity              = parse_decimals((string) $this->request->getPost('quantity'));
        $unitPrice             = parse_decimals((string) $this->request->getPost('unit_price'));
        $taxAmount             = parse_decimals((string) $this->request->getPost('tax_amount'));
        $taxType               = (string) $this->request->getPost('tax_type', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $supportingDocuments   = (string) $this->request->getPost('supporting_documents', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $approvalDetails       = (string) $this->request->getPost('approval_details', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $status                = (string) $this->request->getPost('status', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

        // Validation
        if (
            ($customerId === null && $supplierId === null)
            || ! $this->isValidDate($debitNoteDate)
            || $additionalCharge === false
            || $taxAmount === false
            || ($unitPrice === false && $additionalCharge === false)
        ) {
            $this->session->setFlashdata('error', lang('DebitNotes.invalid_debit_note_data'));

            return redirect()->to('debit_notes' . ($isNewDebitNote ? '' : '/' . $debitNoteId));
        }

        $debitNoteData = [
            'debit_note_id'           => $debitNoteId === NEW_ENTRY ? NEW_ENTRY : $debitNoteId,
            'customer_id'             => $customerId,
            'supplier_id'             => $supplierId,
            'original_invoice_id'     => $originalInvoiceId,
            'original_invoice_number' => $originalInvoiceNumber === '' ? null : $originalInvoiceNumber,
            'debit_note_date'         => $debitNoteDate,
            'reason_code'             => $reasonCode === '' ? null : $reasonCode,
            'adjustment_reason'       => $adjustmentReason === '' ? null : $adjustmentReason,
            'additional_charge'       => $additionalCharge,
            'quantity'                => $quantity ?? 1,
            'unit_price'              => $unitPrice,
            'tax_amount'              => $taxAmount,
            'tax_type'                => $taxType,
            'supporting_documents'    => $supportingDocuments === '' ? null : $supportingDocuments,
            'approval_details'        => $approvalDetails === '' ? null : $approvalDetails,
            'status'                  => $status,
            'created_by'              => $this->session->get('person_id'),
        ];

        $savedDebitNoteId = $this->debitNote->save_value($debitNoteData);

        if ($savedDebitNoteId === -1) {
            $this->session->setFlashdata('error', lang('DebitNotes.save_debit_note_failed'));

            return redirect()->to('debit_notes' . ($isNewDebitNote ? '' : '/' . $debitNoteId));
        }

        $this->session->setFlashdata('success', lang('DebitNotes.save_debit_note_success'));

        return redirect()->to('debit_notes' . ($isNewDebitNote ? '' : '/' . $savedDebitNoteId));
    }

    public function postApprove(int $debitNoteId): ResponseInterface
    {
        $approverId      = $this->session->get('person_id');
        $approvalDetails = (string) $this->request->getPost('approval_details', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

        $success = $this->debitNote->approve_debit_note($debitNoteId, $approverId, $approvalDetails);

        if ($success) {
            $this->session->setFlashdata('success', lang('DebitNotes.approve_debit_note_success'));
        } else {
            $this->session->setFlashdata('error', lang('DebitNotes.approve_debit_note_failed'));
        }

        return redirect()->to('debit_notes/' . $debitNoteId);
    }

    public function postIssue(int $debitNoteId): ResponseInterface
    {
        $issuerId = $this->session->get('person_id');

        $success = $this->debitNote->issue_debit_note($debitNoteId, $issuerId);

        if ($success) {
            $this->session->setFlashdata('success', lang('DebitNotes.issue_debit_note_success'));
        } else {
            $this->session->setFlashdata('error', lang('DebitNotes.issue_debit_note_failed'));
        }

        return redirect()->to('debit_notes/' . $debitNoteId);
    }

    public function postSettle(int $debitNoteId): ResponseInterface
    {
        $settlerId = $this->session->get('person_id');

        $success = $this->debitNote->settle_debit_note($debitNoteId, $settlerId);

        if ($success) {
            $this->session->setFlashdata('success', lang('DebitNotes.settle_debit_note_success'));
        } else {
            $this->session->setFlashdata('error', lang('DebitNotes.settle_debit_note_failed'));
        }

        return redirect()->to('debit_notes/' . $debitNoteId);
    }

    public function postCancel(int $debitNoteId): ResponseInterface
    {
        $cancelerId = $this->session->get('person_id');
        $reason     = (string) $this->request->getPost('cancellation_reason', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

        $success = $this->debitNote->cancel_debit_note($debitNoteId, $cancelerId, $reason);

        if ($success) {
            $this->session->setFlashdata('success', lang('DebitNotes.cancel_debit_note_success'));
        } else {
            $this->session->setFlashdata('error', lang('DebitNotes.cancel_debit_note_failed'));
        }

        return redirect()->to('debit_notes/' . $debitNoteId);
    }

    public function getDebitNote(int $debitNoteId): ResponseInterface
    {
        $debitNote = $this->debitNote->get_info($debitNoteId);

        if (empty($debitNote->debit_note_id)) {
            throw new RedirectException('no_access/accounting_debit_notes', 403);
        }

        return view('debit_notes/debit_note', [
            'debitNote' => $debitNote,
            'actions'   => $this->debitNote->get_debit_note_actions($debitNoteId),
        ]);
    }

    public function getPdf(int $debitNoteId): ResponseInterface
    {
        $debitNote = $this->debitNote->get_info($debitNoteId);

        if (empty($debitNote->debit_note_id)) {
            throw new RedirectException('no_access/accounting_debit_notes', 403);
        }

        helper('dompdf');
        $html     = view('debit_notes/debit_note_pdf', ['debitNote' => $debitNote]);
        $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) ($debitNote->debit_note_number ?: ('debit-note-' . $debitNoteId))) . '.pdf';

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
