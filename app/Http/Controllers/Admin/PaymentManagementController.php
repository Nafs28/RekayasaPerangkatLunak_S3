<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogWebhookPembayaran;
use App\Models\Pembayaran;
use App\Services\Payment\PaymentService;
use App\Services\ReportService;
use Illuminate\Http\Request;

class PaymentManagementController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService,
        private readonly ReportService $reportService,
    ) {}

    public function index(Request $request)
    {
        AdminDashboardController::shareSidebarBadges();

        $metode = trim((string) $request->query('metode', ''));
        $status = trim((string) $request->query('status', ''));

        $payments = Pembayaran::query()
            ->with(['booking.details.slot.lapangan', 'petugasKonfirmasi'])
            ->when($metode !== '', fn ($q) => $q->where('metode_pembayaran', $metode))
            ->when($status !== '', fn ($q) => $q->where('status_pembayaran', $status))
            ->latest('id_pembayaran')
            ->paginate(15)
            ->withQueryString();

        $webhookLogs = LogWebhookPembayaran::query()
            ->with('pembayaran.booking')
            ->latest('id_log')
            ->limit(15)
            ->get();

        $report = $this->reportService->buildReport([
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
            'metode_pembayaran' => $metode ?: null,
        ]);

        return view('admin.payments', [
            'payments' => $payments,
            'webhookLogs' => $webhookLogs,
            'report' => $report,
            'metode' => $metode,
            'status' => $status,
        ]);
    }

    public function confirm(Request $request, Pembayaran $pembayaran)
    {
        $validated = $request->validate([
            'catatan_verifikasi' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->paymentService->confirmManualPayment(
                $pembayaran,
                $request->user(),
                $validated['catatan_verifikasi'] ?? null
            );
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Pembayaran {$pembayaran->id_transaksi_eksternal} berhasil dikonfirmasi LUNAS dan jadwal dikunci.");
    }

    public function reject(Request $request, Pembayaran $pembayaran)
    {
        $validated = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'max:255'],
        ], [
            'alasan_penolakan.required' => 'Alasan penolakan wajib diisi.',
        ]);

        try {
            $this->paymentService->rejectManualPayment(
                $pembayaran,
                $request->user(),
                $validated['alasan_penolakan']
            );
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Pembayaran {$pembayaran->id_transaksi_eksternal} ditolak dan tercatat di log audit.");
    }
}
