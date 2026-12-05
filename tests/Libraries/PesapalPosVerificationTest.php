<?php

namespace Tests\Libraries;

use App\Libraries\PesapalPosVerification;
use CodeIgniter\HTTP\CURLRequest;
use CodeIgniter\Test\CIUnitTestCase;
use Psr\Log\NullLogger;

final class PesapalPosVerificationTest extends CIUnitTestCase
{
    public function testVerify_AcceptsMatchingCompletedPayment(): void
    {
        $proof = $this->verifier()->verify('store-key', 'ZX1234', 1500, 'TZS', 'shop-1', 0);

        $this->assertSame('pesapal_pos', $proof['provider']);
        $this->assertSame('ZX1234', $proof['confirmation_code']);
        $this->assertSame(1500.0, $proof['amount']);
    }

    public function testVerify_RejectsUnsettledMismatchedAndUnavailablePayments(): void
    {
        foreach ([
            ['status' => 0],
            ['posting_status' => 1],
            ['status_description' => 'reversed'],
            ['merchant_ref' => 'another-store'],
            ['currency' => 'KES'],
            ['confirmation_code' => 'OTHER'],
            ['amount' => 1500.25],
        ] as $override) {
            $this->assertNull($this->verifier($override)->verify('store-key', 'ZX1234', 1500, 'TZS', 'shop-1', 0));
        }
        $this->assertNull($this->verifier([], 503)->verify('store-key', 'ZX1234', 1500, 'TZS', 'shop-1', 0));
    }

    private function verifier(array $override = [], int $status = 200): PesapalPosVerification
    {
        $client = $this->createMock(CURLRequest::class);
        $body = $override + [
            'status' => 1,
            'posting_status' => 0,
            'status_description' => 'completed',
            'merchant_ref' => 'shop-1',
            'currency' => 'TZS',
            'confirmation_code' => 'ZX1234',
            'amount' => 1500.0,
        ];
        $client->expects($this->once())->method('post')
            ->with('https://ext.pesapal.com/api/transactions/verifytransaction', $this->callback(
                static fn (array $options): bool => $options['headers']['APIKey'] === 'store-key'
                    && $options['json']['confirmation_code'] === 'ZX1234',
            ))
            ->willReturn(service('response')->setStatusCode($status)->setJSON($body));

        return new PesapalPosVerification($client, new NullLogger());
    }
}
