@extends('layouts.customer')

@section('title', "Bukti Booking {$booking->kode_booking} — BLP FUTSAL")

@section('content')
    @php
        $firstSlot = $booking->details->first()?->slot;
        $latestPay = $booking->latestPembayaran;
        $refund = $booking->pembatalanRefund;
    @endphp

    <div class="max-w-[848px] mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div class="flex items-center justify-between no-print">
            <a href="{{ route('booking.show', $booking->kode_booking) }}" class="inline-flex items-center gap-1.5 text-[14px] font-semibold text-[#174f38] hover:underline">
                <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                <span>Kembali ke Detail Booking</span>
            </a>
            <button type="button" onclick="window.print()"
                    class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-[#174f38] text-white text-[13px] font-semibold hover:bg-[#103d2c] cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">print</span>
                <span>Cetak / Simpan PDF</span>
            </button>
        </div>

        <article class="bg-white border border-[#dde5dc] rounded-[24px] overflow-hidden shadow-sm">
            <div class="bg-[#103d2c] text-white p-6 sm:p-8 flex flex-wrap items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="text-[12px] font-semibold text-[#b7d96c] uppercase tracking-wider">Bukti Resmi Booking Lapangan</div>
                    <h1 class="font-display font-bold text-[28px] tracking-[-0.4px]">{{ $booking->kode_booking }}</h1>
                    <div class="text-[13px] text-[#b6efd0]">BLP FUTSAL • Dicetak {{ now()->format('d M Y H:i') }} WIB</div>
                </div>
                <x-status-badge type="booking" :status="$booking->status_booking" class="px-4 py-1.5" />
            </div>

            <div class="p-6 sm:p-8 grid grid-cols-1 md:grid-cols-2 gap-8">
                <div class="space-y-4">
                    <h2 class="font-display font-bold text-[18px] text-[#17251e] border-b border-[#dde5dc] pb-2">Informasi Booking</h2>
                    <dl class="space-y-2.5 text-[14px]">
                        <div class="flex justify-between gap-2">
                            <dt class="text-[#58605a]">Pelanggan</dt>
                            <dd class="font-semibold">{{ $booking->nama_pelanggan }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-[#58605a]">No. Telepon</dt>
                            <dd class="font-mono-code text-[13px]">{{ $booking->no_telepon }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-[#58605a]">Lapangan</dt>
                            <dd class="font-semibold text-right">{{ $firstSlot?->lapangan?->nama_lapangan }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-[#58605a]">Tanggal Main</dt>
                            <dd class="font-mono-code text-[13px]">{{ $firstSlot?->tanggal?->format('d M Y') }}</dd>
                        </div>
                        <div class="pt-1">
                            <dt class="text-[#58605a] mb-1">Jam Booking</dt>
                            @foreach ($booking->details as $d)
                                <div class="flex justify-between font-mono-code text-[13px] bg-[#f7f6ef] px-3 py-1.5 rounded-lg mb-1">
                                    <span>{{ $d->slot?->formattedRange() }}</span>
                                    <span>Rp {{ number_format((float) $d->harga_slot, 0, ',', '.') }}</span>
                                </div>
                            @endforeach
                        </div>
                    </dl>
                </div>

                <div class="space-y-4">
                    <h2 class="font-display font-bold text-[18px] text-[#17251e] border-b border-[#dde5dc] pb-2">Rincian Pembayaran</h2>
                    <dl class="space-y-2.5 text-[14px]">
                        <div class="flex justify-between gap-2">
                            <dt class="text-[#58605a]">Total Harga</dt>
                            <dd class="font-display font-bold text-[18px] text-[#174f38]">Rp {{ number_format((float) $booking->total_harga, 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-[#58605a]">Metode Pembayaran</dt>
                            <dd class="font-semibold">{{ $latestPay ? $latestPay->channelLabel() : '-' }}</dd>
                        </div>
                        <div class="flex justify-between gap-2 items-center">
                            <dt class="text-[#58605a]">Status Pembayaran</dt>
                            <dd>
                                @if ($latestPay)
                                    <x-status-badge type="payment" :status="$latestPay->status_pembayaran" />
                                @else
                                    <span>-</span>
                                @endif
                            </dd>
                        </div>
                        @if ($latestPay)
                            <div class="flex justify-between gap-2">
                                <dt class="text-[#58605a]">ID Transaksi</dt>
                                <dd class="font-mono-code text-[12px]">{{ $latestPay->id_transaksi_eksternal }}</dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-[#58605a]">Waktu Bayar</dt>
                                <dd class="font-mono-code text-[12px]">{{ $latestPay->waktu_bayar?->format('d M Y H:i') ?? 'Belum dibayar' }}</dd>
                            </div>
                        @endif
                    </dl>

                    @if ($refund)
                        <div class="mt-4 rounded-[16px] bg-[#f7f6ef] border border-[#dde5dc] p-4 space-y-1.5 text-[13px]">
                            <div class="font-semibold text-[#17251e]">Informasi Pembatalan & Refund</div>
                            <div>Persetujuan: <strong>{{ strtoupper($refund->status_persetujuan) }}</strong></div>
                            <div>Status Refund: <strong>{{ $refund->status_refund }}</strong></div>
                            <div>Nominal Refund: <strong>Rp {{ number_format((float) $refund->nominal_refund, 0, ',', '.') }}</strong></div>
                            @if ($refund->id_refund_penyedia)
                                <div>Ref Refund: <span class="font-mono-code">{{ $refund->id_refund_penyedia }}</span></div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </article>
    </div>
@endsection
