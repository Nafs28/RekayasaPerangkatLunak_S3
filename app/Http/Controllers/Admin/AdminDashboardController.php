<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\PembatalanRefund;
use App\Models\Pembayaran;
use App\Services\ReportService;
use Illuminate\Support\Facades\View;

class AdminDashboardController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
    ) {}

    public static function shareSidebarBadges(): void
    {
        View::share('adminPendingPayments', Pembayaran::query()
            ->whereIn('metode_pembayaran', [Pembayaran::METODE_MANUAL, Pembayaran::METODE_TUNAI])
            ->where('status_pembayaran', Pembayaran::STATUS_MENUNGGU)
            ->count());

        View::share('adminPendingCancellations', PembatalanRefund::query()
            ->where('status_persetujuan', PembatalanRefund::PERSETUJUAN_MENUNGGU)
            ->count());
    }

    public function index()
    {
        self::shareSidebarBadges();
        $report = $this->reportService->buildReport();

        $channelBreakdown = [
            'gateway' => Pembayaran::query()->where('metode_pembayaran', Pembayaran::METODE_GATEWAY)->count(),
            'manual' => Pembayaran::query()->where('metode_pembayaran', Pembayaran::METODE_MANUAL)->count(),
            'tunai' => Pembayaran::query()->where('metode_pembayaran', Pembayaran::METODE_TUNAI)->count(),
            'pending_manual' => Pembayaran::query()
                ->whereIn('metode_pembayaran', [Pembayaran::METODE_MANUAL, Pembayaran::METODE_TUNAI])
                ->where('status_pembayaran', Pembayaran::STATUS_MENUNGGU)
                ->count(),
        ];

        $recentBookings = Booking::query()
            ->with(['details.slot.lapangan', 'latestPembayaran'])
            ->latest('id_booking')
            ->limit(6)
            ->get();

        return view('admin.dashboard', [
            'report' => $report,
            'channelBreakdown' => $channelBreakdown,
            'recentBookings' => $recentBookings,
        ]);
    }
}
