@extends('layouts.petugas')

@section('title', $book->judul)
@section('breadcrumb', 'Detail buku')

@section('content')
    <div>
        <x-button variant="secondary" :href="route('petugas.buku.index')">
            <x-lucide-arrow-right class="size-4 rotate-180" /> Kembali ke data buku
        </x-button>
    </div>

    <section class="grid gap-6 rounded-xl border border-line bg-white p-6 md:grid-cols-3">
        <div class="relative mx-auto flex aspect-[3/4] w-40 items-center justify-center overflow-hidden rounded-xl bg-soft text-brand md:w-full">
            <x-lucide-book-open class="size-8" />
            @if ($book->cover)
                <img src="{{ asset('storage/covers/' . $book->cover) }}" alt="" onerror="this.remove()" class="absolute inset-0 size-full object-cover">
            @endif
        </div>

        <div class="md:col-span-2">
            <h1 class="text-xl font-bold text-ink">{{ $book->judul }}</h1>
            <p class="mt-1 text-sm text-muted">{{ $book->authors->pluck('nama_penulis')->join(', ') ?: 'Penulis belum diisi' }}</p>

            <div class="mt-3 flex flex-wrap gap-2">
                @foreach ($book->categories as $c)
                    <x-badge variant="info">{{ $c->nama_kategori }}</x-badge>
                @endforeach
            </div>

            <dl class="mt-5 grid grid-cols-2 gap-x-6 gap-y-2 text-xs">
                <dt class="text-muted">ISBN</dt><dd class="text-ink">{{ $book->isbn }}</dd>
                <dt class="text-muted">Penerbit</dt><dd class="text-ink">{{ $book->publisher?->nama_penerbit ?? '-' }}</dd>
                <dt class="text-muted">Tahun terbit</dt><dd class="text-ink">{{ $book->tahun_terbit ?? '-' }}</dd>
                <dt class="text-muted">Stok tersedia</dt><dd class="font-semibold text-ink">{{ $book->stok_tersedia }} dari {{ $book->total_stok }}</dd>
            </dl>
        </div>
    </section>

    <section class="rounded-xl border border-line bg-white" style="padding: 24px;">
        <h2 class="text-sm font-semibold text-ink">Eksemplar & lokasi rak</h2>
        <div class="overflow-x-auto" style="margin-top: 16px;">
            <table class="w-full text-left text-xs" style="min-width: 480px; border-collapse: collapse;">
                <thead>
                    <tr class="bg-surface text-muted">
                        <th class="font-medium" style="padding: 10px 16px; border-radius: 8px 0 0 8px;">Barcode</th>
                        <th class="font-medium" style="padding: 10px 16px;">Rak</th>
                        <th class="font-medium" style="padding: 10px 16px;">Kondisi</th>
                        <th class="font-medium" style="padding: 10px 16px; border-radius: 0 8px 8px 0;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($book->copies as $c)
                        <tr style="height: 48px; border-bottom: 1px solid #E2E8F0;">
                            <td class="font-semibold text-ink" style="padding: 0 16px;">{{ $c->kode_barcode }}</td>
                            <td class="text-muted" style="padding: 0 16px;">{{ $c->bookshelf?->kode_rak }} &bull; {{ $c->bookshelf?->keterangan }}</td>
                            <td class="text-muted" style="padding: 0 16px;">{{ ucfirst(str_replace('_', ' ', $c->kondisi)) }}</td>
                            <td style="padding: 0 16px;">
                                <x-badge :variant="$c->status === 'tersedia' ? 'success' : 'neutral'">{{ ucfirst($c->status) }}</x-badge>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted" style="padding: 32px 16px;">Belum ada eksemplar.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection