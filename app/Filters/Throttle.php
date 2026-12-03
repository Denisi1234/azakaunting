<?php

namespace App\Filters;

use App\Libraries\LoginPhone;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

/**
 * Rate limits authentication and registration POST attempts by IP and submitted
 * phone number. Backed by CodeIgniter's
 * cache-based Throttler, so limits are per-server (not shared on file cache).
 *
 * Tunable via `throttle.capacity` (default 5; 0 disables) and
 * `throttle.seconds` (window, default 60) in .env.
 */
class Throttle implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if ($request->getMethod() !== 'POST') {
            return null;
        }

        // Non-positive integer = explicit disable; missing/non-numeric falls
        // back to the default so a typo (e.g. "five") cannot bypass lockout.
        $capacity = filter_var(env('throttle.capacity'), FILTER_VALIDATE_INT);
        if ($capacity === false) {
            $capacity = 5;
        }
        if ($capacity <= 0) {
            return null;
        }

        $seconds = filter_var(env('throttle.seconds'), FILTER_VALIDATE_INT);
        if ($seconds === false) {
            $seconds = 60;
        }
        $seconds = max(1, $seconds);

        helper('security');

        $throttler = Services::throttler();
        $secret    = checkThrottleEncryption();

        $ipKey    = 'login-ip-' . hash_hmac('sha256', $request->getIPAddress(), $secret);
        $rawPhone = $request->getPost('phone_number') ?? $request->getPost('admin_phone');
        $phone    = is_string($rawPhone) ? LoginPhone::normalize($rawPhone) : null;
        $phoneKey = $phone === null ? null : 'login-user-' . hash_hmac('sha256', $phone, $secret);

        $ipOk    = $throttler->check($ipKey, $capacity, $seconds);
        $phoneOk = $phoneKey === null || $throttler->check($phoneKey, $capacity, $seconds);

        if (! $ipOk || ! $phoneOk) {
            log_message('warning', 'Authentication or registration throttled for IP {ip}', [
                'ip' => $request->getIPAddress(),
            ]);

            return service('response')
                ->setStatusCode(429)
                ->setJSON([
                    'success' => false,
                    'message' => lang('Login.too_many_attempts'),
                ]);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
