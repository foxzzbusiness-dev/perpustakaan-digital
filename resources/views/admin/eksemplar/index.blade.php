@extends('layouts.admin')

@section('title', 'Eksemplar')
@section('breadcrumb', 'Eksemplar')

@section('content')
    <div>
        <p class="text-[10px] font-semibold uppercase tracking-wider text-brand">Admin / Manajemen Perpustakaan</p>
        <h1 class="mt-1 text-2xl font-bold text-ink">Eksemplar</h1>
        <p class="mt-3 text-sm text-muted">Pantau barcode, kondisi, dan lokasi setiap salinan fisik.</p>

        <div class="mt-4 flex flex-wrap items-center gap-3">
            <x-button :href="route('admin.eksemplar.create')">
                <x-lucide-plus class="size-4" /> Tambah eksemplar
            </x-button>
            <span class="rounded-lg border border-line bg-white px-3 py-2 text-xs text-ink">
                {{ number_format($total, 0, ',', '.') }} eksemplar
            </span>
        </div>
    </div>

    <section class="rounded-xl border border-line bg-white" style="padding: 24px;">
        <form method="GET" action="{{ route('admin.eksemplar.index') }}" class="flex flex-col gap-3 sm:flex-row">
            <x-search-input name="q" value="{{ request('q') }}" placeholder="Cari eksemplar..." class="flex-1" />
            <select name="status" onchange="this.form.submit()"
                class="h-10 rounded-xl border border-line bg-white px-3 text-sm text-ink">
                <option value="">Semua status</option>
                @foreach ($statuses as $s)
                    <option value="{{ $s }}" @selected(request('status') === $s)>
                        {{ ucfirst(str_replace('_', ' ', $s)) }}</option>
                @endforeach
            </select>
            <x-button variant="secondary" type="submit">Filter</x-button>
            <x-reset-filter :href="route('admin.eksemplar.index')" />
        </form>

        <div class="overflow-x-auto" style="margin-top: 20px;">
            <table class="w-full text-left text-xs" style="min-width: 640px; border-collapse: collapse;">
                <thead>
                    <tr class="bg-surface text-muted">
                        <th class="font-medium" style="padding: 10px 16px; border-radius: 8px 0 0 8px; width: 34%;">Barcode
                            / judul buku</th>
                        <th class="font-medium" style="padding: 10px 16px;">Rak</th>
                        <th class="font-medium" style="padding: 10px 16px;">Kondisi</th>
                        <th class="font-medium" style="padding: 10px 16px;">Status</th>
                        <th class="font-medium" style="padding: 10px 16px; border-radius: 0 8px 8px 0;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($copies as $c)
                        <tr style="height: 60px; border-bottom: 1px solid #E2E8F0;">
                            <td style="padding: 8px 16px;">
                                <p class="font-semibold text-ink">{{ $c->kode_barcode }}</p>
                                <p class="mt-0.5 text-[11px] text-muted">{{ $c->book?->judul ?? '-' }}</p>
                            </td>
                            <td class="text-muted" style="padding: 0 16px;">{{ $c->bookshelf?->kode_rak ?? '-' }}</td>
                            <td class="text-muted" style="padding: 0 16px;">
                                {{ ucfirst(str_replace('_', ' ', $c->kondisi)) }}</td>
                            <td style="padding: 0 16px;">
                                <x-badge :variant="$c->status === 'tersedia' ? 'success' : 'neutral'">
                                    {{ ucfirst(str_replace('_', ' ', $c->status)) }}
                                </x-badge>
                            </td>
                            <td style="padding: 0 16px;">
                                <div class="flex items-center" style="gap: 14px;">
                                    <a href="{{ route('admin.eksemplar.edit', $c) }}" title="Edit"
                                        class="text-brand hover:text-blue-800">
                                        <x-lucide-pencil class="size-5" />
                                    </a>
                                    <form method="POST" action="{{ route('admin.eksemplar.destroy', $c) }}"
                                        data-konfirmasi data-judul="Hapus eksemplar ini?"
                                        data-pesan="{{ $c->kode_barcode }}{{ $c->book ? ' (' . $c->book->judul . ')' : '' }} akan dihapus. Eksemplar yang punya riwayat peminjaman tidak dapat dihapus."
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
                            <td colspan="5" class="text-center" style="padding: 56px 16px;">
                                <x-lucide-barcode class="mx-auto size-8 text-line" />
                                <p class="mt-3 text-sm font-medium text-ink">Belum ada eksemplar</p>
                                <p class="mt-1 text-xs text-muted">
                                    {{ request()->hasAny(['q', 'status']) ? 'Tidak ada eksemplar yang cocok dengan pencarian.' : 'Klik "Tambah eksemplar" untuk memulai.' }}
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div style="margin-top: 16px;">
            @if ($copies->total() > 0)
                <p class="text-[11px] text-muted">
                    Menampilkan {{ $copies->count() }} dari {{ number_format($copies->total(), 0, ',', '.') }} eksemplar
                </p>
            @endif
            @if ($copies->hasPages())
                <div style="margin-top: 12px;">{{ $copies->links() }}</div>
            @endif
        </div>
    </section>

    <p class="text-[11px] text-muted">Sumber data: book_copies + bookshelves + books.</p>
@endsection
