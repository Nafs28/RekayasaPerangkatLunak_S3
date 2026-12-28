<?php

namespace App\Services;

use App\Exceptions\SlotUnavailableException;
use App\Models\Booking;
use App\Models\DetailBooking;
use App\Models\JadwalSlot;
use App\Models\Lapangan;
use App\Models\PengaturanSistem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class BookingService
{
    public function __construct(
        private readonly BookingHistoryService $historyService,
        private readonly BookingNotificationService $notificationService,
    ) {}

    /**
     * Create a temporary booking while atomically locking all selected slots.
     *
     * @param  array{
     *     slot_ids: array<int, int|string>,
     *     nama_pelanggan: string,
     *     no_telepon: string,
     *     email_pelanggan?: ?string,
     *     catatan?: ?string
     * }  $payload
     */
    public function createBooking(array $payload, ?User $petugas = null): Booking
    {
        $slotIds = collect($payload['slot_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->sort()
            ->values();

        if ($slotIds->isEmpty()) {
            throw new SlotUnavailableException('Pilih minimal satu slot waktu sebelum mengirim booking.');
        }

        $holdMinutes = max(5, (int) PengaturanSistem::getValue('batas_waktu_bayar_menit', config('payment.booking_hold_minutes', 15)));

        return DB::transaction(function () use ($slotIds, $payload, $petugas, $holdMinutes) {
            // Lock slots in deterministic ascending ID order to prevent deadlocks
            $slots = JadwalSlot::query()
                ->with('lapangan')
                ->whereIn('id_slot', $slotIds->all())
                ->orderBy('id_slot')
                ->lockForUpdate()
                ->get();

            if ($slots->count() !== $slotIds->count()) {
                throw new SlotUnavailableException('Sebagian slot yang dipilih tidak ditemukan.');
            }

            $unavailable = [];
            $now = now();

            foreach ($slots as $slot) {
                $lapangan = $slot->lapangan;
                $hasActiveDetail = DetailBooking::query()
                    ->where('id_slot', $slot->id_slot)
                    ->whereHas('booking', function ($query) {
                        $query->whereIn('status_booking', [
                            Booking::STATUS_SEMENTARA,
                            Booking::STATUS_MENUNGGU_KONFIRMASI,
                            Booking::STATUS_TERKONFIRMASI,
                        ]);
                    })
                    ->exists();

                $isPast = $slot->startDateTime()->lte($now);

                if (! $lapangan || $lapangan->status !== Lapangan::STATUS_AKTIF || ! $slot->isAvailable() || $hasActiveDetail || $isPast) {
                    $unavailable[] = $slot->formattedRange();
                }
            }

            if ($unavailable !== []) {
                throw new SlotUnavailableException(
                    'Slot berikut sudah tidak tersedia atau telah melewati waktu main: '.implode(', ', $unavailable).'. Silakan pilih waktu lain.',
                    $unavailable
                );
            }

            $totalHarga = $slots->sum(fn (JadwalSlot $slot) => (float) $slot->harga_slot);
            $kodeBooking = $this->generateUniqueBookingCode();

            $booking = Booking::query()->create([
                'kode_booking' => $kodeBooking,
                'id_petugas' => $petugas?->id_user,
                'nama_pelanggan' => trim($payload['nama_pelanggan']),
                'no_telepon' => trim($payload['no_telepon']),
                'email_pelanggan' => ! empty($payload['email_pelanggan']) ? trim($payload['email_pelanggan']) : null,
                'catatan' => ! empty($payload['catatan']) ? trim($payload['catatan']) : null,
                'total_harga' => $totalHarga,
                'status_booking' => Booking::STATUS_SEMENTARA,
                'batas_waktu_bayar' => $now->copy()->addMinutes($holdMinutes),
            ]);

            foreach ($slots as $slot) {
                DetailBooking::query()->create([
                    'id_booking' => $booking->id_booking,
                    'id_slot' => $slot->id_slot,
                    'harga_slot' => $slot->harga_slot,
                ]);

                $slot->update([
                    'status_slot' => JadwalSlot::STATUS_DITAHAN,
                ]);
            }

            $this->historyService->record(
                $booking,
                null,
                Booking::STATUS_SEMENTARA,
                'Booking sementara dibuat dan slot ditahan hingga '.$booking->batas_waktu_bayar->format('d M Y H:i').' WIB',
                $petugas
            );

            $this->notificationService->notify(
                $booking,
                'booking_dibuat',
                'Booking Sementara Berhasil Dibuat',
                "Booking {$booking->kode_booking} untuk {$slots->count()} slot (Rp ".number_format((float) $booking->total_harga, 0, ',', '.').") berhasil dibuat. Selesaikan pembayaran sebelum ".$booking->batas_waktu_bayar->format('d M Y H:i').' WIB.'
            );

            return $booking->load(['details.slot.lapangan', 'pembayarans', 'riwayatStatuses', 'notifikasis']);
        });
    }

    /**
     * Generate an unpredictable unique booking code (never sequential).
     */
    public function generateUniqueBookingCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $year = now()->format('Y');

        do {
            $suffix = '';
            for ($i = 0; $i < 6; $i++) {
                $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $code = "BK-{$year}-{$suffix}";
        } while (Booking::query()->where('kode_booking', $code)->exists());

        return $code;
    }

    /**
     * Normalize Indonesian phone numbers for verification comparison.
     */
    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($digits, '62')) {
            return '0'.substr($digits, 2);
        }

        return $digits;
    }

    /**
     * Verify customer ownership via booking code + phone number.
     */
    public function findVerifiedForCustomer(string $kodeBooking, string $phone): ?Booking
    {
        $booking = Booking::query()
            ->with(['details.slot.lapangan', 'pembayarans', 'pembatalanRefund', 'riwayatStatuses', 'notifikasis'])
            ->where('kode_booking', strtoupper(trim($kodeBooking)))
            ->first();

        if (! $booking) {
            return null;
        }

        if (self::normalizePhone($booking->no_telepon) !== self::normalizePhone($phone)) {
            return null;
        }

        return $booking;
    }
}
