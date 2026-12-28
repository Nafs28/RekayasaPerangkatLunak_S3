@extends('layouts.customer')

@section('title', 'BLP FUTSAL — Booking Lapangan Futsal Terpusat')

@section('hero_header')
    <div class="relative bg-[#103d2c] overflow-hidden">
        <div class="absolute inset-0 pointer-events-none">
            <img src="{{ asset('images/figma/5c916e54a626ef62.png') }}"
                 alt="Pemain futsal bertanding di lapangan indoor"
                 class="w-full h-full object-cover opacity-45">
            <div class="absolute inset-0 bg-gradient-to-r from-[#103d2c] via-[#174f38]/85 to-[#103d2c]/45"></div>
        </div>

        <header class="relative z-10">
            <div class="max-w-[1152px] mx-auto px-4 sm:px-6 py-4 flex flex-wrap items-center justify-between gap-4">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                    <span class="size-9 rounded-full bg-[#b7d96c] flex items-center justify-center text-[#17251e]">
                        <span class="material-symbols-outlined text-[20px]">sports_soccer</span>
                    </span>
                    <span class="font-display font-bold text-[20px] tracking-[-0.5px] text-white">BLP FUTSAL</span>
                </a>

                <nav class="order-3 lg:order-2 w-full lg:w-auto flex flex-wrap items-center justify-center gap-1 bg-[#103d2c]/65 border border-[#286b4c] rounded-full px-2 py-1.5 backdrop-blur-sm">
                    <a href="{{ route('home') }}" class="px-4 py-2 rounded-full text-[12px] font-semibold bg-[#b7d96c] text-[#17251e]">Home</a>
                    <a href="{{ route('booking.index') }}" class="px-4 py-2 rounded-full text-[12px] font-semibold text-white hover:bg-[#174f38]">Booking Lapangan</a>
                    <a href="{{ route('how-to-book') }}" class="px-4 py-2 rounded-full text-[12px] font-semibold text-white hover:bg-[#174f38]">Cara Booking</a>
                    <a href="{{ route('about') }}" class="px-4 py-2 rounded-full text-[12px] font-semibold text-white hover:bg-[#174f38]">Tentang Kami</a>
                </nav>

                <div class="order-2 lg:order-3 flex items-center gap-2">
                    <a href="{{ route('booking.status') }}"
                       class="inline-flex items-center px-4 py-2 rounded-full border border-[#286b4c] text-[12px] font-semibold text-white hover:bg-[#174f38] transition">
                        Status Booking
                    </a>
                    <a href="{{ route('booking.index') }}"
                       class="inline-flex items-center px-4 py-2.5 rounded-full bg-[#b7d96c] text-[#17251e] text-[12px] font-semibold hover:brightness-95 transition">
                        Book Now
                    </a>
                </div>
            </div>
        </header>

        <section class="relative z-10 max-w-[1152px] mx-auto px-4 sm:px-6 pt-10 pb-24 sm:pt-14 sm:pb-28">
            <div class="max-w-[672px] space-y-6">
                <h1 class="font-display font-bold text-[40px] sm:text-[56px] leading-[1.08] tracking-[-1.2px] uppercase text-white">
                    BOOK YOUR GAME.<br>OWN THE COURT.
                </h1>
                <p class="text-[16px] leading-[24px] text-[#b6efd0] max-w-[576px]">
                    Temukan jadwal lapangan futsal terbaik dan booking dengan mudah. Cek ketersediaan slot secara langsung dalam satu sistem terpusat tanpa antre.
                </p>
                <div class="flex flex-wrap items-center gap-4 pt-1">
                    <a href="{{ route('booking.index') }}"
                       class="inline-flex items-center gap-2 px-6 py-3.5 rounded-full bg-[#b7d96c] text-[#17251e] text-[14px] font-semibold hover:brightness-95 transition">
                        <span>Booking Sekarang</span>
                        <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                    </a>
                    <a href="#lapangan-tersedia"
                       class="inline-flex items-center justify-center px-6 py-3.5 rounded-full bg-[#103d2c]/60 border border-[#b6efd0]/40 text-white text-[14px] font-semibold hover:bg-[#174f38] transition">
                        Lihat Lapangan
                    </a>
                </div>
            </div>
        </section>
    </div>
