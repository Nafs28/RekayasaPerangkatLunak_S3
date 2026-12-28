@extends('layouts.portal')

@section('title', "Detail Booking {$booking->kode_booking} — Portal Admin")

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="space-y-1">
            <a href="{{ route('admin.bookings.index') }}" class="text-[13px] font-semibold text-[#174f38] hover:underline">← Kembali ke Data Booking</a>
            <h1 class="font-display font-bold text-[28px] sm:text-[32px] text-[#17251e]">
                Booking <span class="font-mono-code text-[#174f38]">{{ $booking->kode_booking }}</span>
            </h1>
        </div>
        <x-status-badge type="booking" :status="$booking->status_booking" class="px-4 py-2 text-[13px]" />
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <section class="lg:col-span-6 bg-white border border-[#dde5dc] rounded-[20px] p-6 shadow-xs space-y-4">
            <h2 class="font-display font-bold text-[18px] text-[#17251e]">Edit Data Pelanggan</h2>
            <form method="POST" action="{{ route('admin.bookings.update', $booking) }}" class="space-y-3 text-[13px]">
                @csrf
                @method('PUT')
                <div>
                    <label class="font-semibold">Nama Pelanggan</label>
                    <input type="text" name="nama_pelanggan" value="{{ $booking->nama_pelanggan }}" required class="w-full rounded-[12px] bg-[#f7f6ef] border border-[#dde5dc] px-3.5 py-2">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="font-semibold">No. Telepon</label>
                        <input type="text" name="no_telepon" value="{{ $booking->no_telepon }}" required class="w-full rounded-[12px] bg-[#f7f6ef] border border-[#dde5dc] px-3.5 py-2">
                    </div>
                    <div>
                        <label class="font-semibold">Email</label>
                        <input type="email" name="email_pelanggan" value="{{ $booking->email_pelanggan }}" class="w-full rounded-[12px] bg-[#f7f6ef] border border-[#dde5dc] px-3.5 py-2">
                    </div>
                </div>
                <div>
                    <label class="font-semibold">Catatan</label>
                    <textarea name="catatan" rows="2" class="w-full rounded-[12px] bg-[#f7f6ef] border border-[#dde5dc] px-3.5 py-2">{{ $booking->catatan }}</textarea>
                </div>
                <button type="submit" class="px-5 py-2 rounded-full bg-[#174f38] text-white font-semibold cursor-pointer">Simpan Perubahan</button>
            </form>

            @if (!in_array($booking->status_booking, ['dibatalkan', 'expired']))
                <form method="POST" action="{{ route('admin.bookings.cancel', $booking) }}" class="border-t border-[#dde5dc] pt-4 space-y-2 text-[13px]">
                    @csrf
                    <div class="font-semibold text-[#ba1a1a]">Batalkan Booking oleh Petugas</div>
                    <input type="text" name="alasan_pembatalan" required placeholder="Alasan pembatalan oleh petugas..."
                           class="w-full rounded-[12px] bg-[#f7f6ef] border border-[#dde5dc] px-3.5 py-2">
                    <button type="submit" class="px-5 py-2 rounded-full bg-[#ffdad6] text-[#410002] font-semibold cursor-pointer">
                        Batalkan & Proses Refund
                    </button>
                </form>
            @endif
        </section>

        <section class="lg:col-span-6 bg-white border border-[#dde5dc] rounded-[20px] p-6 shadow-xs space-y-4">
            <h2 class="font-display font-bold text-[18px] text-[#17251e]">Transaksi Pembayaran</h2>
            @forelse ($booking->pembayarans as $pay)
                <div class="rounded-[14px] bg-[#f7f6ef] border border-[#dde5dc] p-4 space-y-2 text-[13px]">
                    <div class="flex items-center justify-between">
                        <span class="font-mono-code font-semibold text-[#174f38]">{{ $pay->id_transaksi_eksternal }}</span>
                        <x-status-badge type="payment" :status="$pay->status_pembayaran" />
                    </div>
                    <div class="flex justify-between">
                        <span>{{ $pay->channelLabel() }} ({{ strtoupper($pay->jenis_pembayaran) }})</span>
                        <span class="font-bold">Rp {{ number_format((float) $pay->nominal, 0, ',', '.') }}</span>
                    </div>
                    @if ($pay->bukti_bayar_path)
                        <a href="{{ asset('storage/'.$pay->bukti_bayar_path) }}" target="_blank" class="inline-block text-[12px] font-semibold text-[#174f38] underline">Lihat Bukti Transfer</a>
                    @endif
                    @if ($pay->isManualOrCash() && $pay->status_pembayaran === 'MENUNGGU')
                        <div class="flex flex-wrap gap-2 pt-1">
                            <form method="POST" action="{{ route('admin.payments.confirm', $pay) }}">
                                @csrf
                                <button type="submit" class="px-4 py-1.5 rounded-full bg-[#174f38] text-white text-[12px] font-semibold cursor-pointer">Konfirmasi Lunas</button>
                            </form>
                            <form method="POST" action="{{ route('admin.payments.reject', $pay) }}" class="flex gap-1.5">
                                @csrf
                                <input type="text" name="alasan_penolakan" required placeholder="Alasan tolak..." class="rounded-full bg-white border border-[#dde5dc] px-3 py-1 text-[12px]">
                                <button type="submit" class="px-3.5 py-1.5 rounded-full bg-[#ffdad6] text-[#410002] text-[12px] font-semibold cursor-pointer">Tolak</button>
                            </form>
                        </div>
                    @endif
                </div>
            @empty
                <p class="text-[13px] text-[#58605a]">Belum ada transaksi pembayaran.</p>
            @endforelse
        </section>
    </div>

    <section class="bg-white border border-[#dde5dc] rounded-[20px] p-6 shadow-xs space-y-3">
        <h2 class="font-display font-bold text-[18px] text-[#17251e]">Riwayat Perubahan Status</h2>
        <div class="space-y-2 text-[13px]">
            @foreach ($booking->riwayatStatuses as $log)
                <div class="flex flex-wrap items-center justify-between gap-2 bg-[#f7f6ef] rounded-[12px] px-4 py-2.5">
                    <div>
                        <span class="font-semibold text-[#17251e]">{{ $log->status_sebelum ?? 'BARU' }} → {{ $log->status_sesudah }}</span>
                        <span class="text-[#58605a]">· {{ $log->catatan }}</span>
                    </div>
                    <span class="font-mono-code text-[12px] text-[#58605a]">
                        {{ $log->actor?->nama_lengkap ?? 'Sistem / Pelanggan' }} · {{ $log->waktu_perubahan->format('d M Y H:i') }}
                    </span>
                </div>
            @endforeach
        </div>
    </section>
@endsection
