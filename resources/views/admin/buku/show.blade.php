@extends('layouts.admin')

@section('title', 'Eksemplar Buku')

@section('breadcrumb')
    <a href="{{ route('admin.buku.index') }}" class="text-muted hover:text-ink">Data buku</a>
    <span class="mx-2 text-muted">&gt;</span>
    Eksemplar
@endsection

@section('content')
    {{-- Informasi buku --}}
    <section class="rounded-xl border border-line bg-white p-5">
        <div class="flex flex-col gap-5 sm:flex-row">
            <div class="relative flex h-40 w-28 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-soft text-brand">
                <x-lucide-book-open class="size-7" />
                @if ($book->cover)
                    <img src="{{ asset('storage/covers/' . $book->cover) }}" alt="" onerror="this.remove()"
                        class="absolute inset-0 size-full object-cover">
                @endif
            </div>

            <div class="min-w-0 flex-1">
                <div class="flex items-start justify-between gap-4">
                    <h1 class="flex items-center gap-2 text-base font-bold text-ink">
                        <x-lucide-book-open class="size-5" /> Informasi buku
                    </h1>
                    <a href="{{ route('admin.buku.index') }}"
                        class="inline-flex h-9 shrink-0 cursor-pointer items-center gap-2 rounded-xl border border-brand bg-white px-4 text-xs font-semibold text-brand hover:bg-soft">
                        <x-lucide-arrow-left class="size-4" /> Kembali ke Data Buku
                    </a>
                </div>

                @php
                    $info = [
                        ['Judul Buku', 'book-open', $book->judul],
                        ['Penulis', 'users', $book->authors->pluck('nama_penulis')->join(', ') ?: '-'],
                        ['Penerbit', 'building-2', $book->publisher?->nama_penerbit ?? '-'],
                        ['Kategori', 'tag', $book->categories->pluck('nama_kategori')->join(', ') ?: '-'],
                        ['Tahun Terbit', 'calendar', $book->tahun_terbit ?? '-'],
                        ['ISBN', 'barcode', $book->isbn],
                    ];
                @endphp

                <dl class="mt-3 grid grid-cols-[auto_auto_1fr] items-center gap-x-3 gap-y-1.5 text-xs">
                    @foreach ($info as [$label, $ikon, $nilai])
                        <dt class="flex items-center gap-2 text-muted">
                            <x-dynamic-component :component="'lucide-' . $ikon" class="size-4" /> {{ $label }}
                        </dt>
                        <span class="text-muted">:</span>
                        <dd class="font-semibold text-ink">{{ $nilai }}</dd>
                    @endforeach
                </dl>
            </div>
        </div>
    </section>

    {{-- Eksemplar buku --}}
    <section class="rounded-xl border border-line bg-white p-5">
        <div class="flex items-center justify-between gap-4">
            <h2 class="flex items-center gap-2 text-base font-bold text-ink">
                <x-lucide-barcode class="size-5 text-brand" /> Eksemplar buku
            </h2>
            <x-button :href="route('admin.eksemplar.create', ['book_id' => $book->id])">
                <x-lucide-plus class="size-4" /> Tambah eksemplar
            </x-button>
        </div>

        <div class="mt-3 overflow-x-auto">
            <table class="w-full min-w-[720px] text-left text-xs" style="border-collapse: collapse;">
                <thead>
                    <tr class="bg-surface text-muted">
                        <th class="px-3 py-2 font-medium" style="border-radius: 8px 0 0 8px;">No</th>
                        <th class="px-3 py-2 font-medium">Kode eksemplar</th>
                        <th class="px-3 py-2 font-medium">Status</th>
                        <th class="px-3 py-2 font-medium">Lokasi rak</th>
                        <th class="px-3 py-2 font-medium">Tanggal masuk</th>
                        <th class="px-3 py-2 font-medium">Keterangan</th>
                        <th class="px-3 py-2 font-medium" style="border-radius: 0 8px 8px 0;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($copies as $c)
                        <tr style="height: 42px; border-bottom: 1px solid #E2E8F0;">
                            <td class="px-3 text-muted">{{ $copies->firstItem() + $loop->index }}</td>
                            <td class="px-3 font-semibold text-ink">{{ $c->kode_barcode }}</td>
                            <td class="px-3">
                                <x-badge :variant="$c->status === 'tersedia' ? 'success' : 'info'">
                                    {{ ucfirst($c->status) }}
                                </x-badge>
                            </td>
                            <td class="px-3 text-muted">
                                {{ $c->bookshelf ? $c->bookshelf->kode_rak . ' • ' . $c->bookshelf->nama_rak : '-' }}
                            </td>
                            <td class="px-3 text-muted">{{ $c->created_at?->format('d-m-Y') ?? '-' }}</td>
                            <td class="px-3 text-muted">Kondisi: {{ ucfirst(str_replace('_', ' ', $c->kondisi)) }}</td>
                            <td class="px-3">
                                <div class="flex items-center" style="gap: 12px;">
                                    <a href="{{ route('admin.eksemplar.edit', $c) }}" title="Edit"
                                        class="cursor-pointer text-brand hover:text-blue-800">
                                        <x-lucide-pencil class="size-5" />
                                    </a>
                                    <form method="POST" action="{{ route('admin.eksemplar.destroy', $c) }}"
                                        data-konfirmasi
                                        data-judul="Hapus eksemplar ini?"
                                        data-pesan="{{ $c->kode_barcode }} akan dihapus. Eksemplar yang punya riwayat peminjaman tidak dapat dihapus."
                                        data-tombol="Ya, hapus">
                                        @csrf @method('DELETE')
                                        <button type="submit" title="Hapus" class="flex cursor-pointer text-red-600 hover:text-red-800">
                                            <x-lucide-trash-2 class="size-5" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center" style="padding: 40px 16px;">
                                <x-lucide-barcode class="mx-auto size-8 text-line" />
                                <p class="mt-3 text-sm font-medium text-ink">Belum ada eksemplar</p>
                                <p class="mt-1 text-xs text-muted">Klik "Tambah eksemplar" untuk menambahkan salinan buku ini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-[11px] text-muted">
                @if ($copies->total() > 0)
                    Menampilkan {{ $copies->firstItem() }}-{{ $copies->lastItem() }} dari
                    {{ number_format($copies->total(), 0, ',', '.') }} eksemplar
                @endif
            </p>
            @if ($copies->hasPages())
                <div>{{ $copies->links() }}</div>
            @endif
        </div>
    </section>
@endsection