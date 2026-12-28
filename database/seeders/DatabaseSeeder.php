<?php

namespace Database\Seeders;

use App\Models\Lapangan;
use App\Models\PengaturanSistem;
use App\Models\User;
use App\Services\SlotGeneratorService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'petugas@blpfutsal.id'],
            [
                'nama_lengkap' => 'Petugas Operasional BLP',
                'no_telepon' => '0812-3456-7890',
                'password_hash' => Hash::make('password123'),
                'role' => User::ROLE_PETUGAS,
                'status_aktif' => true,
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'manager@blpfutsal.id'],
            [
                'nama_lengkap' => 'SAUL (Manager / Pengelola)',
                'no_telepon' => '0812-3456-7890',
                'password_hash' => Hash::make('password123'),
                'role' => User::ROLE_MANAGER,
                'status_aktif' => true,
            ]
        );

        $lapangan = Lapangan::query()->updateOrCreate(
            ['nama_lapangan' => 'Lapangan Utama BLP FUTSAL'],
            [
                'jenis_lapangan' => 'Indoor',
                'deskripsi' => 'Rumput sintetis standar kompetisi dengan bantalan empuk, jaring pengaman keliling, pencahayaan LED merata, serta area tunggu pemain yang nyaman.',
                'fasilitas' => [
                    'Rumput Sintetis Pro',
                    'Pencahayaan LED Merata',
                    'Cek Slot Terpusat',
                    'QRIS, Virtual Account & Tunai',
                ],
                'gambar' => 'images/figma/4feade5e0e8b3e0a.png',
                'harga_per_jam' => 150000,
                'jam_buka' => '08:00:00',
                'jam_tutup' => '23:00:00',
                'status' => Lapangan::STATUS_AKTIF,
            ]
        );

        $settings = [
            'batas_waktu_bayar_menit' => ['15', 'Batas waktu penahanan slot sebelum pembayaran lunas/DP (menit)'],
            'batas_pembatalan_jam' => ['6', 'Minimal jam sebelum jadwal main untuk pengajuan pembatalan yang berhak refund'],
            'persentase_dp' => ['50', 'Persentase pembayaran uang muka (DP) dari total tarif'],
            'persentase_refund' => ['100', 'Persentase dana yang dikembalikan jika pembatalan memenuhi syarat kebijakan'],
            'nama_pengelola' => ['SAUL (Manager / Pengelola)', 'Nama pengelola venue'],
            'whatsapp_pengelola' => ['0812-3456-7890', 'Nomor WhatsApp petugas/pengelola'],
        ];

        foreach ($settings as $key => [$val, $desc]) {
            PengaturanSistem::query()->updateOrCreate(
                ['kunci' => $key],
                ['nilai' => $val, 'keterangan' => $desc]
            );
        }

        app(SlotGeneratorService::class)->generateForDateRange(
            $lapangan,
            Carbon::today(),
            Carbon::today()->addDays(13)
        );
    }
}
