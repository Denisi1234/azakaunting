<?php

namespace App\Controllers;

use App\Libraries\TenantProvisioningService;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use Throwable;

class CompanyRegistration extends BaseController
{
    public function getIndex(): string|ResponseInterface
    {
        $db = Database::connect();
        $allowRow = $db->tableExists('platform_settings')
            ? $db->table('platform_settings')->where('setting_key', 'allow_self_registration')->get()->getRowArray()
            : null;

        if ($allowRow !== null && ($allowRow['setting_value'] ?? '1') === '0') {
            return redirect()->to('login');
        }

        $plans = $db->tableExists('subscription_plans')
            ? $db->table('subscription_plans')->where('is_active', 1)->orderBy('monthly_price', 'ASC')->get()->getResultArray()
            : [];

        $platformNameRow = $db->tableExists('platform_settings')
            ? $db->table('platform_settings')->where('setting_key', 'platform_name')->get()->getRowArray()
            : null;

        return view('company_registration/register', [
            'platform_name' => $platformNameRow['setting_value'] ?? 'Aza Akaunting',
            'plans'         => $plans,
            'error'         => session()->getFlashdata('error'),
            'provisioned'   => session()->getFlashdata('provisioned'),
        ]);
    }

    public function postRegister(): ResponseInterface
    {
        $service = new TenantProvisioningService();

        $adminUsername = trim((string) $this->request->getPost('admin_username', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $adminEmail = trim((string) $this->request->getPost('admin_email', FILTER_SANITIZE_EMAIL));
        $companyName = trim((string) $this->request->getPost('name', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        if ($companyName === '') {
            $companyName = $adminUsername !== '' ? $adminUsername : strstr($adminEmail, '@', true);
        }

        try {
            $result = $service->registerOrganization([
                'name'                    => $companyName,
                'tenant_code'             => $this->request->getPost('tenant_code', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'legal_name'              => $this->request->getPost('legal_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'industry'                => $this->request->getPost('industry', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'registration_no'         => $this->request->getPost('registration_no', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'tax_id'                  => $this->request->getPost('tax_id', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'address'                 => $this->request->getPost('address', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'phone'                   => $this->request->getPost('phone', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'email'                   => $this->request->getPost('email', FILTER_SANITIZE_EMAIL) ?: $adminEmail,
                'plan_id'                 => (int) $this->request->getPost('plan_id'),
                'base_currency_code'      => $this->request->getPost('base_currency_code', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'currency_symbol'         => $this->request->getPost('currency_symbol', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'fiscal_year_start_month' => (int) $this->request->getPost('fiscal_year_start_month'),
                'timezone'                => $this->request->getPost('timezone', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'branch_name'             => $this->request->getPost('branch_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'admin_first_name'        => $this->request->getPost('admin_first_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'admin_last_name'         => $this->request->getPost('admin_last_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'admin_email'             => $adminEmail,
                'admin_username'          => $adminUsername,
                'admin_password'          => (string) $this->request->getPost('admin_password'),
            ]);
        } catch (Throwable $e) {
            session()->setFlashdata('error', $e->getMessage());

            return redirect()->to('register')->withInput();
        }

        session()->setFlashdata('provisioned', $result);

        return redirect()->to('register');
    }
}
