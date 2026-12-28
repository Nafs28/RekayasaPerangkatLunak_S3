@props(['type' => 'booking', 'status' => ''])

@php
    $normalized = strtolower((string) $status);
    $badge = match ($type.':'.$normalized) {
        'booking:sementara' => ['bg-[#fef3c7] text-[#422006]', 'schedule', 'Menunggu Pembayaran'],
        'booking:menunggu_konfirmasi' => ['bg-[#fef3c7] text-[#422006]', 'schedule', 'Menunggu Konfirmasi'],
        'booking:terkonfirmasi' => ['bg-[#c4fedd] text-[#002114]', 'check_circle', 'Terkonfirmasi'],
        'booking:dibatalkan' => ['bg-[#ffdad6] text-[#410002]', 'cancel', 'Dibatalkan'],
        'booking:expired' => ['bg-[#dde5dc] text-[#58605a]', 'timer_off', 'Kedaluwarsa'],

        'payment:menunggu' => ['bg-[#fef3c7] text-[#422006]', 'hourglass_top', 'MENUNGGU'],
        'payment:lunas' => ['bg-[#c4fedd] text-[#002114]', 'check_circle', 'LUNAS'],
        'payment:gagal' => ['bg-[#ffdad6] text-[#410002]', 'error', 'GAGAL'],
        'payment:ditolak' => ['bg-[#ffdad6] text-[#410002]', 'block', 'DITOLAK'],
        'payment:kedaluwarsa' => ['bg-[#dde5dc] text-[#58605a]', 'timer_off', 'KEDALUWARSA'],
        'payment:refund' => ['bg-[#ebf3ea] text-[#174f38]', 'currency_exchange', 'REFUND'],

        'refund:menunggu' => ['bg-[#fef3c7] text-[#422006]', 'hourglass_top', 'MENUNGGU'],
        'refund:disetujui' => ['bg-[#ebf3ea] text-[#174f38]', 'thumb_up', 'DISETUJUI'],
        'refund:diproses' => ['bg-[#fef3c7] text-[#422006]', 'sync', 'DIPROSES'],
        'refund:berhasil' => ['bg-[#c4fedd] text-[#002114]', 'check_circle', 'BERHASIL'],
        'refund:ditolak' => ['bg-[#ffdad6] text-[#410002]', 'cancel', 'DITOLAK'],
        'refund:gagal' => ['bg-[#ffdad6] text-[#410002]', 'error', 'GAGAL'],

        default => ['bg-[#ebf3ea] text-[#17251e]', 'info', strtoupper((string) $status)],
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[12px] font-semibold tracking-[0.3px] whitespace-nowrap {$badge[0]}"]) }}>
    <span class="material-symbols-outlined text-[13px]">{{ $badge[1] }}</span>
    <span>{{ $badge[2] }}</span>
</span>
