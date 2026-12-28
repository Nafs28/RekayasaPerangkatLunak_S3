<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\DetailBooking;
use App\Models\JadwalSlot;
use App\Models\Pembayaran;
use App\Services\Payment\PaymentGatewayManager;
use App\Services\Payment\WebhookService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ExpirySchedulerService
{
    public function __construct(
        private readonly PaymentGatewayManager $gatewayManager,
        private readonly WebhookService $webhookService,
        private readonly BookingHistoryService $historyService,
        private readonly BookingNotificationService $notificationService,
    ) {}

    /**
     * Check expired pending bookings, reconcile gateway status if needed, and release slots idempotently.
     *
     * @return array{checked: int, expired: int, confirmed_late: int, retained_pending: int}
     */
    public function processExpiredBookings(): array
    {
        $stats = [
            'checked' => 0,
            'expired' => 0,
            'confirmed_late' => 0,
            'retained_pending' => 0,
        ];

        $candidateIds = Booking::query()
            ->whereIn('status_booking', [Booking::STATUS_SEMENTARA, Booking::STATUS_MENUNGGU_KONFIRMASI])
            ->whereNotNull('batas_waktu_bayar')
            ->where('batas_waktu_bayar', '<=', now())
            ->orderBy('id_booking')
            ->pluck('id_booking');

        foreach ($candidateIds as $bookingId) {
            $stats['checked']++;

            try {
                $outcome = $this->processSingleBooking((int) $bookingId);
                if (isset($stats[$outcome])) {
                    $stats[$outcome]++;
                }
            } catch (\Throwable $e) {
                Log::error('Scheduler failed processing booking', [
                    'id_booking' => $bookingId,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $stats;
    }

    private function processSingleBooking(int $bookingId): string
    {
        // Step 1: Check gateway status outside lock if latest payment is online MENUNGGU
        $preCheckBooking = Booking::query()
            ->with('latestPembayaran')
            ->find($bookingId);

        if (! $preCheckBooking) {
            return 'noop';
        }

        $latestPayment = $preCheckBooking->latestPembayaran;
        $gatewayStatus = null;

        if ($latestPayment
            && $latestPayment->metode_pembayaran === Pembayaran::METODE_GATEWAY
            && $latestPayment->status_pembayaran === Pembayaran::STATUS_MENUNGGU) {
            try {
                $gatewayStatus = $this->gatewayManager->driver()->checkStatus($latestPayment->id_transaksi_eksternal);
            } catch (\Throwable $e) {
                Log::warning('Gateway status check failed in scheduler', [
                    'external_id' => $latestPayment->id_transaksi_eksternal,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return DB::transaction(function () use ($bookingId, $gatewayStatus) {
            /** @var Booking|null $booking */
            $booking = Booking::query()
                ->with(['details', 'pembayarans'])
                ->where('id_booking', $bookingId)
                ->lockForUpdate()
                ->first();

            if (! $booking || ! in_array($booking->status_booking, [
                Booking::STATUS_SEMENTARA,
                Booking::STATUS_MENUNGGU_KONFIRMASI,
            ], true)) {
                return 'noop';
            }

            // Never expire a booking that already has a confirmed LUNAS payment
            if ($booking->pembayarans->contains('status_pembayaran', Pembayaran::STATUS_LUNAS)) {
                return 'noop';
            }

            /** @var Pembayaran|null $latest */
            $latest = $booking->pembayarans->first();

            if ($gatewayStatus !== null && $latest && $latest->status_pembayaran === Pembayaran::STATUS_MENUNGGU) {
                $status = $gatewayStatus['status'] ?? 'PENDING';

                if ($status === 'SUCCESS') {
                    $this->webhookService->applyGatewayStatus(
                        $latest,
                        'SUCCESS',
                        $gatewayStatus['referensi_penyedia'] ?? null
                    );

                    return 'confirmed_late';
                }

                // Retain booking if gateway transaction is still PENDING and its own expiry hasn't elapsed
                if ($status === 'PENDING' && $latest->expired_at && $latest->expired_at->isFuture()) {
                    return 'retained_pending';
                }
            }

            // Double-check deadline still passed inside lock
            if (! $booking->batas_waktu_bayar || $booking->batas_waktu_bayar->isFuture()) {
                return 'retained_pending';
            }

            // Expire all MENUNGGU payments for this booking
            Pembayaran::query()
                ->where('id_booking', $booking->id_booking)
                ->where('status_pembayaran', Pembayaran::STATUS_MENUNGGU)
                ->update(['status_pembayaran' => Pembayaran::STATUS_KEDALUWARSA]);

            $prevStatus = $booking->status_booking;
            $booking->update(['status_booking' => Booking::STATUS_EXPIRED]);

            $slotIds = $booking->details->pluck('id_slot')->sort()->values()->all();
            $slots = JadwalSlot::query()
                ->whereIn('id_slot', $slotIds)
                ->orderBy('id_slot')
                ->lockForUpdate()
                ->get();

            foreach ($slots as $slot) {
                $heldByOther = DetailBooking::query()
                    ->where('id_slot', $slot->id_slot)
                    ->where('id_booking', '!=', $booking->id_booking)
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

            $this->historyService->record(
                $booking,
                $prevStatus,
                Booking::STATUS_EXPIRED,
                'Batas waktu pembayaran berakhir; booking kedaluwarsa dan slot dilepaskan otomatis oleh scheduler.'
            );

            $this->notificationService->notify(
                $booking,
                'booking_kedaluwarsa',
                'Booking Kedaluwarsa Otomatis',
                "Booking {$booking->kode_booking} melewati batas waktu pembayaran (".$booking->batas_waktu_bayar->format('d M Y H:i').' WIB). Slot waktu telah dilepaskan kembali.'
            );

            return 'expired';
        });
    }
}
