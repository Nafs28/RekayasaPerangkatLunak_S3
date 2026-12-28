<?php

namespace Tests\Unit;

use App\Services\Payment\MidtransGatewayAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MidtransAdapterTest extends TestCase
{
    use RefreshDatabase;

    public function test_midtrans_signature_verification_and_payload_normalization(): void
    {
        config()->set('payment.midtrans.server_key', 'SB-Mid-server-TESTKEY123');

        $adapter = new MidtransGatewayAdapter();

        $orderId = 'TRX-BLP-20261228-ABCD1234';
        $statusCode = '200';
        $grossAmount = '150000.00';
        $validSig = hash('sha512', $orderId.$statusCode.$grossAmount.'SB-Mid-server-TESTKEY123');

        $payload = [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'transaction_status' => 'settlement',
            'transaction_id' => 'mid-tx-999',
            'currency' => 'IDR',
            'signature_key' => $validSig,
        ];

        $this->assertTrue($adapter->verifyWebhookSignature($payload, []));
        $this->assertFalse($adapter->verifyWebhookSignature(array_merge($payload, ['signature_key' => 'tampered']), []));

        $parsed = $adapter->parseWebhookPayload($payload);
        $this->assertSame($orderId, $parsed['external_id']);
        $this->assertSame('SUCCESS', $parsed['status']);
        $this->assertEquals(150000.0, $parsed['gross_amount']);
        $this->assertSame('IDR', $parsed['currency']);
    }
}
