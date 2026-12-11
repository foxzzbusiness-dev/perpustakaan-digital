@extends('layouts.admin')

@php
    $edit = $shelf->exists;
    $judulHalaman = $edit ? 'Edit rak buku' : 'Form rak buku';
    $dipakai = $edit ? (int) $shelf->copies_count : 0;
    $input = 'mt-2 h-10 w-full rounded-xl border bg-white px-3 text-sm text-ink placeholder:text-muted focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
@endphp

@section('title', $judulHalaman)
@section('breadcrumb', $judulHalaman)

@section('content')
    <div>
        <p class="text-[10px] font-semibold uppercase tracking-wider text-brand">Admin / Manajemen Perpustakaan</p>
        <h1 class="mt-1 text-2xl font-bold text-ink">{{ $judulHalaman }}</h1>
        <p class="mt-3 text-sm text-muted">Kode rak dibuat otomatis dan dipakai petugas untuk menemukan lokasi fisik eksemplar.</p>
    </div>

    <div class="flex flex-wrap gap-3">
        <x-button variant="secondary" :href="route('admin.rak.index')">
            <x-lucide-arrow-right class="size-4 rotate-180" /> Kembali ke rak buku
        </x-button>
    </div>

    @if ($errors->any())
        <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
            Data belum bisa disimpan. Periksa kolom yang ditandai merah di bawah.
        </div>
    @endif

    <div class="grid items-start gap-6 lg:grid-cols-3">
        {{-- Kolom kiri --}}
        <div class="space-y-6 lg:col-span-2">
            <form id="rak-form" method="POST" novalidate
                  action="{{ $edit ? route('admin.rak.update', $shelf) : route('admin.rak.store') }}">
                @csrf
                @if ($edit) @method('PUT') @endif

                <section class="rounded-xl border border-line bg-white p-6">
                    <div class="flex items-center gap-3">
                        <span class="flex size-10 items-center justify-center rounded-xl bg-soft text-brand">
                            <x-lucide-library class="size-5" />
                        </span>
                        <div>
                            <h2 class="text-sm font-semibold text-ink">Informasi rak</h2>
                            <p class="mt-0.5 text-[11px] text-muted">Field bertanda * wajib diisi.</p>
                        </div>
                    </div>

                    <div class="mt-6 space-y-5">
                        <div>
                            <label for="nama_rak" class="block text-xs font-medium text-ink">Nama rak *</label>
                            <input id="nama_rak" type="text" name="nama_rak" maxlength="100"
                                   value="{{ old('nama_rak', $shelf->nama_rak) }}" placeholder="Contoh: Novel"
                                   class="{{ $input }} {{ $errors->has('nama_rak') ? 'border-red-400' : 'border-line' }}">
                            <p class="mt-2 text-[11px] text-muted">
                                @if ($edit)
                                    Kode rak tidak berubah walaupun nama diganti.
                                @else
                                    Kode rak dibuat otomatis dari 3 huruf pertama nama, contoh: RAK-NOV-01.
                                @endif
                            </p>
                            @error('nama_rak') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="keterangan" class="block text-xs font-medium text-ink">Keterangan</label>
                            <input id="keterangan" type="text" name="keterangan" maxlength="255"
                                   value="{{ old('keterangan', $shelf->keterangan) }}" placeholder="Contoh: Lantai 1, sisi timur"
                                   class="{{ $input }} {{ $errors->has('keterangan') ? 'border-red-400' : 'border-line' }}">
                            <p class="mt-2 text-[11px] text-muted">Petunjuk lokasi agar mudah ditemukan.</p>
                            @error('keterangan') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="mt-6 flex gap-3">
                        <x-button type="submit">Simpan rak buku</x-button>
                        <x-button variant="secondary" :href="route('admin.rak.index')">Batal</x-button>
                    </div>
                </section>
            </form>

            @if ($edit)
                <section class="rounded-xl border border-line bg-white p-6">
                    <h2 class="text-sm font-semibold text-ink">Eksemplar di rak ini</h2>

                    @forelse ($copies as $c)
                        <div class="flex items-center justify-between gap-3 py-3 {{ ! $loop->last ? 'border-b border-line' : '' }} {{ $loop->first ? 'mt-3' : '' }}">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-ink">{{ $c->book?->judul ?? '-' }}</p>
                                <p class="mt-0.5 text-[11px] text-muted">{{ $c->kode_barcode }}</p>
                            </div>
                            <x-badge :variant="$c->status === 'tersedia' ? 'success' : 'neutral'">{{ ucfirst($c->status) }}</x-badge>
                        </div>
                    @empty
                        <p class="mt-3 text-xs text-muted">Belum ada eksemplar di rak ini.</p>
                    @endforelse

                    @if ($dipakai > $copies->count())
                        <p class="mt-3 text-[11px] text-muted">Dan {{ $dipakai - $copies->count() }} eksemplar lainnya.</p>
                    @endif
                </section>
            @endif
        </div>

        {{-- Kolom kanan --}}
        <div class="space-y-6">
            <section class="rounded-xl border border-line bg-white p-6">
                <h2 class="text-sm font-semibold text-ink">Ringkasan</h2>

                <dl class="mt-4 space-y-3 text-xs">
                    <div class="flex justify-between">
                        <dt class="text-muted">Status</dt>
                        <dd><x-badge :variant="$edit ? 'info' : 'neutral'">{{ $edit ? 'Tersimpan' : 'Baru' }}</x-badge></dd>
                    </div>
                    @if ($edit)
                        <div class="flex justify-between">
                            <dt class="text-muted">Kode rak</dt>
                            <dd class="font-semibold text-ink">{{ $shelf->kode_rak }}</dd>
                        </div>
                    @endif
                    <div class="flex justify-between">
                        <dt class="text-muted">Jumlah eksemplar</dt>
                        <dd class="font-semibold text-ink">{{ $dipakai }}</dd>
                    </div>
                    @if ($edit && $shelf->created_at)
                        <div class="flex justify-between">
                            <dt class="text-muted">Dibuat</dt>
                            <dd class="font-medium text-ink">{{ $shelf->created_at->isoFormat('D MMM YYYY') }}</dd>
                        </div>
                    @endif
                </dl>
            </section>

            @if ($edit)
                <section class="rounded-xl border border-line bg-white p-6">
                    <h2 class="text-sm font-semibold text-ink">Hapus rak buku</h2>

                    <div class="mt-4 flex gap-3 rounded-xl bg-surface p-4 text-[11px] leading-snug text-muted">
                        <x-lucide-info class="size-5 shrink-0 text-brand" />
                        <p>
                            Rak yang memiliki eksemplar tidak dapat dihapus.
                            @if ($dipakai > 0)
                                <span class="font-medium text-ink">Saat ini berisi {{ $dipakai }} eksemplar.</span>
                            @endif
                        </p>
                    </div>

                    <form method="POST" action="{{ route('admin.rak.destroy', $shelf) }}" class="mt-4"
                          data-konfirmasi
                          data-judul="Hapus rak ini?"
                          data-pesan="“{{ $shelf->kode_rak }} • {{ $shelf->nama_rak }}” akan dihapus permanen."
                          data-tombol="Ya, hapus">
                        @csrf @method('DELETE')
                        <x-button type="submit" variant="danger" :disabled="$dipakai > 0">Hapus rak buku</x-button>
                    </form>
                </section>
            @endif
        </div>
    </div>
@endsection