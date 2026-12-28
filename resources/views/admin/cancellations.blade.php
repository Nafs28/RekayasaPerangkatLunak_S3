@extends('layouts.portal')

@section('title', 'Manajemen Pembatalan & Refund — BLP FUTSAL')

@section('content')
    <div class="space-y-1">
        <h1 class="font-display font-bold text-[30px] sm:text-[36px] text-[#17251e] tracking-[-0.6px]">
            Manajemen Pembatalan & Refund
        </h1>
        <p class="text-[14px] text-[#58605a]">
            Tinjau pengajuan pembatalan pelanggan, verifikasi kelayakan refund sesuai kebijakan pengelola, dan catat bukti pengembalian dana.
        </p>
    </div>

    <div class="bg-[#ebf3ea] border border-[#dde5dc] rounded-[16px] px-5 py-4 flex items-start gap-3 text-[14px] text-[#002114]">
        <span class="material-symbols-outlined text-[18px] text-[#174f38] mt-0.5">policy</span>
        <div>
            <strong>Kebijakan Pengelola:</strong>
            Batas minimal pengajuan pembatalan berhak refund adalah <strong>H-{{ $cancelMinHours }} jam</strong> sebelum jadwal dengan persentase refund <strong>{{ $refundPercent }}%</strong>. Pembayaran online direfund via Payment Gateway, sedangkan pembayaran manual/tunai dicatat petugas.
        </div>
    </div>

    <div class="space-y-4">
        @forelse ($requests as $req)
            @php
                $booking = $req->booking;
                $slot = $booking?->details->first()?->slot;
                $paid = $booking?->totalPaid() ?? 0;
            @endphp
            <article class="bg-white border border-[#dde5dc] rounded-[20px] p-6 shadow-xs space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-[#dde5dc] pb-4">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <span class="font-mono-code font-bold text-[16px] text-[#174f38]">{{ $booking?->kode_booking }}</span>
                            <span class="text-[14px] font-semibold text-[#17251e]">· {{ $booking?->nama_pelanggan }}</span>
                        </div>
                        <div class="text-[13px] text-[#58605a]">
                            {{ $slot?->lapangan?->nama_lapangan }} · {{ $slot?->tanggal?->format('d M Y') }} {{ $slot?->formattedRange() }} ·
                            Dibayar: <strong>Rp {{ number_format($paid, 0, ',', '.') }}</strong>
                        </div>
                        <div class="text-[13px] text-[#17251e]">
                            <strong>Alasan Pelanggan:</strong> {{ $req->alasan_pembatalan }}
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-3 py-1 rounded-full text-[12px] font-semibold bg-[#ebf3ea] text-[#17251e]">
                            Persetujuan: {{ strtoupper($req->status_persetujuan) }}
                        </span>
                        <x-status-badge type="refund" :status="$req->status_refund" />
                    </div>
                </div>

                @if ($req->status_persetujuan === 'menunggu' || $req->status_refund === 'GAGAL')
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
                        <form method="POST" action="{{ route('admin.cancellations.approve', $req) }}" enctype="multipart/form-data"
                              class="lg:col-span-8 bg-[#f7f6ef] rounded-[16px] p-4 space-y-3 text-[13px]">
                            @csrf
                            <div class="font-semibold text-[#17251e]">Setujui Pembatalan & Proses Refund</div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-[11px] font-semibold text-[#58605a]">Layak Refund?</label>
                                    <select name="eligible_for_refund" class="w-full rounded-[10px] bg-white border border-[#dde5dc] px-3 py-2">
                                        <option value="1" @selected((float) $req->nominal_refund > 0)>Ya, Proses Refund</option>
                                        <option value="0" @selected((float) $req->nominal_refund <= 0)>Tidak (Tanpa Refund)</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-[#58605a]">Nominal Refund (Rp)</label>
                                    <input type="number" name="nominal_refund" min="0" max="{{ (int) $paid }}" value="{{ (int) $req->nominal_refund }}"
                                           class="w-full rounded-[10px] bg-white border border-[#dde5dc] px-3 py-2">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-[#58605a]">Bukti Refund Manual (Opsional)</label>
                                    <input type="file" name="bukti_refund" class="w-full text-[11px] pt-1">
                                </div>
                            </div>
                            <div class="flex flex-wrap gap-2 items-center">
                                <input type="text" name="catatan_refund" placeholder="Catatan proses refund..."
                                       class="flex-1 rounded-[10px] bg-white border border-[#dde5dc] px-3 py-2">
                                <button type="submit" class="px-5 py-2 rounded-full bg-[#174f38] text-white text-[12px] font-semibold cursor-pointer">
                                    Setujui & Proses
                                </button>
                            </div>
                        </form>

                        @if ($req->status_persetujuan === 'menunggu')
                            <form method="POST" action="{{ route('admin.cancellations.reject', $req) }}"
                                  class="lg:col-span-4 bg-[#ffdad6]/35 rounded-[16px] p-4 space-y-3 text-[13px]">
                                @csrf
                                <div class="font-semibold text-[#410002]">Tolak Pengajuan</div>
                                <input type="text" name="catatan_penolakan" required placeholder="Alasan penolakan sesuai kebijakan..."
                                       class="w-full rounded-[10px] bg-white border border-[#dde5dc] px-3 py-2">
                                <button type="submit" class="w-full px-4 py-2 rounded-full bg-[#ba1a1a] text-white text-[12px] font-semibold cursor-pointer">
                                    Tolak Pembatalan
                                </button>
                            </form>
                        @endif
                    </div>
                @else
                    <div class="text-[13px] text-[#58605a] flex flex-wrap gap-4">
                        <span>Metode Refund: <strong>{{ strtoupper((string) $req->metode_refund) }}</strong></span>
                        <span>Nominal: <strong>Rp {{ number_format((float) $req->nominal_refund, 0, ',', '.') }}</strong></span>
                        @if ($req->id_refund_penyedia)
                            <span>Ref Gateway: <strong class="font-mono-code">{{ $req->id_refund_penyedia }}</strong></span>
                        @endif
                        @if ($req->pemroses)
                            <span>Diproses Oleh: <strong>{{ $req->pemroses->nama_lengkap }}</strong></span>
                        @endif
                        @if ($req->catatan_penolakan)
                            <span class="text-[#ba1a1a]">Penolakan: {{ $req->catatan_penolakan }}</span>
                        @endif
                    </div>
                @endif
            </article>
        @empty
            <div class="bg-white border border-[#dde5dc] rounded-[16px] p-8 text-center text-[#58605a]">
                Belum ada pengajuan pembatalan.
            </div>
        @endforelse

        @if ($requests->hasPages())
            <div>{{ $requests->links() }}</div>
        @endif
    </div>
@endsection
