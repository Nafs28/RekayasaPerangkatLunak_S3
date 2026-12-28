<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Modul Pembayaran — BLP FUTSAL')</title>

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
<body class="min-h-screen flex flex-col bg-[#f7f6ef] text-[#17251e]">
    <header class="bg-[#103d2c] border-b border-[#286b4c]">
        <div class="max-w-[1024px] mx-auto px-4 sm:px-6 py-4 flex flex-wrap items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                <span class="size-9 rounded-full bg-[#b7d96c] flex items-center justify-center text-[#17251e]">
                    <span class="material-symbols-outlined text-[20px]">payments</span>
                </span>
                <div>
                    <div class="font-display font-bold text-[16px] leading-[20px] tracking-[-0.4px] text-white">BLP FUTSAL</div>
                    <div class="text-[12px] font-semibold text-[#b6efd0] tracking-[0.3px]">@yield('payment_subtitle', 'Modul Pembayaran Booking')</div>
                </div>
            </a>

            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 bg-[#286b4c]/60 border border-[#286b4c] rounded-full px-3 py-1.5 text-[12px] font-semibold text-white">
                    <span class="material-symbols-outlined text-[14px] text-[#b7d96c]">lock</span>
                    Pembayaran Terenkripsi
                </span>
                @yield('header_right')
            </div>
        </div>
    </header>

    <main class="flex-1">
        @if (session('success') || session('error') || session('info') || $errors->any())
            <div class="max-w-[1024px] mx-auto px-4 sm:px-6 pt-6">
                @if (session('success'))
                    <div class="rounded-2xl border border-[#174f38]/30 bg-[#c4fedd] text-[#002114] px-5 py-3.5 text-sm font-medium flex items-start gap-2">
                        <span class="material-symbols-outlined text-[18px] mt-0.5">check_circle</span>
                        <div>{{ session('success') }}</div>
                    </div>
                @endif
                @if (session('info'))
                    <div class="rounded-2xl border border-[#dde5dc] bg-[#ebf3ea] text-[#002114] px-5 py-3.5 text-sm font-medium flex items-start gap-2">
                        <span class="material-symbols-outlined text-[18px] mt-0.5">info</span>
                        <div>{{ session('info') }}</div>
                    </div>
                @endif
                @if (session('error'))
                    <div class="rounded-2xl border border-[#ba1a1a]/25 bg-[#ffdad6] text-[#410002] px-5 py-3.5 text-sm font-medium flex items-start gap-2">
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
    </main>

    <footer class="bg-white border-t border-[#dde5dc] mt-12">
        <div class="max-w-[1024px] mx-auto px-4 sm:px-6 py-4 flex flex-wrap items-center justify-between gap-2 text-[14px] text-[#58605a]">
            <span>@yield('footer_left', 'BLP FUTSAL • Sistem Pembayaran Booking')</span>
            <span>@yield('footer_right', 'Transaksi digital diverifikasi otomatis oleh payment gateway')</span>
        </div>
    </footer>
</body>
</html>
