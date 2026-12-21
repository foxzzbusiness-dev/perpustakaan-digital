@extends('layouts.panel')

@section('title', 'Data Buku')
@section('breadcrumb', 'Data buku')

@section('content')
    {{-- Judul --}}
    <div>
        <p class="text-[10px] font-semibold uppercase tracking-wider text-brand">Admin / Manajemen Perpustakaan</p>
        <h1 class="mt-1 text-2xl font-bold text-ink">Data buku</h1>
        <p class="mt-1 text-sm text-muted">Kelola metadata, ketersediaan, dan koleksi perpustakaan.</p>

        <div class="mt-4 flex flex-wrap items-center gap-3">
            <x-button href="{{ Route::has('admin.buku.create') ? route('admin.buku.create') : '#' }}">
                <x-lucide-plus class="size-4" /> Tambah buku
            </x-button>
            <span class="rounded-lg border border-line bg-white px-3 py-2 text-xs text-muted">
                {{ number_format($total, 0, ',', '.') }} judul terdaftar
            </span>
        </div>
    </div>

    <section class="rounded-xl border border-line bg-white p-5">
        {{-- Filter --}}
        <form method="GET" action="{{ route('admin.buku.index') }}" class="flex flex-col gap-3 md:flex-row md:items-center">
            <x-search-input name="q" value="{{ request('q') }}" class="md:flex-1" />

            <select name="kategori" onchange="this.form.submit()"
                class="h-10 rounded-xl border border-line bg-white px-3 text-sm text-ink">
                <option value="">Semua kategori</option>
                @foreach ($categories as $c)
                    <option value="{{ $c->id }}" @selected(request('kategori') == $c->id)>{{ $c->nama_kategori }}</option>
                @endforeach
            </select>

            <select name="penerbit" onchange="this.form.submit()"
                class="h-10 rounded-xl border border-line bg-white px-3 text-sm text-ink">
                <option value="">Semua penerbit</option>
                @foreach ($publishers as $p)
                    <option value="{{ $p->id }}" @selected(request('penerbit') == $p->id)>{{ $p->nama_penerbit }}</option>
                @endforeach
            </select>
            <select name="status" onchange="this.form.submit()"
                class="h-10 rounded-xl border border-line bg-white px-3 text-sm text-ink">
                <option value="">Aktif</option>
                <option value="arsip" @selected($arsip)>Diarsipkan</option>
            </select>
            <x-reset-filter :href="route('admin.buku.index')" />
        </form>

        {{-- Tabel --}}
        <div class="mt-5 overflow-x-auto">
            <table class="w-full min-w-[720px] text-left text-xs">
                <thead>
                    <tr class="bg-surface text-muted">
                        <th class="px-3 py-2.5 font-medium">No</th>
                        <th class="rounded-l-lg px-3 py-2.5 font-medium">Buku</th>
                        <th class="px-3 py-2.5 font-medium">ISBN</th>
                        <th class="px-3 py-2.5 font-medium">Kategori</th>
                        <th class="px-3 py-2.5 font-medium">Eksemplar</th>
                        <th class="px-3 py-2.5 font-medium">Tersedia</th>
                        <th class="rounded-r-lg px-3 py-2.5 font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($books as $book)
                        <tr>
                            <td class="px-3 py-3 text-muted">{{ $loop->iteration }}</td>

                            {{-- Kolom Buku --}}
                            <td class="px-3 py-3 {{ $book->trashed() ? '' : 'cursor-pointer select-none' }}"
                                @unless ($book->trashed())
                ondblclick="window.location='{{ route('admin.buku.show', $book) }}'"
                title="Klik dua kali untuk melihat eksemplar"
            @endunless>
                                <div class="flex items-center gap-3">
                                    <div
                                        class="relative flex h-12 w-9 shrink-0 items-center justify-center overflow-hidden rounded-md bg-soft text-brand">
                                        <x-lucide-book-open class="size-4" />

                                        @if ($book->cover)
                                            <img src="{{ asset('storage/covers/' . $book->cover) }}" alt=""
                                                onerror="this.remove()" class="absolute inset-0 size-full object-cover">
                                        @endif
                                    </div>

                                    <div>
                                        <p class="font-semibold text-ink">{{ $book->judul }}</p>
                                        <p class="mt-0.5 text-[11px] text-muted">
                                            {{ $book->publisher?->nama_penerbit ?? '-' }} •
                                            {{ $book->tahun_terbit ?? '-' }}
                                        </p>
                                    </div>
                                </div>
                            </td>

                            <td class="px-3 py-3 text-muted">{{ $book->isbn }}</td>

                            <td class="px-3 py-3 text-muted">
                                {{ $book->categories->pluck('nama_kategori')->join(', ') ?: '-' }}
                            </td>

                            <td class="px-3 py-3 text-muted">
                                {{ number_format($book->copies_count, 0, ',', '.') }} eksemplar
                            </td>

                            <td class="px-3 py-3">
                                <x-badge :variant="$book->stok_tersedia > 0 ? 'success' : 'neutral'">
                                    {{ $book->stok_tersedia }} / {{ $book->total_stok }}
                                </x-badge>
                            </td>

                            {{-- Kolom Aksi --}}
                            <td class="px-3 py-3">
                                <div class="flex items-center gap-3">
                                    @if ($book->trashed())
                                        @can('admin')
                                            <form method="POST" action="{{ route('admin.buku.restore', $book->id) }}">
                                                @csrf
                                                @method('PATCH')

                                                <button type="submit" title="Pulihkan"
                                                    class="cursor-pointer text-xs font-semibold text-brand hover:underline">
                                                    Pulihkan
                                                </button>
                                            </form>
                                        @endcan
                                    @else
                                        {{-- Kelola eksemplar --}}
                                        <a href="{{ route('admin.buku.show', $book) }}" title="Kelola eksemplar"
                                            class="cursor-pointer text-brand transition hover:text-blue-800">
                                            <x-lucide-barcode class="size-5" />
                                        </a>

                                        {{-- Edit --}}
                                        <a href="{{ Route::has('admin.buku.edit') ? route('admin.buku.edit', $book) : '#' }}"
                                            title="Edit" class="cursor-pointer text-brand hover:text-blue-800">
                                            <x-lucide-pencil class="size-5" />
                                        </a>

                                        {{-- Hapus --}}
                                        @can('admin')
                                            <form method="POST" action="{{ route('admin.buku.destroy', $book) }}"
                                                data-konfirmasi data-judul="Hapus buku ini?"
                                                data-pesan="“{{ $book->judul }}”. Jika pernah dipinjam, buku hanya diarsipkan. Jika belum, dihapus permanen beserta eksemplar dan file digitalnya."
                                                data-tombol="Ya, hapus">
                                                @csrf
                                                @method('DELETE')

                                                <button type="submit" title="Hapus"
                                                    class="cursor-pointer text-red-600 hover:text-red-800">
                                                    <x-lucide-trash-2 class="size-5" />
                                                </button>
                                            </form>
                                        @endcan
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-3 py-14 text-center">
                                <x-lucide-book-open class="mx-auto size-8 text-line" />
                                <p class="mt-3 text-sm font-medium text-ink">Belum ada data buku</p>
                                <p class="mt-1 text-xs text-muted">
                                    @if (request()->hasAny(['q', 'kategori', 'penerbit']))
                                        Tidak ada buku yang cocok dengan pencarian.
                                    @else
                                        Klik "Tambah buku" untuk mulai mengisi koleksi.
                                    @endif
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Footer tabel --}}
        <div class="mt-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-[11px] text-muted">
                @if ($books->total() > 0)
                    {{ $books->firstItem() }}-{{ $books->lastItem() }} dari
                    {{ number_format($books->total(), 0, ',', '.') }} buku
                @endif
            </p>
            <div>{{ $books->links() }}</div>
        </div>
    </section>
@endsection
