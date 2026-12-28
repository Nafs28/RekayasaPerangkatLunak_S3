<?php

namespace App\Services\Payment;

use App\Contracts\PaymentGatewayInterface;
use App\Models\Booking;
use App\Models\PembatalanRefund;
use App\Models\Pembayaran;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MidtransGatewayAdapter implements PaymentGatewayInterface
{
    private function baseUrl(): string
    {
        return config('payment.midtrans.is_production')
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
    }

    private function serverKey(): string
    {
        return (string) config('payment.midtrans.server_key', '');
    }

    private function assertConfigured(): void
    {
        if ($this->serverKey() === '') {
            throw new RuntimeException('Midtrans Server Key belum dikonfigurasi pada .env (MIDTRANS_SERVER_KEY).');
        }
    }

    public function createTransaction(Pembayaran $pembayaran, Booking $booking, array $options = []): array
    {
        $this->assertConfigured();

        $grossAmount = (int) round((float) $pembayaran->nominal);
        $expiredAt = $booking->batas_waktu_bayar?->copy() ?? now()->addMinutes(config('payment.qris_expiry_minutes', 15));

        $body = [
            'transaction_details' => [
                'order_id' => $pembayaran->id_transaksi_eksternal,
                'gross_amount' => $grossAmount,
            ],
            'customer_details' => [
                'first_name' => $booking->nama_pelanggan,
                'phone' => $booking->no_telepon,
                'email' => $booking->email_pelanggan ?: 'pelanggan@blpfutsal.id',
            ],
            'custom_expiry' => [
                'order_time' => now()->format('Y-m-d H:i:s O'),
                'expiry_duration' => max(1, (int) now()->diffInMinutes($expiredAt)),
                'unit' => 'minute',
            ],
        ];

        $kanal = $pembayaran->kanal_pembayaran;
        if ($kanal === 'qris') {
            $body['payment_type'] = 'qris';
            $body['qris'] = ['acquirer' => 'gopay'];
        } elseif ($kanal === 'mandiri_va') {
            $body['payment_type'] = 'echannel';
            $body['echannel'] = [
                'bill_info1' => 'Booking Futsal',
                'bill_info2' => $booking->kode_booking,
            ];
        } else {
            $bank = str_replace('_va', '', $kanal);
            $body['payment_type'] = 'bank_transfer';
            $body['bank_transfer'] = ['bank' => in_array($bank, ['bca', 'bni', 'bri', 'permata'], true) ? $bank : 'bca'];
        }

        $response = Http::withBasicAuth($this->serverKey(), '')
            ->acceptJson()
            ->timeout(15)
            ->post($this->baseUrl().'/v2/charge', $body);

        if (! $response->successful()) {
            throw new RuntimeException('Gagal membuat transaksi pada Midtrans: '.$response->body());
        }

        $json = $response->json() ?? [];
        if (! in_array((string) ($json['status_code'] ?? ''), ['200', '201'], true)) {
            throw new RuntimeException('Midtrans menolak transaksi: '.($json['status_message'] ?? 'Unknown error'));
        }

        $vaNumber = $json['va_numbers'][0]['va_number'] ?? $json['permata_va_number'] ?? $json['bill_key'] ?? null;
        $qrString = $json['qr_string'] ?? null;
        $qrActionUrl = collect($json['actions'] ?? [])->firstWhere('name', 'generate-qr-code')['url'] ?? null;

        return [
            'referensi_penyedia' => $json['transaction_id'] ?? $pembayaran->id_transaksi_eksternal,
            'instruksi_bayar' => [
                'provider' => 'midtrans',
                'channel' => $kanal,
                'va_number' => $vaNumber,
                'biller_code' => $json['biller_code'] ?? null,
                'qr_string' => $qrString,
                'qr_url' => $qrActionUrl,
                'raw_status' => $json['transaction_status'] ?? 'pending',
            ],
            'expired_at' => $expiredAt,
        ];
    }

    public function checkStatus(string $externalTransactionId): array
    {
        $this->assertConfigured();

        $response = Http::withBasicAuth($this->serverKey(), '')
            ->acceptJson()
            ->timeout(15)
            ->get($this->baseUrl()."/v2/{$externalTransactionId}/status");

        if (! $response->successful()) {
            return [
                'status' => 'PENDING',
                'referensi_penyedia' => null,
                'gross_amount' => null,
                'currency' => 'IDR',
                'raw' => ['http_status' => $response->status()],
            ];
        }

        $json = $response->json() ?? [];

        return [
            'status' => $this->mapStatus((string) ($json['transaction_status'] ?? 'pending'), (string) ($json['fraud_status'] ?? 'accept')),
            'referensi_penyedia' => $json['transaction_id'] ?? null,
            'gross_amount' => isset($json['gross_amount']) ? (float) $json['gross_amount'] : null,
            'currency' => (string) ($json['currency'] ?? 'IDR'),
            'raw' => $json,
        ];
    }

    public function verifyWebhookSignature(array $payload, array $headers): bool
    {
        $serverKey = $this->serverKey();
        if ($serverKey === '') {
            return false;
        }

        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signatureKey === '') {
            return false;
        }

        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        return hash_equals($expected, $signatureKey);
    }

    public function parseWebhookPayload(array $payload): array
    {
        $providerStatus = (string) ($payload['transaction_status'] ?? 'pending');
        $fraudStatus = (string) ($payload['fraud_status'] ?? 'accept');
        $externalId = (string) ($payload['order_id'] ?? '');
        $eventId = (string) ($payload['event_id'] ?? (($payload['transaction_id'] ?? $externalId).':'.$providerStatus.':'.($payload['status_code'] ?? '')));

        return [
            'event_id' => $eventId,
            'external_id' => $externalId,
            'status' => $this->mapStatus($providerStatus, $fraudStatus),
            'provider_status' => $providerStatus,
            'gross_amount' => (float) ($payload['gross_amount'] ?? 0),
            'currency' => strtoupper((string) ($payload['currency'] ?? 'IDR')),
            'referensi_penyedia' => $payload['transaction_id'] ?? null,
        ];
    }

    public function refund(Pembayaran $pembayaran, float $amount, string $reason): array
    {
        if ($this->serverKey() === '') {
            return [
                'success' => false,
                'status' => PembatalanRefund::REFUND_GAGAL,
                'refund_id' => null,
                'message' => 'Midtrans Server Key belum dikonfigurasi untuk memproses refund online.',
            ];
        }

        $response = Http::withBasicAuth($this->serverKey(), '')
            ->acceptJson()
            ->timeout(15)
            ->post($this->baseUrl()."/v2/{$pembayaran->id_transaksi_eksternal}/refund", [
                'refund_key' => 'REF-'.$pembayaran->id_pembayaran.'-'.time(),
                'amount' => (int) round($amount),
                'reason' => $reason,
            ]);

        if (! $response->successful()) {
            return [
                'success' => false,
                'status' => PembatalanRefund::REFUND_GAGAL,
                'refund_id' => null,
                'message' => 'Midtrans menolak refund: '.($response->json('status_message') ?? $response->body()),
            ];
        }

        $json = $response->json() ?? [];
        $txStatus = (string) ($json['transaction_status'] ?? '');

        return [
            'success' => in_array($txStatus, ['refund', 'partial_refund'], true),
            'status' => in_array($txStatus, ['refund', 'partial_refund'], true)
                ? PembatalanRefund::REFUND_BERHASIL
                : PembatalanRefund::REFUND_DIPROSES,
            'refund_id' => $json['refund_key'] ?? $json['transaction_id'] ?? null,
            'message' => (string) ($json['status_message'] ?? 'Permintaan refund dikirim ke Midtrans.'),
        ];
    }

    private function mapStatus(string $txStatus, string $fraudStatus = 'accept'): string
    {
        if ($txStatus === 'capture') {
            return $fraudStatus === 'challenge' ? 'PENDING' : 'SUCCESS';
        }

        return match (strtolower($txStatus)) {
            'settlement' => 'SUCCESS',
            'pending' => 'PENDING',
            'expire' => 'EXPIRED',
            'deny', 'cancel', 'failure' => 'FAILED',
            default => 'PENDING',
        };
    }
}
