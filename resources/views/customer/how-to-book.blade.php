@extends('layouts.customer')

@section('title', 'Cara Booking — BLP FUTSAL')

@section('content')
    <div class="max-w-[1152px] mx-auto px-4 sm:px-6 py-12 space-y-10">
        <div class="space-y-2 max-w-[680px]">
            <span class="inline-flex items-center gap-1.5 bg-[#c4fedd] text-[#002114] px-3 py-1 rounded-full text-[12px] font-semibold">
                <span class="material-symbols-outlined text-[14px]">info</span>
                Panduan Reservasi Terpusat
            </span>
            <h1 class="font-display font-bold text-[34px] sm:text-[40px] leading-[1.15] tracking-[-0.6px] text-[#17251e]">
                5 Langkah Booking Lapangan Futsal
            </h1>
            <p class="text-[14px] leading-[21px] text-[#58605a]">
                Pelanggan dapat memesan lapangan secara langsung tanpa perlu login akun. Cukup simpan kode booking dan nomor telepon Anda untuk memantau status atau mengajukan pembatalan.
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            @php
                $steps = [
                    ['01', 'event_available', 'Pilih Tanggal & Waktu', 'Buka halaman Booking Lapangan, lalu pilih tanggal main serta satu atau beberapa slot jam yang diinginkan.'],
                    ['02', 'grid_view', 'Periksa Ketersediaan', 'Lihat slot kosong secara langsung dari database terpusat tanpa khawatir jadwal bentrok.'],
                    ['03', 'assignment', 'Ajukan Booking', 'Isi data pemesan (nama & WhatsApp). Sistem menahan slot selama '.$holdMinutes.' menit agar tidak diambil pemesan lain.'],
                    ['04', 'payments', 'Lakukan Pembayaran', 'Pilih QRIS / Virtual Account (otomatis via gateway) atau Transfer Manual / Tunai di meja petugas.'],
                    ['05', 'verified', 'Konfirmasi & Main', 'Setelah pembayaran tervalidasi, slot terkunci dan bukti booking siap dicetak atau ditunjukkan di lokasi.'],
                ];
            @endphp

            @foreach ($steps as [$num, $icon, $title, $desc])
                <article class="bg-white border border-[#dde5dc] rounded-[24px] p-6 flex flex-col gap-4 shadow-xs">
                    <div class="flex items-center justify-between">
                        <span class="size-10 rounded-full bg-[#ebf3ea] text-[#174f38] flex items-center justify-center">
                            <span class="material-symbols-outlined text-[20px]">{{ $icon }}</span>
                        </span>
                        <span class="font-mono-code text-[12px] font-bold text-[#174f38] bg-[#c4fedd] px-2.5 py-0.5 rounded-full">{{ $num }}</span>
                    </div>
                    <h2 class="font-display font-bold text-[18px] leading-[24px] text-[#17251e]">{{ $title }}</h2>
                    <p class="text-[14px] leading-[21px] text-[#58605a]">{{ $desc }}</p>
                </article>
            @endforeach
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white border border-[#dde5dc] rounded-[24px] p-7 space-y-3">
                <span class="size-10 rounded-full bg-[#174f38] text-white flex items-center justify-center">
                    <span class="material-symbols-outlined text-[18px]">qr_code_2</span>
                </span>
                <h2 class="font-display font-bold text-[20px] text-[#17251e]">Metode Pembayaran Fleksibel</h2>
                <p class="text-[14px] leading-[21px] text-[#58605a]">
                    Mendukung pembayaran penuh atau DP {{ $dpPercent }}% melalui QRIS, Virtual Account, Transfer Bank Manual, maupun Tunai di lokasi.
                </p>
            </div>

            <div class="bg-white border border-[#dde5dc] rounded-[24px] p-7 space-y-3">
                <span class="size-10 rounded-full bg-[#ebf3ea] text-[#174f38] flex items-center justify-center">
                    <span class="material-symbols-outlined text-[18px]">lock_clock</span>
                </span>
                <h2 class="font-display font-bold text-[20px] text-[#17251e]">Validasi Slot & Batas Waktu</h2>
                <p class="text-[14px] leading-[21px] text-[#58605a]">
                    Slot ditahan sementara maksimal {{ $holdMinutes }} menit. Jika batas waktu terlewati tanpa pembayaran sah, scheduler otomatis melepas slot.
                </p>
            </div>

            <div class="bg-white border border-[#dde5dc] rounded-[24px] p-7 space-y-3">
                <span class="size-10 rounded-full bg-[#ebf3ea] text-[#174f38] flex items-center justify-center">
                    <span class="material-symbols-outlined text-[18px]">currency_exchange</span>
                </span>
                <h2 class="font-display font-bold text-[20px] text-[#17251e]">Cek Status & Pembatalan</h2>
                <p class="text-[14px] leading-[21px] text-[#58605a]">
                    Simpan kode booking untuk memantau status pembayaran atau mengajukan pembatalan (syarat refund minimal H-{{ $cancelMinHours }} jam sebelum jadwal).
                </p>
            </div>
        </div>

        <div class="bg-[#103d2c] rounded-[24px] p-8 flex flex-col sm:flex-row sm:items-center justify-between gap-6 text-white">
            <div class="space-y-1">
                <h2 class="font-display font-bold text-[24px]">Siap Memesan Jadwal Tim Anda?</h2>
                <p class="text-[14px] text-[#b6efd0]">Cek ketersediaan slot hari ini dan kunci jadwal secara instan.</p>
            </div>
            <a href="{{ route('booking.index') }}"
               class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-[#b7d96c] text-[#17251e] text-[14px] font-semibold hover:brightness-95 transition shrink-0">
                <span>Pilih Jadwal Sekarang</span>
                <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
            </a>
        </div>
    </div>
@endsection
