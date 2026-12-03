<?php

namespace App\Libraries;

use Config\Services;
use Throwable;

final class SwalaSms
{
    public function sendWelcome(string $phoneNumber, int $personId): void
    {
        $apiKey   = trim((string) env('SWALASMS_API_KEY', ''));
        $senderId = trim((string) env('SWALASMS_SENDER_ID', ''));
        if ($apiKey === '' || $senderId === '') {
            log_message('warning', 'SwalaSMS welcome skipped for account {id}: API key or sender ID missing.', ['id' => $personId]);

            return;
        }

        try {
            $response = Services::curlrequest()->post('https://api.swalasms.com/v1/sms/messages', [
                'headers' => [
                    'Authorization'   => 'Bearer ' . $apiKey,
                    'Accept'          => 'application/json',
                    'Idempotency-Key' => 'aza-welcome-' . $personId . '-' . hash('sha256', $phoneNumber),
                ],
                'json' => [
                    'sender_id' => $senderId,
                    'recipient' => $phoneNumber,
                    'message'   => 'Karibu Aza Akaunting. Akaunti yako imefunguliwa kwa mafanikio. Ingia kwa nambari yako ya simu na nenosiri uliloweka.',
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
                log_message('warning', 'SwalaSMS rejected welcome for account {id} (HTTP {status}, code {code}).', [
                    'id'     => $personId,
                    'status' => $status,
                    'code'   => is_string($errorCode) && preg_match('/^[A-Z0-9_]{1,64}$/D', $errorCode) ? $errorCode : 'UNKNOWN',
                ]);

                return;
            }

            log_message('info', 'SwalaSMS accepted welcome for account {id}.', ['id' => $personId]);
        } catch (Throwable $exception) {
            log_message('warning', 'SwalaSMS welcome request failed for account {id} ({type}).', ['id' => $personId, 'type' => $exception::class]);
        }
    }
}
