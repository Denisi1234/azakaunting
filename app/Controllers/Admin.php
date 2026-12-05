<?php

namespace App\Controllers;

use App\Libraries\LoginPhone;
use App\Libraries\SwalaSms;
use App\Models\UserAccount;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

class Admin extends BaseController
{
    public function getIndex(): ResponseInterface|string
    {
        if (! session()->get('super_admin_id')) {
            return redirect()->to('super_admin/login');
        }

        $db = \Config\Database::connect();

        $personId   = (int) $this->request->getGet('person_id');
        $search     = trim((string) $this->request->getGet('search'));
        $status     = trim((string) $this->request->getGet('status'));
        $limit      = max(10, min(100, (int) $this->request->getGet('limit') ?: 25));
        $page       = max(1, (int) $this->request->getGet('page') ?: 1);
        $offset     = ($page - 1) * $limit;

        $builder = $db->table('people p')
            ->select('p.*, u.account_id, u.username, u.email AS account_email, u.account_type, u.status AS account_status, u.last_login_at, u.created_at AS account_created_at')
            ->join('user_accounts u', 'u.person_id = p.person_id', 'left')
            ->where('p.account_erased_at', null);

        if ($search !== '') {
            $like = "%{$search}%";
            $builder->groupStart()
                ->like('p.first_name', $like)
                ->orLike('p.last_name', $like)
                ->orLike('p.email', $like)
                ->orLike('p.phone_number', $like)
                ->orLike('u.username', $like)
                ->orLike('u.email', $like)
                ->groupEnd();
        }

        if ($status !== '') {
            $builder->where('u.status', $status);
        }

        $total = $builder->countAllResults(false);
        $rows  = $builder->orderBy('p.person_id', 'DESC')
            ->limit($limit, $offset)
            ->get()
            ->getResultArray();

        $statuses = $db->table('user_accounts')
            ->select('status, COUNT(*) AS cnt')
            ->groupBy('status')
            ->get()
            ->getResultArray();

        return view('admin/index', [
            'people'  => $rows,
            'total'   => (int) $total,
            'limit'   => $limit,
            'page'    => $page,
            'pages'   => max(1, (int) ceil($total / $limit)),
            'search'  => $search,
            'status'  => $status,
            'personId' => $personId,
            'statuses'=> $statuses,
            'operator_name' => session()->get('super_admin_name'),
        ]);
    }

    public function getSessions(): ResponseInterface|string
    {
        if (! session()->get('super_admin_id')) {
            return redirect()->to('super_admin/login');
        }

        $db = \Config\Database::connect();

        $personId = (int) $this->request->getGet('person_id');
        $limit    = max(10, min(100, (int) $this->request->getGet('limit') ?: 25));
        $page     = max(1, (int) $this->request->getGet('page') ?: 1);
        $offset   = ($page - 1) * $limit;

        $builder = $db->table('user_sessions us')
            ->select('us.*, p.first_name, p.last_name, p.email, ua.username, ua.account_type')
            ->join('people p', 'p.person_id = us.person_id', 'left')
            ->join('user_accounts ua', 'ua.account_id = us.account_id', 'left')
            ->where('us.revoked_at IS NULL', null, false)
            ->orderBy('us.last_active_at', 'DESC');

        if ($personId > 0) {
            $builder->where('us.person_id', $personId);
        }

        $total = $builder->countAllResults(false);
        $rows  = $builder->limit($limit, $offset)
            ->get()
            ->getResultArray();

        return view('admin/sessions', [
            'sessions' => $rows,
            'total'    => (int) $total,
            'limit'    => $limit,
            'page'     => $page,
            'pages'    => max(1, (int) ceil($total / $limit)),
            'personId' => $personId,
            'operator_name' => session()->get('super_admin_name'),
        ]);
    }

