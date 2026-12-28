<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\BookingHistoryService;
use App\Services\CancellationRefundService;
use Illuminate\Http\Request;

class BookingManagementController extends Controller
{
    public function __construct(
        private readonly BookingHistoryService $historyService,
        private readonly CancellationRefundService $cancellationService,
    ) {}

    public function index(Request $request)
    {
        AdminDashboardController::shareSidebarBadges();

        $search = trim((string) $request->query('search', ''));
        $tanggal = trim((string) $request->query('tanggal', ''));
        $status = trim((string) $request->query('status', ''));

        $bookings = Booking::query()
            ->with(['details.slot.lapangan', 'latestPembayaran', 'pembatalanRefund'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('kode_booking', 'like', "%{$search}%")
                        ->orWhere('nama_pelanggan', 'like', "%{$search}%")
                        ->orWhere('no_telepon', 'like', "%{$search}%");
                });
            })
            ->when($tanggal !== '', function ($q) use ($tanggal) {
                $q->whereHas('details.slot', fn ($sq) => $sq->whereDate('tanggal', $tanggal));
            })
            ->when($status !== '', fn ($q) => $q->where('status_booking', $status))
            ->latest('id_booking')
            ->paginate(15)
            ->withQueryString();

        return view('admin.bookings', [
            'bookings' => $bookings,
            'search' => $search,
            'tanggal' => $tanggal,
            'status' => $status,
        ]);
    }

    public function show(Booking $booking)
    {
        AdminDashboardController::shareSidebarBadges();
        $booking->load(['details.slot.lapangan', 'pembayarans.petugasKonfirmasi', 'pembatalanRefund.pemroses', 'riwayatStatuses.actor', 'notifikasis']);

        return view('admin.booking-detail', [
            'booking' => $booking,
        ]);
    }

    public function update(Request $request, Booking $booking)
    {
        $validated = $request->validate([
            'nama_pelanggan' => ['required', 'string', 'max:100'],
            'no_telepon' => ['required', 'string', 'max:20'],
            'email_pelanggan' => ['nullable', 'email', 'max:120'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $booking->update($validated);
        $this->historyService->record(
            $booking,
            $booking->status_booking,
            $booking->status_booking,
            'Data pemesan diperbarui oleh petugas '.$request->user()->nama_lengkap,
            $request->user()
        );

        return back()->with('success', "Informasi booking {$booking->kode_booking} berhasil diperbarui.");
    }

    public function cancelByAdmin(Request $request, Booking $booking)
    {
        $validated = $request->validate([
            'alasan_pembatalan' => ['required', 'string', 'max:300'],
        ]);

        try {
            $req = $booking->pembatalanRefund ?? $this->cancellationService->submitRequest($booking, $validated['alasan_pembatalan']);
            $this->cancellationService->approveAndProcessRefund($req, $request->user());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Booking {$booking->kode_booking} berhasil dibatalkan dan slot dilepaskan.");
    }
}
