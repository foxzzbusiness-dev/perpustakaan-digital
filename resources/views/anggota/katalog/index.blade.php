@extends('layouts.anggota')

@section('title', 'Katalog Buku')

@php
    $select = 'h-10 rounded-xl border border-line bg-white px-3 text-xs text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
    $param = fn (array $tambah = []) => array_filter(array_merge([
        'q' => request('q'), 'kategori' => request('kategori'),
        'urut' => $urut !== 'terbaru' ? $urut : null, 'format' => $format,
    ], $tambah), fn ($v) => $v !== null && $v !== '');
@endphp

@section('content')
    <div>
        <h1 class="text-2xl font-bold text-ink">Katalog buku</h1>
        <p class="mt-2 text-sm text-muted">Temukan buku yang ingin kamu baca, dari sastra hingga teknologi.</p>
    </div>

    {{-- Pencarian + urutan --}}
    <form method="GET" action="{{ route('katalog.index') }}" class="flex flex-col gap-3 sm:flex-row">
        @if (request('kategori')) <input type="hidden" name="kategori" value="{{ request('kategori') }}"> @endif
        @if ($format) <input type="hidden" name="format" value="{{ $format }}"> @endif

        <x-search-input name="q" value="{{ request('q') }}" placeholder="Cari judul, penulis, atau ISBN..." class="flex-1" />
        <select name="urut" onchange="this.form.submit()" class="{{ $select }} sm:w-40">
            <option value="terbaru" @selected($urut === 'terbaru')>Terbaru</option>
            <option value="judul_asc" @selected($urut === 'judul_asc')>Judul A-Z</option>
            <option value="judul_desc" @selected($urut === 'judul_desc')>Judul Z-A</option>
        </select>
    </form>

    {{-- Kategori --}}
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('katalog.index', $param(['kategori' => null])) }}"
           class="rounded-full px-4 py-1.5 text-[11px] font-medium {{ request('kategori') ? 'border border-line bg-white text-ink hover:bg-soft' : 'bg-brand font-semibold text-white' }}">Semua buku</a>
        @foreach ($kategori as $k)
            @php $aktif = (string) request('kategori') === (string) $k->id; @endphp
            <a href="{{ route('katalog.index', $param(['kategori' => $k->id])) }}"
               class="rounded-full px-4 py-1.5 text-[11px] font-medium {{ $aktif ? 'bg-brand font-semibold text-white' : 'border border-line bg-white text-ink hover:bg-soft' }}">{{ $k->nama_kategori }}</a>
        @endforeach
    </div>

    {{-- Jumlah + format --}}
    <div class="flex items-center justify-between gap-4">
        <p class="text-xs font-semibold text-ink">{{ number_format($total, 0, ',', '.') }} buku tersedia</p>

        <form method="GET" action="{{ route('katalog.index') }}">
            @foreach ($param(['format' => null]) as $k => $v)
                <input type="hidden" name="{{ $k }}" value="{{ $v }}">
            @endforeach
            <select name="format" onchange="this.form.submit()" class="{{ $select }}">
                <option value="" @selected(! $format)>Semua format &bull; Cetak &amp; digital</option>
                <option value="cetak" @selected($format === 'cetak')>Buku cetak</option>
                <option value="digital" @selected($format === 'digital')>Buku digital</option>
            </select>
        </form>
    </div>

    {{-- Daftar buku --}}
    @if ($books->isEmpty())
        <div class="rounded-xl border border-dashed border-line bg-white px-5 py-14 text-center">
            <x-lucide-book-open class="mx-auto size-8 text-line" />
            <p class="mt-3 text-sm font-medium text-ink">Buku tidak ditemukan</p>
            <p class="mt-1 text-xs text-muted">Coba kata kunci, kategori, atau format lain.</p>
        </div>
    @else
        <div class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4">
            @foreach ($books as $b)
                <x-book-card :book="$b" />
            @endforeach
        </div>

        @if ($penuh)
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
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
        @elseif ($total > $batas)
            <div class="flex flex-col gap-4 rounded-xl bg-soft p-5 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-start gap-3">
                    <x-lucide-lock class="mt-0.5 size-5 shrink-0 text-brand" />
                    <div>
                        <p class="text-sm font-semibold text-ink">Menampilkan {{ $batas }} dari {{ $total }} buku</p>
                        <p class="mt-1 text-xs text-muted">Masuk sebagai anggota untuk melihat seluruh koleksi.</p>
                    </div>
                </div>
                <div class="flex shrink-0 gap-3">
                    <x-button :href="route('anggota.login')" class="h-9">Masuk</x-button>
                    <x-button variant="secondary" :href="route('anggota.register')" class="h-9">Daftar</x-button>
                </div>
            </div>
        @endif
    @endif
@endsection