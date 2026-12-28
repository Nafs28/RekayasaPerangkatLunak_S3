@extends('layouts.portal')

@section('title', 'Kelola Lapangan & Slot Jadwal — BLP FUTSAL')

@section('content')
    <div class="space-y-1">
        <h1 class="font-display font-bold text-[30px] sm:text-[36px] text-[#17251e] tracking-[-0.6px]">
            Manajemen Lapangan & Slot Jadwal
        </h1>
        <p class="text-[14px] text-[#58605a]">
            Kelola data lapangan futsal, tarif per jam, jam operasional, dan generate slot jadwal harian tanpa duplikasi.
        </p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <section class="lg:col-span-5 bg-white border border-[#dde5dc] rounded-[20px] p-6 shadow-xs space-y-5">
            <h2 class="font-display font-bold text-[20px] text-[#17251e]">Tambah Lapangan Baru</h2>
            <form method="POST" action="{{ route('admin.fields.store') }}" class="space-y-3.5 text-[13px]">
                @csrf
                <div class="space-y-1">
                    <label class="font-semibold">Nama Lapangan</label>
                    <input type="text" name="nama_lapangan" required placeholder="Contoh: Lapangan B BLP FUTSAL"
                           class="w-full rounded-[12px] bg-[#f7f6ef] border border-[#dde5dc] px-3.5 py-2.5">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1">
                        <label class="font-semibold">Jenis</label>
                        <input type="text" name="jenis_lapangan" required value="Indoor"
                               class="w-full rounded-[12px] bg-[#f7f6ef] border border-[#dde5dc] px-3.5 py-2.5">
                    </div>
                    <div class="space-y-1">
                        <label class="font-semibold">Harga / Jam (Rp)</label>
                        <input type="number" name="harga_per_jam" required min="10000" step="5000" value="150000"
                               class="w-full rounded-[12px] bg-[#f7f6ef] border border-[#dde5dc] px-3.5 py-2.5">
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div class="space-y-1">
                        <label class="font-semibold">Jam Buka</label>
                        <input type="time" name="jam_buka" required value="08:00"
                               class="w-full rounded-[12px] bg-[#f7f6ef] border border-[#dde5dc] px-3 py-2.5">
                    </div>
                    <div class="space-y-1">
                        <label class="font-semibold">Jam Tutup</label>
                        <input type="time" name="jam_tutup" required value="23:00"
                               class="w-full rounded-[12px] bg-[#f7f6ef] border border-[#dde5dc] px-3 py-2.5">
                    </div>
                    <div class="space-y-1">
                        <label class="font-semibold">Status</label>
                        <select name="status" class="w-full rounded-[12px] bg-[#f7f6ef] border border-[#dde5dc] px-3 py-2.5">
                            <option value="aktif">Aktif</option>
                            <option value="maintenance">Maintenance</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="space-y-1">
                    <label class="font-semibold">Deskripsi</label>
                    <textarea name="deskripsi" rows="2" class="w-full rounded-[12px] bg-[#f7f6ef] border border-[#dde5dc] px-3.5 py-2"></textarea>
                </div>
                <button type="submit" class="w-full py-2.5 rounded-full bg-[#174f38] text-white font-semibold hover:bg-[#103d2c] cursor-pointer">
                    Simpan Lapangan & Generate Slot
                </button>
            </form>
        </section>

        <section class="lg:col-span-7 space-y-4">
            @foreach ($lapangans as $field)
                <article class="bg-white border border-[#dde5dc] rounded-[20px] p-6 shadow-xs space-y-4">
                    <form method="POST" action="{{ route('admin.fields.update', $field) }}" class="space-y-3 text-[13px]">
                        @csrf
                        @method('PUT')
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="font-display font-bold text-[18px] text-[#17251e]">{{ $field->nama_lapangan }}</h3>
                            <span class="px-3 py-0.5 rounded-full text-[11px] font-semibold {{ $field->status === 'aktif' ? 'bg-[#c4fedd] text-[#002114]' : 'bg-[#fef3c7] text-[#422006]' }}">
                                {{ strtoupper($field->status) }}
                            </span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="text-[11px] font-semibold text-[#58605a]">Nama</label>
                                <input type="text" name="nama_lapangan" value="{{ $field->nama_lapangan }}" required class="w-full rounded-[10px] bg-[#f7f6ef] border border-[#dde5dc] px-3 py-2">
                            </div>
                            <div>
                                <label class="text-[11px] font-semibold text-[#58605a]">Jenis</label>
                                <input type="text" name="jenis_lapangan" value="{{ $field->jenis_lapangan }}" required class="w-full rounded-[10px] bg-[#f7f6ef] border border-[#dde5dc] px-3 py-2">
                            </div>
                            <div>
                                <label class="text-[11px] font-semibold text-[#58605a]">Harga / Jam</label>
                                <input type="number" name="harga_per_jam" value="{{ (int) $field->harga_per_jam }}" required class="w-full rounded-[10px] bg-[#f7f6ef] border border-[#dde5dc] px-3 py-2">
                            </div>
                        </div>
                        <div class="grid grid-cols-3 gap-3 items-end">
                            <div>
                                <label class="text-[11px] font-semibold text-[#58605a]">Buka</label>
                                <input type="time" name="jam_buka" value="{{ substr((string) $field->jam_buka, 0, 5) }}" required class="w-full rounded-[10px] bg-[#f7f6ef] border border-[#dde5dc] px-3 py-2">
                            </div>
                            <div>
                                <label class="text-[11px] font-semibold text-[#58605a]">Tutup</label>
                                <input type="time" name="jam_tutup" value="{{ substr((string) $field->jam_tutup, 0, 5) }}" required class="w-full rounded-[10px] bg-[#f7f6ef] border border-[#dde5dc] px-3 py-2">
                            </div>
                            <div>
                                <label class="text-[11px] font-semibold text-[#58605a]">Status</label>
                                <select name="status" class="w-full rounded-[10px] bg-[#f7f6ef] border border-[#dde5dc] px-3 py-2">
                                    <option value="aktif" @selected($field->status === 'aktif')>Aktif</option>
                                    <option value="maintenance" @selected($field->status === 'maintenance')>Maintenance</option>
                                    <option value="nonaktif" @selected($field->status === 'nonaktif')>Nonaktif</option>
                                </select>
                            </div>
                        </div>
                        <div class="flex flex-wrap justify-between items-center gap-2 pt-1">
                            <button type="submit" class="px-4 py-2 rounded-full bg-[#174f38] text-white text-[12px] font-semibold cursor-pointer">
                                Update Data Lapangan
                            </button>
                        </div>
                    </form>

                    <form method="POST" action="{{ route('admin.fields.generate-slots', $field) }}"
                          class="border-t border-[#dde5dc] pt-3 flex flex-wrap items-end gap-2 text-[12px]">
                        @csrf
                        <div>
                            <label class="block text-[#58605a] font-semibold">Generate Dari</label>
                            <input type="date" name="dari_tanggal" value="{{ now()->format('Y-m-d') }}" required class="rounded-[10px] bg-[#f7f6ef] border border-[#dde5dc] px-3 py-1.5">
                        </div>
                        <div>
                            <label class="block text-[#58605a] font-semibold">Sampai</label>
                            <input type="date" name="sampai_tanggal" value="{{ now()->addDays(14)->format('Y-m-d') }}" required class="rounded-[10px] bg-[#f7f6ef] border border-[#dde5dc] px-3 py-1.5">
                        </div>
                        <button type="submit" class="px-4 py-2 rounded-full border border-[#174f38] text-[#174f38] font-semibold hover:bg-[#ebf3ea] cursor-pointer">
                            Generate Slot Jadwal
                        </button>
                    </form>
                </article>
            @endforeach
        </section>
    </div>

    <section class="bg-white border border-[#dde5dc] rounded-[20px] p-6 shadow-xs space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2 class="font-display font-bold text-[22px] text-[#17251e]">Kelola Slot Harian</h2>
                <p class="text-[13px] text-[#58605a]">Blokir / buka slot secara manual (slot dengan booking aktif tidak bisa diubah sembarangan).</p>
            </div>
            <form method="GET" action="{{ route('admin.fields.index') }}" class="flex flex-wrap items-center gap-2 text-[13px]">
                <select name="lapangan_id" onchange="this.form.submit()" class="rounded-[12px] bg-[#f7f6ef] border border-[#dde5dc] px-3.5 py-2">
                    @foreach ($lapangans as $field)
                        <option value="{{ $field->id_lapangan }}" @selected($selectedLapangan && $selectedLapangan->id_lapangan === $field->id_lapangan)>{{ $field->nama_lapangan }}</option>
                    @endforeach
                </select>
                <input type="date" name="tanggal" value="{{ $selectedDate }}" onchange="this.form.submit()" class="rounded-[12px] bg-[#f7f6ef] border border-[#dde5dc] px-3.5 py-2">
            </form>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-3">
            @foreach ($slots as $slot)
                <form method="POST" action="{{ route('admin.slots.toggle', $slot) }}" class="rounded-[12px] border border-[#dde5dc] p-3.5 bg-[#f7f6ef] flex flex-col justify-between gap-2">
                    @csrf
                    <div>
                        <div class="font-mono-code text-[13px] font-semibold text-[#17251e]">{{ $slot->formattedRange() }}</div>
                        <div class="text-[11px] font-semibold uppercase mt-0.5 {{ $slot->status_slot === 'tersedia' ? 'text-[#174f38]' : ($slot->status_slot === 'ditahan' ? 'text-[#8c5e00]' : 'text-[#ba1a1a]') }}">
                            {{ $slot->status_slot }}
                        </div>
                    </div>
                    <button type="submit" class="w-full py-1.5 rounded-full text-[11px] font-semibold border border-[#174f38] text-[#174f38] hover:bg-[#ebf3ea] cursor-pointer">
                        Ubah Status
                    </button>
                </form>
            @endforeach
        </div>
    </section>
@endsection
