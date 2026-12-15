@extends('layouts.panel')

@section('title', 'Penerbit')
@section('breadcrumb', 'Penerbit')

@section('content')
    <div>
        <p class="text-[10px] font-semibold uppercase tracking-wider text-brand">Admin / Manajemen Perpustakaan</p>
        <h1 class="mt-1 text-2xl font-bold text-ink">Penerbit</h1>
        <p class="mt-3 text-sm text-muted">Jaga konsistensi informasi penerbit pada koleksi buku.</p>

        <div class="mt-4 flex flex-wrap items-center gap-3">
            <x-button :href="route('admin.penerbit.create')">
                <x-lucide-plus class="size-4" /> Tambah penerbit
            </x-button>
            <span class="rounded-lg border border-line bg-white px-3 py-2 text-xs text-ink">
                {{ number_format($total, 0, ',', '.') }} penerbit
            </span>
        </div>
    </div>

    <section class="rounded-xl border border-line bg-white" style="padding: 24px;">
        <form method="GET" action="{{ route('admin.penerbit.index') }}" class="flex flex-col gap-3 sm:flex-row">
            <x-search-input name="q" value="{{ request('q') }}" placeholder="Cari penerbit..." class="flex-1" />
            <select name="status" onchange="this.form.submit()"
                class="h-10 rounded-xl border border-line bg-white px-3 text-sm text-ink">
                <option value="">Aktif</option>
                <option value="arsip" @selected($arsip)>Diarsipkan</option>
            </select>
            <x-button variant="secondary" type="submit">Filter</x-button>
            <x-reset-filter :href="route('admin.penerbit.index')" />
        </form>

        <div class="overflow-x-auto" style="margin-top: 20px;">
            <table class="w-full text-left text-xs" style="min-width: 460px; border-collapse: collapse;">
                <thead>
                    <tr class="bg-surface text-muted">
                        <th class="font-medium" style="padding: 10px 16px; border-radius: 8px 0 0 8px;">No</th>
                        <th class="font-medium" style="padding: 10px 16px; width: 50%;">Nama
                            penerbit</th>
                        <th class="font-medium" style="padding: 10px 16px; width: 25%;">Jumlah buku</th>
                        <th class="font-medium" style="padding: 10px 16px; border-radius: 0 8px 8px 0;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($publishers as $p)
                        <tr style="height: 56px; border-bottom: 1px solid #E2E8F0;">
                            <td class="text-muted" style="padding: 0 16px;">{{ $loop->iteration }}</td>
                            <td class="font-semibold text-ink" style="padding: 0 16px;">
                                {{ $p->nama_penerbit }}
                                @if ($p->trashed())
                                    <x-badge variant="neutral" class="ml-2">Diarsipkan</x-badge>
                                @endif
                            </td>
                            <td class="text-muted" style="padding: 0 16px;">
                                {{ number_format($p->books_count, 0, ',', '.') }} buku</td>
                            <td style="padding: 0 16px;">
                                @if ($p->trashed())
                                    <form method="POST" action="{{ route('admin.penerbit.restore', $p) }}" data-konfirmasi
                                        data-judul="Pulihkan penerbit ini?"
                                        data-pesan="“{{ $p->nama_penerbit }}” akan aktif kembali." data-ikon="question"
                                        data-tombol="Ya, pulihkan">
                                        @csrf @method('PATCH')
                                        <button type="submit"
                                            class="cursor-pointer text-xs font-semibold text-brand hover:underline">Pulihkan</button>
                                    </form>
                                @else
                                    <div class="flex items-center" style="gap: 14px;">
                                        <a href="{{ route('admin.penerbit.edit', $p) }}" title="Edit" class="cursor-pointer text-brand hover:text-blue-800"
                                            class="text-brand hover:text-blue-800">
                                            <x-lucide-pencil class="size-5" />
                                        </a>
                                        <form method="POST" action="{{ route('admin.penerbit.destroy', $p) }}"
                                            data-konfirmasi data-judul="Arsipkan penerbit ini?"
                                            data-pesan="“{{ $p->nama_penerbit }}” akan diarsipkan dan bisa dipulihkan lewat filter Diarsipkan."
                                            data-tombol="Ya, arsipkan">
                                            @csrf @method('DELETE')
                                            <button type="submit" title="Arsipkan"
                                                class="flex cursor-pointer text-red-600 hover:text-red-800">
                                                <x-lucide-trash-2 class="size-5" />
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="text-center" style="padding: 56px 16px;">
                                <x-lucide-building-2 class="mx-auto size-8 text-line" />
                                <p class="mt-3 text-sm font-medium text-ink">
                                    {{ $arsip ? 'Tidak ada penerbit yang diarsipkan' : 'Belum ada penerbit' }}
                                </p>
                                <p class="mt-1 text-xs text-muted">
                                    {{ request('q') ? 'Tidak ada penerbit yang cocok dengan pencarian.' : ($arsip ? '' : 'Klik "Tambah penerbit" untuk memulai.') }}
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div style="margin-top: 16px;">
            @if ($publishers->total() > 0)
                <p class="text-[11px] text-muted">
                    Menampilkan {{ $publishers->count() }} dari {{ number_format($publishers->total(), 0, ',', '.') }}
                    penerbit
                </p>
            @endif
            @if ($publishers->hasPages())
                <div style="margin-top: 12px;">{{ $publishers->links() }}</div>
            @endif
        </div>
    </section>

    <p class="text-[11px] text-muted">Sumber data: publishers + books.publisher_id.</p>
@endsection
