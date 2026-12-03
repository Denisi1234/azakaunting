<?php

namespace App\Controllers;

use App\Libraries\LoginPhone;
use App\Libraries\SwalaSms;
use App\Libraries\TenantProvisioningService;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use InvalidArgumentException;
use Throwable;

class CompanyRegistration extends BaseController
{
    private function allowsSelfRegistration(): bool
    {
        $db = Database::connect();
        $setting = $db->tableExists('platform_settings')
            ? $db->table('platform_settings')->where('setting_key', 'allow_self_registration')->get()->getRowArray()
            : null;

        return (string) ($setting['setting_value'] ?? '1') !== '0';
    }

    public function getIndex(): ResponseInterface|string
    {
        if (! $this->allowsSelfRegistration()) {
            return redirect()->to('login');
        }

        $db       = Database::connect();

        $plans = $db->tableExists('subscription_plans')
            ? $db->table('subscription_plans')->where('is_active', 1)->orderBy('monthly_price', 'ASC')->get()->getResultArray()
            : [];

        $platformNameRow = $db->tableExists('platform_settings')
            ? $db->table('platform_settings')->where('setting_key', 'platform_name')->get()->getRowArray()
            : null;

        $this->response->setHeader('Cache-Control', 'no-store, max-age=0');

        return view('company_registration/register', [
            'platform_name' => $platformNameRow['setting_value'] ?? 'Aza Akaunting',
            'plans'         => $plans,
            'error'         => session()->getFlashdata('error'),
            'old'           => session()->getFlashdata('registration_old') ?? [],
            'provisioned'   => session()->getFlashdata('provisioned'),
        ]);
    }

    public function postRegister(): ResponseInterface
    {
        if (! $this->allowsSelfRegistration()) {
            return $this->response->setStatusCode(403)->setBody('Self-registration is disabled.');
        }

        $service = new TenantProvisioningService();

        $phoneNumber          = (string) $this->request->getPost('admin_phone');
        $adminPhone           = LoginPhone::normalize($phoneNumber);
        $companyName          = trim((string) $this->request->getPost('name', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $password             = $this->request->getPost('admin_password');
        $passwordConfirmation = $this->request->getPost('admin_password_confirm');

        $firstName = trim((string) $this->request->getPost('admin_first_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS));

        try {
            if ($firstName === '') {
                throw new InvalidArgumentException('Your first name is required.');
            }
            if ($adminPhone === null) {
                throw new InvalidArgumentException('Enter a valid phone number.');
            }
            if (! is_string($password) || mb_strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
                throw new InvalidArgumentException('Use at least 8 characters and no more than 72 bytes for your password.');
            }
            if ($password !== $passwordConfirmation) {
                throw new InvalidArgumentException('Passwords do not match.');
            }

            $result = LoginPhone::register(Database::connect(), $adminPhone, fn (): array => $service->registerOrganization([
                'name'                    => $companyName,
                'tenant_code'             => $this->request->getPost('tenant_code', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'legal_name'              => $this->request->getPost('legal_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'industry'                => $this->request->getPost('industry', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'registration_no'         => $this->request->getPost('registration_no', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'tax_id'                  => $this->request->getPost('tax_id', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'address'                 => $this->request->getPost('address', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'phone'                   => $this->request->getPost('phone', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'plan_id'                 => (int) $this->request->getPost('plan_id'),
                'base_currency_code'      => $this->request->getPost('base_currency_code', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'currency_symbol'         => $this->request->getPost('currency_symbol', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'fiscal_year_start_month' => (int) $this->request->getPost('fiscal_year_start_month'),
                'timezone'                => $this->request->getPost('timezone', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'branch_name'             => $this->request->getPost('branch_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'admin_first_name'        => $firstName,
                'admin_last_name'         => $this->request->getPost('admin_last_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'admin_phone'             => $adminPhone,
                'admin_username'          => $adminPhone,
                'admin_password'          => $password,
            ]));
        } catch (Throwable $e) {
            session()->setFlashdata('error', $e->getMessage());

            session()->setFlashdata('registration_old', ['name' => $companyName, 'admin_phone' => $phoneNumber, 'admin_first_name' => html_entity_decode($firstName, ENT_QUOTES, 'UTF-8')]);

            return redirect()->to('register');
        }

        $result['workspace_url'] = site_url('login') . '?' . http_build_query(['tenant_code' => $result['tenant_code']]);
        $result['company_name'] = html_entity_decode($companyName, ENT_QUOTES, 'UTF-8');
        (new SwalaSms())->sendWelcome(
            $adminPhone,
            (int) $result['admin_person_id'],
            html_entity_decode($firstName, ENT_QUOTES, 'UTF-8'),
            $result['workspace_url']
        );
        $result['admin_phone'] = $adminPhone;
        session()->setFlashdata('provisioned', $result);

        return redirect()->to('register');
    }
}
