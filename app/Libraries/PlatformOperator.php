<?php

namespace App\Libraries;

use Config\Database;

final class PlatformOperator
{
    public const MANAGERS = ['super_admin', 'platform_admin'];
    public const ROLES = ['super_admin', 'platform_admin', 'billing_officer', 'support_officer', 'security_officer'];

    private const SESSION_KEYS = ['super_admin_id', 'super_admin_name', 'super_admin_role', 'super_admin_stamp', 'super_admin_email'];

    public static function current(): ?array
    {
        $id = (int) session()->get('super_admin_id');
        $stamp = session()->get('super_admin_stamp');
        if ($id <= 0 || ! is_string($stamp)) {
            return null;
        }

        $operator = Database::connect()->table('platform_users')
            ->where('platform_user_id', $id)
            ->where('status', 'active')
            ->get()->getRowArray();

        if ($operator === null || ! in_array($operator['role'], self::ROLES, true) || ! hash_equals(self::stamp($operator), $stamp)) {
            self::clearSession();

            return null;
        }

        return $operator;
    }

    public static function startSession(array $operator): void
    {
        session()->regenerate(false);
        session()->set([
            'super_admin_id'    => (int) $operator['platform_user_id'],
            'super_admin_name'  => $operator['full_name'],
            'super_admin_role'  => $operator['role'],
            'super_admin_stamp' => self::stamp($operator),
        ]);
    }

    public static function clearSession(): void
    {
        session()->remove(self::SESSION_KEYS);
    }

    public static function validPassword(string $password): bool
    {
        return mb_strlen($password) >= 12 && strlen($password) <= 72 && ! str_contains($password, "\0");
    }

    private static function stamp(array $operator): string
    {
        return hash('sha256', $operator['role'] . ':' . $operator['password_hash']);
    }
}
