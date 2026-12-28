<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\JadwalSlot;
use App\Models\Lapangan;
use App\Models\PengaturanSistem;
use Carbon\Carbon;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        $lapangans = Lapangan::query()
            ->where('status', Lapangan::STATUS_AKTIF)
            ->orderBy('id_lapangan')
            ->get();

        $featured = $lapangans->first();
        $defaultDate = Carbon::today()->format('Y-m-d');

        $quickSlots = $featured
            ? JadwalSlot::query()
                ->where('id_lapangan', $featured->id_lapangan)
                ->whereDate('tanggal', $defaultDate)
                ->where('status_slot', JadwalSlot::STATUS_TERSEDIA)
                ->orderBy('jam_mulai')
                ->get()
                ->filter(fn (JadwalSlot $slot) => $slot->startDateTime()->isFuture())
            : collect();

        return view('customer.home', [
            'lapangans' => $lapangans,
            'featured' => $featured,
            'defaultDate' => $defaultDate,
            'quickSlots' => $quickSlots,
            'managerName' => PengaturanSistem::getValue('nama_pengelola', 'SAUL (Manager / Pengelola)'),
            'whatsapp' => PengaturanSistem::getValue('whatsapp_pengelola', '0812-3456-7890'),
        ]);
    }

    public function howToBook()
    {
        return view('customer.how-to-book', [
            'holdMinutes' => PengaturanSistem::getValue('batas_waktu_bayar_menit', 15),
            'cancelMinHours' => PengaturanSistem::getValue('batas_pembatalan_jam', 6),
            'dpPercent' => PengaturanSistem::getValue('persentase_dp', 50),
        ]);
    }

    public function about()
    {
        $featured = Lapangan::query()
            ->where('status', Lapangan::STATUS_AKTIF)
            ->orderBy('id_lapangan')
            ->first();

        return view('customer.about', [
            'featured' => $featured,
            'managerName' => PengaturanSistem::getValue('nama_pengelola', 'SAUL (Manager / Pengelola)'),
            'whatsapp' => PengaturanSistem::getValue('whatsapp_pengelola', '0812-3456-7890'),
        ]);
    }
}
