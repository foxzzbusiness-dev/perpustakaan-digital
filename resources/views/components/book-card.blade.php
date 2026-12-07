@props(['book'])

@php
    $kategori = $book->categories->first()?->nama_kategori ?? 'Umum';
    $tersedia = $book->stok_tersedia > 0 || $book->files->isNotEmpty();
    $format = $book->files->pluck('format')->unique();
@endphp

<a href="{{ route('katalog.show', $book) }}"
   class="block rounded-xl border border-line bg-white p-3 transition hover:shadow-md">
    <x-book-cover :title="$book->judul" :category="$kategori"
                  :footer="($book->publisher?->nama_penerbit ?? '') . ' / ' . $book->tahun_terbit"
                  :image="$book->cover ? asset('storage/covers/' . $book->cover) : null" />

    <p class="mt-3 text-[10px] font-semibold text-brand">{{ $kategori }}</p>
    <h3 class="mt-0.5 line-clamp-2 text-xs font-semibold text-ink">{{ $book->judul }}</h3>
    <p class="mt-0.5 truncate text-[11px] text-muted">
        {{ $book->authors->pluck('nama_penulis')->join(', ') ?: 'Penulis belum diisi' }}
    </p>

    <div class="mt-2 flex flex-wrap items-center gap-1.5">
        <x-badge :variant="$tersedia ? 'success' : 'neutral'">{{ $tersedia ? 'Tersedia' : 'Dipinjam' }}</x-badge>
        @foreach ($format as $f)
            <span class="text-[10px] font-medium uppercase text-muted">{{ $f }}</span>
        @endforeach
    </div>
</a>