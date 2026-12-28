@extends('layouts.customer')

@section('title', 'Tentang Kami — BLP FUTSAL')

@section('content')
    <div class="max-w-[1152px] mx-auto px-4 sm:px-6 py-12 space-y-12">
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <div class="lg:col-span-6 space-y-5">
                <span class="inline-flex items-center gap-1.5 bg-[#c4fedd] text-[#002114] px-3 py-1 rounded-full text-[12px] font-semibold">
                    <span class="material-symbols-outlined text-[14px]">verified</span>
                    Sistem Manajemen Lapangan Terpusat
                </span>
                <h1 class="font-display font-bold text-[34px] sm:text-[42px] leading-[1.15] tracking-[-0.6px] text-[#17251e]">
                    Tentang BLP FUTSAL & Keunggulan Booking Online
                </h1>
                <p class="text-[15px] leading-[24px] text-[#58605a]">
                    Dirancang untuk menggantikan pencatatan terpisah di pesan singkat WhatsApp dan buku jadwal manual, semua pemesanan kini tersimpan rapi dalam satu sumber data terpusat.
                </p>
                <div class="space-y-4 pt-2">
                    <div class="flex items-start gap-3">
                        <span class="size-9 rounded-full bg-[#ebf3ea] text-[#174f38] flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[18px]">sync_lock</span>
                        </span>
                        <div>
                            <h2 class="font-semibold text-[15px] text-[#17251e]">Anti Double-Booking</h2>
                            <p class="text-[14px] text-[#58605a]">Penguncian slot atomik di database mencegah dua tim memesan jam yang sama secara bersamaan.</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <span class="size-9 rounded-full bg-[#ebf3ea] text-[#174f38] flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[18px]">payments</span>
                        </span>
                        <div>
                            <h2 class="font-semibold text-[15px] text-[#17251e]">Terintegrasi Payment Gateway & Manual</h2>
                            <p class="text-[14px] text-[#58605a]">Verifikasi callback otomatis untuk QRIS/VA serta verifikasi teraudit petugas untuk pembayaran tunai/transfer manual.</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <span class="size-9 rounded-full bg-[#ebf3ea] text-[#174f38] flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[18px]">receipt_long</span>
                        </span>
                        <div>
                            <h2 class="font-semibold text-[15px] text-[#17251e]">Transparansi Status & Refund</h2>
                            <p class="text-[14px] text-[#58605a]">Riwayat perubahan status, bukti booking, dan proses pembatalan/refund tercatat jelas dengan kode booking unik.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-6">
                <div class="bg-white border border-[#dde5dc] rounded-[24px] p-2 shadow-sm">
                    <img src="{{ asset($featured?->gambar ?: 'images/figma/4feade5e0e8b3e0a.png') }}"
                         alt="Fasilitas Lapangan Utama BLP FUTSAL"
                         class="w-full h-[360px] object-cover rounded-[18px]">
                </div>
            </div>
        </section>

        <section class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 bg-white border border-[#dde5dc] rounded-[24px] p-8 space-y-5">
                <div class="space-y-1.5">
                    <h2 class="font-display font-bold text-[24px] text-[#17251e]">Spesifikasi Lapangan Utama</h2>
                    <p class="text-[14px] text-[#58605a]">
                        BLP FUTSAL mengoperasikan lapangan indoor berstandar kompetisi untuk menjaga kualitas permainan dan kepastian jadwal setiap tim.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-[14px]">
                    <div class="bg-[#f7f6ef] border border-[#dde5dc] rounded-[16px] p-4 flex items-start gap-2.5">
                        <span class="material-symbols-outlined text-[18px] text-[#174f38] mt-0.5">grass</span>
                        <span>Permukaan standar kompetisi dengan bantalan empuk dan garis lapangan kontras</span>
                    </div>
                    <div class="bg-[#f7f6ef] border border-[#dde5dc] rounded-[16px] p-4 flex items-start gap-2.5">
                        <span class="material-symbols-outlined text-[18px] text-[#174f38] mt-0.5">light_mode</span>
                        <span>Pencahayaan LED merata untuk pertandingan malam hari</span>
                    </div>
                    <div class="bg-[#f7f6ef] border border-[#dde5dc] rounded-[16px] p-4 flex items-start gap-2.5">
                        <span class="material-symbols-outlined text-[18px] text-[#174f38] mt-0.5">sports_handball</span>
                        <span>Jaring pengaman keliling penuh dan gawang futsal standar</span>
                    </div>
                    <div class="bg-[#f7f6ef] border border-[#dde5dc] rounded-[16px] p-4 flex items-start gap-2.5">
                        <span class="material-symbols-outlined text-[18px] text-[#174f38] mt-0.5">weekend</span>
                        <span>Bangku pemain, area penonton, dan sirkulasi udara terbuka bebas hujan</span>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-5 bg-white border border-[#dde5dc] rounded-[24px] p-8 flex flex-col justify-between gap-6">
                <div class="space-y-3">
                    <h2 class="font-display font-bold text-[24px] text-[#17251e]">Kontak Pengelola</h2>
                    <p class="text-[14px] leading-[21px] text-[#58605a]">
                        Butuh bantuan terkait jadwal, konfirmasi pembayaran manual, atau kondisi darurat pembatalan? Hubungi pengelola atau petugas kami.
                    </p>
                </div>

                <div class="space-y-3 text-[14px]">
                    <div class="flex items-center gap-3 p-3.5 rounded-[16px] bg-[#ebf3ea]">
                        <span class="material-symbols-outlined text-[#174f38]">person</span>
                        <div>
                            <div class="text-[12px] font-semibold text-[#58605a]">Pengelola Venue</div>
                            <div class="font-semibold text-[#17251e]">{{ $managerName }}</div>
                        </div>
                    </div>
                    <a href="https://wa.me/6281234567890" target="_blank" rel="noopener"
                       class="flex items-center justify-between p-3.5 rounded-[16px] bg-[#103d2c] text-white hover:bg-[#174f38] transition">
                        <span class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-[#b7d96c]">chat</span>
                            <span>{{ $whatsapp }} (WhatsApp Petugas)</span>
                        </span>
                        <span class="material-symbols-outlined text-[18px]">open_in_new</span>
                    </a>
                </div>
            </div>
        </section>
    </div>
@endsection
