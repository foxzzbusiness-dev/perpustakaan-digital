@extends('layouts.admin')

@section('title', 'Kategori')
@section('breadcrumb', 'Kategori')

@section('content')
    <div>
        <p class="text-[10px] font-semibold uppercase tracking-wider text-brand">Admin / Manajemen Perpustakaan</p>
        <h1 class="mt-1 text-2xl font-bold text-ink">Kategori</h1>
        <p class="mt-3 text-sm text-muted">Kelompokkan koleksi agar mudah ditemukan oleh pembaca.</p>

        <div class="mt-4 flex flex-wrap items-center gap-3">
            <x-button :href="route('admin.kategori.create')">
                <x-lucide-plus class="size-4" /> Tambah kategori
            </x-button>
            <span class="rounded-lg border border-line bg-white px-3 py-2 text-xs text-ink">
                {{ $total }} kategori
            </span>
        </div>
    </div>

    <section class="rounded-xl border border-line bg-white" style="padding: 24px;">
        <form method="GET" action="{{ route('admin.kategori.index') }}" class="flex gap-3">
            <x-search-input name="q" value="{{ request('q') }}" placeholder="Cari kategori..." class="flex-1" />
            <x-button variant="secondary" type="submit">Filter</x-button>
            <x-reset-filter :href="route('admin.kategori.index')" />
        </form>

        <div class="overflow-x-auto" style="margin-top: 20px;">
            <table class="w-full text-left text-xs" style="min-width: 460px; border-collapse: collapse;">
                <thead>
                    <tr class="bg-surface text-muted">
                        <th class="font-medium" style="padding: 10px 16px; border-radius: 8px 0 0 8px;">No</th>
                        <th class="font-medium" style="padding: 10px 16px; width: 50%;">Nama
                            kategori</th>
                        <th class="font-medium" style="padding: 10px 16px; width: 30%;">Jumlah buku</th>
                        <th class="font-medium" style="padding: 10px 16px; border-radius: 0 8px 8px 0;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categories as $c)
                        <tr style="height: 56px; border-bottom: 1px solid #E2E8F0;">
                            <td class="text-muted" style="padding: 0 16px;">{{ $loop->iteration }}</td>
                            <td class="font-semibold text-ink" style="padding: 0 16px;">{{ $c->nama_kategori }}</td>
                            <td class="text-muted" style="padding: 0 16px;">
                                {{ number_format($c->books_count, 0, ',', '.') }} buku</td>
                            <td style="padding: 0 16px;">
                                <div class="flex items-center" style="gap: 14px;">
                                    <a href="{{ route('admin.kategori.edit', $c) }}" title="Edit"
                                        class="cursor-pointer text-brand hover:text-blue-800">
                                        <x-lucide-pencil class="size-5" />
                                    </a>
                                    <form method="POST" action="{{ route('admin.kategori.destroy', $c) }}" data-konfirmasi
                                        data-judul="Hapus kategori ini?"
                                        data-pesan="“{{ $c->nama_kategori }}” akan dihapus permanen."
                                        data-tombol="Ya, hapus">
                                        @csrf @method('DELETE')
                                        <button type="submit" title="Hapus"
                                            class="flex cursor-pointer text-red-600 hover:text-red-800">
                                            <x-lucide-trash-2 class="size-5" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="text-center" style="padding: 56px 16px;">
                                <x-lucide-tag class="mx-auto size-8 text-line" />
                                <p class="mt-3 text-sm font-medium text-ink">Belum ada kategori</p>
                                <p class="mt-1 text-xs text-muted">
                                    {{ request('q') ? 'Tidak ada kategori yang cocok dengan pencarian.' : 'Klik "Tambah kategori" untuk memulai.' }}
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div style="margin-top: 16px;">
            @if ($categories->total() > 0)
                <p class="text-[11px] text-muted">
                    Menampilkan {{ $categories->count() }} dari {{ $categories->total() }} kategori
                </p>
            @endif
            @if ($categories->hasPages())
                <div style="margin-top: 12px;">{{ $categories->links() }}</div>
            @endif
        </div>
    </section>

    <p class="text-[11px] text-muted">Sumber data: categories + book_categories.</p>
@endsection
