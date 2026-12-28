@extends('layouts.customer')

@section('title', 'Formulir Booking Lapangan — BLP FUTSAL')

@section('content')
    <div class="max-w-[1152px] mx-auto px-4 sm:px-6 py-10 space-y-6">
        <div>
            <a href="{{ route('booking.index', ['lapangan_id' => $lapangan->id_lapangan, 'tanggal' => $slots->first()->tanggal->format('Y-m-d')]) }}"
               class="inline-flex items-center gap-1.5 text-[14px] font-semibold text-[#174f38] hover:underline">
                <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                <span>Kembali ke Pilihan Jadwal</span>
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <section class="lg:col-span-7 bg-white border border-[#dde5dc] rounded-[24px] p-6 sm:p-8 shadow-xs space-y-6">
                <div class="space-y-1.5">
                    <h1 class="font-display font-bold text-[30px] sm:text-[36px] leading-[1.16] tracking-[-0.6px] text-[#17251e]">
                        Formulir Booking Lapangan
                    </h1>
                    <p class="text-[14px] leading-[21px] text-[#58605a]">
                        Lengkapi data pemesan di bawah ini. Tidak perlu membuat akun; kode booking unik akan dibuat otomatis setelah form dikirim.
                    </p>
                </div>

                <form method="POST" action="{{ route('booking.store') }}" class="space-y-5">
                    @csrf
                    @foreach ($slots as $slot)
                        <input type="hidden" name="slot_ids[]" value="{{ $slot->id_slot }}">
                    @endforeach

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label for="nama_pelanggan" class="block text-[12px] font-semibold text-[#17251e]">Nama Lengkap Pelanggan *</label>
                            <input id="nama_pelanggan" name="nama_pelanggan" type="text" required
                                   value="{{ old('nama_pelanggan') }}"
                                   placeholder="Contoh: Rizky Pratama"
                                   class="w-full rounded-[12px] bg-[#f7f6ef] border border-[#dde5dc] px-4 py-3 text-[14px] text-[#17251e] focus:outline-none focus:border-[#174f38]">
                        </div>

                        <div class="space-y-1.5">
                            <label for="no_telepon" class="block text-[12px] font-semibold text-[#17251e]">Nomor Telepon / WhatsApp *</label>
                            <div class="relative">
                                <span class="material-symbols-outlined text-[16px] text-[#58605a] absolute left-3.5 top-1/2 -translate-y-1/2">call</span>
                                <input id="no_telepon" name="no_telepon" type="text" required
                                       value="{{ old('no_telepon') }}"
                                       placeholder="0812-3456-7890"
                                       class="w-full rounded-[12px] bg-[#f7f6ef] border border-[#dde5dc] pl-10 pr-4 py-3 text-[14px] text-[#17251e] focus:outline-none focus:border-[#174f38]">
                            </div>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label for="email_pelanggan" class="block text-[12px] font-semibold text-[#17251e]">Email Pelanggan (Opsional — untuk notifikasi & bukti booking)</label>
                        <input id="email_pelanggan" name="email_pelanggan" type="email"
                               value="{{ old('email_pelanggan') }}"
                               placeholder="nama@email.com"
                               class="w-full rounded-[12px] bg-[#f7f6ef] border border-[#dde5dc] px-4 py-3 text-[14px] text-[#17251e] focus:outline-none focus:border-[#174f38]">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="space-y-1">
                            <span class="block text-[12px] font-semibold text-[#17251e]">Lapangan Dipilih</span>
                            <div class="rounded-[12px] bg-[#ebf3ea] border border-[#dde5dc] px-3.5 py-2.5 text-[13px] font-semibold text-[#17251e]">
                                {{ $lapangan->nama_lapangan }}
                            </div>
                        </div>
                        <div class="space-y-1">
                            <span class="block text-[12px] font-semibold text-[#17251e]">Tanggal Main</span>
                            <div class="rounded-[12px] bg-[#ebf3ea] border border-[#dde5dc] px-3.5 py-2.5 font-mono-code text-[13px] text-[#17251e]">
                                {{ $slots->first()->tanggal->locale('id')->isoFormat('D MMM YYYY') }}
                            </div>
                        </div>
                        <div class="space-y-1">
                            <span class="block text-[12px] font-semibold text-[#17251e]">Jumlah Slot</span>
                            <div class="rounded-[12px] bg-[#ebf3ea] border border-[#dde5dc] px-3.5 py-2.5 font-mono-code text-[13px] font-semibold text-[#174f38]">
                                {{ $slots->count() }} Slot ({{ $slots->count() }} Jam)
                            </div>
                        </div>
                    </div>

                    <div class="bg-[#ebf3ea] border border-[#dde5dc] rounded-[16px] p-4 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-1.5 text-[12px] font-semibold text-[#174f38]">
                                <span class="material-symbols-outlined text-[16px]">payments</span>
                                Pembayaran Melalui Modul PAY
                            </span>
                            <span class="bg-[#174f38]/10 text-[#174f38] px-2.5 py-0.5 rounded-full text-[11px] font-semibold">Langkah Berikutnya</span>
                        </div>
                        <p class="text-[13px] leading-[20px] text-[#58605a]">
                            Setelah mengirim form ini, slot akan ditahan sementara selama <strong>{{ $holdMinutes }} menit</strong> dan Anda diarahkan ke halaman <strong>Pilih Metode Pembayaran</strong> (<strong>QRIS</strong>, <strong>Virtual Account</strong>, <strong>Transfer Bank Manual</strong>, atau <strong>Cash di Lokasi</strong>).
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <label for="catatan" class="block text-[12px] font-semibold text-[#17251e]">Catatan / Detail Booking (Opsional)</label>
                        <textarea id="catatan" name="catatan" rows="3"
                                  placeholder="Contoh: Tim Garuda FC, butuh rompi latihan jika tersedia"
                                  class="w-full rounded-[12px] bg-[#f7f6ef] border border-[#dde5dc] px-4 py-3 text-[14px] text-[#17251e] focus:outline-none focus:border-[#174f38]">{{ old('catatan') }}</textarea>
                    </div>

                    <button type="submit"
                            class="w-full inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-full bg-[#174f38] text-white text-[14px] font-semibold hover:bg-[#103d2c] transition cursor-pointer">
                        <span>Kirim Booking & Lanjut Bayar</span>
                        <span class="material-symbols-outlined text-[18px]">send</span>
                    </button>
                </form>
            </section>

            <aside class="lg:col-span-5 bg-white border border-[#dde5dc] rounded-[24px] p-6 shadow-xs space-y-5">
                <div class="border-b border-[#dde5dc] pb-4 flex items-center justify-between">
                    <h2 class="font-display font-bold text-[20px] text-[#17251e]">Ringkasan Booking</h2>
                    <span class="inline-flex items-center gap-1 bg-[#c4fedd] text-[#002114] px-2.5 py-1 rounded-full text-[12px] font-semibold">
                        <span class="material-symbols-outlined text-[13px]">check_circle</span>
                        Slot Tersedia
                    </span>
                </div>

                <dl class="space-y-3 text-[14px]">
                    <div class="flex items-start justify-between gap-2">
                        <dt class="text-[#58605a]">Lapangan</dt>
                        <dd class="font-semibold text-right text-[#17251e]">{{ $lapangan->nama_lapangan }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-[#58605a]">Tanggal</dt>
                        <dd class="font-mono-code text-[13px] font-medium text-[#17251e]">{{ $slots->first()->tanggal->format('d M Y') }}</dd>
                    </div>
                    <div class="space-y-1.5 border-t border-[#dde5dc] pt-3">
                        <dt class="text-[#58605a] text-[12px] font-semibold">Rincian Slot Dipilih</dt>
                        @foreach ($slots as $slot)
                            <div class="flex items-center justify-between font-mono-code text-[13px] bg-[#f7f6ef] px-3 py-2 rounded-[10px]">
                                <span class="text-[#174f38] font-medium">{{ $slot->formattedRange() }}</span>
                                <span class="text-[#17251e]">Rp {{ number_format((float) $slot->harga_slot, 0, ',', '.') }}</span>
                            </div>
                        @endforeach
                    </div>
                    <div class="flex items-center justify-between border-t border-[#dde5dc] pt-3">
                        <dt class="font-semibold text-[#17251e]">Total Tarif</dt>
                        <dd class="font-display font-bold text-[22px] text-[#174f38]">Rp {{ number_format((float) $totalHarga, 0, ',', '.') }}</dd>
                    </div>
                </dl>

                <div class="rounded-[14px] bg-[#ebf3ea] p-4 flex items-start gap-2.5 text-[13px] text-[#58605a]">
                    <span class="material-symbols-outlined text-[18px] text-[#174f38] shrink-0">info</span>
                    <span>Harga per slot dikunci sebagai snapshot saat booking dibuat sehingga perubahan tarif lapangan tidak memengaruhi transaksi Anda.</span>
                </div>
            </aside>
        </div>
    </div>
@endsection
