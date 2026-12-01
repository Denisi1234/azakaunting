<?php

namespace App\Models;

use CodeIgniter\Model;

class UserSession extends Model
{
    protected $table            = 'user_sessions';
    protected $primaryKey       = 'session_row_id';
    protected $useAutoIncrement = true;
    protected $allowedFields    = [
        'organization_id',
        'account_id',
        'person_id',
        'session_token',
        'ip_address',
        'user_agent',
        'device_label',
        'last_active_at',
        'revoked_at',
        'created_at',
    ];

    public function recordLogin(int $organizationId, ?int $accountId, ?int $personId, string $ipAddress, string $userAgent): string
    {
        $token = bin2hex(random_bytes(32));
        $now   = date('Y-m-d H:i:s');
        $this->insert([
            'organization_id' => $organizationId,
            'account_id'      => $accountId,
            'person_id'       => $personId,
            'session_token'   => $token,
            'ip_address'      => substr($ipAddress, 0, 45),
            'user_agent'      => substr($userAgent, 0, 255),
            'device_label'    => $this->detectDeviceLabel($userAgent),
            'last_active_at'  => $now,
            'created_at'      => $now,
        ]);

        return $token;
    }

    public function isTokenActive(string $token): bool
    {
        if ($token === '') {
            return true;
        }

        $row = $this->asArray()->where('session_token', $token)->first();
        if ($row === null) {
            return true;
        }

        return $row['revoked_at'] === null;
    }

    public function revokeSession(int $sessionRowId, int $organizationId): bool
    {
        return $this->db->table($this->table)
            ->where('session_row_id', $sessionRowId)
            ->where('organization_id', $organizationId)
            ->update(['revoked_at' => date('Y-m-d H:i:s')]);
    }

    public function getActiveSessions(int $organizationId, ?int $personId = null): array
    {
        $builder = $this->asArray()
            ->where('organization_id', $organizationId)
            ->where('revoked_at IS NULL', null, false)
            ->orderBy('last_active_at', 'DESC');

        if ($personId !== null) {
            $builder->where('person_id', $personId);
        }

        return $builder->findAll();
    }

    private function detectDeviceLabel(string $userAgent): string
    {
        if (stripos($userAgent, 'Mobile') !== false || stripos($userAgent, 'Android') !== false || stripos($userAgent, 'iPhone') !== false) {
            return 'Mobile Device';
        }

        return 'Desktop Browser';
    }
}
