<?php

namespace App\Controllers;

use App\Libraries\LoginPhone;
use App\Libraries\PlatformOperator;
use App\Libraries\PlatformSettings;
use App\Libraries\TenantAccountErasure;
use App\Libraries\TenantProvisioningService;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use DomainException;
use InvalidArgumentException;
use Throwable;

class SuperAdmin extends BaseController
{
    public function getLogin(): ResponseInterface|string
    {
        if (PlatformOperator::current() !== null) {
            return redirect()->to('super_admin');
        }

        return view('super_admin/login', [
            'error'    => session()->getFlashdata('error'),
            'platform' => PlatformSettings::all(),
        ]);
    }

    public function postLogin(): ResponseInterface
    {
        $email    = trim((string) $this->request->getPost('email'));
        $password = (string) $this->request->getPost('password');

        $db = Database::connect();

        $user = $db->table('platform_users')->where('email', $email)->where('status', 'active')->get()->getRowArray();

        if ($user === null || ! in_array($user['role'], PlatformOperator::ROLES, true) || ! password_verify($password, $user['password_hash'])) {
            session()->setFlashdata('error', 'Invalid platform operator credentials.');

            return redirect()->to('super_admin/login');
        }

        $db->table('platform_users')
            ->where('platform_user_id', $user['platform_user_id'])
            ->update(['last_login_at' => date('Y-m-d H:i:s')]);

        PlatformOperator::startSession($user);

        return redirect()->to('super_admin')->withCookies();
    }

    public function getLogout(): ResponseInterface
    {
        PlatformOperator::clearSession();
        session()->regenerate(true);

        return redirect()->to('super_admin/login');
    }

    public function postChangePassword(): ResponseInterface
    {
        $adminId = (int) session()->get('super_admin_id');
        if ($adminId <= 0) {
            return redirect()->to('super_admin/login');
        }

        $currentPassword = (string) $this->request->getPost('current_password');
        $newPassword     = (string) $this->request->getPost('new_password');
        $confirmPassword = (string) $this->request->getPost('confirm_password');

        if (! PlatformOperator::validPassword($newPassword)) {
            session()->setFlashdata('error', 'New password must have at least 12 characters and at most 72 bytes.');

            return redirect()->back();
        }

        if ($newPassword !== $confirmPassword) {
            session()->setFlashdata('error', 'New password and confirmation do not match.');

            return redirect()->back();
        }

        $db   = Database::connect();
        $user = $db->table('platform_users')->where('platform_user_id', $adminId)->get()->getRowArray();

        if ($user === null || ! password_verify($currentPassword, (string) ($user['password_hash'] ?? ''))) {
            session()->setFlashdata('error', 'Current password is incorrect.');

            return redirect()->back();
        }

        $user['password_hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
        $updated               = $db->table('platform_users')
            ->where('platform_user_id', $adminId)
            ->update(['password_hash' => $user['password_hash']]);

        if (! $updated) {
            session()->setFlashdata('error', 'Could not update your password.');

            return redirect()->back();
        }
        PlatformOperator::startSession($user);
        session()->setFlashdata('success', 'Super Admin password updated successfully.');

        return redirect()->back();
    }

    public function getInvoicePdf(int $invoiceId): ResponseInterface
    {
        if (PlatformOperator::current() === null) {
            return redirect()->to('super_admin/login');
        }

        $db  = Database::connect();
        $inv = $db->table('platform_invoices')->where('invoice_id', $invoiceId)->get()->getRowArray();
        if ($inv === null) {
            return $this->response->setStatusCode(404)->setBody('Invoice not found.');
        }

        $org     = $db->table('organizations')->where('organization_id', (int) $inv['organization_id'])->get()->getRowArray();
        $orgName = (string) ($org['name'] ?? ('Organization #' . (int) $inv['organization_id']));
        $amount  = (float) ($inv['amount'] ?? 0);
        $status  = strtoupper((string) ($inv['status'] ?? 'ISSUED'));
        $issued  = substr((string) ($inv['issued_at'] ?? date('Y-m-d')), 0, 10);
        $number  = 'PINV-' . str_pad((string) $invoiceId, 5, '0', STR_PAD_LEFT);

        $platformName = PlatformSettings::get('platform_name', 'Business OS', $db);
        $supportEmail = PlatformSettings::get('support_email', '', $db);

        $doc = [
            'type'          => 'invoice',
            'title'         => 'PLATFORM INVOICE',
            'number'        => $number,
            'date'          => $issued,
            'date_label'    => 'Issue Date',
            'status'        => $status,
            'status_tone'   => strtolower($status) === 'paid' ? 'success' : 'warning',
            'company_name'  => $platformName,
            'party_label'   => 'Bill To',
            'party_name'    => $orgName,
            'party_details' => ['Organization ID: #' . (int) $inv['organization_id']],
            'meta'          => [
                ['label' => 'Invoice #', 'value' => $number],
                ['label' => 'Issue Date', 'value' => $issued],
                ['label' => 'Currency', 'value' => PlatformSettings::get('default_currency', 'USD', $db)],
            ],
            'amount_only' => true,
            'show_prices' => true,
            'items'       => [
                [
                    'name'        => 'Platform Subscription & Services',
                    'description' => 'Billing for ' . $orgName,
                    'total'       => '$' . number_format($amount, 2),
                ],
            ],
            'totals' => [
                ['label' => 'Total', 'value' => '$' . number_format($amount, 2), 'grand' => true],
                ['label' => 'Amount Due', 'value' => strtolower($status) === 'paid' ? '$0.00' : ('$' . number_format($amount, 2))],
            ],
            'notes' => $supportEmail !== '' ? ('Thank you for using ' . $platformName . '. Support: ' . $supportEmail) : ('Thank you for using ' . $platformName . '.'),
        ];

        helper('dompdf');
        $html = view('partial/doc_templates/pdf_enterprise', ['doc' => $doc]);

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $number . '.pdf"')
            ->setBody((string) create_pdf($html));
    }

