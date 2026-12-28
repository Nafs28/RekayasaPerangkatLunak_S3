@extends('layouts.portal')

@section('title', 'Laporan & Rekonsiliasi Transaksi — Manager BLP FUTSAL')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="space-y-1">
            <h1 class="font-display font-bold text-[30px] sm:text-[36px] text-[#17251e] tracking-[-0.6px]">
                Laporan Booking, Pembayaran & Rekonsiliasi
            </h1>
            <p class="text-[14px] text-[#58605a]">
                Data laporan aktual langsung dari database untuk audit keuangan, status refund, dan rekonsiliasi transaksi.
            </p>
        </div>

        <a href="{{ route('manager.reports.export', $filters) }}"
           class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-[#103d2c] text-[#b7d96c] text-[13px] font-semibold">
            <span class="material-symbols-outlined text-[16px]">download</span>
            <span>Unduh CSV Rekonsiliasi</span>
        </a>
    </div>

    <form method="GET" action="{{ route('manager.reports') }}"
          class="bg-white border border-[#dde5dc] rounded-[16px] p-5 shadow-xs grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end text-[13px]">
        <div>
            <label class="block text-[11px] font-semibold text-[#58605a]">Cari Kode / Pelanggan</label>
            <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" class="w-full rounded-[10px] bg-[#f7f6ef] border border-[#dde5dc] px-3 py-2">
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-[#58605a]">Dari Tanggal</label>
            <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="w-full rounded-[10px] bg-[#f7f6ef] border border-[#dde5dc] px-3 py-2">
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-[#58605a]">Sampai Tanggal</label>
            <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="w-full rounded-[10px] bg-[#f7f6ef] border border-[#dde5dc] px-3 py-2">
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-[#58605a]">Lapangan</label>
            <select name="id_lapangan" class="w-full rounded-[10px] bg-[#f7f6ef] border border-[#dde5dc] px-3 py-2">
                <option value="">Semua Lapangan</option>
                @foreach ($lapangans as $l)
                    <option value="{{ $l->id_lapangan }}" @selected(($filters['id_lapangan'] ?? '') == $l->id_lapangan)>{{ $l->nama_lapangan }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-[#58605a]">Metode Bayar</label>
            <select name="metode_pembayaran" class="w-full rounded-[10px] bg-[#f7f6ef] border border-[#dde5dc] px-3 py-2">
                <option value="">Semua Metode</option>
                <option value="gateway" @selected(($filters['metode_pembayaran'] ?? '') === 'gateway')>Online (Gateway)</option>
                <option value="manual" @selected(($filters['metode_pembayaran'] ?? '') === 'manual')>Transfer Manual</option>
                <option value="tunai" @selected(($filters['metode_pembayaran'] ?? '') === 'tunai')>Tunai</option>
            </select>
        </div>
        <button type="submit" class="py-2.5 px-4 rounded-full bg-[#174f38] text-white font-semibold cursor-pointer">Terapkan</button>
    </form>

    @php
        $bs = $report['booking_summary'];
        $ps = $report['payment_summary'];
        $rs = $report['refund_summary'];
    @endphp

    <div class="grid grid-cols-2 lg:grid-cols-6 gap-3 text-[13px]">
        <div class="bg-white border border-[#dde5dc] rounded-[14px] p-4"><div class="text-[#58605a]">Total Booking</div><div class="font-display font-bold text-[24px]">{{ $bs['total'] }}</div></div>
        <div class="bg-white border border-[#dde5dc] rounded-[14px] p-4"><div class="text-[#58605a]">Terkonfirmasi</div><div class="font-display font-bold text-[24px] text-[#174f38]">{{ $bs['terkonfirmasi'] }}</div></div>
        <div class="bg-white border border-[#dde5dc] rounded-[14px] p-4"><div class="text-[#58605a]">Pending</div><div class="font-display font-bold text-[24px] text-[#8c5e00]">{{ $bs['pending'] }}</div></div>
        <div class="bg-white border border-[#dde5dc] rounded-[14px] p-4"><div class="text-[#58605a]">Kedaluwarsa</div><div class="font-display font-bold text-[24px]">{{ $bs['expired'] }}</div></div>
        <div class="bg-white border border-[#dde5dc] rounded-[14px] p-4"><div class="text-[#58605a]">Dibatalkan</div><div class="font-display font-bold text-[24px] text-[#ba1a1a]">{{ $bs['dibatalkan'] }}</div></div>
        <div class="bg-white border border-[#dde5dc] rounded-[14px] p-4"><div class="text-[#58605a]">Refund Berhasil</div><div class="font-display font-bold text-[24px] text-[#174f38]">{{ $rs['berhasil'] }}</div></div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-[14px]">
        <div class="bg-white border border-[#dde5dc] rounded-[16px] p-5 space-y-2">
            <div class="font-semibold text-[#17251e]">Rekap Pembayaran</div>
            <div class="flex justify-between"><span class="text-[#58605a]">Total Transaksi</span><strong>{{ $ps['total_transaksi'] }}</strong></div>
            <div class="flex justify-between"><span class="text-[#58605a]">Online (Gateway)</span><strong>{{ $ps['online'] }}</strong></div>
            <div class="flex justify-between"><span class="text-[#58605a]">Manual / Tunai</span><strong>{{ $ps['manual'] }}</strong></div>
        </div>
        <div class="bg-white border border-[#dde5dc] rounded-[16px] p-5 space-y-2">
            <div class="font-semibold text-[#17251e]">Status Transaksi</div>
            <div class="flex justify-between"><span class="text-[#58605a]">Pembayaran Berhasil</span><strong class="text-[#174f38]">{{ $ps['berhasil'] }}</strong></div>
            <div class="flex justify-between"><span class="text-[#58605a]">Pembayaran Gagal / Ditolak</span><strong class="text-[#ba1a1a]">{{ $ps['gagal'] }}</strong></div>
            <div class="flex justify-between"><span class="text-[#58605a]">Refund Pending</span><strong>{{ $rs['pending'] }}</strong></div>
        </div>
        <div class="bg-[#103d2c] text-white rounded-[16px] p-5 space-y-2">
            <div class="text-[#b6efd0] font-semibold">Rekonsiliasi Nominal</div>
            <div class="flex justify-between"><span>Gross Lunas</span><strong>Rp {{ number_format((float) $ps['nominal_lunas'], 0, ',', '.') }}</strong></div>
            <div class="flex justify-between"><span>Total Refund</span><strong>Rp {{ number_format((float) $rs['nominal_berhasil'], 0, ',', '.') }}</strong></div>
            <div class="flex justify-between border-t border-[#286b4c] pt-2 text-[#b7d96c]"><span>Net Revenue</span><strong>Rp {{ number_format((float) $ps['pendapatan_bersih'], 0, ',', '.') }}</strong></div>
        </div>
    </div>

    <div class="bg-white border border-[#dde5dc] rounded-[16px] shadow-xs overflow-hidden">
        <div class="px-5 py-4 border-b border-[#dde5dc] font-display font-bold text-[18px]">Tabel Rekonsiliasi Transaksi</div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-[13px]">
                <thead class="bg-[#ebf3ea] border-b border-[#dde5dc] font-semibold">
                    <tr>
                        <th class="px-4 py-3">Kode Booking</th>
                        <th class="px-4 py-3">ID Transaksi</th>
                        <th class="px-4 py-3">Metode</th>
                        <th class="px-4 py-3">Nominal</th>
                        <th class="px-4 py-3">Status Bayar</th>
                        <th class="px-4 py-3">Status Rekonsiliasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#dde5dc]">
                    @forelse ($report['reconciliation'] as $row)
                        @php $p = $row['pembayaran']; @endphp
                        <tr>
                            <td class="px-4 py-3 font-mono-code font-semibold text-[#174f38]">{{ $row['booking']?->kode_booking }}</td>
                            <td class="px-4 py-3 font-mono-code">{{ $p->id_transaksi_eksternal }}</td>
                            <td class="px-4 py-3">{{ $p->channelLabel() }}</td>
                            <td class="px-4 py-3 font-mono-code font-semibold">Rp {{ number_format((float) $p->nominal, 0, ',', '.') }}</td>
                            <td class="px-4 py-3"><x-status-badge type="payment" :status="$p->status_pembayaran" /></td>
                            <td class="px-4 py-3 font-mono-code text-[12px] font-semibold">{{ $row['recon_status'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-[#58605a]">Belum ada transaksi pada periode filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
