<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\PembatalanRefund;
use App\Models\Pembayaran;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;

class ReportService
{
    /**
     * Build live operational and reconciliation report metrics from actual database records.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildReport(array $filters = []): array
    {
        $dateFrom = ! empty($filters['date_from']) ? Carbon::parse($filters['date_from'])->startOfDay() : null;
        $dateTo = ! empty($filters['date_to']) ? Carbon::parse($filters['date_to'])->endOfDay() : null;
        $lapanganId = ! empty($filters['id_lapangan']) ? (int) $filters['id_lapangan'] : null;
        $metode = ! empty($filters['metode_pembayaran']) ? (string) $filters['metode_pembayaran'] : null;
        $statusFilter = ! empty($filters['status']) ? (string) $filters['status'] : null;
        $search = ! empty($filters['search']) ? trim((string) $filters['search']) : null;

        $bookingQuery = Booking::query()
            ->with(['details.slot.lapangan', 'latestPembayaran', 'pembatalanRefund'])
            ->when($dateFrom, fn (Builder $q) => $q->where('created_at', '>=', $dateFrom))
            ->when($dateTo, fn (Builder $q) => $q->where('created_at', '<=', $dateTo))
            ->when($lapanganId, function (Builder $q) use ($lapanganId) {
                $q->whereHas('details.slot', fn (Builder $sq) => $sq->where('id_lapangan', $lapanganId));
            })
            ->when($metode, function (Builder $q) use ($metode) {
                $q->whereHas('pembayarans', fn (Builder $pq) => $pq->where('metode_pembayaran', $metode));
            })
            ->when($statusFilter, fn (Builder $q) => $q->where('status_booking', $statusFilter))
            ->when($search, function (Builder $q) use ($search) {
                $q->where(function (Builder $sub) use ($search) {
                    $sub->where('kode_booking', 'like', "%{$search}%")
                        ->orWhere('nama_pelanggan', 'like', "%{$search}%")
                        ->orWhere('no_telepon', 'like', "%{$search}%");
                });
            });

        $bookings = (clone $bookingQuery)->latest('id_booking')->get();

        $paymentQuery = Pembayaran::query()
            ->with(['booking.details.slot.lapangan', 'petugasKonfirmasi', 'webhookLogs'])
            ->when($dateFrom, fn (Builder $q) => $q->where('created_at', '>=', $dateFrom))
            ->when($dateTo, fn (Builder $q) => $q->where('created_at', '<=', $dateTo))
            ->when($lapanganId, function (Builder $q) use ($lapanganId) {
                $q->whereHas('booking.details.slot', fn (Builder $sq) => $sq->where('id_lapangan', $lapanganId));
            })
            ->when($metode, fn (Builder $q) => $q->where('metode_pembayaran', $metode))
            ->when($search, function (Builder $q) use ($search) {
                $q->where(function (Builder $sub) use ($search) {
                    $sub->where('id_transaksi_eksternal', 'like', "%{$search}%")
                        ->orWhereHas('booking', fn (Builder $bq) => $bq
                            ->where('kode_booking', 'like', "%{$search}%")
                            ->orWhere('nama_pelanggan', 'like', "%{$search}%"));
                });
            });

        $payments = (clone $paymentQuery)->latest('id_pembayaran')->get();

        $refundQuery = PembatalanRefund::query()
            ->with(['booking', 'pembayaran', 'pemroses'])
            ->when($dateFrom, fn (Builder $q) => $q->where('created_at', '>=', $dateFrom))
            ->when($dateTo, fn (Builder $q) => $q->where('created_at', '<=', $dateTo))
            ->when($lapanganId, function (Builder $q) use ($lapanganId) {
                $q->whereHas('booking.details.slot', fn (Builder $sq) => $sq->where('id_lapangan', $lapanganId));
            });

        $refunds = (clone $refundQuery)->latest('id_refund')->get();

        // Real-data booking metrics
        $bookingSummary = [
            'total' => $bookings->count(),
            'terkonfirmasi' => $bookings->where('status_booking', Booking::STATUS_TERKONFIRMASI)->count(),
            'pending' => $bookings->whereIn('status_booking', [Booking::STATUS_SEMENTARA, Booking::STATUS_MENUNGGU_KONFIRMASI])->count(),
            'expired' => $bookings->where('status_booking', Booking::STATUS_EXPIRED)->count(),
            'dibatalkan' => $bookings->where('status_booking', Booking::STATUS_DIBATALKAN)->count(),
            'gagal' => $payments->whereIn('status_pembayaran', [Pembayaran::STATUS_GAGAL, Pembayaran::STATUS_DITOLAK])->pluck('id_booking')->unique()->count(),
        ];

        // Real-data payment metrics
        $totalLunas = (float) $payments->where('status_pembayaran', Pembayaran::STATUS_LUNAS)->sum('nominal');
        $totalRefundedNominal = (float) $refunds->where('status_refund', PembatalanRefund::REFUND_BERHASIL)->sum('nominal_refund');

        $paymentSummary = [
            'total_transaksi' => $payments->count(),
            'online' => $payments->where('metode_pembayaran', Pembayaran::METODE_GATEWAY)->count(),
            'manual' => $payments->whereIn('metode_pembayaran', [Pembayaran::METODE_MANUAL, Pembayaran::METODE_TUNAI])->count(),
            'berhasil' => $payments->where('status_pembayaran', Pembayaran::STATUS_LUNAS)->count(),
            'menunggu' => $payments->where('status_pembayaran', Pembayaran::STATUS_MENUNGGU)->count(),
            'gagal' => $payments->whereIn('status_pembayaran', [Pembayaran::STATUS_GAGAL, Pembayaran::STATUS_DITOLAK])->count(),
            'kedaluwarsa' => $payments->where('status_pembayaran', Pembayaran::STATUS_KEDALUWARSA)->count(),
            'nominal_lunas' => $totalLunas,
            'pendapatan_bersih' => max(0.0, $totalLunas - $totalRefundedNominal),
        ];

        // Real-data refund metrics
        $refundSummary = [
            'total' => $refunds->count(),
            'berhasil' => $refunds->where('status_refund', PembatalanRefund::REFUND_BERHASIL)->count(),
            'pending' => $refunds->whereIn('status_refund', [
                PembatalanRefund::REFUND_MENUNGGU,
                PembatalanRefund::REFUND_DISETUJUI,
                PembatalanRefund::REFUND_DIPROSES,
            ])->count(),
            'ditolak' => $refunds->where('status_refund', PembatalanRefund::REFUND_DITOLAK)->count(),
            'gagal' => $refunds->where('status_refund', PembatalanRefund::REFUND_GAGAL)->count(),
            'nominal_berhasil' => $totalRefundedNominal,
            'anomali_late_payment' => $payments->where('is_anomali_late_payment', true)->count(),
        ];

        // Real 7-day trend for chart
        $trendStart = ($dateFrom ? $dateFrom->copy() : now()->subDays(6))->startOfDay();
        $trendEnd = ($dateTo ? $dateTo->copy() : now())->startOfDay();
        if ($trendStart->diffInDays($trendEnd) > 13) {
            $trendStart = $trendEnd->copy()->subDays(6);
        }

        $dailyTrend = [];
        foreach (CarbonPeriod::create($trendStart, $trendEnd) as $day) {
            $dayStr = $day->format('Y-m-d');
            $dayCount = $bookings->filter(fn (Booking $b) => $b->created_at?->format('Y-m-d') === $dayStr)->count();
            $dailyTrend[] = [
                'label' => $day->locale('id')->isoFormat('ddd'),
                'date' => $day->format('d M'),
                'count' => $dayCount,
            ];
        }

        // Reconciliation rows
        $reconciliation = $payments->map(function (Pembayaran $payment) {
            $booking = $payment->booking;
            $validWebhooks = $payment->webhookLogs->where('signature_valid', true)->count();

            $reconStatus = 'MENUNGGU';
            if ($payment->is_anomali_late_payment) {
                $reconStatus = 'ANOMALI_LATE_PAYMENT';
            } elseif ($payment->status_pembayaran === Pembayaran::STATUS_LUNAS) {
                $reconStatus = ($payment->metode_pembayaran !== Pembayaran::METODE_GATEWAY || $validWebhooks > 0 || $payment->referensi_penyedia)
                    ? 'COCOK'
                    : 'PERLU_CEK';
            } elseif ($payment->status_pembayaran === Pembayaran::STATUS_REFUND) {
                $reconStatus = 'TEREFUND';
            } elseif (in_array($payment->status_pembayaran, [Pembayaran::STATUS_GAGAL, Pembayaran::STATUS_DITOLAK, Pembayaran::STATUS_KEDALUWARSA], true)) {
                $reconStatus = 'NON_SETTLED';
            }

            return [
                'pembayaran' => $payment,
                'booking' => $booking,
                'valid_webhook_count' => $validWebhooks,
                'recon_status' => $reconStatus,
            ];
        });

        return [
            'bookings' => $bookings,
            'payments' => $payments,
            'refunds' => $refunds,
            'booking_summary' => $bookingSummary,
            'payment_summary' => $paymentSummary,
            'refund_summary' => $refundSummary,
            'daily_trend' => $dailyTrend,
            'reconciliation' => $reconciliation,
        ];
    }
}
