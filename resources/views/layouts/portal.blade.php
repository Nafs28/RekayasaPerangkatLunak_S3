<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Portal Pengelola — BLP FUTSAL')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Spline+Sans+Mono:wght@500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght@400;500;600;700" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
        <style>
            body { background-color: #f7f6ef; color: #17251e; font-family: 'Plus Jakarta Sans', sans-serif; }
            h1, h2, h3, .font-display { font-family: 'Instrument Sans', 'Plus Jakarta Sans', sans-serif; }
            .font-mono-code { font-family: 'Spline Sans Mono', monospace; }
        </style>
    @endif
</head>
<body class="min-h-screen bg-[#f7f6ef] text-[#17251e] flex flex-col lg:flex-row">
    @php
        $user = auth()->user();
        $isManagerPortal = $user?->isManager();
    @endphp

    <aside class="bg-[#103d2c] border-b lg:border-b-0 lg:border-r border-[#286b4c] w-full lg:w-[256px] shrink-0 flex flex-col justify-between">
        <div class="p-6 space-y-8">
            <div class="flex items-center justify-between lg:justify-start gap-2.5">
                <a href="{{ $isManagerPortal ? route('manager.dashboard') : route('admin.dashboard') }}" class="flex items-center gap-2.5">
                    <span class="size-9 rounded-full bg-[#b7d96c] flex items-center justify-center text-[#17251e]">
                        <span class="material-symbols-outlined text-[20px]">sports_soccer</span>
                    </span>
                    <div>
                        <div class="font-display font-bold text-[16px] leading-[22px] text-white">BLP FUTSAL</div>
                        <div class="text-[12px] font-semibold text-[#b7d96c] tracking-[0.3px]">
                            {{ $isManagerPortal ? 'Manager / Pengelola' : 'Petugas / Admin' }}
                        </div>
                    </div>
                </a>
                <a href="{{ route('home') }}" class="lg:hidden text-xs font-semibold text-[#b6efd0] underline">Web Utama</a>
            </div>

            <nav class="flex lg:flex-col gap-1 overflow-x-auto pb-1 lg:pb-0">
                @if ($isManagerPortal)
                    @php
                        $managerNav = [
                            ['route' => 'manager.dashboard', 'icon' => 'dashboard', 'label' => 'Overview Manager', 'active' => request()->routeIs('manager.dashboard')],
                            ['route' => 'manager.reports', 'icon' => 'analytics', 'label' => 'Laporan & Rekonsiliasi', 'active' => request()->routeIs('manager.reports')],
                            ['route' => 'manager.history', 'icon' => 'history', 'label' => 'Riwayat Status', 'active' => request()->routeIs('manager.history')],
                        ];
                    @endphp
                    @foreach ($managerNav as $item)
                        <a href="{{ route($item['route']) }}"
                           class="flex items-center gap-2.5 px-4 py-2.5 rounded-[12px] text-[12px] font-semibold tracking-[0.2px] whitespace-nowrap transition {{ $item['active'] ? 'bg-[#b7d96c] text-[#17251e]' : 'text-[#b6efd0] hover:bg-[#174f38]' }}">
                            <span class="material-symbols-outlined text-[17px]">{{ $item['icon'] }}</span>
                            <span>{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                @else
                    @php
                        $adminNav = [
                            ['route' => 'admin.dashboard', 'icon' => 'dashboard', 'label' => 'Dashboard', 'active' => request()->routeIs('admin.dashboard'), 'badge' => null, 'badgeClass' => ''],
                            ['route' => 'admin.fields.index', 'icon' => 'stadium', 'label' => 'Lapangan & Slot', 'active' => request()->routeIs('admin.fields.*'), 'badge' => null, 'badgeClass' => ''],
                            ['route' => 'admin.bookings.index', 'icon' => 'event_note', 'label' => 'Data Booking', 'active' => request()->routeIs('admin.bookings.*'), 'badge' => null, 'badgeClass' => ''],
                            ['route' => 'admin.payments.index', 'icon' => 'payments', 'label' => 'Pembayaran', 'active' => request()->routeIs('admin.payments.*'), 'badge' => $adminPendingPayments ?? 0, 'badgeClass' => request()->routeIs('admin.payments.*') ? 'bg-[#103d2c] text-white' : 'bg-[#b7d96c] text-[#17251e]'],
                            ['route' => 'admin.cancellations.index', 'icon' => 'event_busy', 'label' => 'Pembatalan', 'active' => request()->routeIs('admin.cancellations.*'), 'badge' => $adminPendingCancellations ?? 0, 'badgeClass' => 'bg-[#286b4c] text-white'],
                            ['route' => 'admin.history.index', 'icon' => 'history', 'label' => 'Riwayat & Kebijakan', 'active' => request()->routeIs('admin.history.*'), 'badge' => null, 'badgeClass' => ''],
                        ];
                    @endphp
                    @foreach ($adminNav as $item)
                        <a href="{{ route($item['route']) }}"
                           class="flex items-center justify-between gap-2 px-4 py-2.5 rounded-[12px] text-[12px] font-semibold tracking-[0.2px] whitespace-nowrap transition {{ $item['active'] ? 'bg-[#b7d96c] text-[#17251e]' : 'text-[#b6efd0] hover:bg-[#174f38]' }}">
                            <span class="flex items-center gap-2.5">
                                <span class="material-symbols-outlined text-[17px]">{{ $item['icon'] }}</span>
                                <span>{{ $item['label'] }}</span>
                            </span>
                            @if ($item['badge'] !== null && $item['badge'] > 0)
                                <span class="min-w-[22px] h-5 px-2 rounded-full flex items-center justify-center text-[11px] font-semibold {{ $item['badgeClass'] }}">
                                    {{ $item['badge'] }}
                                </span>
                            @endif
                        </a>
                    @endforeach
                @endif
            </nav>
        </div>

        <div class="border-t border-[#286b4c] p-6 space-y-2">
            <div class="text-xs text-[#b6efd0]/80 truncate">{{ $user?->nama_lengkap }}</div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full flex items-center gap-2.5 px-4 py-2.5 rounded-[12px] text-[12px] font-semibold text-[#b6efd0] hover:bg-[#174f38] transition cursor-pointer">
                    <span class="material-symbols-outlined text-[17px]">logout</span>
                    <span>Logout</span>
                </button>
            </form>
        </div>
    </aside>

    <div class="flex-1 min-w-0">
        <div class="max-w-[1152px] mx-auto p-4 sm:p-8 space-y-8">
            @if (session('success') || session('error') || session('info') || $errors->any())
                <div class="space-y-3">
                    @if (session('success'))
                        <div class="rounded-2xl border border-[#174f38]/30 bg-[#c4fedd] text-[#002114] px-5 py-3.5 text-sm font-medium flex items-start gap-2.5">
                            <span class="material-symbols-outlined text-[18px] mt-0.5">check_circle</span>
                            <div>{{ session('success') }}</div>
                        </div>
                    @endif
                    @if (session('error'))
                        <div class="rounded-2xl border border-[#ba1a1a]/25 bg-[#ffdad6] text-[#410002] px-5 py-3.5 text-sm font-medium flex items-start gap-2.5">
                            <span class="material-symbols-outlined text-[18px] mt-0.5">error</span>
                            <div>{{ session('error') }}</div>
                        </div>
                    @endif
                    @if ($errors->any())
                        <div class="rounded-2xl border border-[#ba1a1a]/25 bg-[#ffdad6] text-[#410002] px-5 py-3.5 text-sm">
                            <ul class="list-disc pl-5 space-y-0.5">
                                @foreach ($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            @endif

            @yield('content')
        </div>
    </div>
</body>
</html>
