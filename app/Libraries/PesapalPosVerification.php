<?php

namespace App\Libraries;

use CodeIgniter\HTTP\CURLRequest;
use Psr\Log\LoggerInterface;
use Throwable;

class PesapalPosVerification
{
    public function __construct(
        private readonly CURLRequest $client,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function verify(string $apiKey, string $reference, float $amount, string $currency, string $merchantReference, int $decimals): ?array
    {
        if ($apiKey === '' || $merchantReference === '' || $amount <= 0 || ! is_finite($amount)
            || ! preg_match('/^[A-Za-z0-9]{1,40}$/D', $reference)
        ) {
            return null;
        }

        try {
            $response = $this->client->post('https://ext.pesapal.com/api/transactions/verifytransaction', [
                'headers' => ['APIKey' => $apiKey, 'Accept' => 'application/json'],
                'json' => ['confirmation_code' => $reference],
                'connect_timeout' => 3,
                'timeout' => 8,
                'http_errors' => false,
                'allow_redirects' => false,
            ]);
            $result = json_decode($response->getBody(), true);
        } catch (Throwable $error) {
            $this->logger->warning('Pesapal POS verification request failed ({type}).', ['type' => $error::class]);

            return null;
        }

        if ($response->getStatusCode() !== 200 || ! is_array($result)
            || ! in_array($result['status'] ?? null, [1, '1'], true)
            || ! in_array($result['posting_status'] ?? null, [0, '0'], true)
            || strcasecmp((string) ($result['status_description'] ?? ''), 'completed') !== 0
            || strcasecmp((string) ($result['confirmation_code'] ?? ''), $reference) !== 0
            || ($result['merchant_ref'] ?? null) !== $merchantReference
            || ($result['currency'] ?? null) !== $currency
            || ! is_numeric($result['amount'] ?? null)
            || ! is_finite((float) $result['amount'])
            || round((float) $result['amount'], max(2, $decimals)) !== round($amount, max(2, $decimals))
        ) {
            return null;
        }

        return [
            'provider' => 'pesapal_pos',
            'confirmation_code' => strtoupper($reference),
            'amount' => $amount,
            'currency' => $currency,
            'verified_at' => date('Y-m-d H:i:s'),
        ];
    }
}
