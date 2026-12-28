<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\PengaturanSistem;
use App\Models\RiwayatStatusBooking;
use App\Services\ExpirySchedulerService;
use Illuminate\Http\Request;

class HistoryController extends Controller
{
    public function index(Request $request)
    {
        AdminDashboardController::shareSidebarBadges();

        $search = trim((string) $request->query('search', ''));
        $tanggal = trim((string) $request->query('tanggal', ''));
        $status = trim((string) $request->query('status', ''));

        $bookings = Booking::query()
            ->with(['details.slot.lapangan', 'latestPembayaran', 'pembatalanRefund'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where('kode_booking', 'like', "%{$search}%")
                    ->orWhere('nama_pelanggan', 'like', "%{$search}%");
            })
            ->when($tanggal !== '', fn ($q) => $q->whereDate('created_at', $tanggal))
            ->when($status !== '', fn ($q) => $q->where('status_booking', $status))
            ->latest('id_booking')
            ->paginate(12)
            ->withQueryString();

        $recentLogs = RiwayatStatusBooking::query()
            ->with(['booking', 'actor'])
            ->orderByDesc('waktu_perubahan')
            ->orderByDesc('id_riwayat')
            ->limit(15)
            ->get();

        $policies = PengaturanSistem::query()->orderBy('kunci')->get()->keyBy('kunci');

        return view('admin.history', [
            'bookings' => $bookings,
            'recentLogs' => $recentLogs,
            'policies' => $policies,
            'search' => $search,
            'tanggal' => $tanggal,
            'status' => $status,
        ]);
    }

    public function runScheduler(ExpirySchedulerService $scheduler)
    {
        $stats = $scheduler->processExpiredBookings();

        return back()->with('success', sprintf(
            'Scheduler dijalankan: %d diperiksa, %d kedaluwarsa & slot dilepas, %d late-payment dikonfirmasi, %d tetap pending.',
            $stats['checked'],
            $stats['expired'],
            $stats['confirmed_late'],
            $stats['retained_pending']
        ));
    }

    public function updatePolicies(Request $request)
    {
        $validated = $request->validate([
            'batas_waktu_bayar_menit' => ['required', 'integer', 'min:5', 'max:1440'],
            'batas_pembatalan_jam' => ['required', 'integer', 'min:0', 'max:168'],
            'persentase_dp' => ['required', 'integer', 'min:10', 'max:90'],
            'persentase_refund' => ['required', 'integer', 'min:0', 'max:100'],
        ]);

        foreach ($validated as $kunci => $nilai) {
            PengaturanSistem::query()->updateOrCreate(
                ['kunci' => $kunci],
                ['nilai' => (string) $nilai]
            );
        }

        return back()->with('success', 'Kebijakan pengelola berhasil diperbarui.');
    }
}
