<?php

namespace App\Services\Payment;

use App\Models\Booking;
use App\Models\DetailBooking;
use App\Models\JadwalSlot;
use App\Models\Pembayaran;
use App\Models\PengaturanSistem;
use App\Models\User;
use App\Services\BookingHistoryService;
use App\Services\BookingNotificationService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class PaymentService
{
    public function __construct(
        private readonly PaymentGatewayManager $gatewayManager,
        private readonly BookingHistoryService $historyService,
        private readonly BookingNotificationService $notificationService,
    ) {}

    /**
     * Initiate an online gateway or manual/cash payment for a booking.
     */
    public function initiatePayment(
        Booking $booking,
        string $metodePembayaran,
        string $kanalPembayaran,
        string $jenisPembayaran = Pembayaran::JENIS_PENUH
    ): Pembayaran {
        return DB::transaction(function () use ($booking, $metodePembayaran, $kanalPembayaran, $jenisPembayaran) {
            /** @var Booking $lockedBooking */
            $lockedBooking = Booking::query()
                ->with(['details.slot', 'pembayarans'])
                ->where('id_booking', $booking->id_booking)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($lockedBooking->status_booking, [Booking::STATUS_DIBATALKAN, Booking::STATUS_EXPIRED], true)) {
                throw new RuntimeException('Booking sudah '.$lockedBooking->statusLabel().' dan tidak dapat dibayar.');
            }

            $remaining = $lockedBooking->remainingAmount();
            if ($remaining <= 0.01) {
                throw new RuntimeException('Booking ini sudah lunas sepenuhnya.');
            }

            if ($lockedBooking->status_booking === Booking::STATUS_SEMENTARA
                && $lockedBooking->batas_waktu_bayar
                && $lockedBooking->batas_waktu_bayar->isPast()) {
                throw new RuntimeException('Batas waktu pembayaran telah berakhir. Silakan buat booking baru.');
            }

            // Determine server-side amount (never accepted from client)
            $dpPercent = max(10, min(90, (int) PengaturanSistem::getValue('persentase_dp', config('payment.dp_percent', 50))));
            $hasPaidBefore = $lockedBooking->totalPaid() > 0;

            if ($hasPaidBefore) {
                $jenisPembayaran = Pembayaran::JENIS_PELUNASAN;
                $nominal = $remaining;
            } elseif ($jenisPembayaran === Pembayaran::JENIS_DP) {
                $nominal = round((float) $lockedBooking->total_harga * ($dpPercent / 100), 2);
            } else {
                $jenisPembayaran = Pembayaran::JENIS_PENUH;
                $nominal = $remaining;
            }

            // Reuse active MENUNGGU transaction if identical channel/method/amount and still valid (Sequence & Activity Rule)
            $activePending = $lockedBooking->pembayarans()
                ->where('status_pembayaran', Pembayaran::STATUS_MENUNGGU)
                ->where('metode_pembayaran', $metodePembayaran)
                ->where('kanal_pembayaran', $kanalPembayaran)
                ->where('jenis_pembayaran', $jenisPembayaran)
                ->first();

            if ($activePending && (! $activePending->expired_at || $activePending->expired_at->isFuture())) {
                return $activePending;
            }

            // Supersede older MENUNGGU transactions when switching channel/method
            $lockedBooking->pembayarans()
                ->where('status_pembayaran', Pembayaran::STATUS_MENUNGGU)
                ->update(['status_pembayaran' => Pembayaran::STATUS_GAGAL]);

            $externalId = 'TRX-BLP-'.now()->format('Ymd').'-'.strtoupper(Str::random(8));
            $expiredAt = $lockedBooking->batas_waktu_bayar?->copy()
                ?? now()->addMinutes((int) PengaturanSistem::getValue('batas_waktu_bayar_menit', 15));

            $pembayaran = Pembayaran::query()->create([
                'id_booking' => $lockedBooking->id_booking,
                'id_transaksi_eksternal' => $externalId,
                'jenis_pembayaran' => $jenisPembayaran,
                'metode_pembayaran' => $metodePembayaran,
                'kanal_pembayaran' => $kanalPembayaran,
                'nominal' => $nominal,
                'mata_uang' => config('payment.currency', 'IDR'),
                'status_pembayaran' => Pembayaran::STATUS_MENUNGGU,
                'expired_at' => $expiredAt,
            ]);

            if ($metodePembayaran === Pembayaran::METODE_GATEWAY) {
                $gatewayResponse = $this->gatewayManager->driver()->createTransaction($pembayaran, $lockedBooking);
                $pembayaran->update([
                    'referensi_penyedia' => $gatewayResponse['referensi_penyedia'],
                    'instruksi_bayar' => $gatewayResponse['instruksi_bayar'],
                    'expired_at' => $gatewayResponse['expired_at'],
                ]);
            } elseif ($metodePembayaran === Pembayaran::METODE_MANUAL) {
                $pembayaran->update([
                    'instruksi_bayar' => [
                        'provider' => 'manual_transfer',
                        'bank_name' => config('payment.manual_bank.bank_name'),
                        'account_number' => config('payment.manual_bank.account_number'),
                        'account_holder' => config('payment.manual_bank.account_holder'),
                    ],
                ]);
            } else {
                // Cash / Tunai at venue
                $pembayaran->update([
                    'instruksi_bayar' => [
                        'provider' => 'cash',
                        'location' => 'Meja Resepsionis BLP FUTSAL',
                        'note' => 'Tunjukkan kode booking '.$lockedBooking->kode_booking.' kepada petugas sebelum batas waktu berakhir.',
                    ],
                ]);
                if ($lockedBooking->status_booking === Booking::STATUS_SEMENTARA) {
                    $previous = $lockedBooking->status_booking;
                    $lockedBooking->update(['status_booking' => Booking::STATUS_MENUNGGU_KONFIRMASI]);
                    $this->historyService->record(
                        $lockedBooking,
                        $previous,
                        Booking::STATUS_MENUNGGU_KONFIRMASI,
                        'Pelanggan memilih pembayaran tunai di lokasi; menunggu konfirmasi petugas.'
                    );
                }
            }

            $this->notificationService->notify(
                $lockedBooking,
                'instruksi_pembayaran',
                'Instruksi Pembayaran Dibuat',
                "Tagihan {$pembayaran->channelLabel()} sebesar Rp ".number_format((float) $pembayaran->nominal, 0, ',', '.')." ({$pembayaran->id_transaksi_eksternal}) siap dibayar sebelum ".$expiredAt->format('d M Y H:i').' WIB.'
            );

            return $pembayaran->fresh();
        });
    }

    /**
     * Store customer's uploaded proof of manual transfer WITHOUT marking payment LUNAS.
     */
    public function uploadManualProof(Pembayaran $pembayaran, UploadedFile $file, ?string $note = null): Pembayaran
    {
        return DB::transaction(function () use ($pembayaran, $file, $note) {
            /** @var Pembayaran $locked */
            $locked = Pembayaran::query()
                ->with('booking')
                ->where('id_pembayaran', $pembayaran->id_pembayaran)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->isManualOrCash()) {
                throw new RuntimeException('Unggah bukti hanya berlaku untuk pembayaran manual.');
            }

            if (in_array($locked->status_pembayaran, [Pembayaran::STATUS_LUNAS, Pembayaran::STATUS_KEDALUWARSA, Pembayaran::STATUS_REFUND], true)) {
                throw new RuntimeException('Status pembayaran saat ini tidak mengizinkan unggah ulang bukti.');
            }

            $path = $file->store('bukti-bayar', 'public');

            $locked->update([
                'bukti_bayar_path' => $path,
                'status_pembayaran' => Pembayaran::STATUS_MENUNGGU,
                'catatan_verifikasi' => $note ?: 'Bukti transfer diunggah pelanggan; menunggu verifikasi petugas.',
            ]);

            $booking = $locked->booking;
            if ($booking && $booking->status_booking === Booking::STATUS_SEMENTARA) {
                $prev = $booking->status_booking;
                $booking->update(['status_booking' => Booking::STATUS_MENUNGGU_KONFIRMASI]);
                $this->historyService->record(
                    $booking,
                    $prev,
                    Booking::STATUS_MENUNGGU_KONFIRMASI,
                    'Bukti transfer manual diunggah pelanggan; menunggu verifikasi petugas.'
                );
            }

            return $locked->fresh();
        });
    }

    /**
     * Petugas confirms a manual/cash payment -> marks LUNAS, confirms booking, occupies slots.
     */
    public function confirmManualPayment(Pembayaran $pembayaran, User $petugas, ?string $note = null): Pembayaran
    {
        return DB::transaction(function () use ($pembayaran, $petugas, $note) {
            /** @var Pembayaran $lockedPayment */
            $lockedPayment = Pembayaran::query()
                ->where('id_pembayaran', $pembayaran->id_pembayaran)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPayment->metode_pembayaran === Pembayaran::METODE_GATEWAY) {
                throw new RuntimeException('Pembayaran gateway online hanya dikonfirmasi oleh callback terverifikasi.');
            }

            if ($lockedPayment->status_pembayaran === Pembayaran::STATUS_LUNAS) {
                throw new RuntimeException('Pembayaran ini sudah berstatus LUNAS.');
            }

            /** @var Booking $booking */
            $booking = Booking::query()
                ->with('details')
                ->where('id_booking', $lockedPayment->id_booking)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($booking->status_booking, [Booking::STATUS_DIBATALKAN, Booking::STATUS_EXPIRED], true)) {
                throw new RuntimeException('Booking sudah '.$booking->statusLabel().' dan tidak bisa dikonfirmasi.');
            }

            $slotIds = $booking->details->pluck('id_slot')->sort()->values()->all();
            $slots = JadwalSlot::query()
                ->whereIn('id_slot', $slotIds)
                ->orderBy('id_slot')
                ->lockForUpdate()
                ->get();

            foreach ($slots as $slot) {
                $occupiedByOther = DetailBooking::query()
                    ->where('id_slot', $slot->id_slot)
                    ->where('id_booking', '!=', $booking->id_booking)
                    ->whereHas('booking', fn ($q) => $q->whereIn('status_booking', [
                        Booking::STATUS_SEMENTARA,
                        Booking::STATUS_MENUNGGU_KONFIRMASI,
                        Booking::STATUS_TERKONFIRMASI,
                    ]))
                    ->exists();

                if ($occupiedByOther) {
                    throw new RuntimeException('Slot '.$slot->formattedRange().' sudah ditempati booking aktif lain.');
                }
            }

            $lockedPayment->update([
                'status_pembayaran' => Pembayaran::STATUS_LUNAS,
                'id_petugas_konfirmasi' => $petugas->id_user,
                'catatan_verifikasi' => $note ?: 'Pembayaran diverifikasi manual oleh '.$petugas->nama_lengkap,
                'waktu_bayar' => now(),
            ]);

            $prevStatus = $booking->status_booking;
            $booking->update([
                'status_booking' => Booking::STATUS_TERKONFIRMASI,
                'id_petugas' => $booking->id_petugas ?? $petugas->id_user,
            ]);

            foreach ($slots as $slot) {
                $slot->update(['status_slot' => JadwalSlot::STATUS_TERISI]);
            }

            $this->historyService->record(
                $booking,
                $prevStatus,
                Booking::STATUS_TERKONFIRMASI,
                'Pembayaran '.$lockedPayment->channelLabel().' dikonfirmasi oleh '.$petugas->nama_lengkap.($note ? " ({$note})" : ''),
                $petugas
            );

            $this->notificationService->notify(
                $booking,
                'pembayaran_berhasil',
                'Pembayaran Dikonfirmasi & Booking Aktif',
                "Pembayaran {$lockedPayment->id_transaksi_eksternal} sebesar Rp ".number_format((float) $lockedPayment->nominal, 0, ',', '.')." telah dikonfirmasi. Jadwal Anda siap digunakan."
            );

            return $lockedPayment->fresh();
        });
    }

    /**
     * Petugas rejects a manual/cash payment -> marks DITOLAK, logs audit trail, notifies customer.
     */
    public function rejectManualPayment(Pembayaran $pembayaran, User $petugas, string $reason): Pembayaran
    {
        return DB::transaction(function () use ($pembayaran, $petugas, $reason) {
            /** @var Pembayaran $lockedPayment */
            $lockedPayment = Pembayaran::query()
                ->where('id_pembayaran', $pembayaran->id_pembayaran)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPayment->metode_pembayaran === Pembayaran::METODE_GATEWAY) {
                throw new RuntimeException('Pembayaran gateway tidak dapat ditolak secara manual.');
            }

            if ($lockedPayment->status_pembayaran === Pembayaran::STATUS_LUNAS) {
                throw new RuntimeException('Pembayaran yang sudah LUNAS tidak dapat ditolak; gunakan alur pembatalan & refund.');
            }

            /** @var Booking $booking */
            $booking = Booking::query()
                ->where('id_booking', $lockedPayment->id_booking)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedPayment->update([
                'status_pembayaran' => Pembayaran::STATUS_DITOLAK,
                'id_petugas_konfirmasi' => $petugas->id_user,
                'catatan_verifikasi' => $reason,
            ]);

            $prevStatus = $booking->status_booking;
            $nextStatus = ($booking->batas_waktu_bayar && $booking->batas_waktu_bayar->isFuture())
                ? Booking::STATUS_SEMENTARA
                : $booking->status_booking;

            if ($prevStatus !== $nextStatus) {
                $booking->update(['status_booking' => $nextStatus]);
            }

            $this->historyService->record(
                $booking,
                $prevStatus,
                $nextStatus,
                "Pembayaran manual ditolak oleh {$petugas->nama_lengkap}: {$reason}",
                $petugas
            );

            $this->notificationService->notify(
                $booking,
                'pembayaran_gagal',
                'Verifikasi Pembayaran Manual Ditolak',
                "Pembayaran {$lockedPayment->id_transaksi_eksternal} ditolak: {$reason}. Silakan periksa kembali atau pilih metode pembayaran lain sebelum batas waktu berakhir."
            );

            return $lockedPayment->fresh();
        });
    }
}
