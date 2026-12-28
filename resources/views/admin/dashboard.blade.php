@extends('layouts.portal')

@section('title', 'Dashboard Operasional Petugas — BLP FUTSAL')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="space-y-1">
            <h1 class="font-display font-bold text-[30px] sm:text-[36px] text-[#17251e] tracking-[-0.6px]">
                Dashboard Operasional Petugas
            </h1>
            <p class="text-[14px] text-[#58605a]">
                Sumber data terpusat untuk verifikasi booking, konfirmasi pembayaran tunai/transfer, dan pembaruan jadwal.
            </p>
        </div>
        <div class="bg-white border border-[#dde5dc] rounded-full px-4 py-2 inline-flex items-center gap-2 text-[13px] font-mono-code font-medium">
            <span class="material-symbols-outlined text-[16px] text-[#174f38]">calendar_today</span>
            <span>{{ now()->format('d M Y') }}</span>
        </div>
    </div>

    @php
        $bs = $report['booking_summary'];
        $ps = $report['payment_summary'];
        $trend = $report['daily_trend'];
        $maxTrend = max(1, collect($trend)->max('count'));
    @endphp

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <article class="bg-white border border-[#dde5dc] rounded-[16px] p-6 shadow-xs space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-[12px] font-semibold text-[#58605a]">Total Booking</span>
                <span class="size-9 rounded-[12px] bg-[#ebf3ea] text-[#174f38] flex items-center justify-center">
                    <span class="material-symbols-outlined text-[18px]">sports_soccer</span>
                </span>
            </div>
            <div class="font-display font-bold text-[36px] text-[#17251e]">{{ $bs['total'] }}</div>
            <div class="text-[12px] font-semibold text-[#58605a]">Semua data terpusat</div>
        </article>

        <article class="bg-white border border-[#dde5dc] rounded-[16px] p-6 shadow-xs space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-[12px] font-semibold text-[#58605a]">Menunggu Pembayaran / Konfirmasi</span>
                <span class="size-9 rounded-[12px] bg-[#fef3c7] text-[#8c5e00] flex items-center justify-center">
                    <span class="material-symbols-outlined text-[18px]">schedule</span>
                </span>
            </div>
            <div class="font-display font-bold text-[36px] text-[#8c5e00]">{{ $bs['pending'] }}</div>
            <div class="text-[12px] font-semibold text-[#58605a]">Perlu cek pembayaran</div>
        </article>

        <article class="bg-white border border-[#dde5dc] rounded-[16px] p-6 shadow-xs space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-[12px] font-semibold text-[#58605a]">Booking Terkonfirmasi</span>
                <span class="size-9 rounded-[12px] bg-[#c4fedd] text-[#174f38] flex items-center justify-center">
                    <span class="material-symbols-outlined text-[18px]">check_circle</span>
                </span>
            </div>
            <div class="font-display font-bold text-[36px] text-[#174f38]">{{ $bs['terkonfirmasi'] }}</div>
            <div class="text-[12px] font-semibold text-[#58605a]">Jadwal terkunci aman</div>
        </article>

        <article class="bg-white border border-[#dde5dc] rounded-[16px] p-6 shadow-xs space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-[12px] font-semibold text-[#58605a]">Dibatalkan / Expired</span>
                <span class="size-9 rounded-[12px] bg-[#ffdad6] text-[#ba1a1a] flex items-center justify-center">
                    <span class="material-symbols-outlined text-[18px]">cancel</span>
                </span>
            </div>
            <div class="font-display font-bold text-[36px] text-[#ba1a1a]">{{ $bs['dibatalkan'] + $bs['expired'] }}</div>
            <div class="text-[12px] font-semibold text-[#58605a]">Slot dibuka kembali</div>
        </article>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <article class="lg:col-span-7 bg-white border border-[#dde5dc] rounded-[20px] p-6 shadow-xs space-y-5">
            <div>
                <h2 class="font-display font-bold text-[20px] text-[#17251e]">Ringkasan Aktivitas Booking 7 Hari Terakhir</h2>
                <p class="text-[13px] text-[#58605a]">Jumlah transaksi booking aktual per hari dari database.</p>
            </div>

            <div class="h-[190px] flex items-end justify-between gap-3 pt-4 border-b border-[#dde5dc] pb-3">
                @foreach ($trend as $bar)
                    @php
                        $pct = max(8, (int) round(($bar['count'] / $maxTrend) * 100));
                    @endphp
                    <div class="flex-1 flex flex-col items-center justify-end gap-2 h-full">
                        <span class="font-mono-code text-[11px] font-semibold text-[#174f38]">{{ $bar['count'] }}</span>
                        <div class="w-full max-w-[42px] rounded-t-[10px] {{ $loop->last ? 'bg-[#b7d96c]' : 'bg-[#174f38]' }}"
                             style="height: {{ $pct }}%"></div>
                        <span class="text-[11px] font-semibold text-[#58605a]">{{ $bar['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </article>

        <article class="lg:col-span-5 bg-white border border-[#dde5dc] rounded-[20px] p-6 shadow-xs space-y-4">
            <div>
                <h2 class="font-display font-bold text-[20px] text-[#17251e]">Status Kanal Pembayaran</h2>
                <p class="text-[13px] text-[#58605a]">Rekapitulasi transaksi Gateway, Transfer Manual, dan Tunai.</p>
            </div>

            <div class="space-y-3 text-[14px]">
                <div class="flex items-center justify-between rounded-[14px] bg-[#f7f6ef] px-4 py-3 border border-[#dde5dc]">
                    <span class="font-semibold text-[#17251e]">Gateway (QRIS / VA)</span>
                    <span class="font-mono-code font-bold text-[#174f38]">{{ $channelBreakdown['gateway'] }} Transaksi</span>
                </div>
                <div class="flex items-center justify-between rounded-[14px] bg-[#f7f6ef] px-4 py-3 border border-[#dde5dc]">
                    <span class="font-semibold text-[#17251e]">Transfer Bank Manual</span>
                    <span class="font-mono-code font-bold text-[#174f38]">{{ $channelBreakdown['manual'] }} Transaksi</span>
                </div>
                <div class="flex items-center justify-between rounded-[14px] bg-[#f7f6ef] px-4 py-3 border border-[#dde5dc]">
                    <span class="font-semibold text-[#17251e]">Tunai di Lokasi</span>
                    <span class="font-mono-code font-bold text-[#174f38]">{{ $channelBreakdown['tunai'] }} Transaksi</span>
                </div>
            </div>

            <div class="border-t border-[#dde5dc] pt-3 flex items-center justify-between text-[13px]">
                <span class="text-[#58605a]">Menunggu Verifikasi Petugas</span>
                <span class="bg-[#fef3c7] text-[#422006] px-3 py-1 rounded-full font-semibold">{{ $channelBreakdown['pending_manual'] }} Pending</span>
            </div>
        </article>
    </div>

    <section class="space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="font-display font-bold text-[22px] text-[#17251e]">Booking Terbaru</h2>
            <a href="{{ route('admin.bookings.index') }}" class="text-[13px] font-semibold text-[#174f38] hover:underline">Kelola Semua Booking →</a>
        </div>

        <div class="bg-white border border-[#dde5dc] rounded-[16px] shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-[#ebf3ea] border-b border-[#dde5dc] text-[12px] font-semibold text-[#17251e]">
                        <tr>
                            <th class="px-4 py-3.5">No. Booking</th>
                            <th class="px-4 py-3.5">Pelanggan</th>
                            <th class="px-4 py-3.5">Lapangan</th>
                            <th class="px-4 py-3.5">Tanggal & Jam</th>
                            <th class="px-4 py-3.5">Pembayaran</th>
                            <th class="px-4 py-3.5">Status</th>
                            <th class="px-4 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#dde5dc] text-[14px]">
                        @forelse ($recentBookings as $b)
                            @php $slot = $b->details->first()?->slot; @endphp
                            <tr class="hover:bg-[#f7f6ef]/60">
                                <td class="px-4 py-3.5 font-mono-code text-[13px] font-semibold text-[#174f38]">{{ $b->kode_booking }}</td>
                                <td class="px-4 py-3.5 font-semibold">{{ $b->nama_pelanggan }}</td>
                                <td class="px-4 py-3.5 text-[#58605a]">{{ $slot?->lapangan?->nama_lapangan }}</td>
                                <td class="px-4 py-3.5 font-mono-code text-[13px]">{{ $slot?->tanggal?->format('d M') }} · {{ $slot?->formattedRange() }}</td>
                                <td class="px-4 py-3.5 text-[#58605a]">{{ $b->latestPembayaran?->channelLabel() ?? '-' }}</td>
                                <td class="px-4 py-3.5"><x-status-badge type="booking" :status="$b->status_booking" /></td>
                                <td class="px-4 py-3.5 text-right">
                                    <a href="{{ route('admin.bookings.show', $b) }}" class="px-3.5 py-1.5 rounded-full border border-[#dde5dc] text-[12px] font-semibold hover:bg-[#ebf3ea]">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-[#58605a]">Belum ada data booking di database.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
@endsection
