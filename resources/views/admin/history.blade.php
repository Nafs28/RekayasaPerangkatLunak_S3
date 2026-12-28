@extends('layouts.portal')

@section('title', 'Riwayat Booking, Scheduler & Kebijakan — BLP FUTSAL')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="space-y-1">
            <h1 class="font-display font-bold text-[30px] sm:text-[36px] text-[#17251e] tracking-[-0.6px]">
                Riwayat Booking & Perubahan Status
            </h1>
            <p class="text-[14px] text-[#58605a]">
                Arsip terpusat seluruh transaksi booking beserta log perubahan status, scheduler kedaluwarsa, dan kebijakan venue.
            </p>
        </div>

        <form method="POST" action="{{ route('admin.scheduler.run') }}">
            @csrf
            <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-[#103d2c] text-[#b7d96c] text-[13px] font-semibold hover:bg-[#174f38] cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">schedule_send</span>
                <span>Jalankan Scheduler Kedaluwarsa Sekarang</span>
            </button>
        </form>
    </div>

    <section class="bg-white border border-[#dde5dc] rounded-[20px] p-6 shadow-xs space-y-4">
        <h2 class="font-display font-bold text-[18px] text-[#17251e]">Konfigurasi Kebijakan Venue (BR-06)</h2>
        <form method="POST" action="{{ route('admin.policies.update') }}" class="grid grid-cols-1 sm:grid-cols-5 gap-3 items-end text-[13px]">
            @csrf
            <div>
                <label class="block text-[11px] font-semibold text-[#58605a]">Batas Bayar (Menit)</label>
                <input type="number" name="batas_waktu_bayar_menit" value="{{ $policies['batas_waktu_bayar_menit']->nilai ?? 15 }}" min="5" max="1440" required class="w-full rounded-[10px] bg-[#f7f6ef] border border-[#dde5dc] px-3 py-2">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-[#58605a]">Min. Jam Batal Refund</label>
                <input type="number" name="batas_pembatalan_jam" value="{{ $policies['batas_pembatalan_jam']->nilai ?? 6 }}" min="0" max="168" required class="w-full rounded-[10px] bg-[#f7f6ef] border border-[#dde5dc] px-3 py-2">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-[#58605a]">Persentase DP (%)</label>
                <input type="number" name="persentase_dp" value="{{ $policies['persentase_dp']->nilai ?? 50 }}" min="10" max="90" required class="w-full rounded-[10px] bg-[#f7f6ef] border border-[#dde5dc] px-3 py-2">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-[#58605a]">Persentase Refund (%)</label>
                <input type="number" name="persentase_refund" value="{{ $policies['persentase_refund']->nilai ?? 100 }}" min="0" max="100" required class="w-full rounded-[10px] bg-[#f7f6ef] border border-[#dde5dc] px-3 py-2">
            </div>
            <button type="submit" class="py-2.5 px-4 rounded-full bg-[#174f38] text-white font-semibold cursor-pointer">Simpan Kebijakan</button>
        </form>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <section class="lg:col-span-8 bg-white border border-[#dde5dc] rounded-[16px] shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-[13px]">
                    <thead class="bg-[#ebf3ea] border-b border-[#dde5dc] font-semibold">
                        <tr>
                            <th class="px-4 py-3">Kode</th>
                            <th class="px-4 py-3">Pelanggan</th>
                            <th class="px-4 py-3">Total</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Dibuat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#dde5dc]">
                        @foreach ($bookings as $b)
                            <tr>
                                <td class="px-4 py-3 font-mono-code font-semibold text-[#174f38]">
                                    <a href="{{ route('admin.bookings.show', $b) }}" class="hover:underline">{{ $b->kode_booking }}</a>
                                </td>
                                <td class="px-4 py-3 font-semibold">{{ $b->nama_pelanggan }}</td>
                                <td class="px-4 py-3 font-mono-code">Rp {{ number_format((float) $b->total_harga, 0, ',', '.') }}</td>
                                <td class="px-4 py-3"><x-status-badge type="booking" :status="$b->status_booking" /></td>
                                <td class="px-4 py-3 font-mono-code text-[12px] text-[#58605a]">{{ $b->created_at->format('d M Y H:i') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($bookings->hasPages())
                <div class="p-4 border-t border-[#dde5dc]">{{ $bookings->links() }}</div>
            @endif
        </section>

        <aside class="lg:col-span-4 bg-white border border-[#dde5dc] rounded-[16px] p-5 shadow-xs space-y-4">
            <h2 class="font-display font-bold text-[18px] text-[#17251e]">Log Perubahan Status Terbaru</h2>
            <div class="space-y-3 text-[13px]">
                @foreach ($recentLogs as $log)
                    <div class="border-l-2 border-[#174f38] pl-3 space-y-0.5">
                        <div class="font-semibold text-[#17251e]">
                            {{ $log->booking?->kode_booking }} → {{ strtoupper($log->status_sesudah) }}
                        </div>
                        <div class="text-[#58605a]">{{ $log->catatan }}</div>
                        <div class="text-[11px] font-mono-code text-[#58605a]">
                            Oleh: {{ $log->actor?->nama_lengkap ?? 'Sistem' }} · {{ $log->waktu_perubahan->format('d M H:i') }}
                        </div>
                    </div>
                @endforeach
            </div>
        </aside>
    </div>
@endsection
