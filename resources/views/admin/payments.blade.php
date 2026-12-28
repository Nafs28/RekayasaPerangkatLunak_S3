@extends('layouts.portal')

@section('title', 'Manajemen Pembayaran & Rekonsiliasi — BLP FUTSAL')

@section('content')
    <div class="space-y-1">
        <h1 class="font-display font-bold text-[30px] sm:text-[36px] text-[#17251e] tracking-[-0.6px]">
            Manajemen Pembayaran & Rekonsiliasi
        </h1>
        <p class="text-[14px] text-[#58605a]">
            Verifikasi pembayaran Tunai maupun Transfer Bank secara manual oleh petugas serta pantau callback transaksi Payment Gateway.
        </p>
    </div>

    <div class="bg-[#ebf3ea] border border-[#dde5dc] rounded-[16px] px-5 py-4 flex items-start gap-3 text-[14px] text-[#002114]">
        <span class="material-symbols-outlined text-[18px] text-[#174f38] mt-0.5">verified_user</span>
        <div>
            <strong>Verifikasi Manual Petugas:</strong>
            Mengunggah bukti transfer oleh pelanggan tidak otomatis mengubah status menjadi LUNAS. Pastikan dana tunai atau mutasi transfer benar-benar diterima sebelum menekan <strong>Konfirmasi</strong>.
        </div>
    </div>

    <form method="GET" action="{{ route('admin.payments.index') }}" class="bg-white border border-[#dde5dc] rounded-[16px] p-4 flex flex-wrap items-end gap-3">
        <div>
            <label class="block text-[11px] font-semibold text-[#58605a]">Metode</label>
            <select name="metode" class="rounded-[12px] bg-[#f7f6ef] border border-[#dde5dc] px-3.5 py-2 text-[13px]">
                <option value="">Semua Metode</option>
                <option value="gateway" @selected($metode === 'gateway')>Gateway (QRIS / VA)</option>
                <option value="manual" @selected($metode === 'manual')>Transfer Bank Manual</option>
                <option value="tunai" @selected($metode === 'tunai')>Tunai</option>
            </select>
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-[#58605a]">Status Pembayaran</label>
            <select name="status" class="rounded-[12px] bg-[#f7f6ef] border border-[#dde5dc] px-3.5 py-2 text-[13px]">
                <option value="">Semua Status</option>
                @foreach (['MENUNGGU', 'LUNAS', 'GAGAL', 'KEDALUWARSA', 'REFUND', 'DITOLAK'] as $st)
                    <option value="{{ $st }}" @selected($status === $st)>{{ $st }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="px-5 py-2 rounded-full bg-[#174f38] text-white text-[13px] font-semibold cursor-pointer">Terapkan Filter</button>
    </form>

    <div class="bg-white border border-[#dde5dc] rounded-[16px] shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-[#ebf3ea] border-b border-[#dde5dc] text-[12px] font-semibold text-[#17251e]">
                    <tr>
                        <th class="px-4 py-3.5">No. Booking & Transaksi</th>
                        <th class="px-4 py-3.5">Pelanggan</th>
                        <th class="px-4 py-3.5">Metode</th>
                        <th class="px-4 py-3.5">Nominal & Bukti</th>
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-4 py-3.5 text-right">Aksi Konfirmasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#dde5dc] text-[14px]">
                    @forelse ($payments as $p)
                        <tr>
                            <td class="px-4 py-4">
                                <div class="font-mono-code text-[13px] font-semibold text-[#174f38]">{{ $p->booking?->kode_booking }}</div>
                                <div class="font-mono-code text-[11px] text-[#58605a]">{{ $p->id_transaksi_eksternal }}</div>
                            </td>
                            <td class="px-4 py-4 font-semibold">{{ $p->booking?->nama_pelanggan }}</td>
                            <td class="px-4 py-4 text-[13px]">{{ $p->channelLabel() }}</td>
                            <td class="px-4 py-4 text-[13px]">
                                <div class="font-mono-code font-bold text-[#17251e]">Rp {{ number_format((float) $p->nominal, 0, ',', '.') }}</div>
                                @if ($p->bukti_bayar_path)
                                    <a href="{{ asset('storage/'.$p->bukti_bayar_path) }}" target="_blank"
                                       class="inline-flex items-center gap-1 mt-1 px-2.5 py-0.5 rounded-full bg-[#b6efd0] text-[#002114] text-[11px] font-semibold">
                                        <span class="material-symbols-outlined text-[12px]">visibility</span>
                                        <span>Lihat Bukti</span>
                                    </a>
                                @endif
                                @if ($p->catatan_verifikasi)
                                    <div class="text-[12px] text-[#58605a] mt-0.5">{{ $p->catatan_verifikasi }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-4">
                                <x-status-badge type="payment" :status="$p->status_pembayaran" />
                                @if ($p->is_anomali_late_payment)
                                    <div class="text-[11px] font-semibold text-[#ba1a1a] mt-1">Anomali Late Payment</div>
                                @endif
                            </td>
                            <td class="px-4 py-4 text-right">
                                @if ($p->isManualOrCash() && in_array($p->status_pembayaran, ['MENUNGGU', 'DITOLAK']))
                                    <div class="inline-flex flex-col sm:flex-row items-end gap-1.5">
                                        <form method="POST" action="{{ route('admin.payments.confirm', $p) }}">
                                            @csrf
                                            <button type="submit" class="px-3.5 py-1.5 rounded-full bg-[#174f38] text-white text-[12px] font-semibold cursor-pointer">
                                                {{ $p->status_pembayaran === 'DITOLAK' ? 'Verifikasi Ulang' : 'Konfirmasi' }}
                                            </button>
                                        </form>
                                        @if ($p->status_pembayaran === 'MENUNGGU')
                                            <form method="POST" action="{{ route('admin.payments.reject', $p) }}" class="flex items-center gap-1">
                                                @csrf
                                                <input type="text" name="alasan_penolakan" required placeholder="Alasan..." class="w-28 rounded-full bg-[#f7f6ef] border border-[#dde5dc] px-2.5 py-1 text-[11px]">
                                                <button type="submit" class="px-3 py-1.5 rounded-full bg-[#ffdad6] text-[#410002] text-[12px] font-semibold cursor-pointer">Tolak</button>
                                            </form>
                                        @endif
                                    </div>
                                @elseif ($p->petugasKonfirmasi)
                                    <span class="text-[12px] text-[#58605a]">Oleh {{ $p->petugasKonfirmasi->nama_lengkap }}</span>
                                @else
                                    <span class="text-[12px] text-[#58605a]">Otomatis Gateway</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-[#58605a]">Belum ada transaksi pembayaran.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($payments->hasPages())
            <div class="p-4 border-t border-[#dde5dc]">{{ $payments->links() }}</div>
        @endif
    </div>

    <section class="bg-white border border-[#dde5dc] rounded-[16px] p-6 shadow-xs space-y-3">
        <h2 class="font-display font-bold text-[18px] text-[#17251e]">Audit Log Webhook Payment Gateway</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-[13px]">
                <thead class="bg-[#ebf3ea] text-[12px] font-semibold">
                    <tr>
                        <th class="px-3 py-2.5">Event ID</th>
                        <th class="px-3 py-2.5">Transaksi</th>
                        <th class="px-3 py-2.5">Signature</th>
                        <th class="px-3 py-2.5">Status Penyedia</th>
                        <th class="px-3 py-2.5">Diterima Pada</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#dde5dc]">
                    @forelse ($webhookLogs as $log)
                        <tr>
                            <td class="px-3 py-2.5 font-mono-code">{{ $log->event_id }}</td>
                            <td class="px-3 py-2.5 font-mono-code">{{ $log->pembayaran?->id_transaksi_eksternal ?? '-' }}</td>
                            <td class="px-3 py-2.5">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $log->signature_valid ? 'bg-[#c4fedd] text-[#002114]' : 'bg-[#ffdad6] text-[#410002]' }}">
                                    {{ $log->signature_valid ? 'VALID' : 'INVALID (401)' }}
                                </span>
                            </td>
                            <td class="px-3 py-2.5">{{ $log->status_penyedia }}</td>
                            <td class="px-3 py-2.5 font-mono-code text-[12px]">{{ $log->diterima_pada->format('d M Y H:i:s') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-3 py-4 text-center text-[#58605a]">Belum ada webhook masuk.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
