@extends('layouts.payment')

@section('title', "Instruksi Pembayaran — {$pembayaran->id_transaksi_eksternal}")

@section('payment_subtitle', $pembayaran->channelLabel())

@section('header_right')
    @if ($pembayaran->expired_at && $pembayaran->status_pembayaran === 'MENUNGGU')
        <span class="inline-flex items-center gap-1.5 bg-[#fef3c7] rounded-full px-3 py-1 font-mono-code text-[12px] font-semibold text-[#422006]">
            <span class="material-symbols-outlined text-[14px]">timer</span>
            <span>Batas: {{ $pembayaran->expired_at->format('H:i') }} WIB</span>
        </span>
    @else
        <x-status-badge type="payment" :status="$pembayaran->status_pembayaran" />
    @endif
@endsection

@section('content')
    <div class="max-w-[680px] mx-auto px-4 sm:px-6 py-10 space-y-6">
        <div class="bg-white border border-[#dde5dc] rounded-[24px] p-6 sm:p-8 shadow-md space-y-6">
            <div class="border-b border-[#dde5dc] pb-5 flex flex-wrap items-start justify-between gap-4">
                <div class="space-y-1.5">
                    <x-status-badge type="payment" :status="$pembayaran->status_pembayaran" />
                    <h1 class="font-display font-bold text-[20px] sm:text-[22px] text-[#17251e] pt-1">
                        @if ($pembayaran->status_pembayaran === 'LUNAS')
                            Pembayaran Berhasil Dikonfirmasi
                        @elseif ($pembayaran->kanal_pembayaran === 'qris')
                            Scan QR Code untuk Membayar
                        @elseif ($pembayaran->isGateway())
                            {{ $pembayaran->channelLabel() }}
                        @elseif ($pembayaran->metode_pembayaran === 'manual')
                            Transfer Bank Manual (BCA)
                        @else
                            Pembayaran Tunai di Lokasi
                        @endif
                    </h1>
                    <div class="text-[14px] text-[#58605a]">
                        Booking: <strong class="font-mono-code text-[#174f38]">{{ $booking->kode_booking }}</strong> ·
                        ID Transaksi: <span class="font-mono-code text-[#17251e]">{{ $pembayaran->id_transaksi_eksternal }}</span>
                    </div>
                </div>

                <div class="text-left sm:text-right">
                    <div class="text-[12px] font-semibold text-[#58605a]">Total Pembayaran</div>
                    <div class="font-display font-bold text-[26px] text-[#174f38]">
                        Rp {{ number_format((float) $pembayaran->nominal, 0, ',', '.') }}
                    </div>
                    <div class="text-[11px] font-semibold uppercase text-[#58605a]">{{ $pembayaran->jenis_pembayaran }}</div>
                </div>
            </div>

            @if ($pembayaran->is_anomali_late_payment)
                <div class="rounded-[16px] bg-[#ffdad6] border border-[#ba1a1a]/30 p-4 text-[#410002] text-[13px] space-y-1">
                    <div class="font-bold flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[18px]">warning</span>
                        <span>Anomali Late Payment Terdeteksi</span>
                    </div>
                    <p>Pembayaran masuk setelah batas waktu berakhir dan slot sudah diambil pelanggan lain. Sistem telah menandai anomali dan memicu proses refund otomatis/eskalasi petugas.</p>
                </div>
            @endif

            @if ($pembayaran->status_pembayaran === 'MENUNGGU')
                @if ($pembayaran->kanal_pembayaran === 'qris')
                    <div class="bg-[#f7f6ef] border border-[#dde5dc] rounded-[24px] p-6 flex flex-col items-center gap-4 text-center">
                        <div class="w-full max-w-[320px] flex items-center justify-between text-[12px]">
                            <span class="bg-[#103d2c] text-[#b7d96c] font-mono-code font-semibold px-2.5 py-1 rounded-[10px]">QRIS</span>
                            <span class="font-semibold text-[#58605a]">NMID: {{ $instruksi['nmid'] ?? 'ID102600428812' }}</span>
                        </div>
                        <div class="bg-white border-2 border-[#174f38]/30 rounded-[24px] p-4 shadow-xs">
                            <img src="{{ $qrDataUri }}" alt="QR Code QRIS BLP FUTSAL" class="size-[216px]">
                        </div>
                        <p class="text-[14px] text-[#58605a] max-w-sm">
                            Buka aplikasi <strong>mobile banking</strong> atau <strong>e-wallet</strong> yang mendukung QRIS, lalu scan kode QR di atas sebelum batas waktu habis.
                        </p>
                    </div>
                @elseif ($pembayaran->isGateway())
                    <div class="bg-[#103d2c] text-white rounded-[20px] p-6 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-[12px] font-semibold text-[#b6efd0]">Nomor Virtual Account ({{ strtoupper(str_replace('_va', '', $pembayaran->kanal_pembayaran)) }})</span>
                            <span class="bg-[#b7d96c] text-[#17251e] font-mono-code text-[11px] font-semibold px-2.5 py-0.5 rounded-full">
                                {{ strtoupper(str_replace('_', ' ', $pembayaran->kanal_pembayaran)) }}
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div id="va-number-text" class="font-mono-code text-[20px] font-semibold text-[#b7d96c] tracking-wider">
                                {{ $instruksi['va_number'] ?? '-' }}
                            </div>
                            <button type="button" onclick="navigator.clipboard?.writeText('{{ preg_replace('/\s+/', '', (string) ($instruksi['va_number'] ?? '')) }}')"
                                    class="inline-flex items-center gap-1.5 bg-[#b7d96c] text-[#17251e] px-4 py-2 rounded-full text-[12px] font-semibold cursor-pointer">
                                <span class="material-symbols-outlined text-[14px]">content_copy</span>
                                <span>Salin Nomor VA</span>
                            </button>
                        </div>
                    </div>

                    <div class="bg-[#f7f6ef] border border-[#dde5dc] rounded-[20px] p-5 space-y-2 text-[14px] text-[#58605a]">
                        <div class="font-display font-bold text-[16px] text-[#17251e]">Instruksi Pembayaran</div>
                        <ol class="list-decimal pl-5 space-y-1">
                            <li>Buka aplikasi Mobile Banking / Internet Banking / ATM bank pilihan Anda.</li>
                            <li>Pilih menu <strong>Transfer &gt; Virtual Account</strong> dan masukkan nomor VA di atas.</li>
                            <li>Periksa nominal <strong>Rp {{ number_format((float) $pembayaran->nominal, 0, ',', '.') }}</strong> atas nama <strong>BLP FUTSAL</strong>.</li>
                            <li>Selesaikan transaksi; sistem akan memperbarui status secara otomatis melalui webhook terverifikasi.</li>
                        </ol>
                    </div>
                @elseif ($pembayaran->metode_pembayaran === 'manual')
                    <div class="bg-[#103d2c] text-white rounded-[20px] p-6 space-y-2">
                        <div class="text-[12px] font-semibold text-[#b6efd0]">Rekening Tujuan Transfer Manual</div>
                        <div class="font-display font-bold text-[18px]">{{ $instruksi['bank_name'] ?? 'Bank BCA' }}</div>
                        <div class="font-mono-code text-[20px] font-semibold text-[#b7d96c]">{{ $instruksi['account_number'] ?? '8420912345' }}</div>
                        <div class="text-[13px] text-[#b6efd0]">a.n. {{ $instruksi['account_holder'] ?? 'BLP FUTSAL' }}</div>
                    </div>

                    <form method="POST" action="{{ route('payment.upload-proof', [$booking->kode_booking, $pembayaran->id_pembayaran]) }}"
                          enctype="multipart/form-data"
                          class="bg-[#f7f6ef] border border-[#dde5dc] rounded-[20px] p-5 space-y-4">
                        @csrf
                        <div class="space-y-1">
                            <h2 class="font-display font-bold text-[16px] text-[#17251e]">Unggah Bukti Transfer</h2>
                            <p class="text-[13px] text-[#58605a]">
                                Bukti transfer akan diperiksa oleh petugas. Status pembayaran tidak otomatis LUNAS sebelum petugas memverifikasi dana masuk.
                            </p>
                        </div>

                        @if ($pembayaran->bukti_bayar_path)
                            <div class="rounded-[12px] bg-[#c4fedd] text-[#002114] px-4 py-2.5 text-[13px] flex items-center justify-between gap-2">
                                <span>Bukti sudah diunggah dan menunggu verifikasi petugas.</span>
                                <a href="{{ asset('storage/'.$pembayaran->bukti_bayar_path) }}" target="_blank" class="font-semibold underline">Lihat File</a>
                            </div>
                        @endif

                        <div class="space-y-2">
                            <input type="file" name="bukti_bayar" accept=".jpg,.jpeg,.png,.webp,.pdf" required
                                   class="block w-full text-[13px] text-[#17251e] file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-[12px] file:font-semibold file:bg-[#174f38] file:text-white hover:file:bg-[#103d2c]">
                            <input type="text" name="catatan_transfer" placeholder="Catatan pengirim / nama rekening (opsional)"
                                   class="w-full rounded-[12px] bg-white border border-[#dde5dc] px-4 py-2.5 text-[13px]">
                        </div>

                        <button type="submit"
                                class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-[#174f38] text-white text-[13px] font-semibold hover:bg-[#103d2c] cursor-pointer">
                            <span class="material-symbols-outlined text-[16px]">upload</span>
                            <span>Kirim Bukti Transfer</span>
                        </button>
                    </form>
                @else
                    <div class="bg-[#ebf3ea] border border-[#dde5dc] rounded-[20px] p-5 space-y-2 text-[14px] text-[#002114]">
                        <div class="font-bold flex items-center gap-2">
                            <span class="material-symbols-outlined text-[18px] text-[#174f38]">store</span>
                            <span>Instruksi Pembayaran Tunai di Lokasi</span>
                        </div>
                        <p>Tunjukkan kode booking <strong class="font-mono-code">{{ $booking->kode_booking }}</strong> di meja resepsionis BLP FUTSAL sebelum batas waktu berakhir agar petugas mencatat dan mengonfirmasi pembayaran Anda.</p>
                    </div>
                @endif
            @else
                <div class="rounded-[18px] bg-[#ebf3ea] border border-[#dde5dc] p-5 space-y-2 text-[14px]">
                    <div class="font-semibold text-[#17251e]">Detail Status Transaksi</div>
                    <div class="text-[#58605a]">{{ $pembayaran->catatan_verifikasi ?: 'Status transaksi: '.$pembayaran->status_pembayaran }}</div>
                    @if ($pembayaran->waktu_bayar)
                        <div class="font-mono-code text-[12px] text-[#174f38]">Waktu terkonfirmasi: {{ $pembayaran->waktu_bayar->format('d M Y H:i:s') }} WIB</div>
                    @endif
                </div>
            @endif

            <div class="flex flex-wrap items-center gap-3 pt-1">
                <a href="{{ route('payment.check-status', [$booking->kode_booking, $pembayaran->id_pembayaran]) }}"
                   class="flex-1 inline-flex items-center justify-center gap-1.5 px-5 py-3 rounded-full bg-[#174f38] text-white text-[13px] font-semibold hover:bg-[#103d2c]">
                    <span class="material-symbols-outlined text-[16px]">refresh</span>
                    <span>Cek Status Pembayaran</span>
                </a>

                @if ($pembayaran->status_pembayaran !== 'LUNAS' && !in_array($booking->status_booking, ['dibatalkan', 'expired']))
                    <a href="{{ route('payment.select', $booking->kode_booking) }}"
                       class="px-5 py-3 rounded-full border border-[#717972] text-[13px] font-semibold text-[#17251e] hover:bg-[#f7f6ef]">
                        Ganti Metode
                    </a>
                @endif

                <a href="{{ route('booking.show', $booking->kode_booking) }}"
                   class="px-5 py-3 rounded-full border border-[#dde5dc] text-[13px] font-semibold text-[#174f38] hover:bg-[#ebf3ea]">
                    Detail & Bukti Booking
                </a>
            </div>

            @if ($isSandbox && $pembayaran->isGateway() && $pembayaran->status_pembayaran === 'MENUNGGU')
                <div class="border-t border-[#dde5dc] pt-4 space-y-2.5">
                    <div class="text-[12px] font-semibold text-[#58605a] flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[15px] text-[#174f38]">science</span>
                        <span>Simulasi Webhook Sandbox (Mengirim Callback Bertanda Tangan HMAC ke Backend)</span>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('payment.sandbox-callback', [$booking->kode_booking, $pembayaran->id_pembayaran]) }}">
                            @csrf
                            <input type="hidden" name="status" value="SUCCESS">
                            <button type="submit" class="px-4 py-1.5 rounded-full bg-[#c4fedd] text-[#002114] text-[12px] font-semibold cursor-pointer">
                                Simulasikan Webhook SUCCESS
                            </button>
                        </form>
                        <form method="POST" action="{{ route('payment.sandbox-callback', [$booking->kode_booking, $pembayaran->id_pembayaran]) }}">
                            @csrf
                            <input type="hidden" name="status" value="FAILED">
                            <button type="submit" class="px-4 py-1.5 rounded-full bg-[#ffdad6] text-[#410002] text-[12px] font-semibold cursor-pointer">
                                Simulasikan Webhook FAILED
                            </button>
                        </form>
                        <form method="POST" action="{{ route('payment.sandbox-callback', [$booking->kode_booking, $pembayaran->id_pembayaran]) }}">
                            @csrf
                            <input type="hidden" name="status" value="EXPIRED">
                            <button type="submit" class="px-4 py-1.5 rounded-full bg-[#dde5dc] text-[#17251e] text-[12px] font-semibold cursor-pointer">
                                Simulasikan Webhook EXPIRED
                            </button>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
