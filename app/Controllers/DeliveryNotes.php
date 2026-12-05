<?php

namespace App\Controllers;

use App\Models\Customer;
use App\Models\DeliveryNote;
use App\Models\Employee;
use App\Models\Stock_location;
use App\Models\Supplier;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\Exceptions\RedirectException;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use DateTime;

class DeliveryNotes extends Secure_Controller
{
    private BaseConnection $db;
    private DeliveryNote $deliveryNote;
    private Customer $customer;
    private Supplier $supplier;
    private Stock_location $stockLocation;
    protected Employee $employee;

    public function __construct()
    {
        parent::__construct('sales');

        $this->db            = Database::connect();
        $this->deliveryNote  = model(DeliveryNote::class);
        $this->customer      = model(Customer::class);
        $this->supplier      = model(Supplier::class);
        $this->stockLocation = model(Stock_location::class);
        $this->employee      = model(Employee::class);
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

        $deliveryNotes = $this->deliveryNote->get_delivery_notes_list($filters);
        $customers     = $this->customer->get_all();
        $suppliers     = $this->supplier->get_all();
        $employees     = $this->employee->get_all();
        $statuses      = [
            'draft', 'being_prepared', 'ready_for_dispatch', 'prepared',
            'dispatched', 'in_transit', 'delivered', 'partially_delivered',
            'failed', 'returned',
        ];

        return view('delivery_notes/index', [
            'filters'       => $filters,
            'deliveryNotes' => $deliveryNotes,
            'customers'     => $customers,
            'suppliers'     => $suppliers,
            'employees'     => $employees,
            'statuses'      => $statuses,
            'success'       => $this->session->getFlashdata('success'),
            'error'         => $this->session->getFlashdata('error'),
        ]);
    }

    public function getSearch(): ResponseInterface
    {
        $filters = [
            'start_date' => $this->request->getGet('start_date') ?? date('Y-m-01'),
            'end_date'   => $this->request->getGet('end_date') ?? date('Y-m-t'),
            'status'     => $this->request->getGet('status') ?? '',
            'search'     => (string) ($this->request->getGet('search') ?? ''),
        ];

        $deliveryNotes = $this->deliveryNote->get_delivery_notes_list($filters);
        $rows          = [];

        foreach ($deliveryNotes as $note) {
            $rows[] = [
                'delivery_note_id'     => $note->delivery_note_id,
                'delivery_note_number' => esc($note->delivery_note_number),
                'customer_name'        => esc($note->customer_name ?? ''),
                'supplier_name'        => esc($note->supplier_name ?? ''),
                'delivery_date'        => esc(to_date($note->delivery_date)),
                'status'               => esc(lang("DeliveryNotes.status_{$note->status}")),
                'view'                 => anchor("delivery_notes/{$note->delivery_note_id}", '<span class="glyphicon glyphicon-eye-open"></span>', ['title' => lang('Common.view')]),
            ];
        }

        return $this->response->setJSON([
            'total' => count($rows),
            'rows'  => $rows,
        ]);
    }

