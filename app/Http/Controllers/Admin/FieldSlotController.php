<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DetailBooking;
use App\Models\JadwalSlot;
use App\Models\Lapangan;
use App\Services\SlotGeneratorService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class FieldSlotController extends Controller
{
    public function __construct(
        private readonly SlotGeneratorService $slotGenerator,
    ) {}

    public function index(Request $request)
    {
        AdminDashboardController::shareSidebarBadges();

        $lapangans = Lapangan::query()->orderBy('id_lapangan')->get();
        $selectedLapanganId = (int) ($request->query('lapangan_id') ?: ($lapangans->first()?->id_lapangan ?? 0));
        $selectedLapangan = $lapangans->firstWhere('id_lapangan', $selectedLapanganId) ?? $lapangans->first();

        $tanggal = (string) $request->query('tanggal', Carbon::today()->format('Y-m-d'));
        try {
            $tanggal = Carbon::parse($tanggal)->format('Y-m-d');
        } catch (\Throwable) {
            $tanggal = Carbon::today()->format('Y-m-d');
        }

        $slots = $selectedLapangan
            ? JadwalSlot::query()
                ->where('id_lapangan', $selectedLapangan->id_lapangan)
                ->whereDate('tanggal', $tanggal)
                ->orderBy('jam_mulai')
                ->get()
            : collect();

        return view('admin.fields-slots', [
            'lapangans' => $lapangans,
            'selectedLapangan' => $selectedLapangan,
            'selectedDate' => $tanggal,
            'slots' => $slots,
        ]);
    }

    public function storeField(Request $request)
    {
        $validated = $request->validate([
            'nama_lapangan' => ['required', 'string', 'max:100'],
            'jenis_lapangan' => ['required', 'string', 'max:50'],
            'harga_per_jam' => ['required', 'numeric', 'min:10000'],
            'jam_buka' => ['required', 'date_format:H:i'],
            'jam_tutup' => ['required', 'date_format:H:i', 'after:jam_buka'],
            'status' => ['required', 'in:aktif,maintenance,nonaktif'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
        ]);

        $lapangan = Lapangan::query()->create([
            'nama_lapangan' => $validated['nama_lapangan'],
            'jenis_lapangan' => $validated['jenis_lapangan'],
            'harga_per_jam' => $validated['harga_per_jam'],
            'jam_buka' => $validated['jam_buka'].':00',
            'jam_tutup' => $validated['jam_tutup'].':00',
            'status' => $validated['status'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'gambar' => 'images/figma/4feade5e0e8b3e0a.png',
        ]);

        $this->slotGenerator->generateForDateRange($lapangan, Carbon::today(), Carbon::today()->addDays(7));

        return redirect()->route('admin.fields.index', ['lapangan_id' => $lapangan->id_lapangan])
            ->with('success', "Lapangan {$lapangan->nama_lapangan} berhasil ditambahkan beserta slot 7 hari ke depan.");
    }

    public function updateField(Request $request, Lapangan $lapangan)
    {
        $validated = $request->validate([
            'nama_lapangan' => ['required', 'string', 'max:100'],
            'jenis_lapangan' => ['required', 'string', 'max:50'],
            'harga_per_jam' => ['required', 'numeric', 'min:10000'],
            'jam_buka' => ['required', 'date_format:H:i'],
            'jam_tutup' => ['required', 'date_format:H:i', 'after:jam_buka'],
            'status' => ['required', 'in:aktif,maintenance,nonaktif'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
        ]);

        $lapangan->update([
            'nama_lapangan' => $validated['nama_lapangan'],
            'jenis_lapangan' => $validated['jenis_lapangan'],
            'harga_per_jam' => $validated['harga_per_jam'],
            'jam_buka' => $validated['jam_buka'].':00',
            'jam_tutup' => $validated['jam_tutup'].':00',
            'status' => $validated['status'],
            'deskripsi' => $validated['deskripsi'] ?? $lapangan->deskripsi,
        ]);

        return back()->with('success', "Data {$lapangan->nama_lapangan} diperbarui (booking lama tetap menggunakan snapshot harga sebelumnya).");
    }

    public function generateSlots(Request $request, Lapangan $lapangan)
    {
        $validated = $request->validate([
            'dari_tanggal' => ['required', 'date'],
            'sampai_tanggal' => ['required', 'date', 'after_or_equal:dari_tanggal'],
        ]);

        $count = $this->slotGenerator->generateForDateRange(
            $lapangan,
            Carbon::parse($validated['dari_tanggal']),
            Carbon::parse($validated['sampai_tanggal'])
        );

        return back()->with('success', "{$count} slot baru berhasil dibuat tanpa duplikasi.");
    }

    public function toggleSlot(JadwalSlot $slot)
    {
        $hasActiveBooking = DetailBooking::query()
            ->where('id_slot', $slot->id_slot)
            ->whereHas('booking', fn ($q) => $q->whereIn('status_booking', ['sementara', 'menunggu_konfirmasi', 'terkonfirmasi']))
            ->exists();

        if ($hasActiveBooking) {
            return back()->with('error', 'Slot sedang terkait booking aktif sehingga tidak dapat diubah manual.');
        }

        $next = $slot->status_slot === JadwalSlot::STATUS_TERSEDIA
            ? JadwalSlot::STATUS_TERISI
            : JadwalSlot::STATUS_TERSEDIA;

        $slot->update(['status_slot' => $next]);

        return back()->with('success', "Status slot {$slot->formattedRange()} diubah menjadi {$next}.");
    }
}
