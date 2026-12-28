<?php

namespace App\Services\Payment;

use App\Models\Booking;
use App\Models\DetailBooking;
use App\Models\JadwalSlot;
use App\Models\LogWebhookPembayaran;
use App\Models\PembatalanRefund;
use App\Models\Pembayaran;
use App\Services\BookingHistoryService;
use App\Services\BookingNotificationService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WebhookService
{
    public function __construct(
        private readonly PaymentGatewayManager $gatewayManager,
        private readonly BookingHistoryService $historyService,
        private readonly BookingNotificationService $notificationService,
    ) {}

    /**
     * Handle incoming Payment Gateway webhook following Sequence Diagram Phase 3.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $headers
     * @return array{http_status: int, body: array<string, mixed>}
     */
    public function handle(array $payload, array $headers, ?string $driverName = null): array
    {
        $gateway = $this->gatewayManager->driver($driverName);

        // Step 13: Verify signature/token BEFORE locking event_id (Sequence Diagram PG-BR-03)
        if (! $gateway->verifyWebhookSignature($payload, $headers)) {
            $parsedEventId = (string) ($payload['event_id'] ?? ($payload['order_id'] ?? 'UNKNOWN').':INVALID');
            $externalId = (string) ($payload['order_id'] ?? $payload['external_id'] ?? '');
            $matchedPayment = $externalId !== ''
                ? Pembayaran::query()->where('id_transaksi_eksternal', $externalId)->first()
                : null;

            LogWebhookPembayaran::query()->create([
                'id_pembayaran' => $matchedPayment?->id_pembayaran,
                'event_id' => $parsedEventId,
                'signature_valid' => false,
                'status_penyedia' => (string) ($payload['status'] ?? $payload['transaction_status'] ?? 'INVALID_SIGNATURE'),
                'payload_json' => json_encode($payload, JSON_UNESCAPED_UNICODE) ?: '{}',
                'diterima_pada' => now(),
            ]);

            return [
                'http_status' => 401,
                'body' => ['message' => 'Signature webhook tidak valid.'],
            ];
        }

        $parsed = $gateway->parseWebhookPayload($payload);

        try {
            return DB::transaction(function () use ($parsed, $payload, $driverName) {
                // Step 14b: Check idempotency for valid event_id
                $alreadyProcessed = LogWebhookPembayaran::query()
                    ->where('event_id', $parsed['event_id'])
                    ->where('signature_valid', true)
                    ->exists();

                if ($alreadyProcessed) {
                    return [
                        'http_status' => 200,
                        'body' => ['message' => 'Event duplikat diabaikan (idempotent).', 'duplicate' => true],
                    ];
                }

                /** @var Pembayaran|null $pembayaran */
                $pembayaran = Pembayaran::query()
                    ->where('id_transaksi_eksternal', $parsed['external_id'])
                    ->lockForUpdate()
                    ->first();

                LogWebhookPembayaran::query()->create([
                    'id_pembayaran' => $pembayaran?->id_pembayaran,
                    'event_id' => $parsed['event_id'],
                    'signature_valid' => true,
                    'status_penyedia' => $parsed['provider_status'],
                    'payload_json' => json_encode($payload, JSON_UNESCAPED_UNICODE) ?: '{}',
                    'diterima_pada' => now(),
                ]);

                if (! $pembayaran) {
                    return [
                        'http_status' => 404,
                        'body' => ['message' => 'Transaksi pembayaran tidak ditemukan.'],
                    ];
                }

                // Verify currency and exact amount (never allow mismatched amount)
                if ($parsed['currency'] !== strtoupper($pembayaran->mata_uang)
                    || abs((float) $pembayaran->nominal - $parsed['gross_amount']) > 0.01) {
                    Log::warning('Webhook nominal/currency mismatch', [
                        'external_id' => $pembayaran->id_transaksi_eksternal,
                        'expected' => (float) $pembayaran->nominal,
                        'received' => $parsed['gross_amount'],
                        'currency' => $parsed['currency'],
                    ]);

                    return [
                        'http_status' => 400,
                        'body' => ['message' => 'Nominal atau mata uang transaksi tidak cocok.'],
                    ];
                }

                $this->applyGatewayStatus(
                    $pembayaran,
                    $parsed['status'],
                    $parsed['referensi_penyedia'],
                    $driverName
                );

                return [
                    'http_status' => 200,
                    'body' => [
                        'message' => 'Webhook berhasil diproses.',
                        'status_pembayaran' => $pembayaran->fresh()->status_pembayaran,
                    ],
                ];
            });
        } catch (UniqueConstraintViolationException) {
            return [
                'http_status' => 200,
                'body' => ['message' => 'Event duplikat diabaikan (idempotent).', 'duplicate' => true],
            ];
        }
    }

    /**
     * Apply a verified gateway status transition (called from webhook or scheduler status check).
     */
    public function applyGatewayStatus(
        Pembayaran $pembayaran,
        string $normalizedStatus,
        ?string $providerRef = null,
        ?string $driverName = null
    ): void {
        /** @var Pembayaran $lockedPayment */
        $lockedPayment = Pembayaran::query()
            ->where('id_pembayaran', $pembayaran->id_pembayaran)
            ->lockForUpdate()
            ->firstOrFail();

        /** @var Booking $booking */
        $booking = Booking::query()
            ->with('details')
            ->where('id_booking', $lockedPayment->id_booking)
            ->lockForUpdate()
            ->firstOrFail();

        $slotIds = $booking->details->pluck('id_slot')->sort()->values()->all();
        $slots = JadwalSlot::query()
            ->whereIn('id_slot', $slotIds)
            ->orderBy('id_slot')
            ->lockForUpdate()
            ->get();

        if ($normalizedStatus === 'SUCCESS') {
            if ($lockedPayment->status_pembayaran === Pembayaran::STATUS_LUNAS) {
                return;
            }

            $lockedPayment->update([
                'status_pembayaran' => Pembayaran::STATUS_LUNAS,
                'referensi_penyedia' => $providerRef ?? $lockedPayment->referensi_penyedia,
                'waktu_bayar' => now(),
                'catatan_verifikasi' => 'Pembayaran terverifikasi otomatis melalui Payment Gateway.',
            ]);

            if (in_array($booking->status_booking, [
                Booking::STATUS_SEMENTARA,
                Booking::STATUS_MENUNGGU_KONFIRMASI,
                Booking::STATUS_TERKONFIRMASI,
            ], true)) {
                $prev = $booking->status_booking;
                $booking->update(['status_booking' => Booking::STATUS_TERKONFIRMASI]);

                foreach ($slots as $slot) {
                    $slot->update(['status_slot' => JadwalSlot::STATUS_TERISI]);
                }

                $this->historyService->record(
                    $booking,
                    $prev,
                    Booking::STATUS_TERKONFIRMASI,
                    "Pembayaran online {$lockedPayment->id_transaksi_eksternal} berhasil (LUNAS)."
                );

                $this->notificationService->notify(
                    $booking,
                    'pembayaran_berhasil',
                    'Pembayaran Online Berhasil',
                    "Pembayaran {$lockedPayment->id_transaksi_eksternal} sebesar Rp ".number_format((float) $lockedPayment->nominal, 0, ',', '.')." berhasil dikonfirmasi. Booking {$booking->kode_booking} telah aktif."
                );

                return;
            }

            // Late Payment handling when booking already expired or cancelled
            $allSlotsFree = $booking->status_booking === Booking::STATUS_EXPIRED && $this->areAllSlotsAvailableForReconfirm($slots, $booking->id_booking);

            if ($allSlotsFree) {
                $prev = $booking->status_booking;
                $booking->update(['status_booking' => Booking::STATUS_TERKONFIRMASI]);

                foreach ($slots as $slot) {
                    $slot->update(['status_slot' => JadwalSlot::STATUS_TERISI]);
                }

                $this->historyService->record(
                    $booking,
                    $prev,
                    Booking::STATUS_TERKONFIRMASI,
                    'Late payment diterima setelah kedaluwarsa; slot masih tersedia sehingga booking dikonfirmasi ulang.'
                );

                $this->notificationService->notify(
                    $booking,
                    'pembayaran_berhasil',
                    'Late Payment Berhasil Dikonfirmasi',
                    "Pembayaran {$lockedPayment->id_transaksi_eksternal} diterima dan slot masih tersedia. Booking {$booking->kode_booking} kini TERKONFIRMASI."
                );

                return;
            }

            // Slot already taken or booking cancelled -> Anomaly! NEVER overwrite another customer's booking
            $lockedPayment->update([
                'is_anomali_late_payment' => true,
                'catatan_verifikasi' => 'Anomali late payment: dana masuk setelah slot diambil/booking dibatalkan.',
            ]);

            $this->historyService->record(
                $booking,
                $booking->status_booking,
                $booking->status_booking,
                "Anomali Late Payment pada {$lockedPayment->id_transaksi_eksternal}: slot sudah terisi/tidak tersedia. Memicu refund otomatis/tinjauan petugas."
            );

            $this->triggerLatePaymentAnomalyRefund($booking, $lockedPayment, $driverName);

            return;
        }

        if ($normalizedStatus === 'PENDING') {
            // Keep MENUNGGU and booking SEMENTARA (Sequence Diagram 16c)
            return;
        }

        if ($normalizedStatus === 'FAILED') {
            if ($lockedPayment->status_pembayaran === Pembayaran::STATUS_LUNAS) {
                return;
            }

            $lockedPayment->update([
                'status_pembayaran' => Pembayaran::STATUS_GAGAL,
                'referensi_penyedia' => $providerRef ?? $lockedPayment->referensi_penyedia,
                'catatan_verifikasi' => 'Pembayaran gagal dari Payment Gateway.',
            ]);

            $this->historyService->record(
                $booking,
                $booking->status_booking,
                $booking->status_booking,
                "Transaksi {$lockedPayment->id_transaksi_eksternal} GAGAL. Pelanggan dapat mencoba metode lain sebelum batas waktu."
            );

            $this->notificationService->notify(
                $booking,
                'pembayaran_gagal',
                'Pembayaran Gagal',
                "Pembayaran {$lockedPayment->id_transaksi_eksternal} gagal diproses. Silakan pilih metode pembayaran ulang sebelum batas waktu berakhir."
            );

            return;
        }

        if ($normalizedStatus === 'EXPIRED') {
            if ($lockedPayment->status_pembayaran === Pembayaran::STATUS_LUNAS) {
                return;
            }

            $lockedPayment->update([
                'status_pembayaran' => Pembayaran::STATUS_KEDALUWARSA,
                'referensi_penyedia' => $providerRef ?? $lockedPayment->referensi_penyedia,
            ]);

            if ($booking->status_booking === Booking::STATUS_SEMENTARA) {
                $prev = $booking->status_booking;
                $booking->update(['status_booking' => Booking::STATUS_EXPIRED]);
                $this->releaseSlotsSafely($slots, $booking->id_booking);

                $this->historyService->record(
                    $booking,
                    $prev,
                    Booking::STATUS_EXPIRED,
                    "Transaksi {$lockedPayment->id_transaksi_eksternal} kedaluwarsa; slot dilepaskan."
                );

                $this->notificationService->notify(
                    $booking,
                    'booking_kedaluwarsa',
                    'Booking & Tagihan Kedaluwarsa',
                    "Batas waktu pembayaran untuk {$booking->kode_booking} telah berakhir sehingga slot dilepaskan kembali."
                );
            }
        }
    }

    /**
     * @param  \Illuminate\Support\Collection<int, JadwalSlot>  $slots
     */
    private function areAllSlotsAvailableForReconfirm($slots, int $bookingId): bool
    {
        if ($slots->isEmpty()) {
            return false;
        }

        foreach ($slots as $slot) {
            if ($slot->status_slot !== JadwalSlot::STATUS_TERSEDIA || $slot->startDateTime()->lte(now())) {
                return false;
            }

            $takenByOther = DetailBooking::query()
                ->where('id_slot', $slot->id_slot)
                ->where('id_booking', '!=', $bookingId)
                ->whereHas('booking', fn ($q) => $q->whereIn('status_booking', [
                    Booking::STATUS_SEMENTARA,
                    Booking::STATUS_MENUNGGU_KONFIRMASI,
                    Booking::STATUS_TERKONFIRMASI,
                ]))
                ->exists();

            if ($takenByOther) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  \Illuminate\Support\Collection<int, JadwalSlot>  $slots
     */
    private function releaseSlotsSafely($slots, int $bookingId): void
    {
        foreach ($slots as $slot) {
            $heldByOther = DetailBooking::query()
                ->where('id_slot', $slot->id_slot)
                ->where('id_booking', '!=', $bookingId)
                ->whereHas('booking', fn ($q) => $q->whereIn('status_booking', [
                    Booking::STATUS_SEMENTARA,
                    Booking::STATUS_MENUNGGU_KONFIRMASI,
                    Booking::STATUS_TERKONFIRMASI,
                ]))
                ->exists();

            if (! $heldByOther) {
                $slot->update(['status_slot' => JadwalSlot::STATUS_TERSEDIA]);
            }
        }
    }

    private function triggerLatePaymentAnomalyRefund(Booking $booking, Pembayaran $pembayaran, ?string $driverName = null): void
    {
        $existingRefund = PembatalanRefund::query()
            ->where('id_booking', $booking->id_booking)
            ->lockForUpdate()
            ->first();

        if ($existingRefund) {
            return;
        }

        $reason = 'Anomali late payment: pembayaran diterima setelah slot terisi/booking tidak aktif.';
        $gatewayResult = $this->gatewayManager->driver($driverName)->refund(
            $pembayaran,
            (float) $pembayaran->nominal,
            $reason
        );

        PembatalanRefund::query()->create([
            'id_booking' => $booking->id_booking,
            'id_pembayaran' => $pembayaran->id_pembayaran,
            'alasan_pembatalan' => $reason,
            'status_persetujuan' => PembatalanRefund::PERSETUJUAN_DISETUJUI,
            'metode_refund' => PembatalanRefund::METODE_GATEWAY,
            'id_refund_penyedia' => $gatewayResult['refund_id'],
            'nominal_refund' => (float) $pembayaran->nominal,
            'status_refund' => $gatewayResult['status'],
            'catatan_refund' => $gatewayResult['message'],
            'diproses_pada' => now(),
        ]);

        if (in_array($gatewayResult['status'], [PembatalanRefund::REFUND_BERHASIL, PembatalanRefund::REFUND_DIPROSES], true)) {
            $pembayaran->update(['status_pembayaran' => Pembayaran::STATUS_REFUND]);
        }

        $eventType = match ($gatewayResult['status']) {
            PembatalanRefund::REFUND_BERHASIL => 'refund_berhasil',
            PembatalanRefund::REFUND_GAGAL => 'refund_gagal',
            default => 'refund_diproses',
        };

        $this->notificationService->notify(
            $booking,
            $eventType,
            'Late Payment — Proses Pengembalian Dana',
            "Pembayaran {$pembayaran->id_transaksi_eksternal} diterima terlambat dan slot sudah ditempati pelanggan lain. Status refund: {$gatewayResult['status']} ({$gatewayResult['message']})."
        );
    }
}
