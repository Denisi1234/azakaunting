<?php

namespace App\Controllers;

use App\Libraries\LoginPhone;
use App\Libraries\SwalaSms;
use App\Libraries\TenantProvisioningService;
use App\Models\Employee;
use CodeIgniter\HTTP\RedirectResponse;
use Config\Database;
use InvalidArgumentException;
use RuntimeException;

class Signup extends BaseController
{
    public function getIndex(): RedirectResponse|string
    {
        helper('form');

        $plan = (string) ($this->request->getGet('plan') ?? '2-user');
        if (! in_array($plan, ['2-user', '6-user'], true)) {
            $plan = '2-user';
        }

        return view('signup', [
            'selected_plan' => $plan,
            'is_logged_in'  => model(Employee::class)->is_logged_in(),
            'errors'        => session()->getFlashdata('signup_errors') ?? [],
            'old'           => session()->getFlashdata('signup_old') ?? [],
        ]);
    }

    public function postCreate(): RedirectResponse
    {
        $companyName     = trim((string) $this->request->getPost('company_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $fullName        = trim((string) $this->request->getPost('full_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $phoneNumber     = trim((string) $this->request->getPost('phone_number', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $loginPhone      = LoginPhone::normalize($phoneNumber);
        $password        = (string) ($this->request->getPost('password') ?? '');
        $passwordConfirm = (string) ($this->request->getPost('password_confirm') ?? '');
        $plan            = trim((string) ($this->request->getPost('plan', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: '2-user'));

        $old = [
            'company_name' => $companyName,
            'full_name'    => $fullName,
            'phone_number' => $phoneNumber,
            'plan'         => $plan,
        ];

        $errors = [];
        if ($companyName === '') {
            $errors[] = 'Shop or business name is required.';
        }
        if ($fullName === '') {
            $errors[] = 'Your full name is required.';
        }
        if ($loginPhone === null) {
            $errors[] = 'Enter a valid phone number.';
        }
        if (mb_strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
            $errors[] = 'Use at least 8 characters and no more than 72 bytes for your password.';
        }
        if ($password !== $passwordConfirm) {
            $errors[] = 'Passwords do not match.';
        }

        if ($errors !== []) {
            session()->setFlashdata('signup_errors', $errors);
            session()->setFlashdata('signup_old', $old);

            return redirect()->to('signup?plan=' . urlencode($plan));
        }

        $nameParts = preg_split('/\s+/', $fullName, 2) ?: [$fullName, ''];
        $firstName = $nameParts[0];
        $lastName  = $nameParts[1] ?? '';

        $db = Database::connect();
        try {
            $provisioning = new TenantProvisioningService($db);
            $workspace = LoginPhone::register($db, $loginPhone, fn (): array => $provisioning->registerOrganization([
                'name'             => $companyName,
                'admin_first_name' => $firstName,
                'admin_last_name'  => $lastName,
                'admin_phone'      => $loginPhone,
                'admin_username'   => $loginPhone,
                'admin_password'   => $password,
            ]));
        } catch (InvalidArgumentException | RuntimeException $exception) {
            session()->setFlashdata('signup_errors', [$exception->getMessage()]);
            session()->setFlashdata('signup_old', $old);

            return redirect()->to('signup?plan=' . urlencode($plan));
        }

        $personId = (int) $workspace['admin_person_id'];
        $workspaceUrl = site_url('login') . '?' . http_build_query(['tenant_code' => $workspace['tenant_code']]);
        (new SwalaSms())->sendWelcome($loginPhone, $personId, html_entity_decode($firstName, ENT_QUOTES, 'UTF-8'), $workspaceUrl);

        $session = session();
        $session->regenerate(true);
        model(Employee::class)->completeLoginSession($personId, (int) $workspace['organization_id']);
        $session->setFlashdata('success', 'Welcome to Aza Akaunting, ' . $firstName . '. Your account has been created successfully.');

        return redirect()->to('home');
    }
}
