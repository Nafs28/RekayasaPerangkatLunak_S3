@extends('layouts.customer')

@section('title', 'Status & Riwayat Booking — BLP FUTSAL')

@section('content')
    <div class="max-w-[1152px] mx-auto px-4 sm:px-6 py-10 space-y-6">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
            <div class="space-y-1.5">
                <h1 class="font-display font-bold text-[32px] sm:text-[36px] leading-[1.16] tracking-[-0.6px] text-[#17251e]">
                    Status & Riwayat Booking
                </h1>
                <p class="text-[14px] leading-[21px] text-[#58605a]">
                    Lacak status konfirmasi jadwal, status pembayaran, atau ajukan pembatalan menggunakan kode booking dan nomor telepon pemesan.
                </p>
            </div>

            <form method="GET" action="{{ route('booking.status') }}"
                  class="bg-white border border-[#dde5dc] rounded-[20px] p-4 shadow-xs flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 w-full lg:w-auto">
                <input type="text" name="kode_booking" value="{{ $searchCode }}"
                       placeholder="Kode Booking (BK-...)"
                       class="rounded-full bg-[#f7f6ef] border border-[#dde5dc] px-4 py-2 text-[13px] font-mono-code text-[#17251e] focus:outline-none focus:border-[#174f38]">
                <input type="text" name="no_telepon" value="{{ $searchPhone }}"
                       placeholder="No. Telepon Pemesan"
                       class="rounded-full bg-[#f7f6ef] border border-[#dde5dc] px-4 py-2 text-[13px] text-[#17251e] focus:outline-none focus:border-[#174f38]">
                <button type="submit"
                        class="inline-flex items-center justify-center gap-1.5 px-5 py-2 rounded-full bg-[#174f38] text-white text-[13px] font-semibold hover:bg-[#103d2c] transition cursor-pointer">
                    <span class="material-symbols-outlined text-[16px]">search</span>
                    <span>Cek Booking</span>
                </button>
            </form>
        </div>

        @if ($lookupError)
            <div class="rounded-[16px] border border-[#ba1a1a]/25 bg-[#ffdad6] text-[#410002] px-5 py-3.5 text-sm font-medium flex items-center gap-2.5">
                <span class="material-symbols-outlined text-[18px]">search_off</span>
                <span>{{ $lookupError }}</span>
            </div>
        @endif

        <div class="bg-[#ebf3ea] border border-[#dde5dc] rounded-[16px] px-5 py-4 flex items-start gap-3 text-[14px] text-[#002114]">
            <span class="material-symbols-outlined text-[18px] text-[#174f38] mt-0.5">policy</span>
            <div>
                <strong>Ketentuan Privasi & Pembatalan (Dapat Dikonfigurasi):</strong>
                Untuk melindungi privasi pelanggan, pencarian booking mewajibkan pencocokan <strong>Kode Booking + Nomor Telepon</strong>. Pengajuan pembatalan yang memenuhi syarat (minimal H-{{ $cancelMinHours }} jam sebelum jadwal) akan diproses petugas.
            </div>
        </div>

        <div class="bg-white border border-[#dde5dc] rounded-[16px] shadow-xs overflow-hidden">
            @if ($bookings->isEmpty())
                <div class="p-10 text-center space-y-3">
                    <span class="material-symbols-outlined text-[40px] text-[#58605a]">receipt_long</span>
                    <div class="font-display font-bold text-[18px] text-[#17251e]">Belum Ada Booking Terverifikasi di Sesi Ini</div>
                    <p class="text-[14px] text-[#58605a] max-w-md mx-auto">
                        Masukkan <strong>Kode Booking</strong> dan <strong>Nomor Telepon</strong> Anda pada form pencarian di atas, atau buat pemesanan baru sekarang.
                    </p>
                    <div class="pt-2">
                        <a href="{{ route('booking.index') }}" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-[#174f38] text-white text-[13px] font-semibold">
                            <span>Buat Booking Baru</span>
                            <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                        </a>
                    </div>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-[#ebf3ea] border-b border-[#dde5dc] text-[12px] font-semibold text-[#17251e]">
                            <tr>
                                <th class="px-4 py-3.5">No. Booking</th>
                                <th class="px-4 py-3.5">Lapangan</th>
                                <th class="px-4 py-3.5">Tanggal & Jam</th>
                                <th class="px-4 py-3.5">Metode Bayar</th>
                                <th class="px-4 py-3.5">Status Pembayaran</th>
                                <th class="px-4 py-3.5">Status Booking</th>
                                <th class="px-4 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#dde5dc] text-[14px]">
                            @foreach ($bookings as $booking)
                                @php
                                    $firstSlot = $booking->details->first()?->slot;
                                    $latestPay = $booking->latestPembayaran;
                                @endphp
                                <tr class="hover:bg-[#f7f6ef]/60">
                                    <td class="px-4 py-4 font-mono-code text-[13px] font-semibold text-[#174f38] whitespace-nowrap">
                                        {{ $booking->kode_booking }}
                                    </td>
                                    <td class="px-4 py-4 font-semibold text-[#17251e]">
                                        {{ $firstSlot?->lapangan?->nama_lapangan ?? 'Lapangan BLP' }}
                                    </td>
                                    <td class="px-4 py-4 font-mono-code text-[13px] text-[#17251e]">
                                        <div>{{ $firstSlot?->tanggal?->format('d M Y') }}</div>
                                        <div class="text-[#58605a] text-[12px]">
                                            {{ $booking->details->map(fn($d) => $d->slot?->formattedRange())->filter()->implode(', ') }}
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 text-[#58605a]">
                                        {{ $latestPay ? $latestPay->channelLabel() : 'Belum Dipilih' }}
                                    </td>
                                    <td class="px-4 py-4">
                                        @if ($latestPay)
                                            <x-status-badge type="payment" :status="$latestPay->status_pembayaran" />
                                        @else
                                            <span class="text-xs text-[#58605a]">Belum Ada Transaksi</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4">
                                        <x-status-badge type="booking" :status="$booking->status_booking" />
                                    </td>
                                    <td class="px-4 py-4 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            @if (in_array($booking->status_booking, ['sementara', 'menunggu_konfirmasi']) && !$booking->isPaidInFull())
                                                <a href="{{ $latestPay ? route('payment.instruction', [$booking->kode_booking, $latestPay->id_pembayaran]) : route('payment.select', $booking->kode_booking) }}"
                                                   class="px-3 py-1.5 rounded-full bg-[#174f38] text-white text-[12px] font-semibold hover:bg-[#103d2c]">
                                                    Bayar
                                                </a>
                                            @endif
                                            <a href="{{ route('booking.show', $booking->kode_booking) }}"
                                               class="px-3 py-1.5 rounded-full border border-[#174f38] text-[#174f38] text-[12px] font-semibold hover:bg-[#ebf3ea]">
                                                Detail
                                            </a>
                                            @if ($booking->canRequestCancellation())
                                                <a href="{{ route('cancellation.create', $booking->kode_booking) }}"
                                                   class="px-3 py-1.5 rounded-full bg-[#ffdad6] text-[#410002] text-[12px] font-semibold hover:brightness-95">
                                                    Ajukan Batal
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
