@extends('layouts.portal')

@section('title', 'Audit Riwayat Status Manager — BLP FUTSAL')

@section('content')
    <div class="space-y-1">
        <h1 class="font-display font-bold text-[30px] sm:text-[36px] text-[#17251e] tracking-[-0.6px]">
            Riwayat Perubahan Status & Audit
        </h1>
        <p class="text-[14px] text-[#58605a]">
            Jejak audit terpusat untuk setiap perubahan status booking, konfirmasi manual petugas, webhook payment gateway, dan pembatalan.
        </p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white border border-[#dde5dc] rounded-[16px] p-5">
            <div class="text-[12px] font-semibold text-[#58605a]">Total Perubahan Tercatat</div>
            <div class="font-display font-bold text-[32px]">{{ $kpi['total'] }}</div>
        </div>
        <div class="bg-white border border-[#dde5dc] rounded-[16px] p-5">
            <div class="text-[12px] font-semibold text-[#58605a]">Konfirmasi Jadwal</div>
            <div class="font-display font-bold text-[32px] text-[#174f38]">{{ $kpi['konfirmasi'] }}</div>
        </div>
        <div class="bg-white border border-[#dde5dc] rounded-[16px] p-5">
            <div class="text-[12px] font-semibold text-[#58605a]">Pembatalan Dicatat</div>
            <div class="font-display font-bold text-[32px] text-[#ba1a1a]">{{ $kpi['pembatalan'] }}</div>
        </div>
    </div>

    <form method="GET" action="{{ route('manager.history') }}" class="bg-white border border-[#dde5dc] rounded-[16px] p-4 grid grid-cols-1 md:grid-cols-4 gap-3 items-end text-[13px]">
        <div>
            <label class="block text-[11px] font-semibold text-[#58605a]">Cari Booking / Pelanggan / Petugas</label>
            <input type="text" name="search" value="{{ $search }}" class="w-full rounded-[10px] bg-[#f7f6ef] border border-[#dde5dc] px-3 py-2">
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-[#58605a]">Tanggal Perubahan</label>
            <input type="date" name="tanggal" value="{{ $tanggal }}" class="w-full rounded-[10px] bg-[#f7f6ef] border border-[#dde5dc] px-3 py-2">
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-[#58605a]">Status Sesudah</label>
            <select name="status" class="w-full rounded-[10px] bg-[#f7f6ef] border border-[#dde5dc] px-3 py-2">
                <option value="">Semua Perubahan</option>
                @foreach (['sementara', 'menunggu_konfirmasi', 'terkonfirmasi', 'dibatalkan', 'expired'] as $st)
                    <option value="{{ $st }}" @selected($jenisStatus === $st)>{{ strtoupper($st) }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="py-2.5 px-4 rounded-full bg-[#174f38] text-white font-semibold cursor-pointer">Filter Audit</button>
    </form>

    <div class="bg-white border border-[#dde5dc] rounded-[16px] shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-[13px]">
                <thead class="bg-[#ebf3ea] border-b border-[#dde5dc] font-semibold">
                    <tr>
                        <th class="px-4 py-3">Waktu</th>
                        <th class="px-4 py-3">Kode Booking</th>
                        <th class="px-4 py-3">Transisi Status</th>
                        <th class="px-4 py-3">Aktor</th>
                        <th class="px-4 py-3">Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#dde5dc]">
                    @forelse ($logs as $log)
                        <tr>
                            <td class="px-4 py-3 font-mono-code text-[12px]">{{ $log->waktu_perubahan->format('d M Y H:i:s') }}</td>
                            <td class="px-4 py-3 font-mono-code font-semibold text-[#174f38]">{{ $log->booking?->kode_booking }}</td>
                            <td class="px-4 py-3 font-semibold">{{ $log->status_sebelum ?? 'BARU' }} → {{ $log->status_sesudah }}</td>
                            <td class="px-4 py-3">{{ $log->actor?->nama_lengkap ?? 'Sistem / Pelanggan' }}</td>
                            <td class="px-4 py-3 text-[#58605a]">{{ $log->catatan }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-[#58605a]">Belum ada riwayat perubahan status.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())
            <div class="p-4 border-t border-[#dde5dc]">{{ $logs->links() }}</div>
        @endif
    </div>
@endsection
