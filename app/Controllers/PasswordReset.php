<?php

namespace App\Controllers;

use App\Libraries\LoginPhone;
use App\Libraries\SwalaSms;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\RedirectResponse;
use Config\Database;

class PasswordReset extends BaseController
{
    private const CHALLENGE = 'password_reset_challenge';
    private const CODE_LIFETIME = 600;
    private const MAX_ATTEMPTS = 5;

    public function getForgot(): string
    {
        return view('password_reset/forgot', [
            'error' => session()->getFlashdata('reset_error'),
        ]);
    }

    public function postForgot(): RedirectResponse
    {
        $rawPhone = $this->request->getPost('phone_number');
        $phone = is_string($rawPhone) ? LoginPhone::normalize($rawPhone) : null;
        if ($phone === null) {
            return $this->restart('Enter a valid phone number.');
        }

        $employee = $this->findEmployee(Database::connect(), $phone);
        $code = (string) random_int(100000, 999999);
        session()->set(self::CHALLENGE, [
            'phone' => $phone,
            'personId' => $employee['person_id'] ?? null,
            'passwordHash' => isset($employee['password']) ? hash('sha256', $employee['password']) : null,
            'codeHash' => password_hash($code, PASSWORD_DEFAULT),
            'expiresAt' => time() + self::CODE_LIFETIME,
            'attempts' => 0,
        ]);

        if ($employee !== null) {
            (new SwalaSms())->send($phone, "Your AZA POS password reset code is {$code}. It expires in 10 minutes.");
        }

        return redirect()->to('reset_password');
    }

    public function getReset(): RedirectResponse|string
    {
        if ($this->activeChallenge() === null) {
            return $this->restart('Request a new SMS code to reset your password.');
        }

        return view('password_reset/reset', [
            'error' => session()->getFlashdata('reset_error'),
        ]);
    }

    public function postReset(): RedirectResponse
    {
        $challenge = $this->activeChallenge();
        if ($challenge === null) {
            return $this->restart('Your code has expired. Request a new SMS code.');
        }

        $code = $this->request->getPost('otp');
        $password = $this->request->getPost('password');
        $passwordConfirm = $this->request->getPost('password_confirm');

        if (! is_string($password) || mb_strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
            return $this->retry('Use at least 8 characters and no more than 72 bytes for your password.');
        }

        if ($password !== $passwordConfirm) {
            return $this->retry('Passwords do not match.');
        }

        if (! is_string($code) || ! preg_match('/^[0-9]{6}$/D', trim($code))
            || ! password_verify(trim($code), $challenge['codeHash']) || $challenge['personId'] === null
        ) {
            $challenge['attempts']++;
            if ($challenge['attempts'] >= self::MAX_ATTEMPTS) {
                return $this->restart('Too many incorrect attempts. Request a new SMS code.');
            }

            session()->set(self::CHALLENGE, $challenge);

            return $this->retry('The SMS code is incorrect.');
        }

        $db = Database::connect();
        $employee = $this->findEmployee($db, $challenge['phone']);
        if ($employee === null || $employee['person_id'] !== $challenge['personId']
            || hash('sha256', $employee['password']) !== $challenge['passwordHash']
        ) {
            return $this->restart('Your reset request is no longer valid. Request a new SMS code.');
        }

        $updated = $db->table('employees')
            ->where('person_id', $employee['person_id'])
            ->where('deleted', 0)
            ->where('password', $employee['password'])
            ->update([
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'hash_version' => 2,
            ]);

        if (! $updated || $db->affectedRows() !== 1) {
            return $this->restart('The password could not be updated. Request a new SMS code.');
        }

        session()->remove(self::CHALLENGE);
        session()->setFlashdata([
            'reset_success' => 'Your password has been reset. Sign in with your new password.',
            'reset_phone'   => $challenge['phone'],
        ]);

        return redirect()->to('login');
    }

    private function activeChallenge(): ?array
    {
        $challenge = session()->get(self::CHALLENGE);

        return is_array($challenge) && $challenge['expiresAt'] > time() ? $challenge : null;
    }

    private function findEmployee(BaseConnection $db, string $phone): ?array
    {
        $rows = $db->table('employees')
            ->select('employees.person_id, employees.password')
            ->join('people', 'people.person_id = employees.person_id')
            ->where('employees.deleted', 0)
            ->whereIn(LoginPhone::phoneColumn($db), LoginPhone::matchingNumbers($phone))
            ->get(2)
            ->getResultArray();

        return count($rows) === 1 ? $rows[0] : null;
    }

    private function restart(string $error): RedirectResponse
    {
        session()->remove(self::CHALLENGE);
        session()->setFlashdata('reset_error', $error);

        return redirect()->to('forgot_password');
    }

    private function retry(string $error): RedirectResponse
    {
        session()->setFlashdata('reset_error', $error);

        return redirect()->to('reset_password');
    }
}
