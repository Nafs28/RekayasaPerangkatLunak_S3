@extends('layouts.portal')

@section('title', 'Manager Overview — BLP FUTSAL')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="space-y-1">
            <h1 class="font-display font-bold text-[30px] sm:text-[36px] text-[#17251e] tracking-[-0.6px]">
                Ringkasan Operasional Manager
            </h1>
            <p class="text-[14px] text-[#58605a]">
                Pantau kinerja booking, pendapatan pembayaran terverifikasi, status refund, dan audit perubahan status (akses baca & rekonsiliasi).
            </p>
        </div>
        <a href="{{ route('manager.reports') }}" class="px-5 py-2.5 rounded-full bg-[#174f38] text-white text-[13px] font-semibold">
            Buka Laporan Lengkap →
        </a>
    </div>

    @php
        $bs = $report['booking_summary'];
        $ps = $report['payment_summary'];
        $rs = $report['refund_summary'];
    @endphp

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <article class="bg-white border border-[#dde5dc] rounded-[16px] p-6 shadow-xs space-y-2">
            <div class="text-[12px] font-semibold text-[#58605a]">Total Booking Tercatat</div>
            <div class="font-display font-bold text-[36px] text-[#17251e]">{{ $bs['total'] }}</div>
            <div class="text-[12px] text-[#58605a]">{{ $bs['terkonfirmasi'] }} terkonfirmasi · {{ $bs['pending'] }} pending</div>
        </article>

        <article class="bg-white border border-[#dde5dc] rounded-[16px] p-6 shadow-xs space-y-2">
            <div class="text-[12px] font-semibold text-[#58605a]">Pendapatan Bersih Terverifikasi</div>
            <div class="font-display font-bold text-[28px] text-[#174f38]">Rp {{ number_format((float) $ps['pendapatan_bersih'], 0, ',', '.') }}</div>
            <div class="text-[12px] text-[#58605a]">{{ $ps['berhasil'] }} transaksi lunas ({{ $ps['online'] }} online · {{ $ps['manual'] }} manual)</div>
        </article>

        <article class="bg-white border border-[#dde5dc] rounded-[16px] p-6 shadow-xs space-y-2">
            <div class="text-[12px] font-semibold text-[#58605a]">Pembatalan & Refund</div>
            <div class="font-display font-bold text-[36px] text-[#17251e]">{{ $bs['dibatalkan'] }}</div>
            <div class="text-[12px] text-[#58605a]">{{ $rs['berhasil'] }} refund berhasil · {{ $rs['pending'] }} pending · {{ $rs['anomali_late_payment'] }} anomali</div>
        </article>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <article class="bg-white border border-[#dde5dc] rounded-[20px] p-6 shadow-xs space-y-3">
            <h2 class="font-display font-bold text-[20px] text-[#17251e]">Ringkasan Status Booking</h2>
            <dl class="space-y-2.5 text-[14px]">
                <div class="flex justify-between p-3 rounded-[12px] bg-[#c4fedd]/50"><dt>Booking Terkonfirmasi</dt><dd class="font-mono-code font-bold">{{ $bs['terkonfirmasi'] }}</dd></div>
                <div class="flex justify-between p-3 rounded-[12px] bg-[#fef3c7]/60"><dt>Booking Pending</dt><dd class="font-mono-code font-bold">{{ $bs['pending'] }}</dd></div>
                <div class="flex justify-between p-3 rounded-[12px] bg-[#f7f6ef]"><dt>Booking Kedaluwarsa</dt><dd class="font-mono-code font-bold">{{ $bs['expired'] }}</dd></div>
                <div class="flex justify-between p-3 rounded-[12px] bg-[#ffdad6]/50"><dt>Booking Dibatalkan</dt><dd class="font-mono-code font-bold">{{ $bs['dibatalkan'] }}</dd></div>
            </dl>
        </article>

        <article class="bg-white border border-[#dde5dc] rounded-[20px] p-6 shadow-xs space-y-3">
            <h2 class="font-display font-bold text-[20px] text-[#17251e]">Aktivitas Perubahan Status Terbaru</h2>
            <div class="space-y-2.5 text-[13px]">
                @forelse ($recentActivity as $act)
                    <div class="border-l-2 border-[#174f38] pl-3">
                        <div class="font-semibold text-[#17251e]">{{ $act->booking?->kode_booking }} · {{ $act->status_sesudah }}</div>
                        <div class="text-[#58605a]">{{ $act->catatan }}</div>
                        <div class="text-[11px] font-mono-code text-[#58605a]">{{ $act->actor?->nama_lengkap ?? 'Sistem' }} · {{ $act->waktu_perubahan->format('d M Y H:i') }}</div>
                    </div>
                @empty
                    <p class="text-[#58605a]">Belum ada aktivitas perubahan status.</p>
                @endforelse
            </div>
        </aside>
    </div>
@endsection
