<?php

namespace App\Libraries;

use Config\Services;
use Throwable;

final class SwalaSms
{
    public function sendWelcome(string $phoneNumber, int $personId, string $firstName, ?string $workspaceUrl = null): void
    {
        $firstName = mb_substr(trim(preg_replace('/\s+/u', ' ', $firstName) ?? ''), 0, 40);
        $message = $workspaceUrl === null
            ? "Karibu AZA Akaunting, {$firstName}! Ingia kwa namba yako ya simu na nenosiri."
            : "Karibu AZA Akaunting, {$firstName}!\nIngia: {$workspaceUrl}";

        register_shutdown_function(function () use ($phoneNumber, $message, $personId): void {
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }

            if (function_exists('fastcgi_finish_request')) {
                fastcgi_finish_request();
            } elseif (function_exists('litespeed_finish_request')) {
                litespeed_finish_request();
            }

            $this->send($phoneNumber, $message, $personId);
        });
    }

    /**
     * Send an arbitrary SMS via SwalaSMS (real connection).
     *
     * @return array{success: bool, status?: int, code?: string, error?: string}
     */
    public function send(string $phoneNumber, string $message, ?int $personId = null): array
    {
        $apiKey   = trim((string) env('SWALASMS_API_KEY', ''));
        $senderId = trim((string) env('SWALASMS_SENDER_ID', ''));
        if ($apiKey === '' || $senderId === '') {
            log_message('warning', 'SwalaSMS not configured: API key or sender ID missing.');

            return ['success' => false, 'code' => 'MISSING_CONFIG', 'error' => 'SwalaSMS API key or sender ID not configured.'];
        }

        try {
            $response = Services::curlrequest()->post('https://api.swalasms.com/v1/sms/messages', [
                'headers' => [
                    'Authorization'   => 'Bearer ' . $apiKey,
                    'Accept'          => 'application/json',
                    'Idempotency-Key' => 'aza-broadcast-' . ($personId ?? $phoneNumber) . '-' . hash('sha256', $phoneNumber . $message),
                ],
                'json' => [
                    'sender_id' => $senderId,
                    'recipient' => $phoneNumber,
                    'message'   => $message,
                ],
                'connect_timeout' => 2,
                'timeout'         => 5,
                'allow_redirects' => false,
                'http_errors'     => false,
            ]);

            $status = $response->getStatusCode();
            $body   = json_decode((string) $response->getBody(), true);
            if ($status < 200 || $status >= 300 || ($body['success'] ?? false) !== true) {
                $errorCode = $body['error_code'] ?? '';
                log_message('warning', 'SwalaSMS rejected {kind} for {id} (HTTP {status}, code {code}).', [
                    'kind'   => $personId !== null ? 'welcome' : 'broadcast',
                    'id'     => $personId ?? $phoneNumber,
                    'status' => $status,
                    'code'   => is_string($errorCode) && preg_match('/^[A-Z0-9_]{1,64}$/D', $errorCode) ? $errorCode : 'UNKNOWN',
                ]);

                $safeCode = is_string($errorCode) && preg_match('/^[A-Z0-9_]{1,64}$/D', $errorCode) ? $errorCode : 'UNKNOWN';

                return ['success' => false, 'status' => $status, 'code' => $safeCode, 'error' => "SwalaSMS rejected the request (HTTP {$status}, {$safeCode})."];
            }

            log_message('info', 'SwalaSMS accepted {kind} for {id}.', ['kind' => $personId !== null ? 'welcome' : 'broadcast', 'id' => $personId ?? $phoneNumber]);

            return ['success' => true, 'status' => $status];
        } catch (Throwable $exception) {
            log_message('warning', 'SwalaSMS {kind} request failed for {id} ({type}).', [
                'kind' => $personId !== null ? 'welcome' : 'broadcast',
                'id'   => $personId ?? $phoneNumber,
                'type' => $exception::class,
            ]);

            return ['success' => false, 'code' => 'REQUEST_FAILED', 'error' => 'AZA could not confirm the request with SwalaSMS. Check the provider dashboard before retrying.'];
        }
    }
}
