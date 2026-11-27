<?php

namespace App\Controllers;

use App\Models\Employee;
use CodeIgniter\HTTP\RedirectResponse;
use Config\Database;

class Signup extends BaseController
{
    public function getIndex(): string|RedirectResponse
    {
        helper('form');

        $plan = (string) ($this->request->getGet('plan') ?? '4-user');
        if (! in_array($plan, ['4-user', '6-user'], true)) {
            $plan = '4-user';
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
        $email           = trim((string) $this->request->getPost('email', FILTER_SANITIZE_EMAIL));
        $phoneNumber     = trim((string) $this->request->getPost('phone_number', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $username        = trim((string) $this->request->getPost('username', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $password        = (string) ($this->request->getPost('password') ?? '');
        $passwordConfirm = (string) ($this->request->getPost('password_confirm') ?? '');
        $plan            = trim((string) ($this->request->getPost('plan', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: '4-user'));

        $old = [
            'company_name' => $companyName,
            'full_name'    => $fullName,
            'email'        => $email,
            'phone_number' => $phoneNumber,
            'username'     => $username,
            'plan'         => $plan,
        ];

        $errors = [];
        if ($companyName === '') {
            $errors[] = 'Shop or business name is required.';
        }
        if ($fullName === '') {
            $errors[] = 'Your full name is required.';
        }
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'A valid email address is required.';
        }
        if ($username === '' || ! preg_match('/^[a-zA-Z0-9._-]{3,40}$/', $username)) {
            $errors[] = 'Username must be 3–40 characters (letters, numbers, dots, hyphens, or underscores).';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        }
        if ($password !== $passwordConfirm) {
            $errors[] = 'Passwords do not match.';
        }

        $db = Database::connect();
        if ($errors === []) {
            $existing = $db->table('employees')
                ->where('username', $username)
                ->get()
                ->getRowArray();
            if ($existing !== null) {
                $errors[] = 'That username is already taken. Please choose another.';
            }
        }

        if ($errors !== []) {
            session()->setFlashdata('signup_errors', $errors);
            session()->setFlashdata('signup_old', $old);

            return redirect()->to('signup?plan=' . urlencode($plan));
        }

        $nameParts = preg_split('/\s+/', $fullName, 2) ?: [$fullName, ''];
        $firstName = $nameParts[0];
        $lastName  = $nameParts[1] ?? '';

        $db->transStart();

        $db->table('people')->insert([
            'first_name'   => mb_substr($firstName, 0, 255),
            'last_name'    => mb_substr($lastName, 0, 255),
            'phone_number' => mb_substr($phoneNumber, 0, 255),
            'email'        => mb_substr($email, 0, 255),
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
            'username'      => mb_substr($username, 0, 255),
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
            session()->setFlashdata('signup_errors', ['Could not create your account right now. Please try again.']);
            session()->setFlashdata('signup_old', $old);

            return redirect()->to('signup?plan=' . urlencode($plan));
        }

        $session = session();
        $session->regenerate(true);
        $session->set('person_id', $personId);
        $session->setFlashdata('success', 'Welcome to Aza Akaunting, ' . $firstName . '! Your account is ready.');

        return redirect()->to('home');
    }
}
