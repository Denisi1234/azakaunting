<?php

namespace App\Controllers;

use App\Models\RegisterShift;
use App\Models\Stock_location;
use CodeIgniter\HTTP\ResponseInterface;

class RegisterShifts extends Secure_Controller
{
    private RegisterShift $registerShift;
    private Stock_location $stockLocation;

    public function __construct()
    {
        parent::__construct('sales');

        $this->registerShift = model(RegisterShift::class);
        $this->stockLocation = model(Stock_location::class);
    }

    public function getIndex(): string
    {
        $employeeId   = (int) $this->session->get('person_id');
        $locations    = $this->stockLocation->get_allowed_locations('sales');
        $canReviewAll = $this->employee->has_grant('reports_sales', $employeeId);
        $locationId   = (int) ($this->session->get('sales_location') ?? $this->stockLocation->getDefaultLocationId('sales'));
        if (! isset($locations[$locationId])) {
            $locationId = $this->stockLocation->getDefaultLocationId('sales') ?? 0;
            $this->session->set('sales_location', $locationId > 0 ? $locationId : null);
        }
        $activeShift  = $locationId > 0 ? $this->registerShift->getActive($employeeId, $locationId) : null;
        $data         = [
            'locations'     => $locations,
            'location_id'   => $locationId,
            'shift'         => $activeShift === null ? null : $this->registerShift->getShift((int) $activeShift['register_shift_id']),
            'movements'     => $activeShift === null ? [] : $this->registerShift->getMovements((int) $activeShift['register_shift_id']),
            'expected_cash' => $activeShift === null ? 0 : $this->registerShift->getExpectedCash((int) $activeShift['register_shift_id']),
            'history'       => $this->registerShift->getHistory(
                $canReviewAll ? null : $employeeId,
                array_map('intval', array_keys($locations)),
            ),
            'can_review_all' => $canReviewAll,
            'employee_id'    => $employeeId,
            'error'          => $this->session->getFlashdata('error'),
            'success'        => $this->session->getFlashdata('success'),
        ];

        return view('register_shifts/index', $data);
    }

    public function postOpen(): ResponseInterface
    {
        $employeeId     = (int) $this->session->get('person_id');
        $locationId     = (int) $this->request->getPost('location_id');
        $openingCashRaw = trim((string) $this->request->getPost('opening_cash'));
        $openingCash    = parse_decimals($openingCashRaw);
        $note           = trim((string) $this->request->getPost('opening_note', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $witnessRaw     = (int) $this->request->getPost('opening_witness_id');
        $witnessId      = $witnessRaw > 0 ? $witnessRaw : null;

        if (! $this->stockLocation->is_allowed_location($locationId, 'sales') || $openingCashRaw === '' || $openingCash === false || $openingCash < 0) {
            $this->session->setFlashdata('error', lang('Sales.shift_open_invalid'));

            return redirect()->to('register_shifts');
        }

        if ($this->registerShift->openShift($employeeId, $locationId, $openingCash, $note === '' ? null : $note, $witnessId) === false) {
            if ($this->registerShift->getActive($employeeId, $locationId) !== null) {
                $this->session->set('sales_location', $locationId);
                $this->session->setFlashdata('error', lang('Sales.shift_already_open'));
            } else {
                $this->session->setFlashdata('error', 'Could not open register shift. Please check the logs or try again.');
            }

            return redirect()->to('register_shifts');
        }

        $this->session->set('sales_location', $locationId);
        $this->session->setFlashdata('success', lang('Sales.shift_opened'));

        return redirect()->to('register_shifts');
    }

    public function postClose(): ResponseInterface
    {
        $employeeId     = (int) $this->session->get('person_id');
        $locationId     = (int) ($this->session->get('sales_location') ?? $this->stockLocation->getDefaultLocationId('sales'));
        $activeShift    = $this->registerShift->getActive($employeeId, $locationId);
        $closingCashRaw = trim((string) $this->request->getPost('closing_cash'));
        $closingCash    = parse_decimals($closingCashRaw);
        $note           = trim((string) $this->request->getPost('closing_note', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $witnessRaw     = (int) $this->request->getPost('closing_witness_id');
        $witnessId      = $witnessRaw > 0 ? $witnessRaw : null;

        if (! $this->stockLocation->is_allowed_location($locationId, 'sales')
            || $activeShift === null || $closingCashRaw === '' || $closingCash === false || $closingCash < 0
        ) {
            $this->session->setFlashdata('error', lang('Sales.shift_close_invalid'));

            return redirect()->to('register_shifts');
        }

        if ($note === '' && round($closingCash - $this->registerShift->getExpectedCash((int) $activeShift['register_shift_id']), 2) !== 0.0) {
            $this->session->setFlashdata('error', 'Enter a reason for the cash difference before closing this shift.');

            return redirect()->to('register_shifts');
        }

        if (! $this->registerShift->closeShift((int) $activeShift['register_shift_id'], $employeeId, $closingCash, $note === '' ? null : $note, $witnessId)) {
            $this->session->setFlashdata('error', lang('Sales.shift_close_invalid'));

            return redirect()->to('register_shifts');
        }
        $this->session->setFlashdata('success', lang('Sales.shift_closed'));

        return redirect()->to('register_shifts');
    }

    public function postMovement(): ResponseInterface
    {
        $employeeId  = (int) $this->session->get('person_id');
        $locationId  = (int) ($this->session->get('sales_location') ?? $this->stockLocation->getDefaultLocationId('sales'));
        $activeShift = $this->registerShift->getActive($employeeId, $locationId);
        $amount      = parse_decimals(trim((string) $this->request->getPost('amount')));
        $type        = (string) $this->request->getPost('movement_type');
        $category    = (string) ($this->request->getPost('movement_category') ?? 'regular');
        $referenceNo = trim((string) $this->request->getPost('reference_no', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $reason      = trim((string) $this->request->getPost('reason', FILTER_SANITIZE_FULL_SPECIAL_CHARS));

        if (
            ! $this->stockLocation->is_allowed_location($locationId, 'sales')
            || $activeShift === null
            || $amount === false
            || ! $this->registerShift->addMovement((int) $activeShift['register_shift_id'], $employeeId, $type, $amount, $reason, $category, $referenceNo === '' ? null : $referenceNo)
        ) {
            $this->session->setFlashdata('error', lang('Sales.shift_movement_invalid'));

            return redirect()->to('register_shifts');
        }

        $this->session->setFlashdata('success', lang('Sales.shift_movement_saved'));

        return redirect()->to('register_shifts');
    }

    public function postApproveVariance(): ResponseInterface
    {
        $employeeId = (int) $this->session->get('person_id');
        if (! $this->employee->has_grant('reports_sales', $employeeId)) {
            $this->session->setFlashdata('error', lang('Sales.shift_variance_approve_failed'));

            return redirect()->to('register_shifts');
        }

        $shiftId  = (int) $this->request->getPost('register_shift_id');
        $locationIds = array_keys($this->stockLocation->get_allowed_locations('sales'));
        $approved = $shiftId > 0 && $this->registerShift->approveVariance($shiftId, $employeeId, $locationIds);
        $this->session->setFlashdata($approved ? 'success' : 'error', $approved ? 'Cash variance approved.' : lang('Sales.shift_variance_approve_failed'));

        return redirect()->to('register_shifts');
    }
}
