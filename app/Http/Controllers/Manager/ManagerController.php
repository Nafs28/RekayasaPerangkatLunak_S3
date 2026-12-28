<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Lapangan;
use App\Models\RiwayatStatusBooking;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ManagerController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
    ) {}

    public function overview()
    {
        $report = $this->reportService->buildReport();

        $recentActivity = RiwayatStatusBooking::query()
            ->with(['booking', 'actor'])
            ->orderByDesc('waktu_perubahan')
            ->orderByDesc('id_riwayat')
            ->limit(6)
            ->get();

        return view('manager.overview', [
            'report' => $report,
            'recentActivity' => $recentActivity,
        ]);
    }

    public function reports(Request $request)
    {
        $filters = $request->only(['search', 'date_from', 'date_to', 'id_lapangan', 'metode_pembayaran', 'status']);
        $report = $this->reportService->buildReport($filters);
        $lapangans = Lapangan::query()->orderBy('id_lapangan')->get();

        return view('manager.reports', [
            'report' => $report,
            'filters' => $filters,
            'lapangans' => $lapangans,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $filters = $request->only(['search', 'date_from', 'date_to', 'id_lapangan', 'metode_pembayaran', 'status']);
        $report = $this->reportService->buildReport($filters);

        $filename = 'laporan-rekonsiliasi-blp-futsal-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Kode Booking',
                'Pelanggan',
                'ID Transaksi',
                'Metode',
                'Kanal',
                'Jenis',
                'Nominal',
                'Status Pembayaran',
                'Status Booking',
                'Status Rekonsiliasi',
                'Waktu Bayar',
            ]);

            foreach ($report['reconciliation'] as $row) {
                $p = $row['pembayaran'];
                $b = $row['booking'];
                fputcsv($out, [
                    $b?->kode_booking,
                    $b?->nama_pelanggan,
                    $p->id_transaksi_eksternal,
                    $p->metode_pembayaran,
                    $p->kanal_pembayaran,
                    $p->jenis_pembayaran,
                    $p->nominal,
                    $p->status_pembayaran,
                    $b?->status_booking,
                    $row['recon_status'],
                    $p->waktu_bayar?->format('Y-m-d H:i:s'),
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function history(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $tanggal = trim((string) $request->query('tanggal', ''));
        $jenisStatus = trim((string) $request->query('status', ''));

        $logs = RiwayatStatusBooking::query()
            ->with(['booking', 'actor'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('catatan', 'like', "%{$search}%")
                        ->orWhereHas('booking', fn ($bq) => $bq
                            ->where('kode_booking', 'like', "%{$search}%")
                            ->orWhere('nama_pelanggan', 'like', "%{$search}%"))
                        ->orWhereHas('actor', fn ($uq) => $uq->where('nama_lengkap', 'like', "%{$search}%"));
                });
            })
            ->when($tanggal !== '', fn ($q) => $q->whereDate('waktu_perubahan', $tanggal))
            ->when($jenisStatus !== '', fn ($q) => $q->where('status_sesudah', $jenisStatus))
            ->orderByDesc('waktu_perubahan')
            ->orderByDesc('id_riwayat')
            ->paginate(15)
            ->withQueryString();

        $kpi = [
            'total' => RiwayatStatusBooking::query()->count(),
            'konfirmasi' => RiwayatStatusBooking::query()->where('status_sesudah', 'terkonfirmasi')->count(),
            'pembatalan' => RiwayatStatusBooking::query()->where('status_sesudah', 'dibatalkan')->count(),
        ];

        return view('manager.history', [
            'logs' => $logs,
            'kpi' => $kpi,
            'search' => $search,
            'tanggal' => $tanggal,
            'jenisStatus' => $jenisStatus,
        ]);
    }
}
