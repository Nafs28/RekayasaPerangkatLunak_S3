<?php

namespace App\Services\Payment;

use App\Contracts\PaymentGatewayInterface;
use App\Models\Booking;
use App\Models\PembatalanRefund;
use App\Models\Pembayaran;
use Illuminate\Support\Str;

class SandboxGatewayAdapter implements PaymentGatewayInterface
{
    public function createTransaction(Pembayaran $pembayaran, Booking $booking, array $options = []): array
    {
        $kanal = $pembayaran->kanal_pembayaran;
        $expiredAt = $booking->batas_waktu_bayar?->copy()
            ?? now()->addMinutes(config('payment.qris_expiry_minutes', 15));

        $ref = 'SBX-'.strtoupper(Str::random(10));
        $digits = preg_replace('/\D+/', '', $booking->no_telepon) ?: '081234567890';
        $vaPrefixes = [
            'bca_va' => '84209',
            'bni_va' => '88080',
            'bri_va' => '26215',
            'mandiri_va' => '70012',
            'permata_va' => '85280',
        ];

        $instruksi = [
            'provider' => 'sandbox',
            'channel' => $kanal,
            'merchant_name' => 'BLP FUTSAL',
            'nmid' => 'ID102600428812',
            'expired_at_iso' => $expiredAt->toIso8601String(),
        ];

        if ($kanal === 'qris') {
            $instruksi['qr_string'] = sprintf(
                '00020101021226610014ID.BLPFUTSAL.WWW0215ID102600428812520479975303360540%d5802ID5910BLP FUTSAL6011LHOKSEUMAWE62180514%s6304',
                (int) round((float) $pembayaran->nominal),
                substr($pembayaran->id_transaksi_eksternal, 0, 14)
            );
        } else {
            $prefix = $vaPrefixes[$kanal] ?? '84209';
            $rawVa = $prefix.substr(str_pad($digits, 11, '0', STR_PAD_RIGHT), 0, 11);
            $instruksi['va_number'] = trim(chunk_split($rawVa, 4, ' '));
            $instruksi['va_raw'] = $rawVa;
            $instruksi['bank_name'] = strtoupper(str_replace('_va', '', $kanal));
        }

        return [
            'referensi_penyedia' => $ref,
            'instruksi_bayar' => $instruksi,
            'expired_at' => $expiredAt,
        ];
    }

    public function checkStatus(string $externalTransactionId): array
    {
        $pembayaran = Pembayaran::query()
            ->where('id_transaksi_eksternal', $externalTransactionId)
            ->first();

        if (! $pembayaran) {
            return [
                'status' => 'FAILED',
                'referensi_penyedia' => null,
                'gross_amount' => null,
                'currency' => 'IDR',
                'raw' => [],
            ];
        }

        $status = match ($pembayaran->status_pembayaran) {
            Pembayaran::STATUS_LUNAS => 'SUCCESS',
            Pembayaran::STATUS_GAGAL, Pembayaran::STATUS_DITOLAK => 'FAILED',
            Pembayaran::STATUS_KEDALUWARSA => 'EXPIRED',
            default => ($pembayaran->expired_at && $pembayaran->expired_at->isPast()) ? 'EXPIRED' : 'PENDING',
        };

        return [
            'status' => $status,
            'referensi_penyedia' => $pembayaran->referensi_penyedia,
            'gross_amount' => (float) $pembayaran->nominal,
            'currency' => $pembayaran->mata_uang,
            'raw' => ['driver' => 'sandbox'],
        ];
    }

