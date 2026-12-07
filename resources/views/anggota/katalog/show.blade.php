@extends('layouts.anggota')

@section('title', $book->judul)

@php
    $kategori = $book->categories->first()?->nama_kategori ?? 'Umum';
    $adaDigital = $book->files->isNotEmpty();
    $tersedia = $book->stok_tersedia > 0 || $adaDigital;
    $filePertama = $book->files->first();
    $bacaAktif = Route::has('anggota.baca');
    $ubahNama = fn ($v) => ucfirst(str_replace('_', ' ', $v));
@endphp

@section('content')
    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-2 text-[11px]">
        <a href="{{ route('katalog.index') }}" class="inline-flex items-center gap-1 font-medium text-brand hover:underline">
            <x-lucide-arrow-right class="size-3.5 rotate-180" /> Katalog Buku
        </a>
        <span class="text-muted">/</span>
        <span class="text-muted">Detail buku</span>
    </nav>

    {{-- Kartu utama --}}
    <section class="rounded-xl border border-line bg-white p-6">
        <div class="grid gap-8 md:grid-cols-[200px_1fr]">
            <div class="mx-auto w-44 md:w-full">
                <x-book-cover :title="$book->judul" :category="$kategori"
                              :footer="($book->publisher?->nama_penerbit ?? '') . ' / ' . $book->tahun_terbit"
                              :image="$book->cover ? asset('storage/covers/' . $book->cover) : null" />
            </div>

            <div>
                <div class="flex flex-wrap items-center gap-2">
                    @foreach ($book->categories as $c)
                        <a href="{{ route('katalog.index', ['kategori' => $c->id]) }}"
                           class="rounded-full border border-line bg-white px-3 py-1 text-[10px] font-medium text-ink hover:bg-soft">{{ $c->nama_kategori }}</a>
                    @endforeach
                    <x-badge :variant="$tersedia ? 'success' : 'neutral'">{{ $tersedia ? 'Tersedia' : 'Dipinjam' }}</x-badge>
                </div>

                <h1 class="mt-3 text-3xl font-bold text-navy">{{ $book->judul }}</h1>
                <p class="mt-2 text-xs text-muted">{{ $book->authors->pluck('nama_penulis')->join(', ') ?: 'Penulis belum diisi' }}</p>

                <p class="mt-4 max-w-3xl text-xs leading-relaxed text-muted">{{ $book->deskripsi ?: 'Belum ada deskripsi.' }}</p>

                <div class="mt-5 flex flex-wrap gap-3">
                    @if (! $user)
                        <x-button :href="route('anggota.login')" class="h-9 text-xs">Masuk untuk membaca</x-button>
                    @elseif ($adaDigital && $bacaAktif)
                        <x-button :href="route('anggota.baca', $filePertama)" class="h-9 text-xs">Baca versi digital</x-button>
                    @elseif ($adaDigital)
                        <span class="inline-flex h-9 items-center rounded-xl bg-surface px-4 text-xs font-medium text-muted">Baca versi digital (segera hadir)</span>
                    @endif

                    @if ($user)
                        <a href="#eksemplar" class="inline-flex h-9 items-center rounded-xl border border-line bg-white px-4 text-xs font-semibold text-ink hover:bg-surface">Lihat eksemplar</a>
                    @endif
                </div>

                @if ($user)
                    <p class="mt-3 text-[11px] text-muted">
                        {{ $book->stok_tersedia }} dari {{ $book->total_stok }} eksemplar tersedia untuk dipinjam di perpustakaan.
                    </p>
                @endif
            </div>
        </div>
    </section>

    {{-- Informasi buku --}}
    <section class="rounded-xl border border-line bg-white p-6">
        <h2 class="text-sm font-semibold text-ink">Informasi buku</h2>

        <dl class="mt-5 grid grid-cols-1 gap-x-8 gap-y-5 sm:grid-cols-3">
            @foreach ([
                ['ISBN',          $book->isbn],
                ['Penerbit',      $book->publisher?->nama_penerbit],
                ['Tahun terbit',  $book->tahun_terbit],
                ['Edisi',         $book->edisi],
                ['Bahasa',        $book->bahasa],
                ['Jumlah halaman', $book->jumlah_halaman ? $book->jumlah_halaman . ' halaman' : null],
            ] as [$nama, $isi])
                <div>
                    <dt class="text-[10px] text-muted">{{ $nama }}</dt>
                    <dd class="mt-1 text-xs font-medium text-ink">{{ $isi ?: '-' }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    {{-- Ketersediaan eksemplar --}}
    <section id="eksemplar" class="scroll-mt-24 rounded-xl border border-line bg-white p-6">
        <h2 class="text-sm font-semibold text-ink">Ketersediaan eksemplar</h2>

        @if ($user)
            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left text-xs" style="min-width: 520px; border-collapse: collapse;">
                    <thead>
                        <tr class="bg-surface text-muted">
                            <th class="text-[10px] font-medium" style="padding: 10px 16px; border-radius: 8px 0 0 8px;">Barcode</th>
                            <th class="text-[10px] font-medium" style="padding: 10px 16px;">Rak buku</th>
                            <th class="text-[10px] font-medium" style="padding: 10px 16px;">Kondisi</th>
                            <th class="text-[10px] font-medium" style="padding: 10px 16px; border-radius: 0 8px 8px 0;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($copies as $c)
                            <tr style="height: 52px; border-bottom: 1px solid #E2E8F0;">
                                <td class="font-medium text-ink" style="padding: 0 16px;">{{ $c->kode_barcode }}</td>
                                <td class="text-muted" style="padding: 0 16px;">{{ $c->bookshelf?->kode_rak }} &bull; {{ $c->bookshelf?->nama_rak }}</td>
                                <td class="text-muted" style="padding: 0 16px;">{{ $c->kondisi === 'bagus' ? 'Baik' : $ubahNama($c->kondisi) }}</td>
                                <td style="padding: 0 16px;">
                                    @if ($c->status === 'tersedia')
                                        <x-badge variant="success">Tersedia</x-badge>
                                    @elseif ($c->status === 'dipinjam')
                                        <span class="inline-flex rounded-md bg-orange-50 px-2.5 py-1 text-xs font-medium text-orange-600">Dipinjam</span>
                                    @else
                                        <x-badge variant="neutral">{{ $ubahNama($c->status) }}</x-badge>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted" style="padding: 32px 16px;">Belum ada eksemplar fisik untuk buku ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($member && $copies->isNotEmpty())
                <p class="mt-4 text-[11px] text-muted">
                    Untuk meminjam, tunjukkan kartu anggota <span class="font-semibold text-ink">{{ $member->nomor_kartu_anggota }}</span> dan barcode eksemplar ke petugas.
                </p>
            @endif
        @else
            <div class="mt-4 flex flex-col gap-4 rounded-xl bg-soft p-5 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-start gap-3">
                    <x-lucide-lock class="mt-0.5 size-5 shrink-0 text-brand" />
                    <div>
                        <p class="text-sm font-semibold text-ink">Masuk untuk melihat ketersediaan</p>
                        <p class="mt-1 text-xs text-muted">Anggota bisa melihat barcode, lokasi rak, dan status setiap eksemplar.</p>
                    </div>
                </div>
                <div class="flex shrink-0 gap-3">
                    <x-button :href="route('anggota.login')" class="h-9">Masuk</x-button>
                    <x-button variant="secondary" :href="route('anggota.register')" class="h-9">Daftar</x-button>
                </div>
            </div>
        @endif
    </section>

    {{-- File digital --}}
    <section class="rounded-xl border border-line bg-white p-6">
        <h2 class="text-sm font-semibold text-ink">File digital</h2>

        @if ($user)
            @forelse ($book->files as $f)
                <div class="mt-4 flex items-center justify-between gap-4 {{ ! $loop->first ? 'border-t border-line pt-4' : '' }}">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-soft text-brand">
                            <x-lucide-file-text class="size-5" />
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-xs font-semibold text-ink">{{ $f->nama_file }}</p>
                            <p class="mt-0.5 text-[10px] text-muted">
                                {{ strtoupper($f->format) }} &bull; {{ $f->ukuran_label }} &bull; Bahasa {{ $book->bahasa ?? '-' }}
                            </p>
                        </div>
                    </div>

                    @if ($bacaAktif)
                        <x-button :href="route('anggota.baca', $f)" class="h-8 shrink-0 px-4 text-xs">Baca</x-button>
                    @else
                        <span class="shrink-0 text-[11px] text-muted">Segera hadir</span>
                    @endif
                </div>
            @empty
                <p class="mt-4 text-xs text-muted">Belum tersedia versi digital untuk buku ini.</p>
            @endforelse
        @elseif ($adaDigital)
            <div class="mt-4 flex flex-col gap-4 rounded-xl bg-soft p-5 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-start gap-3">
                    <x-lucide-lock class="mt-0.5 size-5 shrink-0 text-brand" />
                    <div>
                        <p class="text-sm font-semibold text-ink">Masuk untuk membaca versi digital</p>
                        <p class="mt-1 text-xs text-muted">
                            Tersedia dalam format {{ $book->files->pluck('format')->unique()->map(fn ($f) => strtoupper($f))->join(' dan ') }}.
                        </p>
                    </div>
                </div>
                <x-button :href="route('anggota.login')" class="h-9 shrink-0">Masuk</x-button>
            </div>
        @else
            <p class="mt-4 text-xs text-muted">Belum tersedia versi digital untuk buku ini.</p>
        @endif
    </section>
@endsection