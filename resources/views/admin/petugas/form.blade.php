@extends('layouts.panel')

@php
    $edit = $user->exists;
    $judulHalaman = $edit ? 'Edit petugas' : 'Form petugas';
    $input = 'mt-2 h-10 w-full rounded-xl border bg-white px-3 text-sm text-ink placeholder:text-muted focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
    $label = 'block text-xs font-medium text-ink';
    $border = fn ($f) => $errors->has($f) ? 'border-red-400' : 'border-line';
    $statusAkun = old('status', $user->status ?? 'active');
@endphp

@section('title', $judulHalaman)
@section('breadcrumb', $judulHalaman)

@section('content')
    <div>
        <p class="text-[10px] font-semibold uppercase tracking-wider text-brand">Admin / Manajemen Perpustakaan</p>
        <h1 class="mt-1 text-2xl font-bold text-ink">{{ $judulHalaman }}</h1>
        <p class="mt-3 text-sm text-muted">Akun petugas dipakai untuk login dan melayani peminjaman.</p>
    </div>

    <div class="flex flex-wrap gap-3">
        <x-button variant="secondary" :href="route('admin.petugas.index')">
            <x-lucide-arrow-right class="size-4 rotate-180" /> Kembali ke data petugas
        </x-button>
    </div>

    @if ($errors->any())
        <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
            Data belum bisa disimpan. Periksa kolom yang ditandai merah di bawah.
        </div>
    @endif

    <div class="grid items-start gap-6 lg:grid-cols-3">
        {{-- Kolom kiri --}}
        <div class="lg:col-span-2">
            <form method="POST" novalidate autocomplete="off"
                  action="{{ $edit ? route('admin.petugas.update', $user) : route('admin.petugas.store') }}">
                @csrf
                @if ($edit) @method('PUT') @endif

                <section class="rounded-xl border border-line bg-white p-6">
                    <div class="flex items-center gap-3">
                        <span class="flex size-10 items-center justify-center rounded-xl bg-soft text-brand">
                            <x-lucide-circle-user-round class="size-5" />
                        </span>
                        <div>
                            <h2 class="text-sm font-semibold text-ink">Informasi petugas</h2>
                            <p class="mt-0.5 text-[11px] text-muted">Field bertanda * wajib diisi.</p>
                        </div>
                    </div>

                    <div class="mt-6 space-y-6">
                        <div>
                            <label for="nama_lengkap" class="{{ $label }}">Nama lengkap *</label>
                            <input id="nama_lengkap" type="text" name="nama_lengkap" maxlength="150"
                                   value="{{ old('nama_lengkap', $user->nama_lengkap) }}"
                                   class="{{ $input }} {{ $border('nama_lengkap') }}">
                            @error('nama_lengkap') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="email" class="{{ $label }}">Email *</label>
                            <input id="email" type="email" name="email" maxlength="150"
                                   value="{{ old('email', $user->email) }}"
                                   class="{{ $input }} {{ $border('email') }}">
                            @error('email') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label for="password" class="{{ $label }}">Password {{ $edit ? '' : '*' }}</label>
                                <input id="password" type="password" name="password" autocomplete="new-password"
                                       class="{{ $input }} {{ $border('password') }}">
                                <p class="mt-2 text-[11px] text-muted">
                                    {{ $edit ? 'Kosongkan jika tidak ingin mengganti password.' : 'Minimal 8 karakter.' }}
                                </p>
                                @error('password') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="status" class="{{ $label }}">Status akun *</label>
                                <select id="status" name="status" class="{{ $input }} {{ $border('status') }}">
                                    <option value="active" @selected($statusAkun === 'active')>Aktif</option>
                                    <option value="inactive" @selected($statusAkun === 'inactive')>Nonaktif</option>
                                </select>
                                @error('status') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>

                    <div class="mt-8 flex gap-3">
                        <x-button type="submit">Simpan petugas</x-button>
                        <x-button variant="secondary" :href="route('admin.petugas.index')">Batal</x-button>
                    </div>
                </section>
            </form>
        </div>

        {{-- Kolom kanan --}}
        <div class="space-y-6">
            <section class="rounded-xl border border-line bg-white p-6">
                <h2 class="text-sm font-semibold text-ink">Ringkasan</h2>

                <dl class="mt-4 space-y-3 text-xs">
                    <div class="flex justify-between">
                        <dt class="text-muted">Data</dt>
                        <dd><x-badge :variant="$edit ? 'info' : 'neutral'">{{ $edit ? 'Tersimpan' : 'Baru' }}</x-badge></dd>
                    </div>
                    @if ($edit)
                        <div class="flex justify-between">
                            <dt class="text-muted">Status akun</dt>
                            <dd>
                                <x-badge :variant="$user->status === 'active' ? 'success' : 'neutral'">
                                    {{ $user->status === 'active' ? 'Aktif' : 'Nonaktif' }}
                                </x-badge>
                            </dd>
                        </div>
                        @if ($user->created_at)
                            <div class="flex justify-between">
                                <dt class="text-muted">Dibuat</dt>
                                <dd class="font-medium text-ink">{{ $user->created_at->isoFormat('D MMM YYYY') }}</dd>
                            </div>
                        @endif
                    @endif
                </dl>

                <div class="mt-5 flex gap-3 rounded-xl bg-surface p-4 text-[11px] leading-snug text-muted">
                    <x-lucide-info class="size-5 shrink-0 text-brand" />
                    <p>Halaman ini hanya mengelola akun petugas. Role petugas diberikan otomatis.</p>
                </div>
            </section>

            @if ($edit)
                <section class="rounded-xl border border-line bg-white p-6">
                    <h2 class="text-sm font-semibold text-ink">Arsipkan petugas</h2>

                    <div class="mt-4 flex gap-3 rounded-xl bg-surface p-4 text-[11px] leading-snug text-muted">
                        <x-lucide-info class="size-5 shrink-0 text-brand" />
                        <p>Petugas yang diarsipkan tidak bisa login, tapi riwayat layanannya tetap tersimpan dan bisa dipulihkan.</p>
                    </div>

                    <form method="POST" action="{{ route('admin.petugas.destroy', $user) }}" class="mt-4"
                          data-konfirmasi
                          data-judul="Arsipkan petugas ini?"
                          data-pesan="“{{ $user->nama_lengkap }}” akan diarsipkan dan tidak bisa login, tapi bisa dipulihkan lewat filter Diarsipkan."
                          data-tombol="Ya, arsipkan">
                        @csrf @method('DELETE')
                        <x-button type="submit" variant="danger">Arsipkan petugas</x-button>
                    </form>
                </section>
            @endif
        </div>
    </div>
@endsection