@extends('layouts.panel')

@php
    $edit = $member->exists;
    $judul = $edit ? 'Edit anggota' : 'Tambah anggota';
    $input =
        'mt-2 h-10 w-full rounded-xl border border-line bg-white px-3 text-sm text-ink placeholder:text-muted focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
    $label = 'block text-xs font-medium text-ink';
@endphp

@section('title', $judul)
@section('breadcrumb', $judul)

@section('content')
    <div>
        <h1 class="text-2xl font-bold text-ink">{{ $judul }}</h1>
        <p class="mt-2 text-sm text-muted">Anggota memakai email dan password ini untuk masuk sebagai pembaca.</p>
    </div>

    <form method="POST" action="{{ $edit ? route('petugas.anggota.update', $member) : route('petugas.anggota.store') }}"
        novalidate class="max-w-2xl rounded-xl border border-line bg-white p-6">
        @csrf
        @if ($edit)
            @method('PUT')
        @endif

        <div class="space-y-5">
            <div>
                <label for="nama_lengkap" class="{{ $label }}">Nama lengkap *</label>
                <input id="nama_lengkap" type="text" name="nama_lengkap" required maxlength="150"
                    value="{{ old('nama_lengkap', $member->user?->nama_lengkap) }}" class="{{ $input }}">
                @error('nama_lengkap')
                    <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="{{ $label }}">Email *</label>
                <input id="email" type="email" name="email" required maxlength="150"
                    value="{{ old('email', $member->user?->email) }}" class="{{ $input }}">
                @error('email')
                    <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p>
                @enderror
            </div>

            @unless ($edit)
                <div>
                    <label for="password" class="{{ $label }}">Password awal *</label>
                    <input id="password" type="password" name="password" required minlength="8" autocomplete="new-password"
                        class="{{ $input }}">
                    <p class="mt-2 text-[11px] text-muted">Minimal 8 karakter. Sampaikan ke anggota dan sarankan menggantinya.
                    </p>
                    @error('password')
                        <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            @endunless

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="nomor_kartu_anggota" class="{{ $label }}">Nomor kartu anggota</label>
                    <input id="nomor_kartu_anggota" type="text" readonly tabindex="-1"
                        value="{{ $edit ? $member->nomor_kartu_anggota : $saranKartu }}"
                        class="{{ $input }} cursor-not-allowed border-line bg-surface font-semibold text-muted">
                    <p class="mt-2 text-[11px] text-muted">
                        {{ $edit ? 'Nomor kartu tidak dapat diubah.' : 'Dibuat otomatis oleh sistem saat anggota disimpan.' }}
                    </p>
                </div>
                            <div>
                                <label for="no_telepon" class="{{ $label }}">Nomor telepon</label>
                                <input id="no_telepon" type="text" name="no_telepon" maxlength="20" inputmode="tel"
                                    value="{{ old('no_telepon', $member->no_telepon) }}" placeholder="0812 3456 7890"
                                    class="{{ $input }}">
                                @error('no_telepon')
                                    <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
            </div>

            <div>
                <label for="alamat" class="{{ $label }}">Alamat</label>
                <textarea id="alamat" name="alamat" rows="3" maxlength="500"
                    class="mt-2 w-full rounded-xl border border-line bg-white px-3 py-2 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20">{{ old('alamat', $member->alamat) }}</textarea>
                @error('alamat')
                    <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:w-1/2">
                <label for="maksimal_peminjaman" class="{{ $label }}">Maksimal peminjaman *</label>
                <input id="maksimal_peminjaman" type="number" name="maksimal_peminjaman" required min="1"
                    max="20" value="{{ old('maksimal_peminjaman', $member->maksimal_peminjaman ?? 5) }}"
                    class="{{ $input }}">
                @error('maksimal_peminjaman')
                    <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="mt-6 flex gap-3">
            <x-button type="submit">Simpan anggota</x-button>
            <x-button variant="secondary" :href="route('petugas.anggota.index')">Batal</x-button>
        </div>
    </form>
@endsection
