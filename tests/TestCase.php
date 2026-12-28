<?php

namespace Tests;

use App\Models\JadwalSlot;
use App\Models\Lapangan;
use App\Models\PengaturanSistem;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function seedBaseVenue(): array
    {
        $lapangan = Lapangan::query()->create([
            'nama_lapangan' => 'Lapangan Utama BLP FUTSAL',
            'jenis_lapangan' => 'Indoor',
            'harga_per_jam' => 150000,
            'jam_buka' => '08:00:00',
            'jam_tutup' => '23:00:00',
            'status' => Lapangan::STATUS_AKTIF,
        ]);

        $date = Carbon::tomorrow()->format('Y-m-d');

        $slot1 = JadwalSlot::query()->create([
            'id_lapangan' => $lapangan->id_lapangan,
            'tanggal' => $date,
            'jam_mulai' => '18:00:00',
            'jam_selesai' => '19:00:00',
            'harga_slot' => 150000,
            'status_slot' => JadwalSlot::STATUS_TERSEDIA,
        ]);

        $slot2 = JadwalSlot::query()->create([
            'id_lapangan' => $lapangan->id_lapangan,
            'tanggal' => $date,
            'jam_mulai' => '19:00:00',
            'jam_selesai' => '20:00:00',
            'harga_slot' => 150000,
            'status_slot' => JadwalSlot::STATUS_TERSEDIA,
        ]);

        PengaturanSistem::query()->updateOrCreate(['kunci' => 'batas_waktu_bayar_menit'], ['nilai' => '15']);
        PengaturanSistem::query()->updateOrCreate(['kunci' => 'batas_pembatalan_jam'], ['nilai' => '6']);
        PengaturanSistem::query()->updateOrCreate(['kunci' => 'persentase_dp'], ['nilai' => '50']);
        PengaturanSistem::query()->updateOrCreate(['kunci' => 'persentase_refund'], ['nilai' => '100']);

        return [$lapangan, $slot1, $slot2];
    }
}
