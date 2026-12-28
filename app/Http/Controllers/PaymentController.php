<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Pembayaran;
use App\Models\PengaturanSistem;
use App\Services\Payment\PaymentGatewayManager;
use App\Services\Payment\PaymentService;
use App\Services\Payment\SandboxGatewayAdapter;
use App\Services\Payment\WebhookService;
use App\Support\QrSvgGenerator;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService,
        private readonly PaymentGatewayManager $gatewayManager,
        private readonly WebhookService $webhookService,
    ) {}

    public function select(Request $request, string $kodeBooking)
    {
        $booking = BookingController::resolveAuthorizedCustomerBooking($request, $kodeBooking);
        if (! $booking) {
            return redirect()->route('booking.status', ['kode_booking' => strtoupper($kodeBooking)])
                ->with('error', 'Verifikasi kepemilikan booking terlebih dahulu sebelum melanjutkan pembayaran.');
        }

        $dpPercent = (int) PengaturanSistem::getValue('persentase_dp', config('payment.dp_percent', 50));
        $remaining = $booking->remainingAmount();
        $hasPaid = $booking->totalPaid() > 0;

        return view('payment.select', [
            'booking' => $booking,
            'dpPercent' => $dpPercent,
            'remaining' => $remaining,
            'dpAmount' => round((float) $booking->total_harga * ($dpPercent / 100), 2),
            'hasPaid' => $hasPaid,
            'activePending' => $booking->pembayarans->firstWhere('status_pembayaran', Pembayaran::STATUS_MENUNGGU),
        ]);
    }

    public function initiate(Request $request, string $kodeBooking)
    {
        $booking = BookingController::resolveAuthorizedCustomerBooking($request, $kodeBooking);
        if (! $booking) {
            abort(403, 'Akses pembayaran tidak terverifikasi.');
        }

        $validated = $request->validate([
            'kanal_pembayaran' => ['required', 'in:qris,bca_va,bni_va,bri_va,mandiri_va,transfer_manual,tunai'],
            'jenis_pembayaran' => ['nullable', 'in:penuh,dp,pelunasan'],
        ]);

        $kanal = $validated['kanal_pembayaran'];
        $metode = match ($kanal) {
            'transfer_manual' => Pembayaran::METODE_MANUAL,
            'tunai' => Pembayaran::METODE_TUNAI,
            default => Pembayaran::METODE_GATEWAY,
        };

        try {
            $pembayaran = $this->paymentService->initiatePayment(
                $booking,
                $metode,
                $kanal,
                $validated['jenis_pembayaran'] ?? Pembayaran::JENIS_PENUH
            );
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('payment.instruction', [$booking->kode_booking, $pembayaran->id_pembayaran]);
    }

    public function instruction(Request $request, string $kodeBooking, Pembayaran $pembayaran)
    {
        $booking = BookingController::resolveAuthorizedCustomerBooking($request, $kodeBooking);
        if (! $booking || $pembayaran->id_booking !== $booking->id_booking) {
            abort(403, 'Akses transaksi pembayaran tidak sah.');
        }

        $pembayaran->refresh();
        $booking->refresh()->load(['details.slot.lapangan', 'pembayarans', 'pembatalanRefund']);

        $qrDataUri = null;
        $instruksi = $pembayaran->instruksi_bayar ?? [];
        if ($pembayaran->kanal_pembayaran === 'qris') {
            $qrDataUri = ! empty($instruksi['qr_url'])
                ? $instruksi['qr_url']
                : QrSvgGenerator::toSvgDataUri((string) ($instruksi['qr_string'] ?? $pembayaran->id_transaksi_eksternal));
        }

        return view('payment.instruction', [
            'booking' => $booking,
            'pembayaran' => $pembayaran,
            'instruksi' => $instruksi,
            'qrDataUri' => $qrDataUri,
            'isSandbox' => config('payment.driver', 'sandbox') === 'sandbox',
        ]);
    }

    public function uploadProof(Request $request, string $kodeBooking, Pembayaran $pembayaran)
    {
        $booking = BookingController::resolveAuthorizedCustomerBooking($request, $kodeBooking);
        if (! $booking || $pembayaran->id_booking !== $booking->id_booking) {
            abort(403, 'Akses transaksi pembayaran tidak sah.');
        }

        $validated = $request->validate([
            'bukti_bayar' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
            'catatan_transfer' => ['nullable', 'string', 'max:255'],
        ], [
            'bukti_bayar.required' => 'File bukti transfer wajib diunggah.',
            'bukti_bayar.mimes' => 'Format bukti harus JPG, JPEG, PNG, WEBP, atau PDF.',
            'bukti_bayar.max' => 'Ukuran file maksimal 4 MB.',
        ]);

        try {
            $this->paymentService->uploadManualProof(
                $pembayaran,
                $request->file('bukti_bayar'),
                $validated['catatan_transfer'] ?? null
            );
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('payment.instruction', [$booking->kode_booking, $pembayaran->id_pembayaran])
            ->with('success', 'Bukti transfer berhasil diunggah dan sedang menunggu verifikasi manual oleh petugas.');
    }

    public function checkStatus(Request $request, string $kodeBooking, Pembayaran $pembayaran)
    {
        $booking = BookingController::resolveAuthorizedCustomerBooking($request, $kodeBooking);
        if (! $booking || $pembayaran->id_booking !== $booking->id_booking) {
            abort(403);
        }

        if ($pembayaran->isGateway() && $pembayaran->status_pembayaran === Pembayaran::STATUS_MENUNGGU) {
            try {
                $statusInfo = $this->gatewayManager->driver()->checkStatus($pembayaran->id_transaksi_eksternal);
                if (in_array($statusInfo['status'], ['SUCCESS', 'FAILED', 'EXPIRED'], true)) {
                    \Illuminate\Support\Facades\DB::transaction(function () use ($pembayaran, $statusInfo) {
                        $this->webhookService->applyGatewayStatus(
                            $pembayaran,
                            $statusInfo['status'],
                            $statusInfo['referensi_penyedia'] ?? null
                        );
                    });
                }
            } catch (\Throwable) {
                // Ignore transient query failure on manual refresh
            }
        }

        $pembayaran->refresh();

        if ($request->expectsJson()) {
            return response()->json([
                'status_pembayaran' => $pembayaran->status_pembayaran,
                'status_booking' => $pembayaran->booking->status_booking,
                'is_anomali' => $pembayaran->is_anomali_late_payment,
            ]);
        }

        return redirect()->route('payment.instruction', [$booking->kode_booking, $pembayaran->id_pembayaran])
            ->with('info', 'Status transaksi terkini: '.$pembayaran->status_pembayaran);
    }

    /**
     * Sandbox-only webhook trigger that executes the exact signed webhook pipeline.
     */
    public function simulateSandboxCallback(Request $request, string $kodeBooking, Pembayaran $pembayaran)
    {
        abort_unless(config('payment.driver', 'sandbox') === 'sandbox', 403);

        $booking = BookingController::resolveAuthorizedCustomerBooking($request, $kodeBooking);
        if (! $booking || $pembayaran->id_booking !== $booking->id_booking || ! $pembayaran->isGateway()) {
            abort(403);
        }

        $status = strtoupper((string) $request->input('status', 'SUCCESS'));
        if (! in_array($status, ['SUCCESS', 'PENDING', 'FAILED', 'EXPIRED'], true)) {
            $status = 'SUCCESS';
        }

        /** @var SandboxGatewayAdapter $sandbox */
        $sandbox = app(SandboxGatewayAdapter::class);
        $signed = $sandbox->buildSignedWebhook($pembayaran, $status);
        $result = $this->webhookService->handle($signed['payload'], $signed['headers'], 'sandbox');

        $message = $result['body']['message'] ?? 'Callback sandbox diproses.';

        return redirect()->route('payment.instruction', [$booking->kode_booking, $pembayaran->id_pembayaran])
            ->with($result['http_status'] === 200 ? 'success' : 'error', $message);
    }
}
