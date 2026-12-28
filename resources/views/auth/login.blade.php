<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk ke Portal Pengelola — BLP FUTSAL</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght@400;500;600;700" rel="stylesheet">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
</head>
<body class="min-h-screen bg-[#f7f6ef] text-[#17251e] flex items-center justify-center p-6">
    @php
        $initialRole = old('portal_role', $selectedRole ?? 'petugas');
    @endphp

    <div class="w-full max-w-[448px] space-y-6">
        <div class="flex flex-col items-center gap-2.5 text-center">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                <span class="size-11 rounded-full bg-[#103d2c] text-[#b7d96c] flex items-center justify-center shadow-xs">
                    <span class="material-symbols-outlined text-[22px]">sports_soccer</span>
                </span>
                <span class="font-display font-bold text-[22px] tracking-[-0.5px] text-[#103d2c]">BLP FUTSAL</span>
            </a>
            <span class="inline-flex items-center gap-1.5 bg-[#b6efd0] text-[#002114] px-4 py-1 rounded-full text-[12px] font-semibold">
                <span class="material-symbols-outlined text-[14px]">verified_user</span>
                Portal Internal Pengelola
            </span>
        </div>

        <section class="bg-white border border-[#dde5dc] rounded-[24px] p-8 shadow-md space-y-6">
            <div class="space-y-1">
                <h1 class="font-display font-bold text-[24px] text-[#17251e] tracking-[-0.3px]">Masuk ke Sistem</h1>
                <p class="text-[14px] leading-[21px] text-[#58605a]">
                    Pilih peran Anda dan masukkan kredensial untuk mengakses dashboard operasional atau laporan manager.
                </p>
            </div>

            @if ($errors->any())
                <div class="rounded-[14px] bg-[#ffdad6] border border-[#ba1a1a]/25 text-[#410002] px-4 py-3 text-[13px] font-medium">
                    {{ $errors->first() }}
                </div>
            @endif

            @if (session('success'))
                <div class="rounded-[14px] bg-[#c4fedd] text-[#002114] px-4 py-3 text-[13px] font-medium">
                    {{ session('success') }}
                </div>
            @endif

            <div class="bg-[#ebf3ea] border border-[#dde5dc] rounded-[16px] p-1.5 grid grid-cols-2 gap-1">
                <button type="button" data-role-tab="petugas"
                        class="role-tab flex items-center justify-center gap-1.5 py-2 px-3 rounded-[12px] text-[12px] font-semibold cursor-pointer transition {{ $initialRole === 'petugas' ? 'bg-[#103d2c] text-white' : 'text-[#58605a]' }}">
                    <span class="material-symbols-outlined text-[16px]">manage_accounts</span>
                    <span>Petugas / Admin</span>
                </button>
                <button type="button" data-role-tab="manager"
                        class="role-tab flex items-center justify-center gap-1.5 py-2 px-3 rounded-[12px] text-[12px] font-semibold cursor-pointer transition {{ $initialRole === 'manager' ? 'bg-[#103d2c] text-white' : 'text-[#58605a]' }}">
                    <span class="material-symbols-outlined text-[16px]">analytics</span>
                    <span>Manager</span>
                </button>
            </div>

            <form method="POST" action="{{ route('login.submit') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="portal_role" id="portal_role" value="{{ $initialRole }}">

                <div class="space-y-1.5">
                    <label for="email" class="block text-[12px] font-semibold text-[#17251e]">Email</label>
                    <div class="relative">
                        <span class="material-symbols-outlined text-[16px] text-[#58605a] absolute left-3.5 top-1/2 -translate-y-1/2">person</span>
                        <input id="email" name="email" type="email" required value="{{ old('email') }}"
                               placeholder="petugas@blpfutsal.id"
                               class="w-full rounded-[16px] bg-[#f7f6ef] border border-[#717972] pl-10 pr-4 py-2.5 text-[14px] text-[#17251e] focus:outline-none focus:border-[#174f38]">
                    </div>
                </div>

                <div class="space-y-1.5">
                    <div class="flex items-center justify-between text-[12px]">
                        <label for="password" class="font-semibold text-[#17251e]">Kata Sandi</label>
                        <span class="font-semibold text-[#174f38]">Terhubung Kontrol Akses</span>
                    </div>
                    <div class="relative">
                        <span class="material-symbols-outlined text-[16px] text-[#58605a] absolute left-3.5 top-1/2 -translate-y-1/2">lock</span>
                        <input id="password" name="password" type="password" required placeholder="••••••••••••"
                               class="w-full rounded-[16px] bg-[#f7f6ef] border border-[#717972] pl-10 pr-11 py-2.5 text-[14px] text-[#17251e] focus:outline-none focus:border-[#174f38]">
                        <button type="button" id="toggle-pwd" class="absolute right-3 top-1/2 -translate-y-1/2 text-[#58605a] cursor-pointer">
                            <span class="material-symbols-outlined text-[18px]">visibility</span>
                        </button>
                    </div>
                </div>

                <div id="role-hint" class="bg-[#ebf3ea] rounded-[16px] p-4 flex items-start gap-2.5 text-[13px] text-[#58605a]">
                    <span class="material-symbols-outlined text-[18px] text-[#174f38] mt-0.5">shield</span>
                    <span id="role-hint-text">
                        @if ($initialRole === 'manager')
                            Masuk sebagai <strong>Manager</strong> untuk melihat laporan booking, rekonsiliasi pembayaran, status refund, dan audit log.
                        @else
                            Masuk sebagai <strong>Petugas / Admin</strong> untuk mengelola lapangan, jadwal, booking, pembayaran manual, dan pembatalan.
                        @endif
                    </span>
                </div>

                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 rounded-full bg-[#174f38] text-white py-3 px-6 text-[13px] font-semibold hover:bg-[#103d2c] transition cursor-pointer">
                    <span class="material-symbols-outlined text-[17px]">login</span>
                    <span id="submit-btn-text">{{ $initialRole === 'manager' ? 'Masuk ke Portal Manager' : 'Masuk ke Dashboard Petugas' }}</span>
                </button>
            </form>

            <div class="border-t border-[#dde5dc] pt-4 text-center">
                <a href="{{ route('home') }}" class="text-[12px] font-semibold text-[#174f38] hover:underline">
                    ← Kembali ke Halaman Pelanggan
                </a>
            </div>
        </section>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const tabs = document.querySelectorAll('[data-role-tab]');
            const roleInput = document.getElementById('portal_role');
            const hintText = document.getElementById('role-hint-text');
            const submitText = document.getElementById('submit-btn-text');
            const pwdInput = document.getElementById('password');
            const togglePwd = document.getElementById('toggle-pwd');

            tabs.forEach((tab) => {
                tab.addEventListener('click', () => {
                    const role = tab.dataset.roleTab;
                    roleInput.value = role;
                    tabs.forEach((t) => {
                        t.className = t === tab
                            ? 'role-tab flex items-center justify-center gap-1.5 py-2 px-3 rounded-[12px] text-[12px] font-semibold cursor-pointer transition bg-[#103d2c] text-white'
                            : 'role-tab flex items-center justify-center gap-1.5 py-2 px-3 rounded-[12px] text-[12px] font-semibold cursor-pointer transition text-[#58605a]';
                    });
                    if (role === 'manager') {
                        hintText.innerHTML = 'Masuk sebagai <strong>Manager</strong> untuk melihat laporan booking, rekonsiliasi pembayaran, status refund, dan audit log.';
                        submitText.textContent = 'Masuk ke Portal Manager';
                    } else {
                        hintText.innerHTML = 'Masuk sebagai <strong>Petugas / Admin</strong> untuk mengelola lapangan, jadwal, booking, pembayaran manual, dan pembatalan.';
                        submitText.textContent = 'Masuk ke Dashboard Petugas';
                    }
                });
            });

            togglePwd.addEventListener('click', () => {
                pwdInput.type = pwdInput.type === 'password' ? 'text' : 'password';
            });
        });
    </script>
</body>
</html>
