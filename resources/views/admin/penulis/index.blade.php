@extends('layouts.admin')

@section('title', 'Penulis')
@section('breadcrumb', 'Penulis')

@section('content')
    <div>
        <p class="text-[10px] font-semibold uppercase tracking-wider text-brand">Admin / Manajemen Perpustakaan</p>
        <h1 class="mt-1 text-2xl font-bold text-ink">Penulis</h1>
        <p class="mt-3 text-sm text-muted">Kelola data nama penulis dalam satu direktori.</p>

        <div class="mt-4 flex flex-wrap items-center gap-3">
            <x-button :href="route('admin.penulis.create')">
                <x-lucide-plus class="size-4" /> Tambah penulis
            </x-button>
            <span class="rounded-lg border border-line bg-white px-3 py-2 text-xs text-ink">
                {{ number_format($total, 0, ',', '.') }} penulis
            </span>
        </div>
    </div>

    <section class="rounded-xl border border-line bg-white" style="padding: 24px;">
        <form method="GET" action="{{ route('admin.penulis.index') }}" class="flex flex-col gap-3 sm:flex-row">
            <x-search-input name="q" value="{{ request('q') }}" placeholder="Cari penulis..." class="flex-1" />
            <select name="status" onchange="this.form.submit()"
                class="h-10 rounded-xl border border-line bg-white px-3 text-sm text-ink">
                <option value="">Aktif</option>
                <option value="arsip" @selected($arsip)>Diarsipkan</option>
            </select>
            <x-button variant="secondary" type="submit">Filter</x-button>
            <x-reset-filter :href="route('admin.penulis.index')" />
        </form>

        <div class="overflow-x-auto" style="margin-top: 20px;">
            <table class="w-full text-left text-xs" style="min-width: 460px; border-collapse: collapse;">
                <thead>
                    <tr class="bg-surface text-muted">
                        <th class="font-medium" style="padding: 10px 16px; border-radius: 8px 0 0 8px; width: 50%;">Nama
                            penulis</th>
                        <th class="font-medium" style="padding: 10px 16px; width: 25%;">ID</th>
                        <th class="font-medium" style="padding: 10px 16px; border-radius: 0 8px 8px 0;">Aksi</th>
                    </tr>
                </thead>
                
                <tbody>
                    @forelse ($authors as $a)
                        <tr style="height: 56px; border-bottom: 1px solid #E2E8F0;">
                            <td class="font-semibold text-ink" style="padding: 0 16px;">
                                {{ $a->nama_penulis }}

                                @if ($a->trashed())
                                    <x-badge variant="neutral" class="ml-2">Diarsipkan</x-badge>
                                @endif

                                <p class="mt-0.5 text-[11px] font-normal text-muted">
                                    {{ \Illuminate\Support\Str::limit($a->biografi, 70) ?: 'Belum ada biografi' }}
                                </p>
                            </td>

                            <td class="text-muted" style="padding: 0 16px;">
                                {{ $a->id }}
                            </td>

                            <td style="padding: 0 16px;">
                                @if ($a->trashed())
                                    <form method="POST" action="{{ route('admin.penulis.restore', $a) }}" data-konfirmasi
                                        data-judul="Pulihkan penulis ini?" data-pesan="Penulis akan aktif kembali."
                                        data-tombol="Ya, pulihkan">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                            class="cursor-pointer text-xs font-semibold text-brand hover:underline">
                                            Pulihkan
                                        </button>
                                    </form>
                                @else
                                    <div class="flex items-center" style="gap: 14px;">
                                        <a href="{{ route('admin.penulis.edit', $a) }}"
                                            class="text-brand hover:text-blue-800" title="Edit">
                                            <x-lucide-pencil class="size-5" />
                                        </a>

                                        <form method="POST" action="{{ route('admin.penulis.destroy', $a) }}"
                                            data-konfirmasi data-judul="Arsipkan penulis ini?"
                                            data-pesan="Penulis akan diarsipkan." data-tombol="Ya, arsipkan">
                                            @csrf
                                            @method('DELETE')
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
                                <x-lucide-pencil class="mx-auto size-8 text-line" />
                                <p class="mt-3 text-sm font-medium text-ink">
                                    {{ $arsip ? 'Tidak ada penulis yang diarsipkan' : 'Belum ada penulis' }}
                                </p>
                                <p class="mt-1 text-xs text-muted">
                                    {{ request('q') ? 'Tidak ada penulis yang cocok dengan pencarian.' : 'Klik "Tambah penulis" untuk memulai.' }}
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>

            </table>
        </div>

        <div style="margin-top: 16px;">
            @if ($authors->total() > 0)
                <p class="text-[11px] text-muted">
                    Menampilkan {{ $authors->count() }} dari {{ number_format($authors->total(), 0, ',', '.') }} penulis
                </p>
            @endif
            @if ($authors->hasPages())
                <div style="margin-top: 12px;">{{ $authors->links() }}</div>
            @endif
        </div>
    </section>

    <p class="text-[11px] text-muted">Sumber data: authors + book_authors.</p>
@endsection
