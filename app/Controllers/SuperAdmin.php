<?php

namespace App\Controllers;

use App\Libraries\TenantProvisioningService;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use Throwable;

class SuperAdmin extends BaseController
{
    public function getLogin(): ResponseInterface|string
    {
        if (session()->get('super_admin_id')) {
            return redirect()->to('super_admin');
        }

        return view('super_admin/login', [
            'error' => session()->getFlashdata('error'),
        ]);
    }

    public function postLogin(): ResponseInterface
    {
        $email    = trim((string) $this->request->getPost('email', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $password = (string) $this->request->getPost('password');

        $db = Database::connect();
        if ($db->table('platform_users')->countAllResults() === 0) {
            $db->table('platform_users')->insert([
                'full_name'     => 'Super Admin',
                'email'         => 'admin',
                'password_hash' => password_hash('admin', PASSWORD_DEFAULT),
                'role'          => 'super_admin',
                'status'        => 'active',
                'created_at'    => date('Y-m-d H:i:s'),
            ]);
        }

        $user = $db->table('platform_users')->where('email', $email)->where('status', 'active')->get()->getRowArray();

        if ($user === null || ! password_verify($password, (string) ($user['password_hash'] ?? ''))) {
            session()->setFlashdata('error', 'Invalid platform operator credentials.');

            return redirect()->to('super_admin/login');
        }

        $db->table('platform_users')
            ->where('platform_user_id', $user['platform_user_id'])
            ->update(['last_login_at' => date('Y-m-d H:i:s')]);

        session()->set([
            'super_admin_id'    => (int) $user['platform_user_id'],
            'super_admin_name'  => $user['full_name'],
            'super_admin_email' => $user['email'],
            'super_admin_role'  => $user['role'],
        ]);

        return redirect()->to('super_admin');
    }

    public function getLogout(): ResponseInterface
    {
        session()->remove(['super_admin_id', 'super_admin_name', 'super_admin_email', 'super_admin_role']);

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

        if (strlen($newPassword) < 8) {
            session()->setFlashdata('error', 'New password must be at least 8 characters.');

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

        $db->table('platform_users')
            ->where('platform_user_id', $adminId)
            ->update(['password_hash' => password_hash($newPassword, PASSWORD_DEFAULT)]);

        session()->setFlashdata('success', 'Super Admin password updated successfully.');

        return redirect()->back();
    }

    public function getIndex(string $section = 'a1'): ResponseInterface|string
    {
        if (! session()->get('super_admin_id')) {
            return redirect()->to('super_admin/login');
        }

        $allowedSections = ['a1', 'a2', 'a3', 'a4', 'a5', 'a6', 'a8', 'a9'];
        if (! in_array($section, $allowedSections, true)) {
            $section = 'a1';
        }

        $db            = Database::connect();
        $organizations = $db->table('organizations')->orderBy('organization_id', 'DESC')->get()->getResultArray();
        $plans         = $db->table('subscription_plans')->orderBy('monthly_price', 'ASC')->get()->getResultArray();
        $entitlements  = $db->table('tenant_module_entitlements')->get()->getResultArray();
        $platformUsers = $db->table('platform_users')->orderBy('platform_user_id', 'DESC')->get()->getResultArray();
        $invoices      = $db->table('platform_invoices')->orderBy('invoice_id', 'DESC')->get()->getResultArray();
        $incidents     = $db->table('platform_incidents')->orderBy('incident_id', 'DESC')->get()->getResultArray();
        $settingsRows  = $db->table('platform_settings')->get()->getResultArray();
        $settings      = [];

        foreach ($settingsRows as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }

        $mrrRow = $db->table('tenant_subscriptions')->selectSum('mrr')->where('status', 'active')->get()->getRowArray();
        $mrr    = (float) ($mrrRow['mrr'] ?? 0);

        $selectedTenant = null;
        $tenantId       = (int) $this->request->getGet('tenant_id');
        if ($tenantId > 0) {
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
            'active_section'  => $section,
            'operator_name'   => session()->get('super_admin_name'),
            'operator_role'   => session()->get('super_admin_role'),
            'total_orgs'      => count($organizations),
            'active_orgs'     => count(array_filter($organizations, static fn (array $o): bool => $o['status'] === 'active')),
            'suspended_orgs'  => count(array_filter($organizations, static fn (array $o): bool => $o['status'] === 'suspended')),
            'trial_orgs'      => count(array_filter($organizations, static fn (array $o): bool => $o['status'] === 'trial')),
            'mrr'             => $mrr,
            'arr'             => $mrr * 12,
            'open_incidents'  => count(array_filter($incidents, static fn (array $i): bool => $i['status'] === 'open')),
            'organizations'   => $organizations,
            'selected_tenant' => $selectedTenant,
            'plans'           => $plans,
            'entitlements'    => $entitlements,
            'platform_users'  => $platformUsers,
            'invoices'        => $invoices,
            'incidents'       => $incidents,
            'settings'        => $settings,
            'success'         => session()->getFlashdata('success'),
            'error'           => session()->getFlashdata('error'),
        ]);
    }

    public function postCreateTenant(): ResponseInterface
    {
        if (! session()->get('super_admin_id')) {
            return redirect()->to('super_admin/login');
        }

        $service = new TenantProvisioningService();

        try {
            $result = $service->registerOrganization([
                'name'               => $this->request->getPost('name', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'tenant_code'        => $this->request->getPost('tenant_code', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'industry'           => $this->request->getPost('industry', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'registration_no'    => $this->request->getPost('registration_no', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'tax_id'             => $this->request->getPost('tax_id', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
                'plan_id'            => (int) $this->request->getPost('plan_id'),
                'base_currency_code' => $this->request->getPost('base_currency_code', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: 'TZS',
                'timezone'           => $this->request->getPost('timezone', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: 'UTC',
                'admin_username'     => $this->request->getPost('admin_username', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: 'admin',
                'admin_password'     => (string) ($this->request->getPost('admin_password') ?: 'pointofsale'),
            ]);
            session()->setFlashdata('success', 'Tenant provisioned (Code: ' . $result['tenant_code'] . ', Admin: ' . $result['admin_username'] . ').');
        } catch (Throwable $e) {
            session()->setFlashdata('error', $e->getMessage());
        }

        return redirect()->to('super_admin/section/a2');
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
        $email    = trim((string) $this->request->getPost('email', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $fullName = trim((string) $this->request->getPost('full_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $password = (string) ($this->request->getPost('password') ?: 'admin');
        $role     = (string) ($this->request->getPost('role') ?? 'platform_admin');

        if ($email === '' || $fullName === '') {
            session()->setFlashdata('error', 'Username/email and full name are required.');

            return redirect()->to('super_admin/section/a5');
        }

        $db->table('platform_users')->insert([
            'email'         => $email,
            'full_name'     => $fullName,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role'          => $role,
            'status'        => 'active',
            'created_at'    => date('Y-m-d H:i:s'),
        ]);
        session()->setFlashdata('success', 'Platform user added.');

        return redirect()->to('super_admin/section/a5');
    }

    public function postSaveSettings(): ResponseInterface
    {
        if (! session()->get('super_admin_id')) {
            return redirect()->to('super_admin/login');
        }

        $db  = Database::connect();
        $now = date('Y-m-d H:i:s');

        foreach (['platform_name', 'default_currency', 'default_timezone', 'support_email', 'allow_self_registration', 'default_trial_plan'] as $key) {
            $val = trim((string) $this->request->getPost($key, FILTER_SANITIZE_FULL_SPECIAL_CHARS));
            if ($val !== '') {
                $exists = $db->table('platform_settings')->where('setting_key', $key)->countAllResults() > 0;
                if ($exists) {
                    $db->table('platform_settings')->where('setting_key', $key)->update(['setting_value' => $val, 'updated_at' => $now]);
                } else {
                    $db->table('platform_settings')->insert(['setting_key' => $key, 'setting_value' => $val, 'updated_at' => $now]);
                }
            }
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
