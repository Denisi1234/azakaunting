<?php

namespace App\Models;

use CodeIgniter\Model;

class UserAccount extends Model
{
    protected $table = 'user_accounts';
    protected $primaryKey = 'account_id';
    protected $useAutoIncrement = true;
    protected $allowedFields = [
        'organization_id',
        'person_id',
        'account_type',
        'username',
        'email',
        'password_hash',
        'mfa_enabled',
        'mfa_secret',
        'status',
        'last_login_at',
        'created_at',
    ];

    public function createAccount(array $data): int|false
    {
        $data['created_at'] = $data['created_at'] ?? date('Y-m-d H:i:s');
        $data['status'] = $data['status'] ?? 'active';

        return $this->insert($data) ? (int) $this->getInsertID() : false;
    }

    public function findActiveByUsername(string $username, ?int $organizationId = null): ?array
    {
        $builder = $this->db->table($this->table)
            ->where('username', $username)
            ->where('status', 'active');

        if ($organizationId !== null) {
            $builder->where('organization_id', $organizationId);
        }

        $row = $builder->get(1)->getRowArray();

        return $row ?: null;
    }

    public function enableMfa(int $accountId, string $secret): bool
    {
        return $this->update($accountId, [
            'mfa_enabled' => 1,
            'mfa_secret'  => $secret,
        ]);
    }

    public function disableMfa(int $accountId): bool
    {
        return $this->update($accountId, [
            'mfa_enabled' => 0,
            'mfa_secret'  => null,
        ]);
    }
}
