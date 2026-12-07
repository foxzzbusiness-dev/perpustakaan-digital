@extends('layouts.petugas')

@section('title', 'Data Buku')
@section('breadcrumb', 'Data buku')

@section('content')
    <div>
        <h1 class="text-2xl font-bold text-ink">Data buku</h1>
        <p class="mt-2 text-sm text-muted">Cari buku dan cek ketersediaannya saat melayani anggota.</p>
        <span class="mt-4 inline-block rounded-lg border border-line bg-white px-3 py-2 text-xs text-ink">
            {{ number_format($total, 0, ',', '.') }} judul terdaftar
        </span>
    </div>

    <section class="rounded-xl border border-line bg-white" style="padding: 24px;">
        <form method="GET" class="flex gap-3">
            <x-search-input name="q" value="{{ request('q') }}" placeholder="Cari judul, penulis, atau ISBN..." class="flex-1" />
            <x-button variant="secondary" type="submit">Cari</x-button>
        </form>

        <div class="overflow-x-auto" style="margin-top: 20px;">
            <table class="w-full text-left text-xs" style="min-width: 620px; border-collapse: collapse;">
                <thead>
                    <tr class="bg-surface text-muted">
                        <th class="font-medium" style="padding: 10px 16px; border-radius: 8px 0 0 8px; width: 42%;">Buku</th>
                        <th class="font-medium" style="padding: 10px 16px;">ISBN</th>
                        <th class="font-medium" style="padding: 10px 16px;">Kategori</th>
                        <th class="font-medium" style="padding: 10px 16px; border-radius: 0 8px 8px 0;">Tersedia</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($books as $b)
                        <tr style="height: 64px; border-bottom: 1px solid #E2E8F0;">
                            <td style="padding: 8px 16px;">
                                <a href="{{ route('petugas.buku.show', $b) }}" class="flex items-center gap-3 hover:opacity-80">
                                    <span class="relative flex h-12 w-9 shrink-0 items-center justify-center overflow-hidden rounded-md bg-soft text-brand">
                                        <x-lucide-book-open class="size-4" />
                                        @if ($b->cover)
                                            <img src="{{ asset('storage/covers/' . $b->cover) }}" alt="" onerror="this.remove()" class="absolute inset-0 size-full object-cover">
                                        @endif
                                    </span>
                                    <span>
                                        <span class="block font-semibold text-ink">{{ $b->judul }}</span>
                                        <span class="block text-[11px] text-muted">
                                            {{ $b->authors->pluck('nama_penulis')->join(', ') ?: 'Penulis belum diisi' }}
                                        </span>
                                    </span>
                                </a>
                            </td>
                            <td class="text-muted" style="padding: 0 16px;">{{ $b->isbn }}</td>
                            <td class="text-muted" style="padding: 0 16px;">{{ $b->categories->pluck('nama_kategori')->join(', ') ?: '-' }}</td>
                            <td style="padding: 0 16px;">
                                <x-badge :variant="$b->stok_tersedia > 0 ? 'success' : 'neutral'">{{ $b->stok_tersedia }} / {{ $b->total_stok }}</x-badge>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted" style="padding: 48px 16px;">Buku tidak ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($books->hasPages())
            <div style="margin-top: 16px;">{{ $books->links() }}</div>
        @endif
    </section>
@endsection