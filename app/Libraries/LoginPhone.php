<?php

namespace App\Libraries;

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
}
