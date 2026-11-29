<?php

namespace App\Controllers;

use App\Libraries\Email_lib;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use Throwable;

class PasswordReset extends BaseController
{
    public function getForgot(): string
    {
        return view('password_reset/forgot', [
            'message' => session()->getFlashdata('reset_message'),
            'error'   => session()->getFlashdata('reset_error'),
        ]);
    }

    public function postForgot(): RedirectResponse
    {
        $identifier = trim((string) $this->request->getPost('identifier', FILTER_SANITIZE_FULL_SPECIAL_CHARS));

        if ($identifier === '') {
            session()->setFlashdata('reset_error', 'Please enter your email address or username.');

            return redirect()->to('forgot_password');
        }

        $db = Database::connect();
        if (! $db->tableExists('password_reset_tokens')) {
            session()->setFlashdata('reset_error', 'Password reset is not initialized yet. Please run database migrations.');

            return redirect()->to('forgot_password');
        }

        $employee = $db->table('employees')
            ->select('employees.person_id, employees.username, people.email, people.first_name')
            ->join('people', 'people.person_id = employees.person_id')
            ->where('employees.deleted', 0)
            ->groupStart()
                ->where('people.email', $identifier)
                ->orWhere('employees.username', $identifier)
            ->groupEnd()
            ->get(1)
            ->getRowArray();

        if ($employee !== null && ! empty($employee['email'])) {
            $token     = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);
            $now       = date('Y-m-d H:i:s');
            $expiresAt = date('Y-m-d H:i:s', time() + 3600);

            $db->table('password_reset_tokens')->insert([
                'person_id'  => (int) $employee['person_id'],
                'email'      => (string) $employee['email'],
                'token_hash' => $tokenHash,
                'expires_at' => $expiresAt,
                'used_at'    => null,
                'created_at' => $now,
            ]);

            $resetUrl = site_url('reset_password/' . $token);
            $name     = trim((string) ($employee['first_name'] ?? '')) ?: (string) $employee['username'];
            $body     = "Hello {$name},\n\n"
                . "We received a request to reset your Aza Akaunting password.\n"
                . "Click the link below to set a new password (valid for 1 hour):\n\n"
                . "{$resetUrl}\n\n"
                . "If you did not request this, you can safely ignore this email.";

            try {
                $emailLib = new Email_lib();
                $emailLib->sendEmail((string) $employee['email'], 'Reset Your Password', $body);
            } catch (Throwable $e) {
                log_message('error', 'Password reset email failed: ' . $e->getMessage());
            }
        }

        session()->setFlashdata(
            'reset_message',
            'If an account matches that email or username, a password reset link has been sent.'
        );

        return redirect()->to('forgot_password');
    }

    public function getReset(string $token): string|ResponseInterface
    {
        $record = $this->findValidToken($token);
        if ($record === null) {
            session()->setFlashdata('reset_error', 'This password reset link is invalid or has expired.');

            return redirect()->to('forgot_password');
        }

        return view('password_reset/reset', [
            'token' => $token,
            'error' => session()->getFlashdata('reset_error'),
        ]);
    }

    public function postReset(string $token): RedirectResponse
    {
        $record = $this->findValidToken($token);
        if ($record === null) {
            session()->setFlashdata('reset_error', 'This password reset link is invalid or has expired.');

            return redirect()->to('forgot_password');
        }

        $password        = (string) $this->request->getPost('password');
        $passwordConfirm = (string) $this->request->getPost('password_confirm');

        if (strlen($password) < 8) {
            session()->setFlashdata('reset_error', 'Password must be at least 8 characters.');

            return redirect()->to('reset_password/' . $token);
        }

        if ($password !== $passwordConfirm) {
            session()->setFlashdata('reset_error', 'Passwords do not match.');

            return redirect()->to('reset_password/' . $token);
        }

        $db = Database::connect();
        $db->table('employees')
            ->where('person_id', (int) $record['person_id'])
            ->update([
                'password'     => password_hash($password, PASSWORD_DEFAULT),
                'hash_version' => 2,
            ]);

        $db->table('password_reset_tokens')
            ->where('id', (int) $record['id'])
            ->update(['used_at' => date('Y-m-d H:i:s')]);

        session()->setFlashdata('reset_success', 'Your password has been reset. You can now sign in.');

        return redirect()->to('login');
    }

    private function findValidToken(string $token): ?array
    {
        if (! preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }

        $db = Database::connect();
        if (! $db->tableExists('password_reset_tokens')) {
            return null;
        }

        $row = $db->table('password_reset_tokens')
            ->where('token_hash', hash('sha256', $token))
            ->where('used_at', null)
            ->where('expires_at >=', date('Y-m-d H:i:s'))
            ->get(1)
            ->getRowArray();

        return $row ?: null;
    }
}