    public function verifyWebhookSignature(array $payload, array $headers): bool
    {
        $secret = (string) config('payment.webhook_secret', '');
        if ($secret === '') {
            return false;
        }

        // Support HMAC-SHA256 header signature OR Midtrans-style SHA-512 signature_key
        $headerSig = (string) ($headers['x-signature'] ?? $headers['X-Signature'] ?? '');
        if ($headerSig !== '') {
            $canonical = ($payload['event_id'] ?? '')
                .'|'.($payload['order_id'] ?? $payload['external_id'] ?? '')
                .'|'.($payload['status'] ?? $payload['transaction_status'] ?? '')
                .'|'.number_format((float) ($payload['gross_amount'] ?? 0), 2, '.', '');
            $expected = hash_hmac('sha256', $canonical, $secret);

            return hash_equals($expected, $headerSig);
        }

        $orderId = (string) ($payload['order_id'] ?? $payload['external_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '200');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');

        if ($orderId === '' || $grossAmount === '' || $signatureKey === '') {
            return false;
        }

        $expectedSha512 = hash('sha512', $orderId.$statusCode.$grossAmount.$secret);

        return hash_equals($expectedSha512, $signatureKey);
    }

    public function parseWebhookPayload(array $payload): array
    {
        $externalId = (string) ($payload['order_id'] ?? $payload['external_id'] ?? '');
        $rawStatus = strtoupper((string) ($payload['status'] ?? $payload['transaction_status'] ?? 'PENDING'));

        $mapped = match ($rawStatus) {
            'SUCCESS', 'SETTLEMENT', 'CAPTURE', 'PAID' => 'SUCCESS',
            'FAILED', 'DENY', 'CANCEL', 'FAILURE' => 'FAILED',
            'EXPIRED', 'EXPIRE' => 'EXPIRED',
            default => 'PENDING',
        };

        return [
            'event_id' => (string) ($payload['event_id'] ?? ($externalId.':'.$mapped)),
            'external_id' => $externalId,
            'status' => $mapped,
            'provider_status' => $rawStatus,
            'gross_amount' => (float) ($payload['gross_amount'] ?? 0),
            'currency' => strtoupper((string) ($payload['currency'] ?? 'IDR')),
            'referensi_penyedia' => $payload['referensi_penyedia'] ?? $payload['transaction_id'] ?? null,
        ];
    }

    public function refund(Pembayaran $pembayaran, float $amount, string $reason): array
    {
        if (str_contains(strtolower($reason), '[simulasi-gagal]')) {
            return [
                'success' => false,
                'status' => PembatalanRefund::REFUND_GAGAL,
                'refund_id' => null,
                'message' => 'Simulasi gateway menolak refund sementara; silakan eskalasi ke petugas.',
            ];
        }

        return [
            'success' => true,
            'status' => PembatalanRefund::REFUND_BERHASIL,
            'refund_id' => 'RF-SBX-'.strtoupper(Str::random(10)),
            'message' => 'Refund online diproses berhasil oleh Sandbox Payment Gateway.',
        ];
    }

    /**
     * Build a legitimately signed webhook payload for Sandbox simulation & tests.
     *
     * @return array{payload: array<string, mixed>, headers: array<string, string>}
     */
    public function buildSignedWebhook(
        Pembayaran $pembayaran,
        string $status = 'SUCCESS',
        ?string $eventId = null,
        ?float $grossAmountOverride = null
    ): array {
        $amount = $grossAmountOverride ?? (float) $pembayaran->nominal;
        $eventId ??= 'EVT-'.strtoupper(Str::random(12));

        $payload = [
            'event_id' => $eventId,
            'order_id' => $pembayaran->id_transaksi_eksternal,
            'status' => $status,
            'status_code' => $status === 'SUCCESS' ? '200' : '202',
            'gross_amount' => number_format($amount, 2, '.', ''),
            'currency' => $pembayaran->mata_uang,
            'referensi_penyedia' => $pembayaran->referensi_penyedia ?? 'SBX-REF-'.strtoupper(Str::random(8)),
        ];

        $canonical = $payload['event_id']
            .'|'.$payload['order_id']
            .'|'.$payload['status']
            .'|'.$payload['gross_amount'];

        $signature = hash_hmac('sha256', $canonical, (string) config('payment.webhook_secret'));

        return [
            'payload' => $payload,
            'headers' => ['X-Signature' => $signature],
        ];
    }
}