    public function getIndex(string $section = 'a1'): ResponseInterface|string
    {
        if (! session()->get('super_admin_id')) {
            return redirect()->to('super_admin/login');
        }

        $role            = (string) session()->get('super_admin_role');
        $allowedSections = match ($role) {
            'super_admin'                         => ['a1', 'a2', 'a3', 'a4', 'a5', 'a6', 'a7', 'a8', 'a9'],
            'platform_admin'                      => ['a1', 'a2', 'a3', 'a4', 'a6', 'a7', 'a8', 'a9'],
            'billing_officer'                     => ['a1', 'a6'],
            'support_officer', 'security_officer' => ['a1', 'a9'],
            default                               => [],
        };
        if (! in_array($section, $allowedSections, true)) {
            return $this->response->setStatusCode(403)->setBody('Your platform role cannot access this section.');
        }

        $db            = Database::connect();
        $organizations = $db->table('organizations')->orderBy('organization_id', 'DESC')->get()->getResultArray();
        $plans         = $db->table('subscription_plans')->orderBy('monthly_price', 'ASC')->get()->getResultArray();
        $entitlements  = $db->table('tenant_module_entitlements')->get()->getResultArray();
        $platformUsers = $section === 'a5'
            ? $db->table('platform_users')->select('platform_user_id, full_name, email, role, status')->orderBy('platform_user_id', 'DESC')->get()->getResultArray()
            : [];
        $invoices  = $db->table('platform_invoices')->orderBy('invoice_id', 'DESC')->get()->getResultArray();
        $incidents = $db->table('platform_incidents')->orderBy('incident_id', 'DESC')->get()->getResultArray();
        $settings  = PlatformSettings::all($db);

        $mrrRow = $db->table('tenant_subscriptions')->selectSum('mrr')->where('status', 'active')->get()->getRowArray();
        $mrr    = (float) ($mrrRow['mrr'] ?? 0);

        $selectedTenant = null;
        $tenantId       = (int) $this->request->getGet('tenant_id');
        if ($section === 'a2' && $tenantId > 0) {
            $tenantRow = $db->table('organizations')->where('organization_id', $tenantId)->get()->getRowArray();
            if ($tenantRow !== null) {
                $selectedTenant                   = $tenantRow;
                $selectedTenant['employee_count'] = $db->table('employees')->where('organization_id', $tenantId)->where('deleted', 0)->countAllResults();
                $selectedTenant['entity_count']   = $db->table('legal_entities')->where('organization_id', $tenantId)->countAllResults();
                $selectedTenant['branch_count']   = $db->tableExists('branches')
                    ? $db->table('branches')->where('organization_id', $tenantId)->countAllResults()
                    : 0;
                $selectedTenant['subscription'] = $db->table('tenant_subscriptions')
                    ->select('tenant_subscriptions.*, subscription_plans.name AS plan_name')
                    ->join('subscription_plans', 'subscription_plans.plan_id = tenant_subscriptions.plan_id', 'left')
                    ->where('organization_id', $tenantId)
                    ->orderBy('subscription_id', 'DESC')
                    ->get()
                    ->getRowArray();
            }
        }

        return view('super_admin/index', [
            'active_section'   => $section,
            'allowed_sections' => $allowedSections,
            'operator_name'    => session()->get('super_admin_name'),
            'operator_id'      => (int) session()->get('super_admin_id'),
            'total_orgs'       => count($organizations),
            'active_orgs'      => count(array_filter($organizations, static fn (array $o): bool => $o['status'] === 'active')),
            'suspended_orgs'   => count(array_filter($organizations, static fn (array $o): bool => $o['status'] === 'suspended')),
            'trial_orgs'       => count(array_filter($organizations, static fn (array $o): bool => $o['status'] === 'trial')),
            'mrr'              => $mrr,
            'arr'              => $mrr * 12,
            'open_incidents'   => count(array_filter($incidents, static fn (array $i): bool => $i['status'] === 'open')),
            'organizations'    => $organizations,
            'selected_tenant'  => $selectedTenant,
            'plans'            => $plans,
            'entitlements'     => $entitlements,
            'platform_users'   => $platformUsers,
            'invoices'         => $invoices,
            'incidents'        => $incidents,
            'settings'         => $settings,
            'tenant_directory' => $section === 'a7' ? $this->tenantDirectory($tenantId) : [],
            'success'          => session()->getFlashdata('success'),
            'error'            => session()->getFlashdata('error'),
        ]);
    }

