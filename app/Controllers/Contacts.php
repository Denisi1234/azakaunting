<?php

namespace App\Controllers;

use App\Libraries\ContactWorkspaceService;
use App\Libraries\TenantContext;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Exceptions\RedirectException;
use Config\Database;
use Config\OSPOS;

class Contacts extends Secure_Controller
{
    private BaseConnection $db;
    private ContactWorkspaceService $workspace;
    private array $config;

    public function __construct()
    {
        parent::__construct('');

        $personId = (int) ($this->employee->get_logged_in_employee_info()->person_id ?? 0);
        if (
            ! $this->employee->has_grant('customers', $personId)
            && ! $this->employee->has_grant('suppliers', $personId)
            && ! $this->employee->has_grant('messages', $personId)
        ) {
            throw new RedirectException('no_access/contacts/');
        }

        $this->db        = Database::connect();
        $this->workspace = new ContactWorkspaceService($this->db);
        $this->config    = config(OSPOS::class)->settings;
    }

    public function getIndex(): string
    {
        $orgId        = TenantContext::getOrganizationId();
        $personId     = (int) ($this->employee->get_logged_in_employee_info()->person_id ?? 0);
        $canCustomers = $this->employee->has_grant('customers', $personId);
        $canSuppliers = $this->employee->has_grant('suppliers', $personId);
        $canMessages  = $this->employee->has_grant('messages', $personId);

        $page    = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage = 24;
        $filters = [
            'status' => trim((string) ($this->request->getGet('status') ?? '')),
            'sort'   => trim((string) ($this->request->getGet('sort') ?? 'name')),
            'q'      => trim((string) ($this->request->getGet('q') ?? '')),
        ];

        $data = $this->workspace->getUnifiedDirectory($orgId, $filters, $page, $perPage, $canCustomers, $canSuppliers);

        return view('contacts/manage', [
            'contacts'       => $data['contacts'],
            'totalContacts'  => $data['totalContacts'],
            'counts'         => $data['counts'],
            'byCity'         => $data['byCity'],
            'activeStatus'   => $filters['status'],
            'activeSort'     => $filters['sort'],
            'searchQuery'    => $filters['q'],
            'page'           => $page,
            'perPage'        => $perPage,
            'canCustomers'   => $canCustomers,
            'canSuppliers'   => $canSuppliers,
            'canMessages'    => $canMessages,
            'currencySymbol' => trim((string) ($this->config['currency_symbol'] ?? '')),
            'success'        => $this->session->getFlashdata('success'),
            'error'          => $this->session->getFlashdata('error'),
        ]);
    }
}
