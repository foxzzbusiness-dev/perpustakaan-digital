@extends('layouts.admin')

@php
    $edit = $author->exists;
    $judulHalaman = $edit ? 'Edit penulis' : 'Form penulis';
    $dipakai = $edit ? (int) $author->books_count : 0;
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
        <x-button type="submit" form="penulis-form">Simpan penulis</x-button>
    </div>

    @if ($errors->any())
        <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
            Data belum bisa disimpan. Periksa kolom yang ditandai merah di bawah.
        </div>
    @endif

    <div class="grid items-start gap-6 lg:grid-cols-3">
        {{-- Kolom kiri --}}
        <div class="space-y-6 lg:col-span-2">
            <form id="penulis-form" method="POST"
                  action="{{ $edit ? route('admin.penulis.update', $author) : route('admin.penulis.store') }}">
                @csrf
                @if ($edit) @method('PUT') @endif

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

                    <div class="mt-6">
                        <label for="nama_penulis" class="block text-xs font-medium text-ink">Nama penulis *</label>
                        <input id="nama_penulis" type="text" name="nama_penulis" required maxlength="150"
                               value="{{ old('nama_penulis', $author->nama_penulis) }}"
                               placeholder="Contoh: Andrea Hirata"
                               class="mt-2 h-10 w-full rounded-xl border border-line bg-white px-3 text-sm text-ink placeholder:text-muted focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20">
                        <p class="mt-2 text-[11px] text-muted">Tulis nama lengkap sesuai yang tercetak pada buku.</p>
                        @error('nama_penulis') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="mt-6 flex gap-3">
                        <x-button type="submit">Simpan penulis</x-button>
                        <x-button variant="secondary" :href="route('admin.penulis.index')">Batal</x-button>
                    </div>
                </section>
            </form>

            @if ($edit)
                <section class="rounded-xl border border-line bg-white p-6">
                    <h2 class="text-sm font-semibold text-ink">Buku karya penulis ini</h2>

                    @forelse ($books as $b)
                        <div class="flex items-center justify-between gap-3 py-3 {{ ! $loop->last ? 'border-b border-line' : '' }} {{ $loop->first ? 'mt-3' : '' }}">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-ink">{{ $b->judul }}</p>
                                <p class="mt-0.5 text-[11px] text-muted">{{ $b->isbn }}</p>
                            </div>
                            <a href="{{ route('admin.buku.edit', $b) }}" class="shrink-0 text-xs font-medium text-brand hover:underline">Lihat</a>
                        </div>
                    @empty
                        <p class="mt-3 text-xs text-muted">Belum ada buku yang terhubung dengan penulis ini.</p>
                    @endforelse

                    @if ($dipakai > $books->count())
                        <p class="mt-3 text-[11px] text-muted">Dan {{ $dipakai - $books->count() }} buku lainnya.</p>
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
                        <dd class="font-medium text-ink">{{ $edit ? $author->kode : 'Dibuat otomatis' }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-muted">Status</dt>
                        <dd><x-badge :variant="$edit ? 'info' : 'neutral'">{{ $edit ? 'Aktif' : 'Baru' }}</x-badge></dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-muted">Jumlah buku</dt>
                        <dd class="font-semibold text-ink">{{ $dipakai }} buku</dd>
                    </div>
                    @if ($edit && $author->created_at)
                        <div class="flex justify-between">
                            <dt class="text-muted">Dibuat</dt>
                            <dd class="font-medium text-ink">{{ $author->created_at->isoFormat('D MMM YYYY') }}</dd>
                        </div>
                    @endif
                </dl>
            </section>

            @if ($edit)
                <section class="rounded-xl border border-line bg-white p-6">
                    <h2 class="text-sm font-semibold text-ink">Arsipkan penulis</h2>

                    <div class="mt-4 flex gap-3 rounded-xl bg-surface p-4 text-[11px] leading-snug text-muted">
                        <x-lucide-info class="size-5 shrink-0 text-brand" />
                        <p>
                            Penulis yang diarsipkan disembunyikan dari pilihan di form buku, tetapi datanya
                            tidak hilang dan bisa dipulihkan dari filter Diarsipkan.
                        </p>
                    </div>

                    <form method="POST" action="{{ route('admin.penulis.destroy', $author) }}" class="mt-4"
                          onsubmit="return confirm('Arsipkan penulis &quot;{{ addslashes($author->nama_penulis) }}&quot;?')">
                        @csrf @method('DELETE')
                        <x-button type="submit" variant="danger">Arsipkan penulis</x-button>
                    </form>
                </section>
            @endif
        </div>
    </div>
@endsection