    public function postCreateTenant(): ResponseInterface
    {
        if (! session()->get('super_admin_id')) {
            return redirect()->to('super_admin/login');
        }

        $db      = Database::connect();
        $service = new TenantProvisioningService($db);

        try {
            $adminPhone = LoginPhone::normalize((string) $this->request->getPost('admin_phone'));
            $password   = (string) $this->request->getPost('admin_password');
            if ($adminPhone === null || ! PlatformOperator::validPassword($password)) {
                throw new InvalidArgumentException('Enter a valid administrator phone and a password of at least 12 characters and at most 72 bytes.');
            }

            $result = LoginPhone::register($db, $adminPhone, fn (): array => $service->registerOrganization([
                'name'               => $this->request->getPost('name', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'tenant_code'        => $this->request->getPost('tenant_code', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'industry'           => $this->request->getPost('industry', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'registration_no'    => $this->request->getPost('registration_no', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'tax_id'             => $this->request->getPost('tax_id', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'phone'              => $this->request->getPost('phone'),
                'plan_id'            => (int) $this->request->getPost('plan_id'),
                'base_currency_code' => $this->request->getPost('base_currency_code', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: PlatformSettings::get('default_currency', 'TZS', $db),
                'timezone'           => $this->request->getPost('timezone', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: PlatformSettings::get('default_timezone', 'UTC', $db),
                'admin_first_name'   => $this->request->getPost('admin_first_name'),
                'admin_phone'        => $adminPhone,
                'admin_username'     => $adminPhone,
                'admin_password'     => $password,
            ]));
            session()->setFlashdata('success', 'Tenant created. Workspace code: ' . $result['tenant_code'] . '.');
        } catch (InvalidArgumentException $exception) {
            session()->setFlashdata('error', $exception->getMessage());
        } catch (Throwable $exception) {
            log_message('error', 'Platform tenant provisioning failed ({type}).', ['type' => $exception::class]);
            session()->setFlashdata('error', 'The tenant could not be created.');
        }

        return redirect()->to('super_admin/section/a2');
    }

    public function postUpdateTenantContact(): ResponseInterface
    {
        $organizationId = (int) $this->request->getPost('organization_id');
        $phone          = TenantProvisioningService::normalizeBusinessPhone((string) $this->request->getPost('phone'));
        $db             = Database::connect();
        $organization   = $db->table('organizations')->select('organization_id')->where('organization_id', $organizationId)->get()->getRowArray();
        if ($phone === null || $organization === null) {
            session()->setFlashdata('error', 'Choose an organization and enter a valid business phone.');
        } elseif ($db->table('organizations')->where('organization_id', $organizationId)->update(['phone' => $phone, 'updated_at' => date('Y-m-d H:i:s')])) {
            session()->setFlashdata('success', 'Business phone updated.');
        } else {
            session()->setFlashdata('error', 'The business phone could not be updated.');
        }

        return redirect()->to('super_admin/section/a2?tenant_id=' . $organizationId);
    }

    public function postDeleteTenantUser(): ResponseInterface
    {
        $organizationId = (int) $this->request->getPost('organization_id');
        $personId       = (int) $this->request->getPost('person_id');
        $returnUrl      = 'super_admin/section/a7?tenant_id=' . $organizationId;
        if (! $this->confirmedDeletion()) {
            return redirect()->to($returnUrl);
        }

        try {
            (new TenantAccountErasure(Database::connect()))->erase($organizationId, $personId);
            log_message('notice', 'Platform operator {operator} erased an account in organization {organization}.', [
                'operator'     => (int) session()->get('super_admin_id'),
                'organization' => $organizationId,
            ]);
            session()->setFlashdata('success', 'Account deleted and personal profile removed.');
        } catch (DomainException $exception) {
            session()->setFlashdata('error', $exception->getMessage());
        } catch (Throwable $exception) {
            log_message('error', 'Tenant account deletion failed ({type}).', ['type' => $exception::class]);
            session()->setFlashdata('error', 'The account could not be deleted. No changes were saved.');
        }

        return redirect()->to($returnUrl);
    }

    public function postUpdateTenantStatus(): ResponseInterface
    {
        if (! session()->get('super_admin_id')) {
            return redirect()->to('super_admin/login');
        }

        $db     = Database::connect();
        $orgId  = (int) $this->request->getPost('organization_id');
        $status = (string) $this->request->getPost('status');

        if ($orgId > 0 && in_array($status, ['active', 'suspended', 'trial'], true)) {
            $db->table('organizations')->where('organization_id', $orgId)->update(['status' => $status]);
            $db->table('tenant_subscriptions')->where('organization_id', $orgId)->update(['status' => $status]);
            session()->setFlashdata('success', 'Organization status updated to ' . $status . '.');
        }

        return redirect()->to('super_admin/section/a2');
    }

    public function postAssignPlan(): ResponseInterface
    {
        if (! session()->get('super_admin_id')) {
            return redirect()->to('super_admin/login');
        }

        $db     = Database::connect();
        $orgId  = (int) $this->request->getPost('organization_id');
        $planId = (int) $this->request->getPost('plan_id');
        $plan   = $db->table('subscription_plans')->where('plan_id', $planId)->get()->getRowArray();

        if ($orgId > 0 && $plan !== null) {
            $now    = date('Y-m-d H:i:s');
            $status = ($plan['code'] ?? '') === 'trial' ? 'trial' : 'active';
            $db->table('organizations')->where('organization_id', $orgId)->update(['status' => $status, 'updated_at' => $now]);

            $existing = $db->table('tenant_subscriptions')->where('organization_id', $orgId)->get()->getRowArray();
            if ($existing === null) {
                $db->table('tenant_subscriptions')->insert([
                    'organization_id' => $orgId,
                    'plan_id'         => $planId,
                    'status'          => $status,
                    'billing_cycle'   => 'monthly',
                    'mrr'             => (float) $plan['monthly_price'],
                    'started_at'      => $now,
                ]);
            } else {
                $db->table('tenant_subscriptions')
                    ->where('subscription_id', $existing['subscription_id'])
                    ->update(['plan_id' => $planId, 'status' => $status, 'mrr' => (float) $plan['monthly_price']]);
            }

            session()->setFlashdata('success', 'Assigned plan ' . $plan['name'] . ' to organization #' . $orgId . '.');
        }

        return redirect()->to('super_admin/section/a2?tenant_id=' . $orgId);
    }

    public function postSavePlan(): ResponseInterface
    {
        if (! session()->get('super_admin_id')) {
            return redirect()->to('super_admin/login');
        }

        $db          = Database::connect();
        $code        = strtolower(trim((string) $this->request->getPost('code', FILTER_SANITIZE_FULL_SPECIAL_CHARS)));
        $name        = trim((string) $this->request->getPost('name', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $monthly     = max(0.0, (float) $this->request->getPost('monthly_price'));
        $maxUsers    = max(1, (int) $this->request->getPost('max_users'));
        $maxBranches = max(1, (int) ($this->request->getPost('max_branches') ?: 1));

        if ($code === '' || $name === '') {
            session()->setFlashdata('error', 'Plan code and name are required.');

            return redirect()->to('super_admin/section/a3');
        }

        $db->table('subscription_plans')->insert([
            'code'          => $code,
            'name'          => $name,
            'monthly_price' => $monthly,
            'annual_price'  => $monthly * 10,
            'max_users'     => $maxUsers,
            'max_branches'  => $maxBranches,
            'is_active'     => 1,
        ]);

        session()->setFlashdata('success', 'Subscription plan saved.');

        return redirect()->to('super_admin/section/a3');
    }

    public function postToggleModule(): ResponseInterface
    {
        if (! session()->get('super_admin_id')) {
            return redirect()->to('super_admin/login');
        }

        $db          = Database::connect();
        $orgId       = (int) $this->request->getPost('organization_id');
        $moduleKey   = trim((string) $this->request->getPost('module_key', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $accessLevel = (string) ($this->request->getPost('access_level') ?? 'full');

        if ($orgId > 0 && $moduleKey !== '') {
            $existing = $db->table('tenant_module_entitlements')
                ->where('organization_id', $orgId)
                ->where('module_key', $moduleKey)
                ->get()
                ->getRowArray();

            if ($existing === null) {
                $db->table('tenant_module_entitlements')->insert([
                    'organization_id' => $orgId,
                    'module_key'      => $moduleKey,
                    'access_level'    => $accessLevel,
                    'is_enabled'      => 1,
                ]);
            } else {
                $db->table('tenant_module_entitlements')
                    ->where('entitlement_id', $existing['entitlement_id'])
                    ->update(['is_enabled' => $existing['is_enabled'] ? 0 : 1, 'access_level' => $accessLevel]);
            }
            session()->setFlashdata('success', 'Module entitlement updated.');
        }

        return redirect()->to('super_admin/section/a4');
    }

    public function postSavePlatformUser(): ResponseInterface
    {
        if (! session()->get('super_admin_id')) {
            return redirect()->to('super_admin/login');
        }

        $db       = Database::connect();
        $email    = trim((string) $this->request->getPost('email'));
        $fullName = trim((string) $this->request->getPost('full_name'));
        $password = (string) $this->request->getPost('password');
        $role     = (string) ($this->request->getPost('role') ?? 'platform_admin');

        if ($email === '' || mb_strlen($email) > 150 || $fullName === '' || mb_strlen($fullName) > 150
                          || ! in_array($role, PlatformOperator::ROLES, true) || ! PlatformOperator::validPassword($password)) {
            session()->setFlashdata('error', 'Enter a username, full name, valid role and a password of at least 12 characters and at most 72 bytes.');

            return redirect()->to('super_admin/section/a5');
        }

        $created = $db->table('platform_users')->ignore(true)->insert([
            'email'         => $email,
            'full_name'     => $fullName,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role'          => $role,
            'status'        => 'active',
            'created_at'    => date('Y-m-d H:i:s'),
        ]);
        if ($created && $db->affectedRows() === 1) {
            session()->setFlashdata('success', 'Platform user added.');
        } else {
            session()->setFlashdata('error', 'The operator could not be added. Check that the username is available.');
        }

        return redirect()->to('super_admin/section/a5');
    }

    public function postDeletePlatformUser(): ResponseInterface
    {
        $returnUrl = 'super_admin/section/a5';
        $target    = (int) $this->request->getPost('operator_id');
        $actor     = (int) session()->get('super_admin_id');
        if ($target === $actor || $target <= 0) {
            session()->setFlashdata('error', 'Choose another platform operator to delete.');

            return redirect()->to($returnUrl);
        }
        if (! $this->confirmedDeletion()) {
            return redirect()->to($returnUrl);
        }

        $db    = Database::connect();
        $table = $db->protectIdentifiers('platform_users', true);
        $db->query(
            "DELETE target FROM {$table} AS target INNER JOIN {$table} AS actor ON actor.platform_user_id = ?
             WHERE target.platform_user_id = ? AND target.platform_user_id <> actor.platform_user_id
             AND actor.status = 'active' AND actor.role = 'super_admin'",
            [$actor, $target],
        );
        if ($db->affectedRows() === 1) {
            log_message('notice', 'Platform operator {operator} removed a platform account.', ['operator' => $actor]);
            session()->setFlashdata('success', 'Platform operator deleted.');
        } else {
            session()->setFlashdata('error', 'The platform operator could not be deleted.');
        }

        return redirect()->to($returnUrl);
    }

    private function confirmedDeletion(): bool
    {
        $operator = PlatformOperator::current();
        $password = (string) $this->request->getPost('current_password');
        if ($operator === null || $this->request->getPost('confirmation') !== 'DELETE' || ! password_verify($password, $operator['password_hash'])) {
            session()->setFlashdata('error', 'Enter your current platform password and type DELETE to confirm.');

            return false;
        }

        return true;
    }

    private function tenantDirectory(int $organizationId): array
    {
        $db      = Database::connect();
        $query   = trim((string) $this->request->getGet('q'));
        $page    = max(1, min(1000000, (int) $this->request->getGet('page')));
        $perPage = 25;
        $builder = $db->table('people')
            ->select('people.person_id, people.first_name, people.last_name, people.phone_number, people.organization_id, organizations.name, employees.deleted')
            ->join('organizations', 'organizations.organization_id = people.organization_id')
            ->join('employees', 'employees.person_id = people.person_id AND employees.organization_id = people.organization_id', 'left')
            ->join('user_accounts', 'user_accounts.person_id = people.person_id', 'left')
            ->where('people.account_erased_at', null)
            ->groupStart()->where('employees.has_login_account', 1)->orWhere('user_accounts.account_id IS NOT NULL')->groupEnd()
            ->groupBy('people.person_id, people.first_name, people.last_name, people.phone_number, people.organization_id, organizations.name, employees.deleted');

        if ($organizationId > 0) {
            $builder->where('people.organization_id', $organizationId);
        }
        if ($query !== '') {
            $builder->groupStart()
                ->like('people.first_name', $query)
                ->orLike('people.last_name', $query)
                ->orLike('people.phone_number', $query)
                ->orLike('organizations.name', $query);
            $phone = LoginPhone::normalize($query);
            if ($phone !== null) {
                $builder->orWhereIn(LoginPhone::phoneColumn($db), LoginPhone::matchingNumbers($phone));
            }
            $builder->groupEnd();
        }
        $total = $builder->countAllResults(false);
        $page  = min($page, max(1, (int) ceil($total / $perPage)));

        return [
            'organizationId' => $organizationId,
            'query'          => $query,
            'page'           => $page,
            'pages'          => max(1, (int) ceil($total / $perPage)),
            'total'          => $total,
            'people'         => $builder->orderBy('people.person_id', 'DESC')->limit($perPage, ($page - 1) * $perPage)->get()->getResultArray(),
        ];
    }

    public function postSaveSettings(): ResponseInterface
    {
        if (! session()->get('super_admin_id')) {
            return redirect()->to('super_admin/login');
        }

        $db     = Database::connect();
        $values = [];

        foreach (['platform_name', 'default_currency', 'default_timezone', 'support_email', 'allow_self_registration', 'default_trial_plan'] as $key) {
            $posted = $this->request->getPost($key);
            if ($posted === null) {
                continue;
            }
            $val          = trim(strip_tags((string) $posted));
            $values[$key] = $key === 'allow_self_registration'
                ? ($val === '0' ? '0' : '1')
                : $val;
        }

        $logoFile = $this->request->getFile('platform_logo');
        if ($logoFile !== null && $logoFile->getError() !== UPLOAD_ERR_NO_FILE) {
            $image = $logoFile->isValid() ? @getimagesize($logoFile->getTempName()) : false;
            $ext   = match ($image[2] ?? null) {
                IMAGETYPE_PNG  => 'png',
                IMAGETYPE_JPEG => 'jpg',
                IMAGETYPE_GIF  => 'gif',
                IMAGETYPE_WEBP => 'webp',
                default        => null,
            };
            if ($ext === null || $logoFile->getSize() > 1024 * 1024) {
                session()->setFlashdata('error', 'Upload a valid PNG, JPEG, GIF, or WebP platform logo under 1 MB.');

                return redirect()->to('super_admin/section/a8');
            }
            $logoName = 'platform_logo_' . bin2hex(random_bytes(12)) . '.' . $ext;
            $logoFile->move(FCPATH . 'uploads', $logoName);
            $values['platform_logo'] = $logoName;
        }

        if ($values !== []) {
            PlatformSettings::save($values, $db);
        }
        session()->setFlashdata('success', 'Platform settings saved.');

        return redirect()->to('super_admin/section/a8');
    }

    public function postCreateInvoice(): ResponseInterface
    {
        if (! session()->get('super_admin_id')) {
            return redirect()->to('super_admin/login');
        }

        $db     = Database::connect();
        $orgId  = (int) $this->request->getPost('organization_id');
        $amount = max(0.0, (float) $this->request->getPost('amount'));

        if ($orgId > 0 && $amount > 0) {
            $db->table('platform_invoices')->insert([
                'organization_id' => $orgId,
                'subscription_id' => 0,
                'amount'          => $amount,
                'status'          => 'pending',
                'issued_at'       => date('Y-m-d H:i:s'),
            ]);
            session()->setFlashdata('success', 'Platform invoice issued.');
        }

        return redirect()->to('super_admin/section/a6');
    }

    public function postMarkInvoicePaid(): ResponseInterface
    {
        if (! session()->get('super_admin_id')) {
            return redirect()->to('super_admin/login');
        }

        $db        = Database::connect();
        $invoiceId = (int) $this->request->getPost('invoice_id');
        if ($invoiceId > 0) {
            $db->table('platform_invoices')
                ->where('invoice_id', $invoiceId)
                ->update(['status' => 'paid', 'paid_at' => date('Y-m-d H:i:s')]);
            session()->setFlashdata('success', 'Invoice marked as paid.');
        }

        return redirect()->to('super_admin/section/a6');
    }

    public function postCreateIncident(): ResponseInterface
    {
        if (! session()->get('super_admin_id')) {
            return redirect()->to('super_admin/login');
        }

        $db       = Database::connect();
        $title    = trim((string) $this->request->getPost('title', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $severity = (string) ($this->request->getPost('severity') ?? 'medium');
        $orgId    = (int) $this->request->getPost('organization_id');

        if ($title !== '') {
            $db->table('platform_incidents')->insert([
                'organization_id' => $orgId > 0 ? $orgId : null,
                'title'           => $title,
                'severity'        => in_array($severity, ['low', 'medium', 'high', 'critical'], true) ? $severity : 'medium',
                'status'          => 'open',
                'created_at'      => date('Y-m-d H:i:s'),
            ]);
            session()->setFlashdata('success', 'Platform incident logged.');
        }

        return redirect()->to('super_admin/section/a9');
    }

    public function postResolveIncident(): ResponseInterface
    {
        if (! session()->get('super_admin_id')) {
            return redirect()->to('super_admin/login');
        }

        $db         = Database::connect();
        $incidentId = (int) $this->request->getPost('incident_id');
        if ($incidentId > 0) {
            $db->table('platform_incidents')->where('incident_id', $incidentId)->update(['status' => 'resolved']);
            session()->setFlashdata('success', 'Incident resolved.');
        }

        return redirect()->to('super_admin/section/a9');
    }
}
