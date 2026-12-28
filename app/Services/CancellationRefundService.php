<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\DetailBooking;
use App\Models\JadwalSlot;
use App\Models\PembatalanRefund;
use App\Models\Pembayaran;
use App\Models\PengaturanSistem;
use App\Models\User;
use App\Services\Payment\PaymentGatewayManager;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CancellationRefundService
{
    public function __construct(
        private readonly PaymentGatewayManager $gatewayManager,
        private readonly BookingHistoryService $historyService,
        private readonly BookingNotificationService $notificationService,
    ) {}

    /**
     * Evaluate whether a booking satisfies the manager's configurable cancellation & refund policy.
     *
     * @return array{can_cancel: bool, eligible_for_refund: bool, policy_note: string, estimated_refund: float}
     */
    public function evaluatePolicy(Booking $booking): array
    {
        $booking->loadMissing(['details.slot', 'pembayarans']);

        $minHours = max(0, (int) PengaturanSistem::getValue('batas_pembatalan_jam', config('payment.cancel_min_hours', 6)));
        $refundPercent = max(0, min(100, (int) PengaturanSistem::getValue('persentase_refund', config('payment.refund_percent_eligible', 100))));

        $earliestSlot = $booking->details
            ->map(fn (DetailBooking $d) => $d->slot?->startDateTime())
            ->filter()
            ->sort()
            ->first();

        $totalPaid = $booking->totalPaid();
        $hoursRemaining = $earliestSlot ? now()->diffInHours($earliestSlot, false) : 0;

        if ($earliestSlot && $hoursRemaining < 0) {
            return [
                'can_cancel' => false,
                'eligible_for_refund' => false,
                'policy_note' => 'Jadwal main sudah berlangsung/terlewat sehingga tidak dapat dibatalkan.',
                'estimated_refund' => 0.0,
            ];
        }

        if ($totalPaid <= 0) {
            return [
                'can_cancel' => true,
                'eligible_for_refund' => false,
                'policy_note' => 'Booking belum dibayar lunas — pembatalan melepaskan slot tanpa pengembalian dana.',
                'estimated_refund' => 0.0,
            ];
        }

        $eligible = $hoursRemaining >= $minHours;
        $estimatedRefund = $eligible ? round($totalPaid * ($refundPercent / 100), 2) : 0.0;

        return [
            'can_cancel' => true,
            'eligible_for_refund' => $eligible,
            'policy_note' => $eligible
                ? "Memenuhi kebijakan pembatalan (>= {$minHours} jam sebelum jadwal): berhak refund {$refundPercent}% (Rp ".number_format($estimatedRefund, 0, ',', '.').').'
                : "Melewati batas waktu pembatalan (< {$minHours} jam sebelum jadwal): tidak memenuhi syarat refund otomatis sesuai kebijakan pengelola.",
            'estimated_refund' => $estimatedRefund,
        ];
    }

    /**
     * Customer submits a cancellation request via verified booking code.
     */
    public function submitRequest(Booking $booking, string $reason): PembatalanRefund
    {
        return DB::transaction(function () use ($booking, $reason) {
            /** @var Booking $lockedBooking */
            $lockedBooking = Booking::query()
                ->with(['details.slot', 'pembayarans', 'pembatalanRefund'])
                ->where('id_booking', $booking->id_booking)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedBooking->pembatalanRefund) {
                throw new RuntimeException('Pengajuan pembatalan untuk booking ini sudah pernah tercatat.');
            }

            if (in_array($lockedBooking->status_booking, [Booking::STATUS_DIBATALKAN, Booking::STATUS_EXPIRED], true)) {
                throw new RuntimeException('Booking sudah '.$lockedBooking->statusLabel().' dan tidak dapat dibatalkan lagi.');
            }

            $policy = $this->evaluatePolicy($lockedBooking);
            if (! $policy['can_cancel']) {
                throw new RuntimeException($policy['policy_note']);
            }

            /** @var Pembayaran|null $paidPayment */
            $paidPayment = $lockedBooking->pembayarans()
                ->where('status_pembayaran', Pembayaran::STATUS_LUNAS)
                ->first();

            $metodeRefund = PembatalanRefund::METODE_TANPA_REFUND;
            if ($paidPayment && $policy['eligible_for_refund']) {
                $metodeRefund = $paidPayment->metode_pembayaran === Pembayaran::METODE_GATEWAY
                    ? PembatalanRefund::METODE_GATEWAY
                    : PembatalanRefund::METODE_MANUAL;
            }

            $request = PembatalanRefund::query()->create([
                'id_booking' => $lockedBooking->id_booking,
                'id_pembayaran' => $paidPayment?->id_pembayaran,
                'alasan_pembatalan' => trim($reason),
                'status_persetujuan' => PembatalanRefund::PERSETUJUAN_MENUNGGU,
                'metode_refund' => $metodeRefund,
                'nominal_refund' => $policy['estimated_refund'],
                'status_refund' => PembatalanRefund::REFUND_MENUNGGU,
            ]);

            $this->historyService->record(
                $lockedBooking,
                $lockedBooking->status_booking,
                $lockedBooking->status_booking,
                'Pelanggan mengajukan pembatalan: '.trim($reason)
            );

            $this->notificationService->notify(
                $lockedBooking,
                'pengajuan_pembatalan',
                'Pengajuan Pembatalan Diterima',
                "Pengajuan pembatalan booking {$lockedBooking->kode_booking} telah dicatat dan diteruskan ke petugas untuk verifikasi."
            );

            return $request;
        });
    }

    /**
     * Petugas rejects a cancellation request.
     */
    public function reject(PembatalanRefund $refundRequest, User $petugas, string $rejectionReason): PembatalanRefund
    {
        return DB::transaction(function () use ($refundRequest, $petugas, $rejectionReason) {
            /** @var PembatalanRefund $locked */
            $locked = PembatalanRefund::query()
                ->with('booking')
                ->where('id_refund', $refundRequest->id_refund)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status_persetujuan !== PembatalanRefund::PERSETUJUAN_MENUNGGU) {
                throw new RuntimeException('Pengajuan pembatalan ini sudah diproses sebelumnya.');
            }

            $locked->update([
                'diproses_oleh' => $petugas->id_user,
                'status_persetujuan' => PembatalanRefund::PERSETUJUAN_DITOLAK,
                'catatan_penolakan' => trim($rejectionReason),
                'nominal_refund' => 0,
                'status_refund' => PembatalanRefund::REFUND_DITOLAK,
                'diproses_pada' => now(),
            ]);

            $booking = $locked->booking;
            $this->historyService->record(
                $booking,
                $booking->status_booking,
                $booking->status_booking,
                "Pengajuan pembatalan ditolak oleh {$petugas->nama_lengkap}: {$rejectionReason}",
                $petugas
            );

            $this->notificationService->notify(
                $booking,
                'pembatalan_ditolak',
                'Pengajuan Pembatalan Ditolak',
                "Mohon maaf, pengajuan pembatalan booking {$booking->kode_booking} ditolak: {$rejectionReason}"
            );

            return $locked->fresh();
        });
    }

    /**
     * Petugas approves cancellation, releases slots, and processes refund (Scenario A / B / C) without double-refund.
     *
     * @param  array{
     *     eligible_for_refund?: bool,
     *     nominal_refund?: float|int|string|null,
     *     catatan_refund?: ?string,
     *     bukti_refund?: ?UploadedFile
     * }  $options
     */
    public function approveAndProcessRefund(PembatalanRefund $refundRequest, User $petugas, array $options = []): PembatalanRefund
    {
        return DB::transaction(function () use ($refundRequest, $petugas, $options) {
            /** @var PembatalanRefund $locked */
            $locked = PembatalanRefund::query()
                ->where('id_refund', $refundRequest->id_refund)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status_persetujuan === PembatalanRefund::PERSETUJUAN_DITOLAK) {
                throw new RuntimeException('Pengajuan yang sudah ditolak tidak dapat disetujui.');
            }

            if ($locked->status_persetujuan === PembatalanRefund::PERSETUJUAN_DISETUJUI
                && in_array($locked->status_refund, [PembatalanRefund::REFUND_BERHASIL, PembatalanRefund::REFUND_DIPROSES], true)) {
                throw new RuntimeException('Pembatalan dan refund untuk booking ini sudah diproses (pencegahan refund ganda).');
            }

            /** @var Booking $booking */
            $booking = Booking::query()
                ->with(['details', 'pembayarans'])
                ->where('id_booking', $locked->id_booking)
                ->lockForUpdate()
                ->firstOrFail();

            $prevBookingStatus = $booking->status_booking;

            // Cancel booking and release held/occupied slots (only if not yet cancelled)
            if ($booking->status_booking !== Booking::STATUS_DIBATALKAN) {
                $booking->update(['status_booking' => Booking::STATUS_DIBATALKAN]);

                // Expire any pending payments
                Pembayaran::query()
                    ->where('id_booking', $booking->id_booking)
                    ->where('status_pembayaran', Pembayaran::STATUS_MENUNGGU)
                    ->update(['status_pembayaran' => Pembayaran::STATUS_KEDALUWARSA]);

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
            }

            /** @var Pembayaran|null $paidPayment */
            $paidPayment = $locked->id_pembayaran
                ? Pembayaran::query()->where('id_pembayaran', $locked->id_pembayaran)->lockForUpdate()->first()
                : $booking->pembayarans()->where('status_pembayaran', Pembayaran::STATUS_LUNAS)->lockForUpdate()->first();

            if ($paidPayment && $paidPayment->status_pembayaran === Pembayaran::STATUS_REFUND) {
                throw new RuntimeException('Pembayaran untuk booking ini sudah berstatus REFUND (pencegahan refund ganda).');
            }

            $totalPaid = $paidPayment && $paidPayment->status_pembayaran === Pembayaran::STATUS_LUNAS
                ? (float) $paidPayment->nominal
                : 0.0;

            $policy = $this->evaluatePolicy($booking);
            $eligible = array_key_exists('eligible_for_refund', $options)
                ? (bool) $options['eligible_for_refund']
                : $policy['eligible_for_refund'];

            // Scenario A: Booking Belum Dibayar OR Ineligible per policy -> Tanpa Refund
            if ($totalPaid <= 0 || ! $eligible) {
                $locked->update([
                    'id_pembayaran' => $paidPayment?->id_pembayaran,
                    'diproses_oleh' => $petugas->id_user,
                    'status_persetujuan' => PembatalanRefund::PERSETUJUAN_DISETUJUI,
                    'metode_refund' => PembatalanRefund::METODE_TANPA_REFUND,
                    'nominal_refund' => 0,
                    'status_refund' => PembatalanRefund::REFUND_BERHASIL,
                    'catatan_refund' => $options['catatan_refund'] ?? ($totalPaid <= 0 ? 'Booking belum dibayar; dibatalkan tanpa refund.' : 'Disetujui tanpa refund sesuai kebijakan pengelola.'),
                    'diproses_pada' => now(),
                ]);

                $this->historyService->record(
                    $booking,
                    $prevBookingStatus,
                    Booking::STATUS_DIBATALKAN,
                    "Pembatalan disetujui oleh {$petugas->nama_lengkap} (tanpa refund).",
                    $petugas
                );

                $this->notificationService->notify(
                    $booking,
                    'pembatalan_disetujui',
                    'Pembatalan Booking Disetujui',
                    "Booking {$booking->kode_booking} telah dibatalkan oleh petugas dan slot dilepaskan (tanpa pengembalian dana)."
                );

                return $locked->fresh();
            }

            $nominalRefund = isset($options['nominal_refund']) && is_numeric($options['nominal_refund'])
                ? min($totalPaid, max(0.0, (float) $options['nominal_refund']))
                : ($policy['estimated_refund'] > 0 ? min($totalPaid, $policy['estimated_refund']) : $totalPaid);

            // Scenario B: Online Payment Gateway Refund
            if ($paidPayment->metode_pembayaran === Pembayaran::METODE_GATEWAY) {
                $this->notificationService->notify(
                    $booking,
                    'refund_diproses',
                    'Permintaan Refund Online Dikirim',
                    "Permintaan pengembalian dana sebesar Rp ".number_format($nominalRefund, 0, ',', '.')." sedang diajukan ke Payment Gateway."
                );

                $gatewayResult = $this->gatewayManager->driver()->refund(
                    $paidPayment,
                    $nominalRefund,
                    $locked->alasan_pembatalan
                );

                $locked->update([
                    'id_pembayaran' => $paidPayment->id_pembayaran,
                    'diproses_oleh' => $petugas->id_user,
                    'status_persetujuan' => PembatalanRefund::PERSETUJUAN_DISETUJUI,
                    'metode_refund' => PembatalanRefund::METODE_GATEWAY,
                    'id_refund_penyedia' => $gatewayResult['refund_id'],
                    'nominal_refund' => $nominalRefund,
                    'status_refund' => $gatewayResult['status'],
                    'catatan_refund' => $gatewayResult['message'],
                    'diproses_pada' => now(),
                ]);

                if (in_array($gatewayResult['status'], [PembatalanRefund::REFUND_BERHASIL, PembatalanRefund::REFUND_DIPROSES], true)) {
                    $paidPayment->update(['status_pembayaran' => Pembayaran::STATUS_REFUND]);
                }

                $this->historyService->record(
                    $booking,
                    $prevBookingStatus,
                    Booking::STATUS_DIBATALKAN,
                    "Pembatalan disetujui {$petugas->nama_lengkap}; refund gateway status: {$gatewayResult['status']}.",
                    $petugas
                );

                $this->notificationService->notify(
                    $booking,
                    $gatewayResult['status'] === PembatalanRefund::REFUND_BERHASIL ? 'refund_berhasil' : ($gatewayResult['status'] === PembatalanRefund::REFUND_GAGAL ? 'refund_gagal' : 'refund_diproses'),
                    $gatewayResult['status'] === PembatalanRefund::REFUND_GAGAL ? 'Refund Online Gagal' : 'Status Refund Online',
                    "Booking {$booking->kode_booking} dibatalkan. Status refund Rp ".number_format($nominalRefund, 0, ',', '.').": {$gatewayResult['status']} ({$gatewayResult['message']})."
                );

                return $locked->fresh();
            }

            // Scenario C: Manual / Cash Refund processed by Petugas
            $buktiPath = $locked->bukti_refund_path;
            if (! empty($options['bukti_refund']) && $options['bukti_refund'] instanceof UploadedFile) {
                $buktiPath = $options['bukti_refund']->store('bukti-refund', 'public');
            }

            $locked->update([
                'id_pembayaran' => $paidPayment->id_pembayaran,
                'diproses_oleh' => $petugas->id_user,
                'status_persetujuan' => PembatalanRefund::PERSETUJUAN_DISETUJUI,
                'metode_refund' => PembatalanRefund::METODE_MANUAL,
                'nominal_refund' => $nominalRefund,
                'bukti_refund_path' => $buktiPath,
                'catatan_refund' => $options['catatan_refund'] ?? 'Refund manual/tunai diproses oleh '.$petugas->nama_lengkap,
                'status_refund' => PembatalanRefund::REFUND_BERHASIL,
                'diproses_pada' => now(),
            ]);

            $paidPayment->update(['status_pembayaran' => Pembayaran::STATUS_REFUND]);

            $this->historyService->record(
                $booking,
                $prevBookingStatus,
                Booking::STATUS_DIBATALKAN,
                "Pembatalan disetujui & refund manual Rp ".number_format($nominalRefund, 0, ',', '.')." dicatat oleh {$petugas->nama_lengkap}.",
                $petugas
            );

            $this->notificationService->notify(
                $booking,
                'refund_berhasil',
                'Pembatalan & Refund Manual Berhasil',
                "Booking {$booking->kode_booking} dibatalkan dan refund manual sebesar Rp ".number_format($nominalRefund, 0, ',', '.')." telah diselesaikan oleh {$petugas->nama_lengkap}."
            );

            return $locked->fresh();
        });
    }
}
