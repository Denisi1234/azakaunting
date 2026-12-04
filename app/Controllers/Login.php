<?php

namespace App\Controllers;

use App\Libraries\MY_Migration;
use App\Libraries\TotpService;
use App\Models\Employee;
use App\Models\UserAccount;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Model;
use Config\OSPOS;
use Config\Services;
use Exception;

/**
 * @property Employee employee
 */
class Login extends BaseController
{
    public Model $employee;

    public function index(): RedirectResponse|ResponseInterface|string
    {
        $this->employee = model(Employee::class);
        if (! $this->employee->is_logged_in()) {
            $migration = new MY_Migration(config('Migrations'));
            $config    = config(OSPOS::class)->settings;

            $gcaptchaEnabled = array_key_exists('gcaptcha_enable', $config)
                ? $config['gcaptcha_enable']
                : false;

            $migration->migrateToCI4();

            $currentVersion = MY_Migration::getCurrentVersion();

            if ($currentVersion === null) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => lang('Login.migration_error_connection'),
                ])->setStatusCode(503);
            }

            $latestVersion = $migration->getLatestMigration();

            $validation = Services::validation();

            $tenantCode = $this->request->getPost('tenant_code') ?? $this->request->getGet('tenant_code');
            $submittedPhone = $this->request->getPost('phone_number');
            $data = [
                'tenantCode'      => is_string($tenantCode) ? $tenantCode : '',
                'submittedPhone'  => is_string($submittedPhone) ? $submittedPhone : null,
                'hasErrors'       => false,
                'isNewInstall'    => $currentVersion === 0,
                'isLatest'        => $latestVersion === $currentVersion,
                'latestVersion'   => $latestVersion,
                'gcaptchaEnabled' => $gcaptchaEnabled,
                'config'          => $config,
                'validation'      => $validation,
            ];

            if ($this->request->getMethod() !== 'POST') {
                return view('login', $data);
            }

            if (! $data['isLatest'] || $data['isNewInstall']) {
                return view('login', $data);
            }

            $rules    = ['phone_number' => 'required|login_check[data]'];
            $messages = [
                'phone_number' => [
                    'required'    => lang('Login.required_phone_number'),
                    'login_check' => lang('Login.invalid_phone_and_password'),
                ],
            ];

            if (! $this->validateData((array) $this->request->getPost(), $rules, $messages)) {
                $data['hasErrors'] = ! empty($validation->getErrors());

                return view('login', $data);
            }

            if ((int) session()->get('pending_mfa_account_id') > 0) {
                return redirect()->to('login/mfa');
            }

            session()->setFlashdata('login_success', 'Signed in successfully.');
        }

        return redirect()->to('home');
    }

    public function getMfa(): RedirectResponse|string
    {
        if ((int) session()->get('pending_mfa_account_id') <= 0) {
            return redirect()->to('login');
        }

        return view('login_mfa', [
            'error' => session()->getFlashdata('error'),
        ]);
    }

    public function postMfa(): RedirectResponse
    {
        $accountId = (int) session()->get('pending_mfa_account_id');
        $personId  = (int) session()->get('pending_mfa_person_id');
        $orgId     = (int) session()->get('pending_mfa_org_id');
        $code      = (string) $this->request->getPost('mfa_code');

        if ($accountId <= 0 || $personId <= 0) {
            return redirect()->to('login');
        }

        $account = model(UserAccount::class)->asArray()->find($accountId);
        $totp    = new TotpService();
        if ($account === null || ! $totp->verifyCode((string) ($account['mfa_secret'] ?? ''), $code)) {
            session()->setFlashdata('error', 'Invalid authentication code.');

            return redirect()->to('login/mfa');
        }

        model(Employee::class)->completeLoginSession($personId, $orgId, $accountId);
        session()->setFlashdata('login_success', 'Signed in successfully.');

        return redirect()->to('home');
    }

    public function migrate(): ResponseInterface
    {
        if (defined('ENVIRONMENT') && ENVIRONMENT === 'production' && ! is_cli()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Web migrations are disabled in production. Use php spark migrate via CLI.',
            ])->setStatusCode(403);
        }

        $currentVersion = MY_Migration::getCurrentVersion();

        if ($currentVersion === null) {
            return $this->response->setJSON([
                'success' => false,
                'message' => lang('Login.migration_error_connection'),
            ])->setStatusCode(503);
        }

        // Only a confirmed empty database counts as a new install with no credentials to check.
        $isNewInstall = $currentVersion === 0;

        if (! $isNewInstall) {
            $rules    = ['phone_number' => 'required|login_check[data]'];
            $messages = [
                'phone_number' => [
                    'required'    => lang('Login.required_phone_number'),
                    'login_check' => lang('Login.invalid_phone_and_password'),
                ],
            ];

            if (! $this->validateData((array) $this->request->getPost(), $rules, $messages)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => Services::validation()->getError('phone_number'),
                ])->setStatusCode(401);
            }
        }

        try {
            $migration = new MY_Migration(config('Migrations'));
            $migration->migrateToCI4();

            set_time_limit(3600);
            $migration->setNamespace('App')->latest();

            $nextUrl = null;
            if ((int) session()->get('pending_mfa_account_id') > 0) {
                $nextUrl = site_url('login/mfa');
            } elseif ((int) session()->get('person_id') > 0) {
                session()->setFlashdata('login_success', 'Signed in successfully.');
                $nextUrl = site_url('home');
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Migration completed successfully',
                'nextUrl' => $nextUrl,
            ]);
        } catch (Exception $e) {
            log_message('error', 'Migration failed: ' . $e->getMessage());

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Migration failed: ' . $e->getMessage(),
            ])->setStatusCode(500);
        }
    }
}
