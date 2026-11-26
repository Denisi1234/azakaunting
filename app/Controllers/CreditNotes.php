<?php

namespace App\Controllers;

use App\Libraries\Email_lib;
use App\Models\CreditNote;
use App\Models\Stock_location;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Config\OSPOS;
use Throwable;

class CreditNotes extends Secure_Controller
{
    private CreditNote $creditNote;
    private Stock_location $stockLocation;

    public function __construct()
    {
        parent::__construct('credit_notes');

        $this->creditNote    = model(CreditNote::class);
        $this->stockLocation = model(Stock_location::class);
    }

    public function getIndex(): string
    {
        $filters = [
            'status'      => $this->request->getGet('status', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
            'customer_id' => $this->request->getGet('customer_id', FILTER_SANITIZE_NUMBER_INT),
            'start_date'  => $this->request->getGet('start_date', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
            'end_date'    => $this->request->getGet('end_date', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
            'search'      => $this->request->getGet('search', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
        ];

        $personId  = (int) $this->session->get('person_id');
        $canManage = $this->employee->has_grant('employees', $personId);
        $notes     = $this->creditNote->getAll($filters);

        foreach ($notes as &$note) {
            $note->can_edit = $note->status === CreditNote::STATUS_DRAFT
                && ($canManage || (int) $note->created_by === $personId);
            $note->can_approve = $note->status === CreditNote::STATUS_PENDING_APPROVAL
                && $this->employee->has_grant('credit_notes_approve', $personId)
                && (int) $note->created_by !== $personId;
            $note->can_issue = $note->status === CreditNote::STATUS_APPROVED
                && $this->employee->has_grant('credit_notes_issue', $personId);
            $note->can_apply = in_array($note->status, [CreditNote::STATUS_ISSUED, CreditNote::STATUS_APPLIED], true)
                && $note->remaining_amount > 0
                && $this->employee->has_grant('credit_notes_apply', $personId);
            $note->can_refund = $note->status === CreditNote::STATUS_ISSUED
                && $note->remaining_amount > 0
                && $this->employee->has_grant('credit_notes_refund', $personId);
        }
        unset($note);

        return view('credit_notes/index', [
            'notes'    => $notes,
            'filters'  => $filters,
            'statuses' => $this->statusOptions(),
            'metrics'  => $this->creditNote->getDashboardMetrics(),
            'success'  => $this->session->getFlashdata('success'),
            'error'    => $this->session->getFlashdata('error'),
        ]);
    }

    public function getSearch(): ResponseInterface
    {
        $filters = [
            'status'     => $this->request->getGet('status', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
            'start_date' => $this->request->getGet('start_date', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
            'end_date'   => $this->request->getGet('end_date', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
            'search'     => $this->request->getGet('search', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
        ];

        $notes = $this->creditNote->getAll($filters);
        $rows  = [];

        foreach ($notes as $note) {
            $rows[] = [
                'credit_note_id'     => $note->credit_note_id,
                'credit_note_number' => esc($note->credit_note_number),
                'customer_name'      => esc($note->company_name ?: $note->customer_name),
                'invoice_number'     => esc($note->invoice_number ?: '#' . $note->sale_id),
                'credit_date'        => esc($note->credit_date),
                'total_amount'       => to_currency($note->total_amount),
                'remaining_amount'   => to_currency($note->remaining_amount),
                'status'             => esc($note->status),
                'view'               => anchor("credit_notes/view/{$note->credit_note_id}", '<span class="glyphicon glyphicon-eye-open"></span>', ['title' => lang('Common.view')]),
            ];
        }

        return $this->response->setJSON([
            'total' => count($rows),
            'rows'  => $rows,
        ]);
    }

    public function getView(int $data_item_id = -1): RedirectResponse|string
    {
        $note = $this->creditNote->getInfo($data_item_id);
        if ($note === null) {
            return $this->failure('CreditNotes.error_invalid_note');
        }

        $personId  = (int) $this->session->get('person_id');
        $canManage = $this->employee->has_grant('employees', $personId);

        return view('credit_notes/view', [
            'note'                 => $note,
            'items'                => $this->creditNote->getItems($data_item_id),
            'allocations'          => $this->creditNote->getAllocations($data_item_id),
            'refunds'              => $this->creditNote->getRefunds($data_item_id),
            'events'               => $this->creditNote->getEvents($data_item_id),
            'attachments'          => $this->creditNote->getAttachments($data_item_id),
            'outstanding_invoices' => $this->creditNote->getCustomerInvoices((int) $note->customer_id),
            'refund_methods'       => $this->refundMethods(),
            'can_edit'             => $note->status === CreditNote::STATUS_DRAFT
                && ($canManage || (int) $note->created_by === $personId),
            'can_approve' => $note->status === CreditNote::STATUS_PENDING_APPROVAL
                && $this->employee->has_grant('credit_notes_approve', $personId)
                && (int) $note->created_by !== $personId,
            'can_issue' => $note->status === CreditNote::STATUS_APPROVED
                && $this->employee->has_grant('credit_notes_issue', $personId),
            'can_apply' => in_array($note->status, [CreditNote::STATUS_ISSUED, CreditNote::STATUS_APPLIED], true)
                && $note->remaining_amount > 0
                && $this->employee->has_grant('credit_notes_apply', $personId),
            'can_refund' => $note->status === CreditNote::STATUS_ISSUED
                && $note->remaining_amount > 0
                && $this->employee->has_grant('credit_notes_refund', $personId),
            'can_cancel' => in_array($note->status, [CreditNote::STATUS_DRAFT, CreditNote::STATUS_PENDING_APPROVAL, CreditNote::STATUS_APPROVED], true)
                && $this->employee->has_grant('credit_notes_cancel', $personId),
            'can_email' => ! empty($note->email),
            'success'   => $this->session->getFlashdata('success'),
            'error'     => $this->session->getFlashdata('error'),
        ]);
    }

    public function getCreate(): string
    {
        $saleId  = (int) ($this->request->getGet('sale_id') ?? 0);
        $invoice = $saleId > 0 ? $this->creditNote->getInvoiceForCredit($saleId) : null;

        if ($saleId > 0 && $invoice === null) {
            $this->session->setFlashdata('error', lang('CreditNotes.error_invalid_invoice'));
        }

        return view('credit_notes/form', $this->formData(null, $invoice === null ? null : $saleId));
    }

    public function getEdit(int $data_item_id = -1): RedirectResponse|string
    {
        $note = $this->creditNote->getInfo($data_item_id);
        if ($note === null || ! $this->canEdit($note)) {
            return $this->failure('CreditNotes.error_invalid_note');
        }

        if ($note->status !== CreditNote::STATUS_DRAFT) {
            return $this->failure('CreditNotes.error_not_draft');
        }

        return view('credit_notes/form', $this->formData($note, (int) $note->sale_id));
    }

    public function postSave(?int $creditNoteId = null): RedirectResponse
    {
        if ($creditNoteId !== null) {
            $note = $this->creditNote->getInfo($creditNoteId);
            if ($note === null || ! $this->canEdit($note)) {
                return $this->failure('CreditNotes.error_invalid_note');
            }
        }

        $personId = (int) $this->session->get('person_id');
        $savedId  = $this->creditNote->saveDraft($this->request->getPost(), $personId, $creditNoteId);

        if ($savedId < 0) {
            $error = $this->creditNote->getErrors()[0] ?? 'save_failed';
            $this->session->setFlashdata('error', lang('CreditNotes.error_' . $error));
            $this->session->setFlashdata('credit_note_errors', $this->creditNote->getErrors());

            return $creditNoteId === null
                ? redirect()->to('credit_notes/new?sale_id=' . (int) $this->request->getPost('sale_id'))
                : redirect()->to('credit_notes/edit/' . $creditNoteId)->withInput();
        }

        $this->saveAttachment($savedId);
        $this->session->setFlashdata('success', lang($creditNoteId === null ? 'CreditNotes.created' : 'CreditNotes.updated'));

        return redirect()->to('credit_notes/view/' . $savedId);
    }

    public function postSubmit(int $creditNoteId): RedirectResponse
    {
        $note = $this->creditNote->getInfo($creditNoteId);
        if ($note === null || ! $this->canEdit($note)) {
            return $this->failure('CreditNotes.error_invalid_note');
        }

        if (! $this->creditNote->submitForApproval($creditNoteId, (int) $this->session->get('person_id'))) {
            return $this->failure('CreditNotes.error_submit_failed');
        }

        $note    = $this->creditNote->getInfo($creditNoteId);
        $message = $note !== null && $note->status === CreditNote::STATUS_APPROVED
            ? 'CreditNotes.auto_approved'
            : 'CreditNotes.submitted';

        $this->session->setFlashdata('success', lang($message));
        $this->notifyWorkflow($creditNoteId);

        return redirect()->to('credit_notes/view/' . $creditNoteId);
    }

    public function postApprove(int $creditNoteId): RedirectResponse
    {
        $personId = (int) $this->session->get('person_id');
        if (! $this->employee->has_grant('credit_notes_approve', $personId)) {
            return $this->failure('CreditNotes.error_unauthorized');
        }

        $comment = $this->request->getPost('approval_comment', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        if (! $this->creditNote->approve($creditNoteId, $personId, is_string($comment) ? $comment : null)) {
            return $this->failure('CreditNotes.error_approve_failed');
        }

        $this->session->setFlashdata('success', lang('CreditNotes.approved'));
        $this->notifyWorkflow($creditNoteId);

        return redirect()->to('credit_notes/view/' . $creditNoteId);
    }

    public function postIssue(int $creditNoteId): RedirectResponse
    {
        $personId = (int) $this->session->get('person_id');
        if (! $this->employee->has_grant('credit_notes_issue', $personId)) {
            return $this->failure('CreditNotes.error_unauthorized');
        }

        $note = $this->creditNote->getInfo($creditNoteId);
        if ($note === null) {
            return $this->failure('CreditNotes.error_invalid_note');
        }

        if ((int) $note->restock === 1) {
            $locationId = $note->restock_location_id === null ? 0 : (int) $note->restock_location_id;
            if ($locationId < 1 || ! $this->stockLocation->is_allowed_location($locationId, 'sales')) {
                return $this->failure('CreditNotes.error_location_required');
            }
        }

        if (! $this->creditNote->issue($creditNoteId, $personId)) {
            return $this->failure('CreditNotes.error_issue_failed');
        }

        $this->session->setFlashdata('success', lang('CreditNotes.issued'));
        $this->notifyWorkflow($creditNoteId);

        return redirect()->to('credit_notes/view/' . $creditNoteId);
    }

    public function postApply(int $creditNoteId): RedirectResponse
    {
        $personId = (int) $this->session->get('person_id');
        if (! $this->employee->has_grant('credit_notes_apply', $personId)) {
            return $this->failure('CreditNotes.error_unauthorized');
        }

        $saleId = (int) $this->request->getPost('sale_id', FILTER_SANITIZE_NUMBER_INT);
        $amount = (float) $this->request->getPost('amount', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
        $notes  = $this->request->getPost('notes', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

        if (! $this->creditNote->applyToInvoice($creditNoteId, $saleId, $amount, $personId, is_string($notes) ? $notes : null)) {
            return $this->failure('CreditNotes.error_apply_failed');
        }

        $note    = $this->creditNote->getInfo($creditNoteId);
        $message = $note !== null && $note->status === CreditNote::STATUS_SETTLED
            ? 'CreditNotes.settled'
            : 'CreditNotes.applied_successfully';

        $this->session->setFlashdata('success', lang($message));

        return redirect()->to('credit_notes/view/' . $creditNoteId);
    }

    public function postRefund(int $creditNoteId): RedirectResponse
    {
        $personId = (int) $this->session->get('person_id');
        if (! $this->employee->has_grant('credit_notes_refund', $personId)) {
            return $this->failure('CreditNotes.error_unauthorized');
        }

        $amount    = (float) $this->request->getPost('amount', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
        $method    = $this->request->getPost('refund_method', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $reference = $this->request->getPost('reference', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $notes     = $this->request->getPost('notes', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

        if (! $this->creditNote->refund(
            $creditNoteId,
            $amount,
            is_string($method) ? $method : null,
            is_string($reference) ? $reference : null,
            $personId,
            is_string($notes) ? $notes : null,
        )) {
            return $this->failure('CreditNotes.error_refund_failed');
        }

        $note    = $this->creditNote->getInfo($creditNoteId);
        $message = $note !== null && $note->status === CreditNote::STATUS_SETTLED
            ? 'CreditNotes.settled'
            : 'CreditNotes.refunded_successfully';

        $this->session->setFlashdata('success', lang($message));
        $this->notifyWorkflow($creditNoteId);

        return redirect()->to('credit_notes/view/' . $creditNoteId);
    }

    public function postCancel(int $creditNoteId): RedirectResponse
    {
        $personId = (int) $this->session->get('person_id');
        if (! $this->employee->has_grant('credit_notes_cancel', $personId)) {
            return $this->failure('CreditNotes.error_unauthorized');
        }

        $reason = $this->request->getPost('cancel_reason', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        if (! $this->creditNote->cancel($creditNoteId, $personId, is_string($reason) ? $reason : null)) {
            return $this->failure('CreditNotes.error_cancel_failed');
        }

        $this->session->setFlashdata('success', lang('CreditNotes.cancelled'));
        $this->notifyWorkflow($creditNoteId);

        return redirect()->to('credit_notes/view/' . $creditNoteId);
    }

    public function postEmail(int $creditNoteId): RedirectResponse
    {
        $note = $this->creditNote->getInfo($creditNoteId);
        if ($note === null || empty($note->email)) {
            return $this->failure('CreditNotes.error_email_failed');
        }

        helper('dompdf');
        $html  = view('credit_notes/pdf', ['note' => $note, 'items' => $this->creditNote->getItems($creditNoteId)]);
        $pdf   = create_pdf($html);
        $path  = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'credit-note-' . $creditNoteId . '.pdf';
        $saved = file_put_contents($path, $pdf) !== false;

        if ($saved) {
            try {
                $sent = (new Email_lib())->sendEmail(
                    (string) $note->email,
                    lang('CreditNotes.credit_note') . ' ' . $note->credit_note_number,
                    '',
                    $path,
                );
            } catch (Throwable $exception) {
                log_message('error', $exception->getMessage());
                $sent = false;
            }

            @unlink($path);
        }

        if (! $saved || ! $sent) {
            return $this->failure('CreditNotes.error_email_failed');
        }

        $this->session->setFlashdata('success', lang('CreditNotes.email_sent'));

        return redirect()->to('credit_notes/view/' . $creditNoteId);
    }

    public function getPdf(int $creditNoteId): RedirectResponse|ResponseInterface
    {
        $note = $this->creditNote->getInfo($creditNoteId);
        if ($note === null) {
            return $this->failure('CreditNotes.error_invalid_note');
        }

        helper('dompdf');
        $html = view('credit_notes/pdf', [
            'note'  => $note,
            'items' => $this->creditNote->getItems($creditNoteId),
        ]);

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $note->credit_note_number . '.pdf"')
            ->setBody(create_pdf($html));
    }

    public function getAttachment(int $creditNoteId, int $attachmentId): RedirectResponse|ResponseInterface
    {
        $note = $this->creditNote->getInfo($creditNoteId);
        if ($note === null) {
            return $this->failure('CreditNotes.error_invalid_note');
        }

        $attachment = $this->creditNote->getAttachment($creditNoteId, $attachmentId);
        if ($attachment === null) {
            return $this->failure('CreditNotes.error_attachment_failed');
        }

        $path = FCPATH . 'uploads/credit_notes/' . basename((string) $attachment->stored_name);
        if (! is_file($path)) {
            return $this->failure('CreditNotes.error_attachment_failed');
        }

        return $this->response
            ->download($path, null)
            ->setHeader('Content-Disposition', 'attachment; filename="' . basename((string) $attachment->file_name) . '"');
    }

    public function postDeleteAttachment(int $creditNoteId, int $attachmentId): RedirectResponse
    {
        $note = $this->creditNote->getInfo($creditNoteId);
        if ($note === null || ! $this->canEdit($note)) {
            return $this->failure('CreditNotes.error_invalid_note');
        }

        if (! $this->creditNote->deleteAttachment($creditNoteId, $attachmentId)) {
            return $this->failure('CreditNotes.error_attachment_failed');
        }

        $this->session->setFlashdata('success', lang('CreditNotes.attachment_deleted'));

        return redirect()->to('credit_notes/view/' . $creditNoteId);
    }

    private function formData(?object $note, ?int $saleId): array
    {
        $invoice   = $saleId === null ? null : $this->creditNote->getInvoiceForCredit($saleId);
        $saleLines = $invoice === null ? [] : $this->creditNote->getSaleLines($saleId, $note === null ? null : (int) $note->credit_note_id);
        $items     = [];

        if ($note !== null) {
            foreach ($this->creditNote->getItems((int) $note->credit_note_id) as $item) {
                $items[(int) $item['sale_line']] = $item;
            }
        }

        return [
            'note'           => $note,
            'invoice'        => $invoice,
            'sale_id'        => $saleId,
            'sale_lines'     => $saleLines,
            'items'          => $items,
            'eligible_sales' => $this->creditNote->getEligibleSales(),
            'locations'      => $this->stockLocation->get_allowed_locations('sales'),
            'statuses'       => $this->statusOptions(),
            'success'        => $this->session->getFlashdata('success'),
            'error'          => $this->session->getFlashdata('error'),
        ];
    }

    private function saveAttachment(int $creditNoteId): void
    {
        $file = $this->request->getFile('attachment');
        if ($file === null || ! $file->isValid() || $file->hasMoved()) {
            return;
        }

        if (! $this->creditNote->addAttachment($creditNoteId, $file, (int) $this->session->get('person_id'))) {
            $this->session->setFlashdata('error', lang('CreditNotes.error_attachment_failed'));
        }
    }

    private function canEdit(object $note): bool
    {
        $personId = (int) $this->session->get('person_id');

        return $note->status === CreditNote::STATUS_DRAFT
            && ($this->employee->has_grant('employees', $personId) || (int) $note->created_by === $personId);
    }

    private function statusOptions(): array
    {
        return [
            CreditNote::STATUS_DRAFT            => lang('CreditNotes.status_draft'),
            CreditNote::STATUS_PENDING_APPROVAL => lang('CreditNotes.status_pending_approval'),
            CreditNote::STATUS_APPROVED         => lang('CreditNotes.status_approved'),
            CreditNote::STATUS_ISSUED           => lang('CreditNotes.status_issued'),
            CreditNote::STATUS_APPLIED          => lang('CreditNotes.status_applied'),
            CreditNote::STATUS_REFUNDED         => lang('CreditNotes.status_refunded'),
            CreditNote::STATUS_SETTLED          => lang('CreditNotes.status_settled'),
            CreditNote::STATUS_CANCELLED        => lang('CreditNotes.status_cancelled'),
        ];
    }

    private function refundMethods(): array
    {
        return [
            'cash'          => lang('CreditNotes.method_cash'),
            'card'          => lang('CreditNotes.method_card'),
            'bank_transfer' => lang('CreditNotes.method_bank_transfer'),
            'check'         => lang('CreditNotes.method_check'),
            'other'         => lang('CreditNotes.method_other'),
        ];
    }

    private function notifyWorkflow(int $creditNoteId): void
    {
        $recipient = trim((string) (config(OSPOS::class)->settings['credit_note_notification_email'] ?? ''));
        if ($recipient === '') {
            return;
        }

        $note = $this->creditNote->getInfo($creditNoteId);
        if ($note === null) {
            return;
        }

        $subject = lang('CreditNotes.credit_note') . ' ' . $note->credit_note_number . ' - ' . lang('CreditNotes.status_' . $note->status);
        $message = '<p>' . esc(lang('CreditNotes.credit_note')) . ': ' . esc($note->credit_note_number) . '</p>'
            . '<p>' . esc(lang('CreditNotes.customer')) . ': ' . esc($note->company_name ?: $note->customer_name) . '</p>'
            . '<p>' . esc(lang('CreditNotes.total')) . ': ' . esc(to_currency($note->total)) . '</p>'
            . '<p>' . esc(lang('CreditNotes.status')) . ': ' . esc(lang('CreditNotes.status_' . $note->status)) . '</p>';

        try {
            (new Email_lib())->sendEmail($recipient, $subject, $message);
        } catch (Throwable $exception) {
            log_message('error', $exception->getMessage());
        }
    }

    private function failure(string $message): RedirectResponse
    {
        $this->session->setFlashdata('error', lang($message));

        return redirect()->to('credit_notes');
    }
}
