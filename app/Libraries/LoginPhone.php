<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use InvalidArgumentException;
use RuntimeException;

final class LoginPhone
{
    public static function normalize(string $value): ?string
    {
        $phone = preg_replace('/[ ().-]/', '', trim($value));
        if (preg_match('/^0[67][0-9]{8}$/D', $phone)) {
            return '+255' . substr($phone, 1);
        }
        if (preg_match('/^255[67][0-9]{8}$/D', $phone)) {
            return '+' . $phone;
        }

        return preg_match('/^\+[1-9][0-9]{7,14}$/D', $phone) ? $phone : null;
    }

    public static function matchingNumbers(string $phone): array
    {
        if (preg_match('/^\+255[67][0-9]{8}$/D', $phone)) {
            return [$phone, substr($phone, 1), '0' . substr($phone, 4)];
        }

        return [$phone];
    }

    public static function phoneColumn(BaseConnection $db): string
    {
        $column = $db->protectIdentifiers('people.phone_number');

        return "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(TRIM({$column}), ' ', ''), '-', ''), '(', ''), ')', ''), '.', '')";
    }

    public static function register(BaseConnection $db, string $phone, callable $create): mixed
    {
        $lock = hash('sha256', $db->getDatabase() . ':aza-registration:' . $phone);
        $acquired = $db->query('SELECT GET_LOCK(?, 5) AS acquired', [$lock])->getRowArray();
        if ((int) ($acquired['acquired'] ?? 0) !== 1) {
            throw new RuntimeException('Registration is busy. Please try again.');
        }

        try {
            $numbers = self::matchingNumbers($phone);
            $existing = $db->table('employees')
                ->join('people', 'people.person_id = employees.person_id')
                ->groupStart()
                ->whereIn(self::phoneColumn($db), $numbers)
                ->orWhereIn('employees.username', $numbers)
                ->groupEnd()
                ->countAllResults();

            if ($existing > 0) {
                throw new InvalidArgumentException('That phone number is already registered.');
            }

            return $create();
        } finally {
            $db->query('SELECT RELEASE_LOCK(?)', [$lock]);
        }
    }
}
