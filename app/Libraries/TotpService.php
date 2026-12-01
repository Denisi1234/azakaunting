<?php

namespace App\Libraries;

class TotpService
{
    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function generateSecret(int $length = 16): string
    {
        $secret = '';

        for ($i = 0; $i < $length; $i++) {
            $secret .= self::BASE32_ALPHABET[random_int(0, 31)];
        }

        return $secret;
    }

    public function getCode(string $secret, ?int $timestamp = null): string
    {
        $timeSlice = intdiv($timestamp ?? time(), 30);
        $secretKey = $this->base32Decode($secret);
        $timeBytes = pack('N*', 0, $timeSlice);
        $hmac      = hash_hmac('sha1', $timeBytes, $secretKey, true);
        $offset    = ord(substr($hmac, -1)) & 0x0F;
        $hashPart  = substr($hmac, $offset, 4);
        $value     = unpack('N', $hashPart)[1] & 0x7FFFFFFF;

        return str_pad((string) ($value % 1000000), 6, '0', STR_PAD_LEFT);
    }

    public function verifyCode(string $secret, string $code, int $window = 1, ?int $timestamp = null): bool
    {
        $normalized = preg_replace('/\s+/', '', $code);
        if (! is_string($normalized) || strlen($normalized) !== 6) {
            return false;
        }

        $now = $timestamp ?? time();

        for ($offset = -$window; $offset <= $window; $offset++) {
            $expected = $this->getCode($secret, $now + ($offset * 30));
            if (hash_equals($expected, $normalized)) {
                return true;
            }
        }

        return false;
    }

    public function getProvisioningUri(string $issuer, string $accountName, string $secret): string
    {
        return sprintf(
            'otpauth://totp/%s:%s?secret=%s&issuer=%s',
            rawurlencode($issuer),
            rawurlencode($accountName),
            $secret,
            rawurlencode($issuer),
        );
    }

    private function base32Decode(string $secret): string
    {
        $clean    = strtoupper(preg_replace('/[^A-Z2-7]/', '', $secret) ?? '');
        $buffer   = 0;
        $bitsLeft = 0;
        $output   = '';

        for ($i = 0, $len = strlen($clean); $i < $len; $i++) {
            $val = strpos(self::BASE32_ALPHABET, $clean[$i]);
            if ($val === false) {
                continue;
            }
            $buffer = ($buffer << 5) | $val;
            $bitsLeft += 5;
            if ($bitsLeft >= 8) {
                $bitsLeft -= 8;
                $output .= chr(($buffer >> $bitsLeft) & 0xFF);
            }
        }

        return $output;
    }
}
