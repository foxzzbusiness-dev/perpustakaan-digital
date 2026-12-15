@extends('layouts.panel')

@section('title', 'File Digital')
@section('breadcrumb', 'File digital')

@section('content')
    <div>
        <p class="text-[10px] font-semibold uppercase tracking-wider text-brand">Admin / Manajemen Perpustakaan</p>
        <h1 class="mt-1 text-2xl font-bold text-ink">File digital</h1>
        <p class="mt-3 text-sm text-muted">Kelola berkas PDF dan EPUB yang dapat dibaca anggota, baik yang diunggah maupun
            lewat tautan.</p>

        <div class="mt-4 flex flex-wrap items-center gap-3">
            <x-button :href="route('admin.file.create')">
                <x-lucide-plus class="size-4" /> Tambah file digital
            </x-button>
            <span class="rounded-lg border border-line bg-white px-3 py-2 text-xs text-ink">
                {{ number_format($total, 0, ',', '.') }} file digital
            </span>
        </div>
    </div>

    <section class="rounded-xl border border-line bg-white" style="padding: 24px;">
        <form method="GET" action="{{ route('admin.file.index') }}" class="flex flex-col gap-3 sm:flex-row">
            <x-search-input name="q" value="{{ request('q') }}" placeholder="Cari file digital..." class="flex-1" />
            <select name="format" onchange="this.form.submit()"
                class="h-10 rounded-xl border border-line bg-white px-3 text-sm text-ink">
                <option value="">Semua format</option>
                <option value="pdf" @selected(request('format') === 'pdf')>PDF</option>
                <option value="epub" @selected(request('format') === 'epub')>EPUB</option>
            </select>
            <x-button variant="secondary" type="submit">Filter</x-button>
            <x-reset-filter :href="route('admin.file.index')" :keys="['q', 'format']" />
        </form>

        <div class="overflow-x-auto" style="margin-top: 20px;">
            <table class="w-full text-left text-xs" style="min-width: 680px; border-collapse: collapse;">
                <thead>
                    <tr class="bg-surface text-muted">
                        <th class="font-medium" style="padding: 10px 16px; border-radius: 8px 0 0 8px;">No</th>
                        <th class="font-medium" style="padding: 10px 16px; width: 42%;">Nama file / buku</th>
                        <th class="font-medium" style="padding: 10px 16px;">Format</th>
                        <th class="font-medium" style="padding: 10px 16px;">Sumber</th>
                        <th class="font-medium" style="padding: 10px 16px;">Ukuran</th>
                        <th class="font-medium" style="padding: 10px 16px; border-radius: 0 8px 8px 0;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($files as $f)
                        <tr style="height: 60px; border-bottom: 1px solid #E2E8F0;">
                            <td class="text-muted" style="padding: 0 16px;">{{ $loop->iteration }}</td>
                            <td style="padding: 8px 16px;">
                                <p class="font-semibold text-ink">{{ $f->nama_file }}</p>
                                <p class="mt-0.5 text-[11px] text-muted">{{ $f->book?->judul ?? '-' }}</p>
                            </td>
                            <td style="padding: 0 16px;">
                                <x-badge :variant="$f->format === 'pdf' ? 'info' : 'success'" class="uppercase">{{ $f->format }}</x-badge>
                            </td>
                            <td style="padding: 0 16px;">
                                @if ($f->sumber === 'link')
                                    <span class="inline-flex items-center gap-1.5 text-muted">
                                        <x-lucide-link class="size-4" /> Tautan
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 text-muted">
                                        <x-lucide-upload class="size-4" /> Unggah
                                    </span>
                                @endif
                            </td>
                            <td class="text-muted" style="padding: 0 16px;">
                                {{ $f->sumber === 'link' ? '-' : $f->ukuran_label }}
                            </td>
                            <td style="padding: 0 16px;">
                                <div class="flex items-center" style="gap: 14px;">
                                    <a href="{{ $f->url_buka }}" target="_blank" rel="noopener" title="Lihat file"
                                        class="cursor-pointer text-muted hover:text-ink">
                                        <x-lucide-eye class="size-5" />
                                    </a>
                                    <a href="{{ route('admin.file.edit', $f) }}" title="Edit"
                                        class="cursor-pointer text-brand hover:text-blue-800">
                                        <x-lucide-pencil class="size-5" />
                                    </a>
                                    <form method="POST" action="{{ route('admin.file.destroy', $f) }}" data-konfirmasi
                                        data-judul="Hapus file digital ini?"
                                        data-pesan="“{{ $f->nama_file }}” akan dihapus permanen, termasuk riwayat baca anggota pada file ini."
                                        data-tombol="Ya, hapus">
                                        @csrf @method('DELETE')
                                        <input type="hidden" name="paksa" value="1">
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
                                <x-lucide-file-text class="mx-auto size-8 text-line" />
                                <p class="mt-3 text-sm font-medium text-ink">Belum ada file digital</p>
                                <p class="mt-1 text-xs text-muted">
                                    {{ request()->hasAny(['q', 'format']) ? 'Tidak ada file yang cocok dengan pencarian.' : 'Klik "Tambah file digital" untuk mengunggah file atau menambahkan tautan.' }}
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div style="margin-top: 16px;">
            @if ($files->total() > 0)
                <p class="text-[11px] text-muted">
                    Menampilkan {{ $files->count() }} dari {{ number_format($files->total(), 0, ',', '.') }} file digital
                </p>
            @endif
            @if ($files->hasPages())
                <div style="margin-top: 12px;">{{ $files->links() }}</div>
            @endif
        </div>
    </section>

    <p class="text-[11px] text-muted">Sumber data: book_files + books.</p>
@endsection
