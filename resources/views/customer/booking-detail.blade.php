@extends('layouts.customer')

@section('title', "Detail Booking {$booking->kode_booking} — BLP FUTSAL")

@section('content')
    @php
        $latestPay = $booking->latestPembayaran;
        $firstSlot = $booking->details->first()?->slot;
        $refund = $booking->pembatalanRefund;
    @endphp

    <div class="max-w-[1024px] mx-auto px-4 sm:px-6 py-10 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('booking.status') }}" class="inline-flex items-center gap-1.5 text-[14px] font-semibold text-[#174f38] hover:underline">
                <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                <span>Kembali ke Status Booking</span>
            </a>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('booking.receipt', $booking->kode_booking) }}" target="_blank"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full border border-[#174f38] bg-white text-[#174f38] text-[12px] font-semibold hover:bg-[#ebf3ea]">
                    <span class="material-symbols-outlined text-[16px]">print</span>
                    <span>Cetak / Lihat Bukti Booking</span>
                </a>
                @if (in_array($booking->status_booking, ['sementara', 'menunggu_konfirmasi', 'terkonfirmasi']) && $booking->remainingAmount() > 0)
                    <a href="{{ route('payment.select', $booking->kode_booking) }}"
                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[#174f38] text-white text-[12px] font-semibold hover:bg-[#103d2c]">
                        <span class="material-symbols-outlined text-[16px]">payments</span>
                        <span>{{ $booking->totalPaid() > 0 ? 'Lunasi Sisa Pembayaran' : 'Bayar Sekarang' }}</span>
                    </a>
                @endif
            </div>
        </div>

        <div class="bg-white border border-[#dde5dc] rounded-[24px] p-6 shadow-xs flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="text-[12px] font-semibold text-[#58605a]">Nomor Booking</div>
                <div class="font-mono-code font-bold text-[28px] sm:text-[36px] text-[#174f38] tracking-[-0.6px]">{{ $booking->kode_booking }}</div>
                @if ($booking->batas_waktu_bayar && $booking->status_booking === 'sementara')
                    <div class="text-[12px] text-[#8c5e00] font-semibold mt-1">
                        Batas waktu pembayaran: {{ $booking->batas_waktu_bayar->format('d M Y H:i') }} WIB
                    </div>
                @endif
            </div>
            <x-status-badge type="booking" :status="$booking->status_booking" class="px-4 py-2 text-[13px]" />
        </div>

        <div class="bg-white border border-[#dde5dc] rounded-[24px] p-6 shadow-xs">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="rounded-[12px] p-4 flex items-center gap-3 bg-[#c4fedd] text-[#002114]">
                    <span class="material-symbols-outlined text-[22px]">check_circle</span>
                    <div>
                        <div class="text-[12px] font-semibold">1. Booking Diajukan</div>
                        <div class="text-[12px]">Slot dicatat terpusat</div>
                    </div>
                </div>

                @php
                    $step2Class = $booking->isPaidInFull()
                        ? 'bg-[#c4fedd] text-[#002114]'
                        : (in_array($booking->status_booking, ['dibatalkan', 'expired']) ? 'bg-[#ffdad6] text-[#410002]' : 'bg-[#fef3c7] text-[#422006]');
                @endphp
                <div class="rounded-[12px] p-4 flex items-center gap-3 {{ $step2Class }}">
                    <span class="material-symbols-outlined text-[22px]">payments</span>
                    <div>
                        <div class="text-[12px] font-semibold">2. Verifikasi Pembayaran</div>
                        <div class="text-[12px]">
                            {{ $booking->isPaidInFull() ? 'Pembayaran Lunas' : ($booking->totalPaid() > 0 ? 'DP Terbayar' : ($latestPay?->status_pembayaran ?? 'Belum Dibayar')) }}
                        </div>
                    </div>
                </div>

                @php
                    $step3Class = $booking->status_booking === 'terkonfirmasi'
                        ? 'bg-[#c4fedd] text-[#002114]'
                        : 'bg-[#f7f6ef] border border-[#dde5dc] text-[#58605a]';
                @endphp
                <div class="rounded-[12px] p-4 flex items-center gap-3 {{ $step3Class }}">
                    <span class="material-symbols-outlined text-[22px]">verified</span>
                    <div>
                        <div class="text-[12px] font-semibold">3. Jadwal Terkonfirmasi</div>
                        <div class="text-[12px]">{{ $booking->status_booking === 'terkonfirmasi' ? 'Siap digunakan' : 'Menunggu penyelesaian' }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <article class="bg-white border border-[#dde5dc] rounded-[24px] p-6 shadow-xs space-y-4">
                <h2 class="font-display font-bold text-[20px] text-[#17251e] border-b border-[#dde5dc] pb-2.5">
                    Informasi Booking & Lapangan
                </h2>
                <dl class="space-y-2.5 text-[14px]">
                    <div class="flex justify-between gap-2">
                        <dt class="text-[#58605a]">Lapangan</dt>
                        <dd class="font-semibold text-right">{{ $firstSlot?->lapangan?->nama_lapangan }} ({{ $firstSlot?->lapangan?->jenis_lapangan }})</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-[#58605a]">Tanggal Main</dt>
                        <dd class="font-mono-code text-[13px]">{{ $firstSlot?->tanggal?->format('d M Y') }}</dd>
                    </div>
                    <div class="space-y-1">
                        <dt class="text-[#58605a]">Slot Waktu (Snapshot Tarif)</dt>
                        @foreach ($booking->details as $detail)
                            <div class="flex justify-between font-mono-code text-[13px] bg-[#f7f6ef] px-3 py-1.5 rounded-lg">
                                <span class="text-[#174f38]">{{ $detail->slot?->formattedRange() }}</span>
                                <span>Rp {{ number_format((float) $detail->harga_slot, 0, ',', '.') }}</span>
                            </div>
                        @endforeach
                    </div>
                    <div class="flex justify-between gap-2 pt-1 border-t border-[#dde5dc]">
                        <dt class="font-semibold">Total Harga</dt>
                        <dd class="font-display font-bold text-[18px] text-[#174f38]">Rp {{ number_format((float) $booking->total_harga, 0, ',', '.') }}</dd>
                    </div>
                    @if ($booking->catatan)
                        <div class="flex justify-between gap-2">
                            <dt class="text-[#58605a]">Catatan</dt>
                            <dd class="text-right">{{ $booking->catatan }}</dd>
                        </div>
                    @endif
                </dl>
            </article>

            <article class="bg-white border border-[#dde5dc] rounded-[24px] p-6 shadow-xs space-y-4">
                <h2 class="font-display font-bold text-[20px] text-[#17251e] border-b border-[#dde5dc] pb-2.5">
                    Informasi Pelanggan & Pembayaran
                </h2>
                <dl class="space-y-2.5 text-[14px]">
                    <div class="flex justify-between gap-2">
                        <dt class="text-[#58605a]">Nama Pemesan</dt>
                        <dd class="font-semibold">{{ $booking->nama_pelanggan }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-[#58605a]">No. Telepon</dt>
                        <dd class="font-mono-code text-[13px]">{{ $booking->no_telepon }}</dd>
                    </div>
                    @if ($booking->email_pelanggan)
                        <div class="flex justify-between gap-2">
                            <dt class="text-[#58605a]">Email</dt>
                            <dd class="text-[13px]">{{ $booking->email_pelanggan }}</dd>
                        </div>
                    @endif
                    <div class="flex justify-between gap-2">
                        <dt class="text-[#58605a]">Metode Terakhir</dt>
                        <dd class="font-semibold">{{ $latestPay ? $latestPay->channelLabel() : 'Belum dipilih' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2 items-center">
                        <dt class="text-[#58605a]">Status Pembayaran</dt>
                        <dd>
                            @if ($latestPay)
                                <x-status-badge type="payment" :status="$latestPay->status_pembayaran" />
                            @else
                                <span class="text-xs text-[#58605a]">MENUNGGU</span>
                            @endif
                        </dd>
                    </div>
                    @if ($latestPay)
                        <div class="flex justify-between gap-2">
                            <dt class="text-[#58605a]">ID Transaksi Sistem</dt>
                            <dd class="font-mono-code text-[12px] text-[#174f38]">{{ $latestPay->id_transaksi_eksternal }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-[#58605a]">Sudah Dibayar / Sisa</dt>
                            <dd class="font-mono-code text-[13px]">
                                Rp {{ number_format($booking->totalPaid(), 0, ',', '.') }} / Rp {{ number_format($booking->remainingAmount(), 0, ',', '.') }}
                            </dd>
                        </div>
                    @endif
                </dl>
            </article>
        </div>

        <section class="bg-white border border-[#dde5dc] rounded-[24px] p-6 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <h2 class="font-display font-bold text-[18px] text-[#17251e]">Informasi Pembatalan & Refund</h2>
                @if ($refund)
                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        <span class="text-[13px] text-[#58605a]">Persetujuan:</span>
                        <span class="px-2.5 py-0.5 rounded-full text-[12px] font-semibold bg-[#ebf3ea] text-[#17251e]">{{ strtoupper($refund->status_persetujuan) }}</span>
                        <span class="text-[13px] text-[#58605a]">Status Refund:</span>
                        <x-status-badge type="refund" :status="$refund->status_refund" />
                        @if ((float) $refund->nominal_refund > 0)
                            <span class="font-mono-code text-[13px] font-semibold text-[#174f38]">
                                (Rp {{ number_format((float) $refund->nominal_refund, 0, ',', '.') }} via {{ strtoupper((string) $refund->metode_refund) }})
                            </span>
                        @endif
                    </div>
                    <p class="text-[13px] text-[#58605a]">Alasan: {{ $refund->alasan_pembatalan }}</p>
                    @if ($refund->catatan_penolakan)
                        <p class="text-[13px] text-[#410002] font-medium">Alasan Penolakan: {{ $refund->catatan_penolakan }}</p>
                    @endif
                    @if ($refund->catatan_refund)
                        <p class="text-[13px] text-[#002114]">Catatan Refund: {{ $refund->catatan_refund }}</p>
                    @endif
                @else
                    <p class="text-[14px] text-[#58605a]">
                        Belum ada pengajuan pembatalan. Pengajuan pembatalan mengikuti kebijakan pengelola (minimal H-{{ $cancelMinHours }} jam untuk syarat refund).
                    </p>
                @endif
            </div>

            @if ($booking->canRequestCancellation())
                <a href="{{ route('cancellation.create', $booking->kode_booking) }}"
                   class="inline-flex items-center justify-center px-5 py-2.5 rounded-full border border-[#ba1a1a]/40 text-[#ba1a1a] text-[13px] font-semibold hover:bg-[#ffdad6]/40 transition shrink-0">
                    Ajukan Pembatalan
                </a>
            @endif
        </section>

        @if ($booking->notifikasis->isNotEmpty())
            <section class="bg-white border border-[#dde5dc] rounded-[24px] p-6 shadow-xs space-y-4">
                <h2 class="font-display font-bold text-[18px] text-[#17251e]">Notifikasi Booking</h2>
                <div class="space-y-2.5">
                    @foreach ($booking->notifikasis->where('kanal', 'in_app') as $notif)
                        <div class="rounded-[14px] bg-[#f7f6ef] border border-[#dde5dc] px-4 py-3 flex items-start justify-between gap-4">
                            <div>
                                <div class="text-[13px] font-semibold text-[#17251e]">{{ $notif->judul }}</div>
                                <div class="text-[13px] text-[#58605a]">{{ $notif->pesan }}</div>
                            </div>
                            <span class="font-mono-code text-[11px] text-[#58605a] whitespace-nowrap">{{ $notif->dikirim_pada->format('d M H:i') }}</span>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
