<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PembatalanRefund;
use App\Models\PengaturanSistem;
use App\Services\CancellationRefundService;
use Illuminate\Http\Request;

class CancellationManagementController extends Controller
{
    public function __construct(
        private readonly CancellationRefundService $cancellationService,
    ) {}

    public function index(Request $request)
    {
        AdminDashboardController::shareSidebarBadges();

        $status = trim((string) $request->query('status', ''));

        $requests = PembatalanRefund::query()
            ->with(['booking.details.slot.lapangan', 'pembayaran', 'pemroses'])
            ->when($status !== '', fn ($q) => $q->where('status_persetujuan', $status))
            ->latest('id_refund')
            ->paginate(15)
            ->withQueryString();

        return view('admin.cancellations', [
            'requests' => $requests,
            'status' => $status,
            'cancelMinHours' => PengaturanSistem::getValue('batas_pembatalan_jam', 6),
            'refundPercent' => PengaturanSistem::getValue('persentase_refund', 100),
        ]);
    }

    public function approve(Request $request, PembatalanRefund $refundRequest)
    {
        $validated = $request->validate([
            'eligible_for_refund' => ['nullable', 'boolean'],
            'nominal_refund' => ['nullable', 'numeric', 'min:0'],
            'catatan_refund' => ['nullable', 'string', 'max:500'],
            'bukti_refund' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ]);

        try {
            $options = [
                'catatan_refund' => $validated['catatan_refund'] ?? null,
                'bukti_refund' => $request->file('bukti_refund'),
            ];
            if ($request->has('eligible_for_refund')) {
                $options['eligible_for_refund'] = $request->boolean('eligible_for_refund');
            }
            if (isset($validated['nominal_refund'])) {
                $options['nominal_refund'] = $validated['nominal_refund'];
            }

            $processed = $this->cancellationService->approveAndProcessRefund($refundRequest, $request->user(), $options);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Pembatalan {$processed->booking->kode_booking} disetujui (Status Refund: {$processed->status_refund}).");
    }

    public function reject(Request $request, PembatalanRefund $refundRequest)
    {
        $validated = $request->validate([
            'catatan_penolakan' => ['required', 'string', 'max:500'],
        ], [
            'catatan_penolakan.required' => 'Alasan penolakan pembatalan wajib diisi.',
        ]);

        try {
            $this->cancellationService->reject($refundRequest, $request->user(), $validated['catatan_penolakan']);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pengajuan pembatalan ditolak dan notifikasi telah dicatat.');
    }
}
