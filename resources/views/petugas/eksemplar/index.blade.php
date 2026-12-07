@extends('layouts.petugas')

@section('title', 'Eksemplar')
@section('breadcrumb', 'Eksemplar')

@section('content')
    <div>
        <h1 class="text-2xl font-bold text-ink">Eksemplar</h1>
        <p class="mt-2 text-sm text-muted">Pantau barcode, kondisi, dan lokasi setiap salinan fisik.</p>
        <span class="mt-4 inline-block rounded-lg border border-line bg-white px-3 py-2 text-xs text-ink">
            {{ number_format($total, 0, ',', '.') }} eksemplar
        </span>
    </div>

    <section class="rounded-xl border border-line bg-white" style="padding: 24px;">
        <form method="GET" class="flex flex-col gap-3 sm:flex-row">
            <x-search-input name="q" value="{{ request('q') }}" placeholder="Cari barcode atau judul..." class="flex-1" />
            <select name="status" onchange="this.form.submit()" class="h-10 rounded-xl border border-line bg-white px-3 text-sm text-ink">
                <option value="">Semua status</option>
                @foreach ($statuses as $s)
                    <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst(str_replace('_', ' ', $s)) }}</option>
                @endforeach
            </select>
            <x-button variant="secondary" type="submit">Filter</x-button>
        </form>

        <div class="overflow-x-auto" style="margin-top: 20px;">
            <table class="w-full text-left text-xs" style="min-width: 640px; border-collapse: collapse;">
                <thead>
                    <tr class="bg-surface text-muted">
                        <th class="font-medium" style="padding: 10px 16px; border-radius: 8px 0 0 8px; width: 36%;">Barcode / judul buku</th>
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
                            <td class="text-muted" style="padding: 0 16px;">{{ ucfirst(str_replace('_', ' ', $c->kondisi)) }}</td>
                            <td style="padding: 0 16px;">
                                <x-badge :variant="$c->status === 'tersedia' ? 'success' : 'neutral'">{{ ucfirst(str_replace('_', ' ', $c->status)) }}</x-badge>
                            </td>
                            <td style="padding: 0 16px;">
                                <a href="{{ route('petugas.eksemplar.edit', $c) }}" title="Ubah" class="text-brand hover:text-blue-800">
                                    <x-lucide-pencil class="size-5" />
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted" style="padding: 48px 16px;">Eksemplar tidak ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($copies->hasPages())
            <div style="margin-top: 16px;">{{ $copies->links() }}</div>
        @endif
    </section>
@endsection