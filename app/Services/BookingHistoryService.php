<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\RiwayatStatusBooking;
use App\Models\User;

class BookingHistoryService
{
    /**
     * Record a booking status transition in the audit history table.
     */
    public function record(
        Booking $booking,
        ?string $previousStatus,
        string $newStatus,
        ?string $note = null,
        ?User $actor = null
    ): RiwayatStatusBooking {
        return RiwayatStatusBooking::query()->create([
            'id_booking' => $booking->id_booking,
            'diubah_oleh' => $actor?->id_user,
            'status_sebelum' => $previousStatus,
            'status_sesudah' => $newStatus,
            'catatan' => $note,
            'waktu_perubahan' => now(),
        ]);
    }
}
