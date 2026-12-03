<?php

namespace App\Controllers;

use App\Libraries\LoginPhone;
use App\Libraries\SwalaSms;
use App\Models\Employee;
use CodeIgniter\Database\BaseConnection;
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
            $personId = LoginPhone::register(
                $db,
                $loginPhone,
                fn (): int => $this->createAccount($db, $loginPhone, $firstName, $lastName, $companyName, $plan, $password)
            );
        } catch (InvalidArgumentException | RuntimeException $exception) {
            session()->setFlashdata('signup_errors', [$exception->getMessage()]);
            session()->setFlashdata('signup_old', $old);

            return redirect()->to('signup?plan=' . urlencode($plan));
        }

        (new SwalaSms())->sendWelcome($loginPhone, $personId, html_entity_decode($firstName, ENT_QUOTES, 'UTF-8'));

        $session = session();
        $session->regenerate(true);
        $session->set('person_id', $personId);
        $session->setFlashdata('success', 'Welcome to Aza Akaunting, ' . $firstName . '. Your account has been created successfully.');

        return redirect()->to('home');
    }

    private function createAccount(
        BaseConnection $db,
        string $loginPhone,
        string $firstName,
        string $lastName,
        string $companyName,
        string $plan,
        string $password
    ): int {
        $db->transStart();

        $db->table('people')->insert([
            'first_name'   => mb_substr($firstName, 0, 255),
            'last_name'    => mb_substr($lastName, 0, 255),
            'phone_number' => $loginPhone,
            'email'        => '',
            'address_1'    => '',
            'address_2'    => '',
            'city'         => '',
            'state'        => '',
            'zip'          => '',
            'country'      => 'Tanzania',
            'comments'     => 'Self-signup (' . $plan . ') — ' . $companyName,
        ]);
        $personId = (int) $db->insertID();

        $db->table('employees')->insert([
            'username'      => $loginPhone,
            'password'      => password_hash($password, PASSWORD_DEFAULT),
            'person_id'     => $personId,
            'deleted'       => 0,
            'hash_version'  => 2,
            'language'      => 'english',
            'language_code' => 'en',
        ]);

        if ($db->tableExists('permissions') && $db->tableExists('grants')) {
            $permissions = $db->table('permissions')->select('permission_id')->get()->getResultArray();
            $grantRows   = [];

            foreach ($permissions as $perm) {
                $grantRows[] = [
                    'permission_id' => $perm['permission_id'],
                    'person_id'     => $personId,
                    'menu_group'    => 'home',
                ];
            }
            if ($grantRows !== []) {
                $db->table('grants')->insertBatch($grantRows);
            }
        }

        $db->transComplete();

        if (! $db->transStatus() || $personId < 1) {
            throw new RuntimeException('Could not create your account right now. Please try again.');
        }

        return $personId;
    }
}
