@extends('layouts.customer')

@section('title', 'Cari Lapangan & Slot Waktu — BLP FUTSAL')

@section('content')
    <div class="max-w-[1152px] mx-auto px-4 sm:px-6 py-10 space-y-8">
        <div class="space-y-1.5 max-w-[700px]">
            <h1 class="font-display font-bold text-[32px] sm:text-[36px] leading-[1.16] tracking-[-0.6px] text-[#17251e]">
                Cari Lapangan Futsal
            </h1>
            <p class="text-[14px] leading-[21px] text-[#58605a]">
                Pilih tanggal, tentukan lapangan, lalu klik satu atau beberapa slot hijau yang masih tersedia. Slot yang sudah terisi atau ditahan tidak dapat dipilih untuk mencegah bentrok jadwal.
            </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <div class="lg:col-span-8 space-y-6">
                <form method="GET" action="{{ route('booking.index') }}"
                      class="bg-white border border-[#dde5dc] rounded-[24px] p-6 shadow-xs space-y-5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label for="tanggal" class="block text-[12px] font-semibold text-[#17251e]">1. Pilih Tanggal Booking</label>
                            <div class="relative">
                                <span class="material-symbols-outlined text-[16px] text-[#174f38] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none">calendar_today</span>
                                <input id="tanggal" name="tanggal" type="date"
                                       min="{{ now()->format('Y-m-d') }}"
                                       value="{{ $selectedDate }}"
                                       onchange="this.form.submit()"
                                       class="w-full rounded-[12px] bg-[#f7f6ef] border border-[#dde5dc] pl-10 pr-4 py-2.5 text-[14px] text-[#17251e] focus:outline-none focus:border-[#174f38]">
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label for="lapangan_id" class="block text-[12px] font-semibold text-[#17251e]">2. Lapangan</label>
                            <div class="relative">
                                <span class="material-symbols-outlined text-[16px] text-[#174f38] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none">stadium</span>
                                <select id="lapangan_id" name="lapangan_id" onchange="this.form.submit()"
                                        class="w-full rounded-[12px] bg-[#ebf3ea] border border-[#dde5dc] pl-10 pr-4 py-2.5 text-[14px] font-semibold text-[#17251e] focus:outline-none focus:border-[#174f38]">
                                    @foreach ($lapangans as $field)
                                        <option value="{{ $field->id_lapangan }}" @selected($selectedLapangan && $selectedLapangan->id_lapangan === $field->id_lapangan)>
                                            {{ $field->nama_lapangan }} (Rp {{ number_format((float) $field->harga_per_jam, 0, ',', '.') }}/jam)
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="bg-[#ebf3ea] rounded-[12px] px-4 py-3 flex items-center gap-2.5 text-[12px] font-semibold text-[#002114]">
                        <span class="material-symbols-outlined text-[16px] text-[#174f38]">info</span>
                        <span>Anda dapat memilih lebih dari 1 slot (multi-slot). Slot sementara ditahan maksimal {{ $holdMinutes }} menit selama proses pembayaran.</span>
                    </div>
                </form>

                <section class="bg-white border border-[#dde5dc] rounded-[24px] p-6 shadow-xs space-y-6">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <h2 class="font-display font-bold text-[24px] text-[#17251e]">3. Pilih Slot Waktu</h2>
                            <p class="text-[14px] text-[#58605a]">Klik satu atau beberapa slot hijau untuk memilih jadwal.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-4 text-[12px] font-semibold">
                            <span class="inline-flex items-center gap-1.5 text-[#17251e]">
                                <span class="size-3.5 rounded-[5px] bg-[#ebf3ea] border border-[#174f38]"></span> Tersedia
                            </span>
                            <span class="inline-flex items-center gap-1.5 text-[#17251e]">
                                <span class="size-3.5 rounded-[5px] bg-[#b7d96c] border border-[#103d2c]"></span> Dipilih
                            </span>
                            <span class="inline-flex items-center gap-1.5 text-[#58605a]">
                                <span class="size-3.5 rounded-[5px] bg-[#dde5dc]"></span> Terisi / Ditahan
                            </span>
                        </div>
                    </div>

                    @if ($isPastDate)
                        <div class="rounded-[16px] border border-[#ba1a1a]/25 bg-[#ffdad6] text-[#410002] p-5 text-sm font-medium flex items-center gap-2.5">
                            <span class="material-symbols-outlined">event_busy</span>
                            <span>Tanggal yang dipilih sudah terlewat. Silakan pilih tanggal hari ini atau mendatang.</span>
                        </div>
                    @elseif ($slots->isEmpty())
                        <div class="rounded-[16px] border border-[#dde5dc] bg-[#f7f6ef] p-6 text-center space-y-1">
                            <div class="font-semibold text-[#17251e]">Belum ada jadwal slot untuk tanggal ini</div>
                            <p class="text-sm text-[#58605a]">Pilih tanggal lain dalam 30 hari ke depan atau hubungi pengelola.</p>
                        </div>
                    @else
                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3" id="slot-grid">
                            @foreach ($slots as $slot)
                                @php
                                    $isPastSlot = $slot->startDateTime()->lte(now());
                                    $available = $slot->isAvailable() && ! $isPastSlot;
                                    $isSelected = $available && in_array($slot->id_slot, $preselectedIds, true);
                                @endphp
                                @if ($available)
                                    <button type="button"
                                            data-slot-btn
                                            data-id="{{ $slot->id_slot }}"
                                            data-range="{{ $slot->formattedRange() }}"
                                            data-price="{{ (float) $slot->harga_slot }}"
                                            aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                                            class="slot-btn text-left rounded-[12px] p-4 transition cursor-pointer {{ $isSelected ? 'bg-[#b7d96c] border-2 border-[#103d2c] text-[#17251e]' : 'bg-[#ebf3ea] border border-[#174f38] text-[#174f38] hover:bg-[#d8ebda]' }}">
                                        <div class="font-mono-code text-[13px] font-medium">{{ $slot->formattedRange() }}</div>
                                        <div class="text-[12px] font-semibold mt-0.5 flex items-center justify-between">
                                            <span class="slot-label">{{ $isSelected ? 'Dipilih' : 'Tersedia' }}</span>
                                            <span>Rp {{ number_format((float) $slot->harga_slot / 1000, 0) }}rb</span>
                                        </div>
                                    </button>
                                @else
                                    <div class="rounded-[12px] p-4 bg-[#dde5dc] border border-[#dde5dc] opacity-65 text-[#58605a] cursor-not-allowed">
                                        <div class="font-mono-code text-[13px] font-medium line-through">{{ $slot->formattedRange() }}</div>
                                        <div class="text-[12px] font-semibold mt-0.5">
                                            {{ $isPastSlot ? 'Lewat Waktu' : ($slot->status_slot === 'ditahan' ? 'Sedang Ditahan' : 'Sudah Terisi') }}
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @endif
                </section>
            </div>

            <aside class="lg:col-span-4 bg-white border border-[#dde5dc] rounded-[24px] p-6 shadow-xs space-y-5 lg:sticky lg:top-6">
                <div class="border-b border-[#dde5dc] pb-4 flex items-center justify-between gap-2">
                    <h2 class="font-display font-bold text-[20px] text-[#17251e]">Ringkasan Pilihan</h2>
                    <span id="summary-badge" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[12px] font-semibold bg-[#c4fedd] text-[#002114]">
                        <span class="material-symbols-outlined text-[13px]">check_circle</span>
                        <span id="summary-badge-text">Pilih Slot</span>
                    </span>
                </div>

                <dl class="space-y-3 text-[14px]">
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-[#58605a]">Lapangan</dt>
                        <dd class="font-semibold text-right text-[#17251e]">{{ $selectedLapangan?->nama_lapangan ?? '-' }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-[#58605a]">Tanggal</dt>
                        <dd class="font-mono-code text-[13px] font-medium text-[#17251e]">{{ $selectedDate }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-[#58605a]">Slot Waktu</dt>
                        <dd id="summary-slots" class="font-mono-code text-[13px] font-bold text-[#174f38] text-right">Belum ada slot</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 border-t border-[#dde5dc] pt-3">
                        <dt class="font-semibold text-[#17251e]">Estimasi Total</dt>
                        <dd id="summary-total" class="font-display font-bold text-[20px] text-[#174f38]">Rp 0</dd>
                    </div>
                </dl>

                <form method="GET" action="{{ route('booking.form') }}" id="proceed-booking-form" class="space-y-3">
                    <div id="selected-slot-inputs"></div>
                    <button type="submit" id="proceed-btn"
                            class="w-full inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-full bg-[#174f38] text-white text-[14px] font-semibold hover:bg-[#103d2c] disabled:opacity-45 disabled:cursor-not-allowed transition cursor-pointer">
                        <span>Cek Ulang & Lanjut Booking</span>
                        <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                    </button>
                </form>

                <p class="text-[12px] text-center text-[#58605a] leading-[17px]">
                    Sistem akan memeriksa ulang ketersediaan slot secara atomik di database sebelum booking disimpan.
                </p>
            </aside>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const buttons = document.querySelectorAll('[data-slot-btn]');
            const summarySlots = document.getElementById('summary-slots');
            const summaryTotal = document.getElementById('summary-total');
            const badgeText = document.getElementById('summary-badge-text');
            const inputsContainer = document.getElementById('selected-slot-inputs');
            const proceedBtn = document.getElementById('proceed-btn');

            const formatRupiah = (n) => 'Rp ' + Number(n).toLocaleString('id-ID');

            function syncSummary() {
                const selected = [];
                buttons.forEach((btn) => {
                    if (btn.getAttribute('aria-pressed') === 'true') {
                        selected.push({
                            id: btn.dataset.id,
                            range: btn.dataset.range,
                            price: Number(btn.dataset.price),
                        });
                    }
                });

                inputsContainer.innerHTML = '';
                if (selected.length === 0) {
                    summarySlots.textContent = 'Belum ada slot';
                    summaryTotal.textContent = 'Rp 0';
                    badgeText.textContent = 'Belum Dipilih';
                    proceedBtn.disabled = true;
                    return;
                }

                proceedBtn.disabled = false;
                badgeText.textContent = selected.length + ' Slot Valid';
                summarySlots.innerHTML = selected.map(s => `<div>${s.range}</div>`).join('');
                const total = selected.reduce((sum, s) => sum + s.price, 0);
                summaryTotal.textContent = formatRupiah(total);

                selected.forEach((s) => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'slot_ids[]';
                    input.value = s.id;
                    inputsContainer.appendChild(input);
                });
            }

            buttons.forEach((btn) => {
                btn.addEventListener('click', () => {
                    const isActive = btn.getAttribute('aria-pressed') === 'true';
                    btn.setAttribute('aria-pressed', isActive ? 'false' : 'true');
                    const label = btn.querySelector('.slot-label');
                    if (isActive) {
                        btn.className = 'slot-btn text-left rounded-[12px] p-4 transition cursor-pointer bg-[#ebf3ea] border border-[#174f38] text-[#174f38] hover:bg-[#d8ebda]';
                        if (label) label.textContent = 'Tersedia';
                    } else {
                        btn.className = 'slot-btn text-left rounded-[12px] p-4 transition cursor-pointer bg-[#b7d96c] border-2 border-[#103d2c] text-[#17251e]';
                        if (label) label.textContent = 'Dipilih';
                    }
                    syncSummary();
                });
            });

            syncSummary();
        });
    </script>
@endsection
