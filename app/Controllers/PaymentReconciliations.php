<?php

namespace App\Controllers;

use App\Models\PaymentReconciliation;
use App\Models\Stock_location;
use CodeIgniter\HTTP\ResponseInterface;
use DateTime;

class PaymentReconciliations extends Secure_Controller
{
    private PaymentReconciliation $reconciliation;
    private Stock_location $stockLocation;

    public function __construct()
    {
        parent::__construct('reports', 'reports_payments');

        $this->reconciliation = model(PaymentReconciliation::class);
        $this->stockLocation  = model(Stock_location::class);
    }

    public function getIndex(): string
    {
        $businessDate = (string) $this->request->getGet('business_date');
        if (! $this->isValidDate($businessDate)) {
            $businessDate = date('Y-m-d');
        }

        $locations = $this->stockLocation->get_allowed_locations('sales');

        return view('payment_reconciliation/index', [
            'business_date'       => $businessDate,
            'locations'           => $locations,
            'rows'                => $this->reconciliation->getDailySummary($businessDate, array_map('intval', array_keys($locations))),
            'current_employee_id' => (int) $this->session->get('person_id'),
            'success'             => $this->session->getFlashdata('success'),
            'error'               => $this->session->getFlashdata('error'),
        ]);
    }

    public function getPdf(): ResponseInterface
    {
        $businessDate = (string) $this->request->getGet('business_date');
        if (! $this->isValidDate($businessDate)) {
            $businessDate = date('Y-m-d');
        }

        $locations       = $this->stockLocation->get_allowed_locations('sales');
        $rows            = $this->reconciliation->getDailySummary($businessDate, array_map('intval', array_keys($locations)));
        $totalExpected   = 0.0;
        $totalCollected  = 0.0;
        $reconciledCount = 0;
        $items           = [];

        foreach ($rows as $row) {
            $expected  = (float) ($row['expected_amount'] ?? 0);
            $collected = $row['collected_amount'] !== null ? (float) $row['collected_amount'] : null;
            $variance  = $row['variance'] !== null ? (float) $row['variance'] : null;
            $totalExpected += $expected;
            if ($collected !== null) {
                $totalCollected += $collected;
                $reconciledCount++;
            }
            $locName = (string) ($locations[$row['location_id']] ?? '');
            $status  = ! empty($row['approval_status']) ? strtoupper((string) $row['approval_status']) : 'UNRECONCILED';
            $items[] = [
                'name'        => ($locName !== '' ? $locName . ' · ' : '') . (string) $row['payment_type'],
                'description' => 'Expected: ' . to_currency($expected)
                    . ' | Collected: ' . ($collected === null ? '—' : to_currency($collected))
                    . ' | Variance: ' . ($variance === null ? '—' : to_currency($variance))
                    . ' | Status: ' . $status,
                'total'       => $collected === null ? to_currency($expected) : to_currency($collected),
            ];
        }

        $totalVariance   = $totalCollected - $totalExpected;
        $companyLogoFile = trim((string) ($this->config['company_logo'] ?? ''));
        $companyLogoPath = $companyLogoFile !== '' ? FCPATH . 'uploads/' . $companyLogoFile : '';
        $companyLogoUrl  = ($companyLogoPath !== '' && is_file($companyLogoPath))
            ? 'data:' . (mime_content_type($companyLogoPath) ?: 'image/png') . ';base64,' . base64_encode((string) file_get_contents($companyLogoPath))
            : '';

        $doc = [
            'type'            => 'report',
            'title'           => 'PAYMENT RECONCILIATION',
            'number'          => 'PR-' . str_replace('-', '', $businessDate),
            'date'            => $businessDate,
            'date_label'      => 'Business Date',
            'status'          => $reconciledCount . '/' . count($rows) . ' RECONCILED',
            'status_tone'     => abs($totalVariance) < 0.005 ? 'success' : 'warning',
            'company_name'    => (string) ($this->config['company'] ?? 'Company'),
            'company_logo'    => $companyLogoUrl,
            'company_address' => (string) ($this->config['address'] ?? ''),
            'company_phone'   => (string) ($this->config['phone'] ?? ''),
            'company_email'   => (string) ($this->config['email'] ?? ''),
            'company_website' => (string) ($this->config['website'] ?? ''),
            'company_tax_id'  => (string) ($this->config['tax_id'] ?? ''),
            'party_label'     => 'Reconciliation Date',
            'party_name'      => $businessDate,
            'party_details'   => ['Generated: ' . date('Y-m-d H:i')],
            'meta'            => [
                ['label' => 'Business Date', 'value' => $businessDate],
                ['label' => 'Reconciled', 'value' => $reconciledCount . ' / ' . count($rows)],
                ['label' => 'Currency', 'value' => (string) ($this->config['currency_code'] ?? $this->config['currency_symbol'] ?? '')],
            ],
            'amount_only'     => true,
            'show_prices'     => true,
            'items'           => $items,
            'totals'          => [
                ['label' => 'Total Expected', 'value' => to_currency($totalExpected)],
                ['label' => 'Total Collected', 'value' => to_currency($totalCollected)],
                ['label' => 'Total Variance', 'value' => to_currency($totalVariance), 'grand' => true],
            ],
            'signatures'      => [
                ['label' => 'Prepared By'],
                ['label' => 'Approved By'],
            ],
            'notes'           => 'Daily payment channel reconciliation summary.',
        ];

        helper('dompdf');
        $html     = view('partial/doc_templates/pdf_enterprise', ['doc' => $doc]);
        $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) $doc['number']) . '.pdf';

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
            ->setBody((string) create_pdf($html));
    }

    /**
     * @return false
     */
    public function postSave(int $data_item_id = -1): ResponseInterface
    {
        $businessDate    = (string) $this->request->getPost('business_date');
        $locationId      = (int) $this->request->getPost('location_id');
        $paymentType     = (string) $this->request->getPost('payment_type', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $collectedRaw    = trim((string) $this->request->getPost('collected_amount'));
        $collectedAmount = parse_decimals($collectedRaw);
        $note            = trim((string) $this->request->getPost('note', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $paymentTypes    = array_values(array_diff(array_values(get_payment_options()), [lang('Sales.due')]));

        if (
            ! $this->isValidDate($businessDate)
            || ! $this->stockLocation->is_allowed_location($locationId, 'sales')
            || ! in_array($paymentType, $paymentTypes, true)
            || $collectedRaw === ''
            || $collectedAmount === false
            || $collectedAmount < 0
        ) {
            $this->session->setFlashdata('error', lang('Reports.reconciliation_invalid'));

            return redirect()->to('payment_reconciliation?business_date=' . rawurlencode($businessDate));
        }

        $expectedRows   = $this->reconciliation->getDailySummary($businessDate, [$locationId]);
        $expectedAmount = null;

        foreach ($expectedRows as $row) {
            if ($row['payment_type'] === $paymentType) {
                $expectedAmount = (float) $row['expected_amount'];
                break;
            }
        }

        if ($expectedAmount === null) {
            $this->session->setFlashdata('error', lang('Reports.reconciliation_no_payments'));

            return redirect()->to('payment_reconciliation?business_date=' . rawurlencode($businessDate));
        }

        $employeeId = (int) $this->session->get('person_id');
        if ($this->reconciliation->isCashierForDayLocationPayment($businessDate, $locationId, $paymentType, $employeeId)) {
            $this->session->setFlashdata('error', lang('Reports.reconciliation_cashier_cannot_reconcile'));

            return redirect()->to('payment_reconciliation?business_date=' . rawurlencode($businessDate));
        }

        $saved = $this->reconciliation->saveCollectedAmount(
            $businessDate,
            $locationId,
            $paymentType,
            $expectedAmount,
            (float) $collectedAmount,
            $note === '' ? null : $note,
            $employeeId,
        );

        $this->session->setFlashdata($saved ? 'success' : 'error', lang($saved ? 'Reports.reconciliation_saved' : 'Reports.reconciliation_save_failed'));

        return redirect()->to('payment_reconciliation?business_date=' . rawurlencode($businessDate));
    }

    public function postApprove(): ResponseInterface
    {
        $businessDate = (string) $this->request->getPost('business_date');
        if (! $this->isValidDate($businessDate)) {
            $businessDate = date('Y-m-d');
        }

        $reconciliationId = (int) $this->request->getPost('reconciliation_id');
        if ($reconciliationId <= 0) {
            $this->session->setFlashdata('error', lang('Reports.reconciliation_invalid'));

            return redirect()->to('payment_reconciliation?business_date=' . rawurlencode($businessDate));
        }

        $approved = $this->reconciliation->approve($reconciliationId, (int) $this->session->get('person_id'));
        $this->session->setFlashdata($approved ? 'success' : 'error', lang($approved ? 'Reports.reconciliation_approved' : 'Reports.reconciliation_approve_failed'));

        return redirect()->to('payment_reconciliation?business_date=' . rawurlencode($businessDate));
    }

    private function isValidDate(string $date): bool
    {
        $dateObject = DateTime::createFromFormat('!Y-m-d', $date);

        return $dateObject !== false && $dateObject->format('Y-m-d') === $date;
    }
}
