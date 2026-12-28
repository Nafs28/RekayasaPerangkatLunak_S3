@extends('layouts.portal')

@section('title', 'Manajemen Data Booking — BLP FUTSAL')

@section('content')
    <div class="space-y-1">
        <h1 class="font-display font-bold text-[30px] sm:text-[36px] text-[#17251e] tracking-[-0.6px]">
            Manajemen Data Booking
        </h1>
        <p class="text-[14px] text-[#58605a]">
            Kelola seluruh data pemesanan, perbarui informasi pelanggan, tinjau pembayaran, dan proses pembatalan secara terpusat.
        </p>
    </div>

    <form method="GET" action="{{ route('admin.bookings.index') }}"
          class="bg-white border border-[#dde5dc] rounded-[16px] p-4 shadow-xs grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
        <div class="md:col-span-5 space-y-1">
            <label class="block text-[12px] font-semibold text-[#17251e]">Cari Booking / Nama Pelanggan</label>
            <input type="text" name="search" value="{{ $search }}" placeholder="Contoh: BK-2026-... atau Rizky"
                   class="w-full rounded-[12px] bg-[#f7f6ef] border border-[#dde5dc] px-4 py-2.5 text-[14px]">
        </div>
        <div class="md:col-span-3 space-y-1">
            <label class="block text-[12px] font-semibold text-[#17251e]">Filter Tanggal Main</label>
            <input type="date" name="tanggal" value="{{ $tanggal }}"
                   class="w-full rounded-[12px] bg-[#f7f6ef] border border-[#dde5dc] px-4 py-2.5 text-[14px]">
        </div>
        <div class="md:col-span-3 space-y-1">
            <label class="block text-[12px] font-semibold text-[#17251e]">Filter Status Booking</label>
            <select name="status" class="w-full rounded-[12px] bg-[#f7f6ef] border border-[#dde5dc] px-4 py-2.5 text-[14px]">
                <option value="">Semua Status</option>
                @foreach (['sementara' => 'Menunggu Pembayaran', 'menunggu_konfirmasi' => 'Menunggu Konfirmasi', 'terkonfirmasi' => 'Terkonfirmasi', 'dibatalkan' => 'Dibatalkan', 'expired' => 'Kedaluwarsa'] as $val => $label)
                    <option value="{{ $val }}" @selected($status === $val)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="md:col-span-1">
            <button type="submit" class="w-full py-2.5 rounded-full bg-[#174f38] text-white text-[13px] font-semibold cursor-pointer">Filter</button>
        </div>
    </form>

    <div class="bg-white border border-[#dde5dc] rounded-[16px] shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-[#ebf3ea] border-b border-[#dde5dc] text-[12px] font-semibold text-[#17251e]">
                    <tr>
                        <th class="px-4 py-3.5">No. Booking</th>
                        <th class="px-4 py-3.5">Pelanggan</th>
                        <th class="px-4 py-3.5">Lapangan</th>
                        <th class="px-4 py-3.5">Tanggal & Jam</th>
                        <th class="px-4 py-3.5">Metode Bayar</th>
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-4 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#dde5dc] text-[14px]">
                    @forelse ($bookings as $b)
                        @php $slot = $b->details->first()?->slot; @endphp
                        <tr class="hover:bg-[#f7f6ef]/60">
                            <td class="px-4 py-4 font-mono-code text-[13px] font-semibold text-[#174f38]">{{ $b->kode_booking }}</td>
                            <td class="px-4 py-4">
                                <div class="font-semibold text-[#17251e]">{{ $b->nama_pelanggan }}</div>
                                <div class="font-mono-code text-[12px] text-[#58605a]">{{ $b->no_telepon }}</div>
                            </td>
                            <td class="px-4 py-4 text-[#58605a]">{{ $slot?->lapangan?->nama_lapangan }}</td>
                            <td class="px-4 py-4 font-mono-code text-[13px]">
                                <div>{{ $slot?->tanggal?->format('d M Y') }}</div>
                                <div class="text-[12px] text-[#58605a]">{{ $b->details->map(fn($d) => $d->slot?->formattedRange())->filter()->implode(', ') }}</div>
                            </td>
                            <td class="px-4 py-4 text-[#58605a]">{{ $b->latestPembayaran?->channelLabel() ?? '-' }}</td>
                            <td class="px-4 py-4"><x-status-badge type="booking" :status="$b->status_booking" /></td>
                            <td class="px-4 py-4 text-right whitespace-nowrap">
                                <a href="{{ route('admin.bookings.show', $b) }}" class="px-3.5 py-1.5 rounded-full bg-[#174f38] text-white text-[12px] font-semibold hover:bg-[#103d2c]">
                                    Kelola Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-[#58605a]">Tidak ada booking yang cocok dengan filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($bookings->hasPages())
            <div class="p-4 border-t border-[#dde5dc]">{{ $bookings->links() }}</div>
        @endif
    </div>
@endsection
