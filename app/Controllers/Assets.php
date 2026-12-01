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

    public function postRegister(): ResponseInterface
    {
        $employeeId = (int) $this->session->get('person_id');
        $assetTag   = trim((string) $this->request->getPost('asset_tag', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $name       = trim((string) $this->request->getPost('name', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $category   = trim((string) ($this->request->getPost('category', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? 'equipment'));
        $cost       = max(0.0, (float) $this->request->getPost('purchase_cost'));

        if ($assetTag === '' || $name === '') {
            $this->session->setFlashdata('error', 'Asset tag and name are required.');

            return redirect()->to('assets');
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

        return redirect()->to('assets');
    }
}
