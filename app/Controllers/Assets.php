<?php

namespace App\Controllers;

use App\Models\Asset;
use App\Models\AuditLog;
use CodeIgniter\HTTP\ResponseInterface;

class Assets extends Secure_Controller
{
    private Asset $asset;
    private AuditLog $auditLog;

    public function __construct()
    {
        parent::__construct('employees');

        $this->asset    = model(Asset::class);
        $this->auditLog = model(AuditLog::class);
    }

    public function getIndex(): string
    {
        return view('assets/index', [
            'assets'  => $this->asset->where('organization_id', 1)->orderBy('asset_id', 'DESC')->findAll(),
            'success' => $this->session->getFlashdata('success'),
            'error'   => $this->session->getFlashdata('error'),
        ]);
    }

    public function getPdf(): ResponseInterface
    {
        $assets = $this->asset->where('organization_id', 1)->orderBy('asset_id', 'DESC')->findAll();
        $categoryLabels = [
            'it_equipment' => 'IT Equipment',
            'vehicle'      => 'Vehicle',
            'building'     => 'Building / Facility',
            'furniture'    => 'Furniture',
        ];
        $totalCost = 0.0;
        $items     = [];

        foreach ($assets as $asset) {
            $cost       = (float) ($asset['purchase_cost'] ?? 0);
            $totalCost += $cost;
            $cat        = (string) ($asset['category'] ?? '');
            $catLabel   = $categoryLabels[$cat] ?? ucwords(str_replace('_', ' ', $cat));
            $items[]    = [
                'name'        => (string) ($asset['asset_tag'] ?? '') . ' · ' . (string) ($asset['name'] ?? ''),
                'description' => $catLabel . (! empty($asset['serial_no']) ? ' | S/N: ' . $asset['serial_no'] : '') . ' | Status: ' . strtoupper((string) ($asset['status'] ?? 'active')),
                'total'       => to_currency($cost),
            ];
        }

        $companyLogoFile = trim((string) ($this->config['company_logo'] ?? ''));
        $companyLogoPath = $companyLogoFile !== '' ? FCPATH . 'uploads/' . $companyLogoFile : '';
        $companyLogoUrl  = ($companyLogoPath !== '' && is_file($companyLogoPath))
            ? 'data:' . (mime_content_type($companyLogoPath) ?: 'image/png') . ';base64,' . base64_encode((string) file_get_contents($companyLogoPath))
            : '';

        $doc = [
            'type'            => 'report',
            'title'           => 'FIXED ASSET REGISTER',
            'number'          => 'AST-' . date('Ymd'),
            'date'            => date('Y-m-d'),
            'date_label'      => 'As of Date',
            'status'          => count($assets) . ' ASSETS',
            'status_tone'     => 'info',
            'company_name'    => (string) ($this->config['company'] ?? 'Company'),
            'company_logo'    => $companyLogoUrl,
            'company_address' => (string) ($this->config['address'] ?? ''),
            'company_phone'   => (string) ($this->config['phone'] ?? ''),
            'company_email'   => (string) ($this->config['email'] ?? ''),
            'company_website' => (string) ($this->config['website'] ?? ''),
            'company_tax_id'  => (string) ($this->config['tax_id'] ?? ''),
            'party_label'     => 'Asset Inventory',
            'party_name'      => 'As of ' . date('Y-m-d'),
            'party_details'   => ['Generated: ' . date('Y-m-d H:i')],
            'meta'            => [
                ['label' => 'Date', 'value' => date('Y-m-d')],
                ['label' => 'Assets', 'value' => (string) count($assets)],
                ['label' => 'Currency', 'value' => (string) ($this->config['currency_code'] ?? $this->config['currency_symbol'] ?? '')],
            ],
            'amount_only'     => true,
            'show_prices'     => true,
            'items'           => $items,
            'totals'          => [
                ['label' => 'Total Registered Assets', 'value' => (string) count($assets)],
                ['label' => 'Total Acquisition Cost', 'value' => to_currency($totalCost), 'grand' => true],
            ],
            'signatures'      => [
                ['label' => 'Prepared By'],
                ['label' => 'Approved By'],
            ],
            'notes'           => 'Company fixed asset register.',
        ];

        helper('dompdf');
        $html     = view('partial/doc_templates/pdf_enterprise', ['doc' => $doc]);
        $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) $doc['number']) . '.pdf';

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
            ->setBody((string) create_pdf($html));
    }

    public function postRegister(): ResponseInterface
    {
        $employeeId = (int) $this->session->get('person_id');
        $assetTag   = trim((string) $this->request->getPost('asset_tag', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $name       = trim((string) $this->request->getPost('name', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $category   = trim((string) ($this->request->getPost('category', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? 'equipment'));
        $cost       = max(0.0, (float) $this->request->getPost('purchase_cost'));

        if ($assetTag === '' || $name === '') {
            $this->session->setFlashdata('error', 'Asset tag and name are required.');

            return redirect()->to('asset_register');
        }

        $this->asset->insert([
            'organization_id' => 1,
            'asset_tag'       => $assetTag,
            'name'            => $name,
            'category'        => $category,
            'serial_no'       => trim((string) $this->request->getPost('serial_no', FILTER_SANITIZE_FULL_SPECIAL_CHARS)) ?: null,
            'purchase_cost'   => $cost,
            'status'          => 'available',
            'created_at'      => date('Y-m-d H:i:s'),
        ]);
        $assetId = (int) $this->asset->getInsertID();
        $this->auditLog->record(1, $employeeId, 'asset_registered', 'asset', $assetId);
        $this->session->setFlashdata('success', 'Asset registered.');

        return redirect()->to('asset_register');
    }
}
