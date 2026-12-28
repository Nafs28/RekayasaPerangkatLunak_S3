<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\NotifikasiBooking;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class BookingNotificationService
{
    /**
     * Persist an in-app notification and optionally dispatch email notification.
     */
    public function notify(Booking $booking, string $eventType, string $title, string $message): NotifikasiBooking
    {
        $record = NotifikasiBooking::query()->create([
            'id_booking' => $booking->id_booking,
            'kanal' => 'in_app',
            'tujuan' => $booking->no_telepon,
            'jenis_event' => $eventType,
            'judul' => $title,
            'pesan' => $message,
            'status_kirim' => 'terkirim',
            'dikirim_pada' => now(),
        ]);

        if (! empty($booking->email_pelanggan)) {
            $emailStatus = 'dicatat';

            try {
                Mail::raw($message."\n\nKode Booking: ".$booking->kode_booking, function ($mail) use ($booking, $title) {
                    $mail->to($booking->email_pelanggan, $booking->nama_pelanggan)
                        ->subject("[BLP FUTSAL] {$title} ({$booking->kode_booking})");
                });
                $emailStatus = 'terkirim';
            } catch (\Throwable $e) {
                Log::warning('Email notification failed', [
                    'booking' => $booking->kode_booking,
                    'error' => $e->getMessage(),
                ]);
                $emailStatus = 'gagal';
            }

            NotifikasiBooking::query()->create([
                'id_booking' => $booking->id_booking,
                'kanal' => 'email',
                'tujuan' => $booking->email_pelanggan,
                'jenis_event' => $eventType,
                'judul' => $title,
                'pesan' => $message,
                'status_kirim' => $emailStatus,
                'dikirim_pada' => now(),
            ]);
        }

        return $record;
    }
}
