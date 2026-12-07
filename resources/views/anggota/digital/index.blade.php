@extends('layouts.anggota')

@section('title', 'Buku Digital')

@php
    $pill = fn ($aktif) => $aktif
        ? 'bg-brand font-semibold text-white'
        : 'border border-line bg-white font-medium text-ink hover:bg-soft';
    $param = fn ($f) => array_filter(['q' => request('q'), 'format' => $f]);
@endphp

@section('content')
    <div>
        <h1 class="text-2xl font-bold text-ink">Buku digital</h1>
        <p class="mt-2 text-sm text-muted">Baca koleksi pilihan dalam format PDF dan EPUB, langsung dari perangkatmu.</p>
    </div>

    <form method="GET" action="{{ route('anggota.digital.index') }}">
        @if ($format) <input type="hidden" name="format" value="{{ $format }}"> @endif
        <x-search-input name="q" value="{{ request('q') }}" placeholder="Cari buku digital atau penulis..." />
    </form>

    <div class="flex flex-wrap gap-2">
        <a href="{{ route('anggota.digital.index', $param(null)) }}" class="rounded-full px-4 py-1.5 text-[11px] {{ $pill(! $format) }}">Semua format</a>
        <a href="{{ route('anggota.digital.index', $param('pdf')) }}" class="rounded-full px-4 py-1.5 text-[11px] {{ $pill($format === 'pdf') }}">PDF</a>
        <a href="{{ route('anggota.digital.index', $param('epub')) }}" class="rounded-full px-4 py-1.5 text-[11px] {{ $pill($format === 'epub') }}">EPUB</a>
    </div>

    <div class="flex items-center gap-4 rounded-xl bg-soft p-5">
        <x-lucide-book-open class="size-6 shrink-0 text-brand" />
        <div>
            <p class="text-sm font-semibold text-ink">Perpustakaan ada di genggamanmu</p>
            <p class="mt-0.5 text-[11px] text-muted">Pilih buku, buka detail, lalu mulai membaca.</p>
        </div>
    </div>

    <section>
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-semibold text-ink">Koleksi digital</h2>
            <span class="text-[11px] font-semibold text-brand">{{ number_format($books->total(), 0, ',', '.') }} judul</span>
        </div>

        @if ($books->isEmpty())
            <div class="mt-3 rounded-xl border border-dashed border-line bg-white px-5 py-14 text-center">
                <x-lucide-file-text class="mx-auto size-8 text-line" />
                <p class="mt-3 text-sm font-medium text-ink">Buku digital tidak ditemukan</p>
                <p class="mt-1 text-xs text-muted">Coba kata kunci atau format lain.</p>
            </div>
        @else
            <div class="mt-3 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($books as $b)
                    @php
                        $file = $format ? $b->files->firstWhere('format', $format) : $b->files->first();
                        $kategori = $b->categories->first()?->nama_kategori ?? 'Umum';
                        $semua = $b->files->pluck('format')->unique()->map(fn ($f) => strtoupper($f))->join(' • ');
                    @endphp
                    <div class="flex gap-4 rounded-xl border border-line bg-white p-4">
                        <a href="{{ route('katalog.show', $b) }}" class="w-20 shrink-0">
                            <x-book-cover :title="$b->judul" :category="$kategori"
                                          :footer="($b->publisher?->nama_penerbit ?? '') . ' / ' . $b->tahun_terbit"
                                          :image="$b->cover ? asset('storage/covers/' . $b->cover) : null" />
                        </a>

                        <div class="flex min-w-0 flex-1 flex-col">
                            <span class="text-[10px] font-semibold text-brand">{{ $semua }}</span>
                            <a href="{{ route('katalog.show', $b) }}" class="mt-0.5 line-clamp-2 text-sm font-semibold text-ink hover:underline">{{ $b->judul }}</a>
                            <p class="mt-0.5 truncate text-[11px] text-muted">{{ $b->authors->pluck('nama_penulis')->join(', ') ?: 'Penulis belum diisi' }}</p>
                            <p class="mt-1 text-[10px] text-muted">{{ $file->ukuran_label }} &bull; {{ $b->bahasa ?? '-' }}</p>

                            <div class="mt-auto pt-3">
                                @if (Route::has('anggota.baca'))
                                    <x-button :href="route('anggota.baca', $file)" class="h-8 px-4 text-xs">Baca sekarang</x-button>
                                @else
                                    <span class="inline-flex h-8 items-center rounded-xl bg-surface px-4 text-xs font-medium text-muted">Segera hadir</span>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-[11px] text-muted">
                    Menampilkan {{ $books->firstItem() }}-{{ $books->lastItem() }} dari {{ number_format($books->total(), 0, ',', '.') }} buku
                </p>

                @if ($books->hasPages())
                    <nav class="flex items-center gap-1.5" aria-label="Halaman">
                        @if ($books->onFirstPage())
                            <span class="flex size-8 items-center justify-center rounded-full text-line"><x-lucide-chevron-right class="size-4 rotate-180" /></span>
                        @else
                            <a href="{{ $books->previousPageUrl() }}" class="flex size-8 items-center justify-center rounded-full text-muted hover:bg-soft"><x-lucide-chevron-right class="size-4 rotate-180" /></a>
                        @endif

                        @foreach ($books->getUrlRange(max(1, $books->currentPage() - 2), min($books->lastPage(), $books->currentPage() + 2)) as $page => $url)
                            <a href="{{ $url }}"
                               class="flex size-8 items-center justify-center rounded-full text-[11px] font-semibold {{ $page === $books->currentPage() ? 'bg-brand text-white' : 'border border-line bg-white text-ink hover:bg-soft' }}">{{ $page }}</a>
                        @endforeach

                        @if ($books->hasMorePages())
                            <a href="{{ $books->nextPageUrl() }}" class="flex size-8 items-center justify-center rounded-full text-muted hover:bg-soft"><x-lucide-chevron-right class="size-4" /></a>
                        @else
                            <span class="flex size-8 items-center justify-center rounded-full text-line"><x-lucide-chevron-right class="size-4" /></span>
                        @endif
                    </nav>
                @endif
            </div>
        @endif
    </section>
@endsection