@extends('layouts.payment')

@section('title', "Pilih Metode Pembayaran — {$booking->kode_booking}")

@section('header_right')
    <span class="bg-[#b7d96c] rounded-full px-3 py-1 font-mono-code text-[12px] font-semibold text-[#17251e]">
        {{ $booking->kode_booking }}
    </span>
@endsection

@section('content')
    @php
        $firstSlot = $booking->details->first()?->slot;
    @endphp

    <div class="max-w-[1024px] mx-auto px-4 sm:px-6 py-10 space-y-6">
        <div class="space-y-1.5">
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-[#174f38]/10 text-[#174f38] text-[12px] font-semibold">
                Langkah 1 dari 2 • Pembayaran
            </span>
            <h1 class="font-display font-bold text-[26px] sm:text-[30px] text-[#17251e] tracking-[-0.3px]">
                Pilih Metode Pembayaran
            </h1>
            <p class="text-[14px] text-[#58605a]">
                Pilih metode pembayaran online (verifikasi otomatis Payment Gateway) atau pembayaran manual untuk menyelesaikan booking Anda.
            </p>
        </div>

        <form method="POST" action="{{ route('payment.initiate', $booking->kode_booking) }}"
              class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            @csrf

            <div class="lg:col-span-7 space-y-4">
                @if (!$hasPaid)
                    <div class="bg-white border border-[#dde5dc] rounded-[20px] p-5 space-y-3">
                        <div class="text-[12px] font-semibold text-[#17251e] uppercase tracking-wide">Skema Pembayaran</div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label class="flex items-center justify-between gap-2 p-3.5 rounded-[14px] border cursor-pointer bg-[#f7f6ef] has-[:checked]:bg-[#ebf3ea] has-[:checked]:border-[#174f38] border-[#dde5dc]">
                                <span class="flex items-center gap-2.5">
                                    <input type="radio" name="jenis_pembayaran" value="penuh" checked class="accent-[#174f38]" data-amount="{{ (float) $remaining }}" data-label="Bayar Penuh">
                                    <span class="text-[13px] font-semibold text-[#17251e]">Bayar Penuh (100%)</span>
                                </span>
                                <span class="font-mono-code text-[12px] font-bold text-[#174f38]">Rp {{ number_format((float) $remaining, 0, ',', '.') }}</span>
                            </label>
                            <label class="flex items-center justify-between gap-2 p-3.5 rounded-[14px] border cursor-pointer bg-[#f7f6ef] has-[:checked]:bg-[#ebf3ea] has-[:checked]:border-[#174f38] border-[#dde5dc]">
                                <span class="flex items-center gap-2.5">
                                    <input type="radio" name="jenis_pembayaran" value="dp" class="accent-[#174f38]" data-amount="{{ (float) $dpAmount }}" data-label="Uang Muka (DP {{ $dpPercent }}%)">
                                    <span class="text-[13px] font-semibold text-[#17251e]">DP ({{ $dpPercent }}%)</span>
                                </span>
                                <span class="font-mono-code text-[12px] font-bold text-[#174f38]">Rp {{ number_format((float) $dpAmount, 0, ',', '.') }}</span>
                            </label>
                        </div>
                    </div>
                @else
                    <input type="hidden" name="jenis_pembayaran" value="pelunasan">
                    <div class="bg-[#c4fedd] border border-[#174f38]/20 rounded-[16px] p-4 text-[13px] font-medium text-[#002114]">
                        Pembayaran DP telah tercatat. Pembayaran ini akan memproses <strong>Pelunasan Sisa Tagihan</strong> sebesar Rp {{ number_format((float) $remaining, 0, ',', '.') }}.
                    </div>
                @endif

                <label class="block bg-white border border-[#dde5dc] has-[:checked]:border-2 has-[:checked]:border-[#174f38] rounded-[24px] p-6 shadow-xs cursor-pointer transition">
                    <div class="flex items-start gap-4">
                        <input type="radio" name="kanal_pembayaran" value="qris" checked class="mt-1.5 accent-[#174f38]" data-method-label="QRIS Instan (Otomatis)">
                        <div class="flex-1 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-3">
                                    <span class="size-10 rounded-[14px] bg-[#b6efd0] text-[#174f38] flex items-center justify-center">
                                        <span class="material-symbols-outlined text-[20px]">qr_code_2</span>
                                    </span>
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="font-display font-bold text-[16px] text-[#17251e]">QRIS</span>
                                            <span class="bg-[#103d2c] text-[#b7d96c] font-mono-code text-[11px] font-semibold px-2 py-0.5 rounded-[8px]">QRIS</span>
                                        </div>
                                        <div class="text-[14px] text-[#58605a]">Pembayaran instan dengan scan QR Code</div>
                                    </div>
                                </div>
                                <span class="bg-[#c4fedd] text-[#002114] px-2.5 py-0.5 rounded-full text-[11px] font-semibold">Verifikasi Otomatis</span>
                            </div>
                            <div class="border-t border-[#dde5dc] pt-2.5 flex items-start gap-2 text-[13px] text-[#58605a]">
                                <span class="material-symbols-outlined text-[15px] text-[#174f38] mt-0.5">bolt</span>
                                <span>Mendukung GoPay, OVO, DANA, ShopeePay, dan seluruh mobile banking. Status terverifikasi otomatis oleh webhook tanpa unggah bukti.</span>
                            </div>
                        </div>
                    </div>
                </label>

                <div class="bg-white border border-[#dde5dc] rounded-[24px] p-6 shadow-xs space-y-3">
                    <div class="flex items-start gap-4">
                        <span class="size-10 rounded-[14px] bg-[#ebf3ea] text-[#174f38] flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[20px]">account_balance</span>
                        </span>
                        <div class="flex-1 space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <div class="font-display font-bold text-[16px] text-[#17251e]">Bank Transfer — Virtual Account</div>
                                    <div class="text-[14px] text-[#58605a]">Pembayaran otomatis menggunakan nomor Virtual Account</div>
                                </div>
                                <span class="bg-[#174f38]/10 text-[#174f38] px-2.5 py-0.5 rounded-full text-[11px] font-semibold">Update Otomatis</span>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-1">
                                @foreach (['bca_va' => 'BCA VA', 'bni_va' => 'BNI VA', 'bri_va' => 'BRI VA', 'mandiri_va' => 'Mandiri VA'] as $val => $label)
                                    <label class="flex items-center justify-center gap-1.5 rounded-[12px] border border-[#dde5dc] bg-[#f7f6ef] has-[:checked]:bg-[#103d2c] has-[:checked]:text-[#b7d96c] has-[:checked]:border-[#103d2c] px-3 py-2 cursor-pointer font-mono-code text-[12px] font-semibold text-[#17251e]">
                                        <input type="radio" name="kanal_pembayaran" value="{{ $val }}" class="sr-only" data-method-label="{{ $label }} (Otomatis)">
                                        <span>{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <label class="block bg-white border border-[#dde5dc] has-[:checked]:border-2 has-[:checked]:border-[#174f38] rounded-[24px] p-6 shadow-xs cursor-pointer transition">
                    <div class="flex items-start gap-4">
                        <input type="radio" name="kanal_pembayaran" value="transfer_manual" class="mt-1.5 accent-[#174f38]" data-method-label="Transfer Bank Manual (BCA)">
                        <div class="flex-1 space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-3">
                                    <span class="size-10 rounded-[14px] bg-[#ebf3ea] text-[#174f38] flex items-center justify-center">
                                        <span class="material-symbols-outlined text-[20px]">upload_file</span>
                                    </span>
                                    <div>
                                        <div class="font-display font-bold text-[16px] text-[#17251e]">Transfer Bank Manual (BCA)</div>
                                        <div class="text-[14px] text-[#58605a]">Transfer ke rekening pengelola & unggah bukti transfer</div>
                                    </div>
                                </div>
                                <span class="bg-[#fef3c7] text-[#422006] px-2.5 py-0.5 rounded-full text-[11px] font-semibold">Konfirmasi Petugas</span>
                            </div>
                            <p class="text-[13px] text-[#58605a] border-t border-[#dde5dc] pt-2">
                                Mengunggah bukti tidak langsung melunasi tagihan sebelum diverifikasi oleh petugas.
                            </p>
                        </div>
                    </div>
                </label>

                <label class="block bg-white border border-[#dde5dc] has-[:checked]:border-2 has-[:checked]:border-[#174f38] rounded-[24px] p-6 shadow-xs cursor-pointer transition">
                    <div class="flex items-start gap-4">
                        <input type="radio" name="kanal_pembayaran" value="tunai" class="mt-1.5 accent-[#174f38]" data-method-label="Cash / Tunai di Lokasi">
                        <div class="flex-1 space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-3">
                                    <span class="size-10 rounded-[14px] bg-[#ebf3ea] text-[#58605a] flex items-center justify-center">
                                        <span class="material-symbols-outlined text-[20px]">payments</span>
                                    </span>
                                    <div>
                                        <div class="font-display font-bold text-[16px] text-[#17251e]">Cash / Tunai</div>
                                        <div class="text-[14px] text-[#58605a]">Pembayaran dilakukan langsung kepada petugas di lokasi</div>
                                    </div>
                                </div>
                                <span class="bg-[#fef3c7] text-[#422006] px-2.5 py-0.5 rounded-full text-[11px] font-semibold">Konfirmasi Petugas</span>
                            </div>
                            <p class="text-[13px] text-[#58605a] border-t border-[#dde5dc] pt-2">
                                Pembayaran menunggu konfirmasi manual dari petugas lapangan setelah Anda menyerahkan uang tunai sebelum batas waktu berakhir.
                            </p>
                        </div>
                    </div>
                </label>
            </div>

            <aside class="lg:col-span-5 bg-white border border-[#dde5dc] rounded-[24px] p-6 shadow-xs space-y-5 lg:sticky lg:top-6">
                <div class="flex items-center justify-between border-b border-[#dde5dc] pb-3.5">
                    <h2 class="font-display font-bold text-[20px] text-[#17251e]">Ringkasan Transaksi</h2>
                    <span class="font-mono-code text-[12px] font-semibold text-[#174f38]">{{ $booking->kode_booking }}</span>
                </div>

                <dl class="space-y-2.5 text-[14px]">
                    <div class="flex justify-between gap-2">
                        <dt class="text-[#58605a]">ID Booking</dt>
                        <dd class="font-mono-code font-semibold text-[#17251e]">{{ $booking->kode_booking }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-[#58605a]">Nama Pelanggan</dt>
                        <dd class="font-semibold text-[#17251e]">{{ $booking->nama_pelanggan }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-[#58605a]">Nama Lapangan</dt>
                        <dd class="font-semibold text-right text-[#17251e]">{{ $firstSlot?->lapangan?->nama_lapangan }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-[#58605a]">Tanggal Booking</dt>
                        <dd class="font-mono-code text-[13px]">{{ $firstSlot?->tanggal?->format('d M Y') }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-[#58605a]">Jam Booking</dt>
                        <dd class="font-mono-code text-[13px] text-right">
                            {{ $booking->details->map(fn($d) => $d->slot?->formattedRange())->filter()->implode(', ') }} WIB
                        </dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-[#58605a]">Metode Dipilih</dt>
                        <dd id="selected-method-display" class="font-semibold text-[#174f38]">QRIS Instan (Otomatis)</dd>
                    </div>
                </dl>

                <div class="bg-[#103d2c] text-white rounded-[16px] p-4 flex items-center justify-between">
                    <span class="text-[13px] text-[#b6efd0] font-medium">Total Pembayaran</span>
                    <span id="selected-amount-display" class="font-display font-bold text-[22px] text-[#b7d96c]">
                        Rp {{ number_format((float) $remaining, 0, ',', '.') }}
                    </span>
                </div>

                @if ($booking->batas_waktu_bayar)
                    <div class="text-[12px] text-center text-[#8c5e00] font-semibold">
                        Batas waktu pembayaran: {{ $booking->batas_waktu_bayar->format('d M Y H:i') }} WIB
                    </div>
                @endif

                <div class="space-y-2.5">
                    <button type="submit"
                            class="w-full inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-full bg-[#174f38] text-white text-[14px] font-semibold hover:bg-[#103d2c] transition cursor-pointer">
                        <span>Lanjutkan Pembayaran</span>
                        <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                    </button>
                    <a href="{{ route('booking.show', $booking->kode_booking) }}"
                       class="w-full inline-flex items-center justify-center gap-1.5 px-6 py-3 rounded-full border border-[#dde5dc] text-[#17251e] text-[13px] font-semibold hover:bg-[#f7f6ef]">
                        <span class="material-symbols-outlined text-[16px]">arrow_back</span>
                        <span>Kembali ke Detail Booking</span>
                    </a>
                </div>
            </aside>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const methodInputs = document.querySelectorAll('input[name="kanal_pembayaran"]');
            const schemeInputs = document.querySelectorAll('input[name="jenis_pembayaran"]');
            const methodDisplay = document.getElementById('selected-method-display');
            const amountDisplay = document.getElementById('selected-amount-display');

            methodInputs.forEach((inp) => {
                inp.addEventListener('change', () => {
                    if (inp.checked && inp.dataset.methodLabel) {
                        methodDisplay.textContent = inp.dataset.methodLabel;
                    }
                });
            });

            schemeInputs.forEach((inp) => {
                inp.addEventListener('change', () => {
                    if (inp.checked && inp.dataset.amount) {
                        amountDisplay.textContent = 'Rp ' + Number(inp.dataset.amount).toLocaleString('id-ID');
                    }
                });
            });
        });
    </script>
@endsection
