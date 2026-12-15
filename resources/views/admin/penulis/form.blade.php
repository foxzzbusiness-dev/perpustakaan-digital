@extends('layouts.panel')

@php
    $edit = $author->exists;
    $judulHalaman = $edit ? 'Edit penulis' : 'Form penulis';
    $jumlahBuku = $edit ? (int) $author->books_count : 0;
    $input =
        'mt-2 w-full rounded-xl border bg-white px-3 text-sm text-ink placeholder:text-muted focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
@endphp

@section('title', $judulHalaman)
@section('breadcrumb', $judulHalaman)

@section('content')
    <div>
        <p class="text-[10px] font-semibold uppercase tracking-wider text-brand">Admin / Manajemen Perpustakaan</p>
        <h1 class="mt-1 text-2xl font-bold text-ink">{{ $judulHalaman }}</h1>
        <p class="mt-3 text-sm text-muted">Data penulis dipakai saat memilih penulis pada form buku.</p>
    </div>

    <div class="flex flex-wrap gap-3">
        <x-button variant="secondary" :href="route('admin.penulis.index')">
            <x-lucide-arrow-right class="size-4 rotate-180" /> Kembali ke penulis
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
            <form method="POST" novalidate
                action="{{ $edit ? route('admin.penulis.update', $author) : route('admin.penulis.store') }}">
                @csrf
                @if ($edit)
                    @method('PUT')
                @endif

                <section class="rounded-xl border border-line bg-white p-6">
                    <div class="flex items-center gap-3">
                        <span class="flex size-10 items-center justify-center rounded-xl bg-soft text-brand">
                            <x-lucide-pencil class="size-5" />
                        </span>
                        <div>
                            <h2 class="text-sm font-semibold text-ink">Informasi penulis</h2>
                            <p class="mt-0.5 text-[11px] text-muted">Field bertanda * wajib diisi.</p>
                        </div>
                    </div>

                    {{-- space-y-6 memberi jarak antara kolom nama dan biografi --}}
                    <div class="mt-6 space-y-6">
                        <div>
                            <label for="nama_penulis" class="block text-xs font-medium text-ink">Nama penulis *</label>
                            <input id="nama_penulis" type="text" name="nama_penulis" maxlength="150"
                                value="{{ old('nama_penulis', $author->nama_penulis) }}" placeholder="Contoh: Andrea Hirata"
                                class="{{ $input }} h-10 {{ $errors->has('nama_penulis') ? 'border-red-400' : 'border-line' }}">
                            <p class="mt-2 text-[11px] text-muted">Tulis nama lengkap sesuai yang tercetak pada buku.</p>
                            @error('nama_penulis')
                                <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="biografi" class="block text-xs font-medium text-ink">Biografi singkat *</label>
                            <textarea id="biografi" name="biografi" rows="4" maxlength="1000"
                                placeholder="Contoh: Penulis novel asal Belitung, lahir 1967."
                                class="{{ $input }} py-2.5 {{ $errors->has('biografi') ? 'border-red-400' : 'border-line' }}">{{ old('biografi', $author->biografi) }}</textarea>
                            <p class="mt-2 text-[11px] text-muted">Wajib diisi. Dipakai untuk membedakan penulis yang
                                bernama sama.</p>
                            @error('biografi')
                                <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="mt-8 flex gap-3">
                        <x-button type="submit">Simpan penulis</x-button>
                        <x-button variant="secondary" :href="route('admin.penulis.index')">Batal</x-button>
                    </div>
                </section>
            </form>

            @if ($edit)
                <section class="rounded-xl border border-line bg-white p-6">
                    <h2 class="text-sm font-semibold text-ink">Buku karya penulis ini</h2>

                    @forelse ($books as $b)
                        <div
                            class="flex items-center justify-between gap-3 py-3 {{ !$loop->last ? 'border-b border-line' : '' }} {{ $loop->first ? 'mt-3' : '' }}">
                            <p class="truncate text-sm font-medium text-ink">{{ $b->judul }}</p>
                            <span class="shrink-0 text-[11px] text-muted">{{ $b->tahun_terbit ?? '-' }}</span>
                        </div>
                    @empty
                        <p class="mt-3 text-xs text-muted">Belum ada buku untuk penulis ini.</p>
                    @endforelse

                    @if ($jumlahBuku > $books->count())
                        <p class="mt-3 text-[11px] text-muted">Dan {{ $jumlahBuku - $books->count() }} buku lainnya.</p>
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
                        <dt class="text-muted">ID</dt>
                        <dd class="font-semibold text-ink">{{ $edit ? $author->id : 'Dibuat otomatis' }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-muted">Status</dt>
                        <dd><x-badge :variant="$edit ? 'info' : 'neutral'">{{ $edit ? 'Tersimpan' : 'Baru' }}</x-badge></dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-muted">Jumlah buku</dt>
                        <dd class="font-semibold text-ink">{{ $jumlahBuku }} buku</dd>
                    </div>
                </dl>
            </section>

            @if ($edit)
                <section class="rounded-xl border border-line bg-white p-6">
                    <h2 class="text-sm font-semibold text-ink">Arsipkan penulis</h2>

                    <div class="mt-4 flex gap-3 rounded-xl bg-surface p-4 text-[11px] leading-snug text-muted">
                        <x-lucide-info class="size-5 shrink-0 text-brand" />
                        <p>Penulis yang diarsipkan tidak muncul di form buku, tapi bisa dipulihkan lewat filter Diarsipkan.
                        </p>
                    </div>

                    <form method="POST" action="{{ route('admin.penulis.destroy', $author) }}" class="mt-4"
                        data-konfirmasi data-judul="Arsipkan penulis ini?"
                        data-pesan="“{{ $author->nama_penulis }}” akan diarsipkan dan bisa dipulihkan lewat filter Diarsipkan."
                        data-tombol="Ya, arsipkan">
                        @csrf @method('DELETE')
                        <x-button type="submit" variant="danger">Arsipkan penulis</x-button>
                    </form>
                </section>
            @endif
        </div>
    </div>
@endsection