    public function getEdit(int $deliveryNoteId = -1): string
    {
        $deliveryNote = $deliveryNoteId > 0
            ? $this->deliveryNote->get_info($deliveryNoteId)
            : (object) [
                'delivery_note_id'     => -1,
                'delivery_note_number' => '',
                'customer_id'          => '',
                'supplier_id'          => '',
                'delivery_date'        => date('Y-m-d'),
                'status'               => 'draft',
                'notes'                => '',
                'items'                => [],
            ];

        if ($deliveryNote === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('delivery_notes/form', [
            'deliveryNote' => $deliveryNote,
            'customers'    => $this->customer->get_all(),
            'suppliers'    => $this->supplier->get_all(),
            'warehouses'   => $this->stockLocation->getAll(),
            'employees'    => $this->employee->get_all(),
            'statuses'     => ['draft', 'prepared', 'dispatched', 'delivered', 'settled', 'returned'],
            'success'      => $this->session->getFlashdata('success'),
            'error'        => $this->session->getFlashdata('error'),
        ]);
    }

    public function getRow(int $deliveryNoteId): ResponseInterface
    {
        $deliveryNote = $this->deliveryNote->get_info($deliveryNoteId);

        if (empty($deliveryNote->delivery_note_id)) {
            return $this->response->setJSON(['error' => lang('Common.record_not_found')]);
        }

        $actions = $this->deliveryNote->get_delivery_note_actions($deliveryNoteId);

        return $this->response->setJSON([
            'deliveryNote' => $deliveryNote,
            'actions'      => $actions,
        ]);
    }

    public function postSave(int $deliveryNoteId = -1): ResponseInterface
    {
        $isNewDeliveryNote = $deliveryNoteId === NEW_ENTRY;

        $customerId           = (int) $this->request->getPost('customer_id') ?? null;
        $supplierId           = (int) $this->request->getPost('supplier_id') ?? null;
        $warehouseId          = (int) $this->request->getPost('warehouse_id');
        $deliveryDate         = (string) $this->request->getPost('delivery_date');
        $expectedDeliveryDate = (string) $this->request->getPost('expected_delivery_date') ?? null;
        $deliveryPersonId     = (int) $this->request->getPost('delivery_person_id');
        $transportDetails     = (string) $this->request->getPost('transport_details', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $deliveryAddress      = (string) $this->request->getPost('delivery_address', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $batchNumber          = (string) $this->request->getPost('batch_number', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $orderedQuantity      = parse_decimals((string) $this->request->getPost('ordered_quantity'));
        $deliveredQuantity    = parse_decimals((string) $this->request->getPost('delivered_quantity'));
        $remainingQuantity    = parse_decimals((string) $this->request->getPost('remaining_quantity'));
        $serialNumbers        = (string) $this->request->getPost('serial_numbers', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $deliveryNotesText    = (string) $this->request->getPost('delivery_notes', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $status               = (string) $this->request->getPost('status', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

        // Validation
        if (
            ($customerId === null && $supplierId === null)
            || $warehouseId === 0
            || ! $this->isValidDate($deliveryDate)
            || $orderedQuantity === false
            || $deliveredQuantity === false
            || $remainingQuantity === false
        ) {
            $this->session->setFlashdata('error', lang('DeliveryNotes.invalid_delivery_note_data'));

            return redirect()->to('delivery_notes' . ($isNewDeliveryNote ? '' : '/' . $deliveryNoteId));
        }

        $deliveryNoteData = [
            'delivery_note_id'       => $deliveryNoteId === NEW_ENTRY ? NEW_ENTRY : $deliveryNoteId,
            'customer_id'            => $customerId,
            'supplier_id'            => $supplierId,
            'warehouse_id'           => $warehouseId,
            'delivery_date'          => $deliveryDate,
            'expected_delivery_date' => $expectedDeliveryDate === '' ? null : $expectedDeliveryDate,
            'delivery_person_id'     => $deliveryPersonId,
            'transport_details'      => $transportDetails === '' ? null : $transportDetails,
            'delivery_address'       => $deliveryAddress === '' ? null : $deliveryAddress,
            'batch_number'           => $batchNumber === '' ? null : $batchNumber,
            'ordered_quantity'       => $orderedQuantity,
            'delivered_quantity'     => $deliveredQuantity,
            'remaining_quantity'     => $remainingQuantity,
            'serial_numbers'         => $serialNumbers === '' ? null : $serialNumbers,
            'delivery_notes'         => $deliveryNotesText === '' ? null : $deliveryNotesText,
            'status'                 => $status,
            'created_by'             => $this->session->get('person_id'),
        ];

        $savedDeliveryNoteId = $this->deliveryNote->save_value($deliveryNoteData);

        if ($savedDeliveryNoteId === -1) {
            $this->session->setFlashdata('error', lang('DeliveryNotes.save_delivery_note_failed'));

            return redirect()->to('delivery_notes' . ($isNewDeliveryNote ? '' : '/' . $deliveryNoteId));
        }

        $this->session->setFlashdata('success', lang('DeliveryNotes.save_delivery_note_success'));

        return redirect()->to('delivery_notes' . ($isNewDeliveryNote ? '' : '/' . $savedDeliveryNoteId));
    }

    public function postPrepare(int $deliveryNoteId): ResponseInterface
    {
        $preparerId = $this->session->get('person_id');

        if (! $this->deliveryNote->existsInWorkspace($deliveryNoteId)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $builder = $this->db->table('delivery_notes');
        $builder->where('delivery_note_id', $deliveryNoteId);
        $builder->set('status', 'being_prepared');
        $builder->set('updated_by', $preparerId);
        $builder->set('updated_at', date('Y-m-d H:i:s'));

        $success = $builder->update();

        if ($success) {
            $this->session->setFlashdata('success', lang('DeliveryNotes.prepare_delivery_note_success'));
        } else {
            $this->session->setFlashdata('error', lang('DeliveryNotes.prepare_delivery_note_failed'));
        }

        return redirect()->to('delivery_notes/' . $deliveryNoteId);
    }

    public function postPrepareForDispatch(int $deliveryNoteId): ResponseInterface
    {
        $preparerId = $this->session->get('person_id');

        if (! $this->deliveryNote->existsInWorkspace($deliveryNoteId)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $builder = $this->db->table('delivery_notes');
        $builder->where('delivery_note_id', $deliveryNoteId);
        $builder->set('status', 'ready_for_dispatch');
        $builder->set('updated_by', $preparerId);
        $builder->set('updated_at', date('Y-m-d H:i:s'));

        $success = $builder->update();

        if ($success) {
            $this->session->setFlashdata('success', lang('DeliveryNotes.prepare_for_dispatch_delivery_note_success'));
        } else {
            $this->session->setFlashdata('error', lang('DeliveryNotes.prepare_for_dispatch_delivery_note_failed'));
        }

        return redirect()->to('delivery_notes/' . $deliveryNoteId);
    }

    public function postDispatch(int $deliveryNoteId): ResponseInterface
    {
        $dispatcherId = $this->session->get('person_id');

        $success = $this->deliveryNote->dispatch_delivery_note($deliveryNoteId, $dispatcherId);

        if ($success) {
            $this->session->setFlashdata('success', lang('DeliveryNotes.dispatch_delivery_note_success'));
        } else {
            $this->session->setFlashdata('error', lang('DeliveryNotes.dispatch_delivery_note_failed'));
        }

        return redirect()->to('delivery_notes/' . $deliveryNoteId);
    }

    public function postConfirmDelivery(int $deliveryNoteId): ResponseInterface
    {
        $receiverId      = $this->session->get('person_id');
        $confirmation    = (string) $this->request->getPost('confirmation', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $rejectionReason = $this->request->getPost('rejection_reason') ? (string) $this->request->getPost('rejection_reason', FILTER_SANITIZE_FULL_SPECIAL_CHARS) : null;

        $success = $this->deliveryNote->confirm_delivery($deliveryNoteId, $receiverId, $confirmation, $rejectionReason);

        if ($success) {
            if ($rejectionReason) {
                $this->session->setFlashdata('success', lang('DeliveryNotes.reject_delivery_note_success'));
            } else {
                $this->session->setFlashdata('success', lang('DeliveryNotes.confirm_delivery_success'));
            }
        } else {
            $this->session->setFlashdata('error', lang('DeliveryNotes.confirm_delivery_failed'));
        }

        return redirect()->to('delivery_notes/' . $deliveryNoteId);
    }

    public function postSettle(int $deliveryNoteId): ResponseInterface
    {
        $settlerId = $this->session->get('person_id');

        $success = $this->deliveryNote->settle_delivery_note($deliveryNoteId, $settlerId);

        if ($success) {
            $this->session->setFlashdata('success', lang('DeliveryNotes.settle_delivery_note_success'));
        } else {
            $this->session->setFlashdata('error', lang('DeliveryNotes.settle_delivery_note_failed'));
        }

        return redirect()->to('delivery_notes/' . $deliveryNoteId);
    }

    public function postRecordReturn(int $deliveryNoteId): ResponseInterface
    {
        $returnPersonId = $this->session->get('person_id');
        $reason         = (string) $this->request->getPost('return_reason', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

        $success = $this->deliveryNote->record_return($deliveryNoteId, $returnPersonId, $reason);

        if ($success) {
            $this->session->setFlashdata('success', lang('DeliveryNotes.record_return_success'));
        } else {
            $this->session->setFlashdata('error', lang('DeliveryNotes.record_return_failed'));
        }

        return redirect()->to('delivery_notes/' . $deliveryNoteId);
    }

    public function getDeliveryNote(int $deliveryNoteId): string
    {
        $deliveryNote = $this->deliveryNote->get_info($deliveryNoteId);

        if (empty($deliveryNote->delivery_note_id)) {
            throw new RedirectException('no_access/inventory_delivery_notes', 403);
        }

        return view('delivery_notes/delivery_note', [
            'deliveryNote' => $deliveryNote,
            'actions'      => $this->deliveryNote->get_delivery_note_actions($deliveryNoteId),
        ]);
    }

    public function getSendPdf(int $deliveryNoteId): ResponseInterface
    {
        $deliveryNote = $this->deliveryNote->get_info($deliveryNoteId);

        if (empty($deliveryNote->delivery_note_id)) {
            return $this->response->setJSON(['error' => lang('Common.record_not_found')]);
        }

        $personId = $this->session->get('person_id');
        if (! $this->employee->has_grant('reports_inventory', $personId)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => lang('Common.not_authorized')]);
        }

        $view = Services::renderer();
        $html = $view->setData(['deliveryNote' => $deliveryNote])->render('delivery_notes/delivery_note_pdf', $deliveryNote);

        helper('dompdf');
        $filename = sys_get_temp_dir() . '/' . lang('DeliveryNotes.delivery_note') . '-' . $deliveryNote->delivery_note_number . '.pdf';

        if (file_put_contents($filename, create_pdf($html)) !== false) {
            $result = $this->email_lib->sendEmail($deliveryNote->email, lang('DeliveryNotes.delivery_note') . ' - ' . $deliveryNote->delivery_note_number, '', $filename);
            unlink($filename);

            return $this->response->setJSON(['success' => $result]);
        }

        return $this->response->setJSON(['error' => lang('Common.failed_to_generate_pdf')]);
    }

    public function getPdf(int $deliveryNoteId): ResponseInterface
    {
        $deliveryNote = $this->deliveryNote->get_info($deliveryNoteId);

        if (empty($deliveryNote->delivery_note_id)) {
            throw new RedirectException('no_access/inventory_delivery_notes', 403);
        }

        helper('dompdf');
        $html     = view('delivery_notes/delivery_note_pdf', ['deliveryNote' => $deliveryNote]);
        $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) ($deliveryNote->delivery_note_number ?: ('delivery-note-' . $deliveryNoteId))) . '.pdf';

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
