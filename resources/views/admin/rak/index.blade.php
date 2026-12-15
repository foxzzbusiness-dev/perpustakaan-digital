@extends('layouts.admin')

@section('title', 'Rak Buku')
@section('breadcrumb', 'Rak buku')

@section('content')
    <div>
        <p class="text-[10px] font-semibold uppercase tracking-wider text-brand">Admin / Manajemen Perpustakaan</p>
        <h1 class="mt-1 text-2xl font-bold text-ink">Rak buku</h1>
        <p class="mt-3 text-sm text-muted">Atur lokasi fisik eksemplar dengan kode rak yang jelas.</p>

        <div class="mt-4 flex flex-wrap items-center gap-3">
            <x-button :href="route('admin.rak.create')">
                <x-lucide-plus class="size-4" /> Tambah rak buku
            </x-button>
            <span class="rounded-lg border border-line bg-white px-3 py-2 text-xs text-ink">
                {{ number_format($total, 0, ',', '.') }} rak
            </span>
        </div>
    </div>

    <section class="rounded-xl border border-line bg-white" style="padding: 24px;">
        <form method="GET" action="{{ route('admin.rak.index') }}" class="flex gap-3">
            <x-search-input name="q" value="{{ request('q') }}" placeholder="Cari rak buku..." class="flex-1" />
            <x-button variant="secondary" type="submit">Filter</x-button>
            <x-reset-filter :href="route('admin.rak.index')" />
        </form>

        <div class="overflow-x-auto" style="margin-top: 20px;">
            <table class="w-full text-left text-xs" style="min-width: 560px; border-collapse: collapse;">
                <thead>
                    <tr class="bg-surface text-muted">
                        <th class="font-medium" style="padding: 10px 16px; border-radius: 8px 0 0 8px;">No</th>
                        <th class="font-medium" style="padding: 10px 16px; width: 38%;">Kode /
                            nama rak</th>
                        <th class="font-medium" style="padding: 10px 16px; width: 34%;">Keterangan</th>
                        <th class="font-medium" style="padding: 10px 16px; width: 14%;">Eksemplar</th>
                        <th class="font-medium" style="padding: 10px 16px; border-radius: 0 8px 8px 0;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($shelves as $s)
                        <tr style="height: 56px; border-bottom: 1px solid #E2E8F0;">
                            <td class="text-muted" style="padding: 0 16px;">{{ $loop->iteration }}</td>
                            <td class="font-semibold text-ink" style="padding: 0 16px;">
                                {{ $s->kode_rak }} &bull; {{ $s->nama_rak }}
                            </td>
                            <td class="text-muted" style="padding: 0 16px;">{{ $s->keterangan ?: '-' }}</td>
                            <td class="text-muted" style="padding: 0 16px;">
                                {{ number_format($s->copies_count, 0, ',', '.') }}</td>
                            <td style="padding: 0 16px;">
                                <div class="flex items-center" style="gap: 14px;">
                                    <a href="{{ route('admin.rak.edit', $s) }}" title="Edit"
                                        class="cursor-pointer text-brand hover:text-blue-800">
                                        <x-lucide-pencil class="size-5" />
                                    </a>
                                    <form method="POST" action="{{ route('admin.rak.destroy', $s) }}" data-konfirmasi
                                        data-judul="Hapus rak ini?"
                                        data-pesan="{{ $s->copies_count > 0
                                            ? '“' .
                                                $s->kode_rak .
                                                ' • ' .
                                                $s->nama_rak .
                                                '” masih berisi ' .
                                                $s->copies_count .
                                                ' eksemplar. Pindahkan eksemplarnya dulu, kalau tidak penghapusan bisa ditolak.'
                                            : '“' . $s->kode_rak . ' • ' . $s->nama_rak . '” akan dihapus permanen.' }}"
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
                            <td colspan="4" class="text-center" style="padding: 56px 16px;">
                                <x-lucide-library class="mx-auto size-8 text-line" />
                                <p class="mt-3 text-sm font-medium text-ink">Belum ada rak buku</p>
                                <p class="mt-1 text-xs text-muted">
                                    {{ request('q') ? 'Tidak ada rak yang cocok dengan pencarian.' : 'Klik "Tambah rak buku" untuk memulai.' }}
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div style="margin-top: 16px;">
            @if ($shelves->total() > 0)
                <p class="text-[11px] text-muted">
                    Menampilkan {{ $shelves->count() }} dari {{ number_format($shelves->total(), 0, ',', '.') }} rak
                </p>
            @endif
            @if ($shelves->hasPages())
                <div style="margin-top: 12px;">{{ $shelves->links() }}</div>
            @endif
        </div>
    </section>

    <p class="text-[11px] text-muted">Sumber data: bookshelves + book_copies.bookshelf_id.</p>
@endsection
