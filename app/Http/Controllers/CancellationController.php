<?php

namespace App\Http\Controllers;

use App\Services\CancellationRefundService;
use Illuminate\Http\Request;

class CancellationController extends Controller
{
    public function __construct(
        private readonly CancellationRefundService $cancellationService,
    ) {}

    public function create(Request $request, string $kodeBooking)
    {
        $booking = BookingController::resolveAuthorizedCustomerBooking($request, $kodeBooking);
        if (! $booking) {
            return redirect()->route('booking.status', ['kode_booking' => strtoupper($kodeBooking)])
                ->with('error', 'Verifikasi kepemilikan booking terlebih dahulu sebelum mengajukan pembatalan.');
        }

        if ($booking->pembatalanRefund) {
            return redirect()->route('booking.show', $booking->kode_booking)
                ->with('info', 'Pengajuan pembatalan untuk booking ini sudah tercatat.');
        }

        $policy = $this->cancellationService->evaluatePolicy($booking);

        return view('customer.booking-cancel', [
            'booking' => $booking,
            'policy' => $policy,
        ]);
    }

    public function store(Request $request, string $kodeBooking)
    {
        $booking = BookingController::resolveAuthorizedCustomerBooking($request, $kodeBooking);
        if (! $booking) {
            abort(403);
        }

        $validated = $request->validate([
            'alasan_utama' => ['required', 'string', 'max:150'],
            'keterangan_tambahan' => ['nullable', 'string', 'max:500'],
            'konfirmasi_kebijakan' => ['accepted'],
        ], [
            'alasan_utama.required' => 'Pilih alasan utama pembatalan.',
            'konfirmasi_kebijakan.accepted' => 'Centang persetujuan peninjauan kebijakan pengelola.',
        ]);

        $reason = $validated['alasan_utama'];
        if (! empty($validated['keterangan_tambahan'])) {
            $reason .= ' — '.$validated['keterangan_tambahan'];
        }

        try {
            $this->cancellationService->submitRequest($booking, $reason);
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('booking.show', $booking->kode_booking)
            ->with('success', 'Pengajuan pembatalan berhasil dikirim dan diteruskan ke petugas untuk diverifikasi.');
    }
}
