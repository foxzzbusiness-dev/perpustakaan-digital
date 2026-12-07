<a href="{{ route('katalog.show', $book) }}" class="block">
    <x-book-cover
        :title="$book->judul"
        :category="$book->categories->first()?->nama_kategori ?? 'Umum'"
        :footer="($book->publisher?->nama_penerbit ?? '') . ' / ' . $book->tahun_terbit"
        :image="$book->cover ? asset('storage/covers/' . $book->cover) : null" />
    <div class="mt-3">
        <x-badge :variant="$book->stok_tersedia > 0 ? 'success' : 'neutral'">
            {{ $book->stok_tersedia > 0 ? 'Tersedia' : 'Dipinjam' }}
        </x-badge>
    </div>
</a>