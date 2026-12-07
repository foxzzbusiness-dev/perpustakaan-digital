@extends('layouts.admin')

@php
    $edit = $user->exists;
    $judulHalaman = $edit ? 'Edit pengguna' : 'Form pengguna';
    $input = 'mt-2 h-10 w-full rounded-xl border border-line bg-white px-3 text-sm text-ink placeholder:text-muted focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
    $label = 'block text-xs font-medium text-ink';
    $roleDipilih = old('role_id', $user->role_id ?? $roles->firstWhere('nama_role', 'anggota')?->id);
    $statusDipilih = old('status', $user->status ?? 'active');
@endphp

@section('title', $judulHalaman)
@section('breadcrumb', $judulHalaman)

@section('content')
    <div>
        <p class="text-[10px] font-semibold uppercase tracking-wider text-brand">Admin / Manajemen Perpustakaan</p>
        <h1 class="mt-1 text-2xl font-bold text-ink">{{ $judulHalaman }}</h1>
        <p class="mt-3 text-sm text-muted">Role menentukan halaman apa yang bisa dibuka oleh pengguna.</p>
    </div>

    <div class="flex flex-wrap gap-3">
        <x-button variant="secondary" :href="route('admin.pengguna.index')">
            <x-lucide-arrow-right class="size-4 rotate-180" /> Kembali ke data pengguna
        </x-button>
        <x-button type="submit" form="pengguna-form">Simpan pengguna</x-button>
    </div>

    @if (session('error'))
        <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
    @elseif ($errors->any())
        <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
            Data belum bisa disimpan. Periksa kolom yang ditandai merah di bawah.
        </div>
    @endif

    <div class="grid items-start gap-6 lg:grid-cols-3">
        {{-- Kolom kiri --}}
        <div class="lg:col-span-2">
            <form id="pengguna-form" method="POST"
                  action="{{ $edit ? route('admin.pengguna.update', $user) : route('admin.pengguna.store') }}">
                @csrf
                @if ($edit) @method('PUT') @endif

                <section class="rounded-xl border border-line bg-white p-6">
                    <div class="flex items-center gap-3">
                        <span class="flex size-10 items-center justify-center rounded-xl bg-soft text-brand">
                            <x-lucide-circle-user-round class="size-5" />
                        </span>
                        <div>
                            <h2 class="text-sm font-semibold text-ink">Informasi pengguna</h2>
                            <p class="mt-0.5 text-[11px] text-muted">Field bertanda * wajib diisi.</p>
                        </div>
                    </div>

                    <div class="mt-6 space-y-5">
                        <div>
                            <label for="nama_lengkap" class="{{ $label }}">Nama lengkap *</label>
                            <input id="nama_lengkap" type="text" name="nama_lengkap" required maxlength="150"
                                   value="{{ old('nama_lengkap', $user->nama_lengkap) }}" class="{{ $input }}">
                            @error('nama_lengkap') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="email" class="{{ $label }}">Email *</label>
                            <input id="email" type="email" name="email" required maxlength="150"
                                   value="{{ old('email', $user->email) }}" class="{{ $input }}">
                            <p class="mt-2 text-[11px] text-muted">Dipakai untuk masuk ke sistem, harus unik.</p>
                            @error('email') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="password" class="{{ $label }}">Password {{ $edit ? '' : '*' }}</label>
                            <input id="password" type="password" name="password" autocomplete="new-password"
                                   {{ $edit ? '' : 'required' }} minlength="8"
                                   placeholder="{{ $edit ? 'Kosongkan jika tidak diubah' : 'Minimal 8 karakter' }}"
                                   class="{{ $input }}">
                            <p class="mt-2 text-[11px] text-muted">
                                {{ $edit ? 'Kosongkan jika tidak ingin mengganti password.' : 'Password disimpan terenkripsi.' }}
                            </p>
                            @error('password') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label for="role_id" class="{{ $label }}">Role *</label>
                                <select id="role_id" name="role_id" required class="{{ $input }}">
                                    @foreach ($roles as $r)
                                        <option value="{{ $r->id }}" @selected($roleDipilih == $r->id)>{{ ucfirst($r->nama_role) }}</option>
                                    @endforeach
                                </select>
                                @error('role_id') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="status" class="{{ $label }}">Status akun *</label>
                                <select id="status" name="status" required class="{{ $input }}">
                                    <option value="active" @selected($statusDipilih === 'active')>Aktif</option>
                                    <option value="inactive" @selected($statusDipilih === 'inactive')>Nonaktif</option>
                                </select>
                                @error('status') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 flex gap-3">
                        <x-button type="submit">Simpan pengguna</x-button>
                        <x-button variant="secondary" :href="route('admin.pengguna.index')">Batal</x-button>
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
                            <dt class="text-muted">Role</dt>
                            <dd class="font-semibold text-ink">{{ ucfirst($user->role?->nama_role ?? '-') }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-muted">Status</dt>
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
                    <p>Pengguna berrole Anggota juga perlu profil di halaman Data Anggota (nomor kartu dan batas pinjam) agar bisa meminjam buku.</p>
                </div>
            </section>

            @if ($edit)
                <section class="rounded-xl border border-line bg-white p-6">
                    <h2 class="text-sm font-semibold text-ink">Arsipkan pengguna</h2>

                    <div class="mt-4 flex gap-3 rounded-xl bg-surface p-4 text-[11px] leading-snug text-muted">
                        <x-lucide-info class="size-5 shrink-0 text-brand" />
                        <p>
                            Akun yang diarsipkan tidak bisa dipakai masuk, tetapi datanya tidak hilang dan bisa
                            dipulihkan dari filter Diarsipkan. Kamu tidak bisa mengarsipkan akunmu sendiri atau admin aktif terakhir.
                        </p>
                    </div>

                    <form method="POST" action="{{ route('admin.pengguna.destroy', $user) }}" class="mt-4"
                          onsubmit="return confirm('Arsipkan pengguna &quot;{{ addslashes($user->nama_lengkap) }}&quot;?')">
                        @csrf @method('DELETE')
                        <x-button type="submit" variant="danger" :disabled="$user->id === auth()->id()">Arsipkan pengguna</x-button>
                    </form>
                </section>
            @endif
        </div>
    </div>
@endsection