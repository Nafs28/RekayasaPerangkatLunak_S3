<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'BLP FUTSAL — Booking Lapangan Futsal Terpusat')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Spline+Sans+Mono:wght@500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght@400;500;600;700" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
        <script>
            tailwind.config = {
                theme: {
                    extend: {
                        fontFamily: {
                            sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                            display: ['"Instrument Sans"', 'sans-serif'],
                            mono: ['"Spline Sans Mono"', 'monospace'],
                        }
                    }
                }
            }
        </script>
        <style>
            body { background-color: #f7f6ef; color: #17251e; font-family: 'Plus Jakarta Sans', sans-serif; }
            h1, h2, h3, .font-display { font-family: 'Instrument Sans', 'Plus Jakarta Sans', sans-serif; }
            .font-mono-code { font-family: 'Spline Sans Mono', monospace; }
            @media print { .no-print { display: none !important; } body { background: #fff !important; } }
        </style>
    @endif
</head>
<body class="min-h-screen flex flex-col bg-[#f7f6ef] text-[#17251e]">
    @hasSection('hero_header')
        @yield('hero_header')
    @else
        <header class="bg-[#103d2c] border-b border-[#286b4c] no-print">
            <div class="max-w-[1152px] mx-auto px-4 sm:px-6 py-4 flex flex-wrap items-center justify-between gap-4">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                    <span class="size-9 rounded-full bg-[#b7d96c] flex items-center justify-center text-[#17251e]">
                        <span class="material-symbols-outlined text-[20px]">sports_soccer</span>
                    </span>
                    <span class="font-display font-bold text-[20px] tracking-[-0.5px] text-white">BLP FUTSAL</span>
                </a>

                <nav class="order-3 lg:order-2 w-full lg:w-auto flex flex-wrap items-center justify-center gap-1 bg-[#103d2c]/60 border border-[#286b4c] rounded-full px-2 py-1.5">
                    @php
                        $navItems = [
                            ['route' => 'home', 'label' => 'Home', 'active' => request()->routeIs('home')],
                            ['route' => 'booking.index', 'label' => 'Booking Lapangan', 'active' => request()->routeIs('booking.index', 'booking.form')],
                            ['route' => 'how-to-book', 'label' => 'Cara Booking', 'active' => request()->routeIs('how-to-book')],
                            ['route' => 'booking.status', 'label' => 'Status Booking', 'active' => request()->routeIs('booking.status', 'booking.show', 'booking.receipt', 'cancellation.*')],
                            ['route' => 'about', 'label' => 'Tentang Kami', 'active' => request()->routeIs('about')],
                        ];
                    @endphp
                    @foreach($navItems as $item)
                        <a href="{{ route($item['route']) }}"
                           class="px-4 py-2 rounded-full text-[12px] font-semibold tracking-[0.2px] transition {{ $item['active'] ? 'bg-[#b7d96c] text-[#17251e]' : 'text-white hover:bg-[#174f38]' }}">
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </nav>

                <div class="order-2 lg:order-3 flex items-center gap-2">
                    <a href="{{ route('booking.status') }}"
                       class="hidden sm:inline-flex items-center px-4 py-2 rounded-full border border-[#286b4c] text-[12px] font-semibold tracking-[0.2px] text-white hover:bg-[#174f38] transition">
                        Cek Booking
                    </a>
                    <a href="{{ route('booking.index') }}"
                       class="inline-flex items-center px-4 py-2.5 rounded-full bg-[#b7d96c] text-[#17251e] text-[12px] font-semibold tracking-[0.2px] hover:brightness-95 transition">
                        Book Now
                    </a>
                </div>
            </div>
        </header>
    @endif

    <main class="flex-1">
        @if (session('success') || session('error') || session('info') || $errors->any())
            <div class="max-w-[1152px] mx-auto px-4 sm:px-6 pt-6 no-print">
                @if (session('success'))
                    <div class="rounded-2xl border border-[#174f38]/30 bg-[#c4fedd] text-[#002114] px-5 py-3.5 text-sm font-medium flex items-start gap-2.5">
                        <span class="material-symbols-outlined text-[18px] mt-0.5">check_circle</span>
                        <div>{{ session('success') }}</div>
                    </div>
                @endif
                @if (session('info'))
                    <div class="rounded-2xl border border-[#dde5dc] bg-[#ebf3ea] text-[#002114] px-5 py-3.5 text-sm font-medium flex items-start gap-2.5">
                        <span class="material-symbols-outlined text-[18px] mt-0.5">info</span>
                        <div>{{ session('info') }}</div>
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
                        <div class="font-semibold mb-1">Periksa kembali input Anda:</div>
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
    </main>

    <footer class="bg-[#103d2c] border-t border-[#286b4c] text-[#b6efd0] no-print mt-12">
        <div class="max-w-[1152px] mx-auto px-4 sm:px-6 py-12 grid grid-cols-1 md:grid-cols-12 gap-8">
            <div class="md:col-span-5 space-y-4">
                <div class="flex items-center gap-2.5">
                    <span class="size-9 rounded-full bg-[#b7d96c] flex items-center justify-center text-[#17251e]">
                        <span class="material-symbols-outlined text-[20px]">sports_soccer</span>
                    </span>
                    <span class="font-display font-bold text-[20px] text-white tracking-[-0.2px]">BLP FUTSAL</span>
                </div>
                <p class="text-[14px] leading-[21px] max-w-sm">
                    Platform reservasi lapangan futsal terpusat untuk pelanggan, petugas operasional, dan pengelola venue.
                </p>
            </div>
            <div class="md:col-span-3 space-y-2">
                <h3 class="text-[14px] font-semibold text-[#b7d96c]">Navigasi</h3>
                <ul class="space-y-2 text-[14px]">
                    <li><a href="{{ route('home') }}" class="hover:text-white">Home</a></li>
                    <li><a href="{{ route('booking.index') }}" class="hover:text-white">Booking Lapangan</a></li>
                    <li><a href="{{ route('how-to-book') }}" class="hover:text-white">Cara Booking</a></li>
                    <li><a href="{{ route('booking.status') }}" class="hover:text-white">Status Booking</a></li>
                    <li><a href="{{ route('about') }}" class="hover:text-white">Tentang Kami</a></li>
                </ul>
            </div>
            <div class="md:col-span-4 space-y-2">
                <h3 class="text-[14px] font-semibold text-[#b7d96c]">Kontak Pengelola</h3>
                <div class="flex items-center gap-2 text-[14px]">
                    <span class="material-symbols-outlined text-[16px]">person</span>
                    <span>SAUL (Manager / Pengelola)</span>
                </div>
                <a href="https://wa.me/6281234567890" target="_blank" rel="noopener" class="flex items-center gap-2 text-[14px] hover:text-white">
                    <span class="material-symbols-outlined text-[16px]">chat</span>
                    <span>0812-3456-7890 (WhatsApp Petugas)</span>
                </a>
                <div class="pt-3">
                    <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 text-[12px] font-semibold text-[#b7d96c] hover:underline">
                        <span class="material-symbols-outlined text-[15px]">admin_panel_settings</span>
                        Portal Petugas & Manager
                    </a>
                </div>
            </div>
        </div>
    </footer>
</body>
</html>