@endsection

@section('content')
    <div class="max-w-[976px] mx-auto px-4 sm:px-6 -mt-12 relative z-20">
        <form method="GET" action="{{ route('booking.index') }}"
              class="bg-white border border-[#dde5dc] rounded-[24px] p-5 sm:p-6 shadow-md grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            <div class="md:col-span-5 space-y-1.5">
                <label for="quick_tanggal" class="block text-[12px] font-semibold text-[#58605a] tracking-[0.2px]">Pilih Tanggal Main</label>
                <div class="relative">
                    <span class="material-symbols-outlined text-[16px] text-[#174f38] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none">calendar_today</span>
                    <input id="quick_tanggal" name="tanggal" type="date" min="{{ $defaultDate }}" value="{{ $defaultDate }}"
                           class="w-full rounded-[12px] bg-[#f7f6ef] border border-[#dde5dc] pl-10 pr-4 py-2.5 text-[14px] text-[#17251e] focus:outline-none focus:border-[#174f38]">
                </div>
            </div>

            <div class="md:col-span-4 space-y-1.5">
                <label for="quick_slot" class="block text-[12px] font-semibold text-[#58605a] tracking-[0.2px]">Pilih Waktu Tersedia</label>
                <div class="relative">
                    <span class="material-symbols-outlined text-[16px] text-[#174f38] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none">schedule</span>
                    <select id="quick_slot" name="slot_id"
                            class="w-full rounded-[12px] bg-[#f7f6ef] border border-[#dde5dc] pl-10 pr-4 py-2.5 text-[14px] text-[#17251e] focus:outline-none focus:border-[#174f38]">
                        <option value="">Lihat semua slot hari ini</option>
                        @foreach ($quickSlots as $slot)
                            <option value="{{ $slot->id_slot }}">{{ $slot->formattedRange() }} — Rp {{ number_format((float) $slot->harga_slot, 0, ',', '.') }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="md:col-span-3">
                <button type="submit"
                        class="w-full h-[44px] inline-flex items-center justify-center gap-2 rounded-full bg-[#174f38] text-white text-[14px] font-semibold hover:bg-[#103d2c] transition cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">search</span>
                    <span>Cari Slot</span>
                </button>
            </div>
        </form>
    </div>

    <section id="lapangan-tersedia" class="max-w-[1152px] mx-auto px-4 sm:px-6 pt-16 pb-12 space-y-8">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div class="space-y-1.5 max-w-[576px]">
                <h2 class="font-display font-bold text-[30px] sm:text-[36px] leading-[1.16] tracking-[-0.6px] text-[#17251e]">
                    Lapangan Futsal Tersedia
                </h2>
                <p class="text-[14px] leading-[21px] text-[#58605a]">
                    BLP FUTSAL menyediakan lapangan berstandar kompetisi dengan sistem jadwal terpusat agar tidak terjadi bentrok pemesanan.
                </p>
            </div>
            <a href="{{ route('booking.index') }}" class="inline-flex items-center gap-1.5 text-[14px] font-semibold text-[#174f38] hover:underline">
                <span>Lihat Semua Jadwal</span>
                <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
            </a>
        </div>

        @foreach ($lapangans as $field)
            <article class="bg-white border border-[#dde5dc] rounded-[24px] overflow-hidden shadow-xs grid grid-cols-1 lg:grid-cols-12">
                <div class="lg:col-span-6 aspect-[16/12] lg:aspect-auto bg-[#103d2c]">
                    <img src="{{ asset($field->gambar ?: 'images/figma/4feade5e0e8b3e0a.png') }}"
                         alt="{{ $field->nama_lapangan }}"
                         class="w-full h-full object-cover min-h-[280px]">
                </div>

                <div class="lg:col-span-6 p-6 sm:p-8 flex flex-col justify-between gap-8">
                    <div class="space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-1.5 bg-[#c4fedd] text-[#002114] px-3 py-1 rounded-full text-[12px] font-semibold">
                                <span class="material-symbols-outlined text-[14px]">stadium</span>
                                {{ $field->jenis_lapangan }} • Lapangan Utama
                            </span>
                            <span class="text-[12px] font-semibold text-[#174f38]">
                                {{ substr((string) $field->jam_buka, 0, 5) }} - {{ substr((string) $field->jam_tutup, 0, 5) }} WIB
                            </span>
                        </div>

                        <div class="space-y-1.5">
                            <h3 class="font-display font-bold text-[24px] leading-[30px] tracking-[-0.3px] text-[#17251e]">
                                {{ $field->nama_lapangan }}
                            </h3>
                            <p class="text-[14px] leading-[21px] text-[#58605a]">
                                {{ $field->deskripsi ?: 'Rumput sintetis standar kompetisi dengan bantalan empuk, jaring pengaman keliling, pencahayaan LED merata, serta area tunggu pemain yang nyaman.' }}
                            </p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-1 text-[14px] text-[#17251e]">
                            @foreach ($field->fasilitas ?? ['Rumput Sintetis Pro', 'Pencahayaan LED Merata', 'Cek Slot Terpusat', 'QRIS, Virtual Account & Tunai'] as $amenity)
                                <div class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-[16px] text-[#174f38]">check_circle</span>
                                    <span>{{ $amenity }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="border-t border-[#dde5dc] pt-4 flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <div class="text-[12px] font-semibold text-[#58605a]">Tarif Sewa</div>
                            <div class="font-display font-bold text-[20px] text-[#174f38]">
                                Rp {{ number_format((float) $field->harga_per_jam, 0, ',', '.') }} <span class="text-[12px] font-normal text-[#58605a]">/ jam</span>
                            </div>
                        </div>
                        <a href="{{ route('booking.index', ['lapangan_id' => $field->id_lapangan]) }}"
                           class="inline-flex items-center gap-1.5 px-6 py-2.5 rounded-full bg-[#174f38] text-white text-[14px] font-semibold hover:bg-[#103d2c] transition">
                            <span>Cek Jadwal & Booking</span>
                            <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                        </a>
                    </div>
                </div>
            </article>
        @endforeach
    </section>

    <section class="max-w-[1152px] mx-auto px-4 sm:px-6 pb-8">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <a href="{{ route('how-to-book') }}"
               class="bg-white border border-[#dde5dc] rounded-[24px] p-7 flex items-start justify-between gap-4 hover:border-[#174f38] transition">
                <div class="flex items-start gap-4">
                    <span class="size-11 rounded-full bg-[#174f38] text-white flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[20px]">route</span>
                    </span>
                    <div class="space-y-1">
                        <h2 class="font-display font-bold text-[20px] text-[#17251e]">Cara Booking Lapangan</h2>
                        <p class="text-[14px] leading-[21px] text-[#58605a]">
                            Lihat 5 langkah pemesanan terpusat dari pilih slot, pembayaran online/manual, hingga konfirmasi.
                        </p>
                    </div>
                </div>
                <span class="material-symbols-outlined text-[#174f38] mt-1">arrow_forward</span>
            </a>

            <a href="{{ route('about') }}"
               class="bg-white border border-[#dde5dc] rounded-[24px] p-7 flex items-start justify-between gap-4 hover:border-[#174f38] transition">
                <div class="flex items-start gap-4">
                    <span class="size-11 rounded-full bg-[#ebf3ea] text-[#174f38] flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[20px]">storefront</span>
                    </span>
                    <div class="space-y-1">
                        <h2 class="font-display font-bold text-[20px] text-[#17251e]">Tentang BLP FUTSAL</h2>
                        <p class="text-[14px] leading-[21px] text-[#58605a]">
                            Kenali fasilitas lapangan utama, keunggulan booking online terintegrasi, dan kontak pengelola.
                        </p>
                    </div>
                </div>
                <span class="material-symbols-outlined text-[#174f38] mt-1">arrow_forward</span>
            </a>
        </div>
    </section>
@endsection