    public function postRevokeSession(int $sessionRowId): ResponseInterface
    {
        if (! session()->get('super_admin_id')) {
            return redirect()->to('super_admin/login');
        }

        $db = \Config\Database::connect();
        $ok = (bool) $db->table('user_sessions')
            ->where('session_row_id', $sessionRowId)
            ->update(['revoked_at' => date('Y-m-d H:i:s')]);

        if (! $ok) {
            session()->setFlashdata('error', 'Failed to revoke session.');
        } else {
            session()->setFlashdata('success', 'Session revoked.');
        }

        return redirect()->back();
    }

    public function postSendBroadcastMessage(): ResponseInterface
    {
        if (! session()->get('super_admin_id')) {
            return redirect()->to('super_admin/login');
        }

        $sms  = new SwalaSms();
        $db   = Database::connect();

        $message = trim((string) $this->request->getPost('message'));
        if ($message === '') {
            session()->setFlashdata('error', 'Message body is required.');

            return redirect()->back();
        }

        $personIds = $this->request->getPost('person_ids');
        if (is_string($personIds)) {
            $personIds = json_decode($personIds, true);
        }
        if (! is_array($personIds) || count($personIds) === 0) {
            $personIds = [];
        }

        $manualPhone = trim((string) $this->request->getPost('manual_phone'));
        $manualPhoneOk = $manualPhone !== '';
        if ($manualPhoneOk) {
            $manualPhone = LoginPhone::normalize($manualPhone);
            if ($manualPhone === null) {
                session()->setFlashdata('error', 'Enter a valid recipient phone number.');

                return redirect()->back();
            }
            $personIds = [];
        }

        if (count($personIds) === 0 && ! $manualPhoneOk) {
            session()->setFlashdata('error', 'Select at least one recipient or type a phone number.');

            return redirect()->back();
        }

        $sent  = 0;
        $skipped = 0;
        $failed  = 0;

        $recipients = [];

        foreach ($personIds as $personId) {
            $personId = (int) $personId;
            if ($personId <= 0) {
                $skipped++;
                continue;
            }

            $person = $db->table('people')
                ->select('person_id, phone_number, first_name, last_name')
                ->where('person_id', $personId)
                ->get()
                ->getRowArray();

            if ($person === null || ! empty($person['deleted'])) {
                $skipped++;
                continue;
            }

            $phone = LoginPhone::normalize((string) ($person['phone_number'] ?? ''));
            if ($phone === null || isset($recipients[$phone])) {
                $skipped++;
                continue;
            }

            $name = trim($person['first_name'] ?? '') . ' ' . trim($person['last_name'] ?? '');
            $name = trim($name);
            $full = $name === '' ? $phone : "$name — $phone";

            $recipients[$phone] = ['phone' => $phone, 'label' => $full, 'person_id' => $personId];
        }

        if ($manualPhoneOk) {
            $recipients[] = ['phone' => $manualPhone, 'label' => $manualPhone, 'person_id' => null];
        }

        $firstFailure = null;
        foreach ($recipients as $recipient) {
            $phone   = $recipient['phone'];
            $label   = $recipient['label'];
            $personId = $recipient['person_id'];

            $result = $sms->send($phone, $message, $personId);

            if ($result['success'] === true) {
                $sent++;
            } else {
                $failed++;
                $firstFailure ??= $result['error'] ?? null;
                log_message('warning', 'Admin broadcast SMS failed for {label} ({phone}): {error}.', [
                    'label'  => $label,
                    'phone'  => $phone,
                    'error'  => $result['error'] ?? 'unknown',
                ]);
            }
        }

        if ($sent === 0) {
            $summary = "No messages accepted by SwalaSMS. {$failed} failed, {$skipped} skipped.";
            session()->setFlashdata('error', $firstFailure === null ? $summary : "{$summary} {$firstFailure}");
        } else {
            session()->setFlashdata('success', "SwalaSMS accepted {$sent} messages. {$failed} failed, {$skipped} skipped.");
        }

        return redirect()->to('admin');
    }
}
