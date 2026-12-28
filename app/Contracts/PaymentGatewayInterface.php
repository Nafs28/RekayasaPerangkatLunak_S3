<?php

namespace App\Contracts;

use App\Models\Booking;
use App\Models\Pembayaran;

interface PaymentGatewayInterface
{
    /**
     * Create a payment charge/transaction on the external payment gateway.
     *
     * @param  array<string, mixed>  $options
     * @return array{
     *     referensi_penyedia: ?string,
     *     instruksi_bayar: array<string, mixed>,
     *     expired_at: \Carbon\CarbonInterface
     * }
     */
    public function createTransaction(Pembayaran $pembayaran, Booking $booking, array $options = []): array;

    /**
     * Query current payment status from the provider API.
     *
     * @return array{
     *     status: string,
     *     referensi_penyedia: ?string,
     *     gross_amount: ?float,
     *     currency: string,
     *     raw: array<string, mixed>
     * }
     */
    public function checkStatus(string $externalTransactionId): array;

    /**
     * Verify incoming webhook signature/token BEFORE recording idempotency lock.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $headers
     */
    public function verifyWebhookSignature(array $payload, array $headers): bool;

    /**
     * Normalize incoming webhook payload fields.
     *
     * @param  array<string, mixed>  $payload
     * @return array{
     *     event_id: string,
     *     external_id: string,
     *     status: string,
     *     provider_status: string,
     *     gross_amount: float,
     *     currency: string,
     *     referensi_penyedia: ?string
     * }
     */
    public function parseWebhookPayload(array $payload): array;

    /**
     * Trigger an online refund on the payment gateway.
     *
     * @return array{
     *     success: bool,
     *     status: string,
     *     refund_id: ?string,
     *     message: string
     * }
     */
    public function refund(Pembayaran $pembayaran, float $amount, string $reason): array;
}
