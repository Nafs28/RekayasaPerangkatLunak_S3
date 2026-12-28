@extends('layouts.customer')

@section('title', "Ajukan Pembatalan {$booking->kode_booking} — BLP FUTSAL")

@section('content')
    @php
        $firstSlot = $booking->details->first()?->slot;
        $latestPay = $booking->latestPembayaran;
    @endphp

    <div class="max-w-[1024px] mx-auto px-4 sm:px-6 py-10 space-y-6">
        <a href="{{ route('booking.show', $booking->kode_booking) }}" class="inline-flex items-center gap-1.5 text-[14px] font-semibold text-[#174f38] hover:underline">
            <span class="material-symbols-outlined text-[18px]">arrow_back</span>
            <span>Kembali ke Detail Booking</span>
        </a>

        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="space-y-1">
                <div class="text-[12px] font-semibold uppercase tracking-[0.6px] text-[#174f38]">Pengajuan Pembatalan Pelanggan</div>
                <h1 class="font-display font-bold text-[32px] sm:text-[36px] text-[#17251e] tracking-[-0.6px]">Ajukan Pembatalan Booking</h1>
                <p class="text-[14px] text-[#58605a] max-w-[672px]">
                    Lengkapi alasan pembatalan di bawah ini. Setiap pengajuan akan diperiksa dan diproses oleh petugas sesuai kebijakan pengelola yang berlaku.
                </p>
            </div>
            <div class="bg-white border border-[#dde5dc] rounded-full px-4 py-2 flex items-center gap-2 text-[13px]">
                <span class="font-semibold text-[#58605a]">Nomor Booking</span>
                <span class="font-mono-code font-bold text-[#174f38]">{{ $booking->kode_booking }}</span>
            </div>
        </div>

        <section class="bg-white border border-[#dde5dc] rounded-[24px] p-6 shadow-xs space-y-4">
            <div class="flex items-center justify-between border-b border-[#dde5dc] pb-3">
                <h2 class="font-semibold text-[16px] text-[#17251e]">Ringkasan Jadwal yang Dibatalkan</h2>
                <x-status-badge type="booking" :status="$booking->status_booking" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-[14px]">
                <div>
                    <div class="text-[12px] font-semibold text-[#58605a]">Lapangan</div>
                    <div class="font-semibold text-[#17251e]">{{ $firstSlot?->lapangan?->nama_lapangan }} ({{ $firstSlot?->lapangan?->jenis_lapangan }})</div>
                </div>
                <div>
                    <div class="text-[12px] font-semibold text-[#58605a]">Tanggal & Jam Main</div>
                    <div class="font-mono-code text-[13px] font-medium text-[#174f38]">
                        {{ $firstSlot?->tanggal?->format('d M Y') }} • {{ $booking->details->map(fn($d) => $d->slot?->formattedRange())->filter()->implode(', ') }}
                    </div>
                </div>
                <div>
                    <div class="text-[12px] font-semibold text-[#58605a]">Pemesan</div>
                    <div class="font-semibold text-[#17251e]">{{ $booking->nama_pelanggan }}</div>
                </div>
                <div>
                    <div class="text-[12px] font-semibold text-[#58605a]">Status Pembayaran & Kebijakan</div>
                    <div class="text-[13px] text-[#17251e]">
                        {{ $latestPay ? $latestPay->channelLabel().' — '.$latestPay->status_pembayaran : 'Belum ada pembayaran' }}
                    </div>
                </div>
            </div>

            <div class="rounded-[12px] p-3.5 text-[13px] {{ $policy['eligible_for_refund'] ? 'bg-[#c4fedd] text-[#002114]' : 'bg-[#ebf3ea] text-[#17251e]' }}">
                {{ $policy['policy_note'] }}
            </div>
        </section>

        @if ($policy['can_cancel'])
            <section class="bg-white border border-[#dde5dc] rounded-[24px] p-6 sm:p-8 shadow-xs space-y-6">
                <div class="border-b border-[#dde5dc] pb-3">
                    <h2 class="font-display font-bold text-[20px] text-[#17251e]">Formulir Alasan Pembatalan</h2>
                    <p class="text-[14px] text-[#58605a]">Pilih alasan utama pembatalan agar petugas dapat memverifikasi pengajuan Anda dengan cepat.</p>
                </div>

                <form method="POST" action="{{ route('cancellation.store', $booking->kode_booking) }}" class="space-y-5">
                    @csrf

                    <fieldset class="space-y-3">
                        <legend class="text-[14px] font-semibold text-[#17251e] mb-1">Alasan Pembatalan</legend>

                        @php
                            $reasons = [
                                ['Perubahan Jadwal Tim', 'Anggota tim berhalangan hadir atau jadwal bertabrakan.'],
                                ['Kesalahan Pemilihan Tanggal / Jam', 'Ingin membatalkan slot ini untuk memesan jadwal lain.'],
                                ['Kondisi Darurat / Lainnya', 'Alasan mendesak di luar jadwal rutin tim.'],
                            ];
                        @endphp

                        @foreach ($reasons as $idx => [$title, $desc])
                            <label class="flex items-start gap-3 p-4 rounded-[16px] border cursor-pointer transition {{ old('alasan_utama', 'Perubahan Jadwal Tim') === $title ? 'bg-[#ebf3ea] border-2 border-[#174f38]' : 'bg-[#f7f6ef] border-[#dde5dc]' }}">
                                <input type="radio" name="alasan_utama" value="{{ $title }}" class="mt-1 accent-[#174f38]"
                                       @checked(old('alasan_utama', $idx === 0 ? $title : '') === $title)>
                                <div>
                                    <div class="text-[13px] font-semibold text-[#17251e]">{{ $title }}</div>
                                    <div class="text-[13px] text-[#58605a]">{{ $desc }}</div>
                                </div>
                            </label>
                        @endforeach
                    </fieldset>

                    <div class="space-y-1.5">
                        <label for="keterangan_tambahan" class="block text-[13px] font-semibold text-[#17251e]">
                            Keterangan Tambahan <span class="font-normal text-[#58605a]">(Opsional)</span>
                        </label>
                        <textarea id="keterangan_tambahan" name="keterangan_tambahan" rows="3"
                                  placeholder="Jelaskan detail tambahan jika ada..."
                                  class="w-full rounded-[16px] bg-white border border-[#717972] px-4 py-3 text-[14px] focus:outline-none focus:border-[#174f38]">{{ old('keterangan_tambahan') }}</textarea>
                    </div>

                    <label class="flex items-center gap-2.5 rounded-[12px] bg-[#ebf3ea] px-4 py-3 text-[13px] text-[#002114] cursor-pointer">
                        <input type="checkbox" name="konfirmasi_kebijakan" value="1" required class="accent-[#174f38]">
                        <span>Saya memahami bahwa pengajuan pembatalan ini akan ditinjau oleh petugas sesuai kebijakan pengelola yang berlaku.</span>
                    </label>

                    <div class="flex flex-wrap items-center justify-end gap-3 pt-2">
                        <a href="{{ route('booking.show', $booking->kode_booking) }}"
                           class="px-5 py-2.5 rounded-full border border-[#dde5dc] text-[13px] font-semibold text-[#17251e] hover:bg-[#f7f6ef]">
                            Batal
                        </a>
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 px-6 py-2.5 rounded-full bg-[#ba1a1a] text-white text-[13px] font-semibold hover:brightness-95 cursor-pointer">
                            <span class="material-symbols-outlined text-[16px]">cancel</span>
                            <span>Ajukan Pembatalan</span>
                        </button>
                    </div>
                </form>
            </section>
        @endif
    </div>
@endsection
