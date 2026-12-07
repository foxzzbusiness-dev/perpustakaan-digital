@extends('layouts.admin')

@section('title', 'Laporan')
@section('breadcrumb', 'Laporan')

@php
    $fmt = fn ($d) => floor($d / 3600) . ' j ' . floor(($d % 3600) / 60) . ' m';
    $param = ['dari' => $dari->toDateString(), 'sampai' => $sampai->toDateString()];
    $tabClass = fn ($t) => $tab === $t
        ? 'bg-brand text-white'
        : 'border border-line bg-white text-ink hover:bg-surface';
@endphp

@section('content')
    <div>
        <p class="text-[10px] font-semibold uppercase tracking-wider text-brand">Admin / Manajemen Perpustakaan</p>
        <h1 class="mt-1 text-2xl font-bold text-ink">Laporan</h1>
        <p class="mt-3 text-sm text-muted">Ringkasan koleksi dan penggunaan dari data perpustakaan.</p>

        <form method="GET" action="{{ route('admin.laporan.index') }}" class="mt-4 flex flex-wrap items-center gap-3">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <input type="date" name="dari" value="{{ $dari->toDateString() }}" max="{{ now()->toDateString() }}"
                   class="h-10 rounded-xl border border-line bg-white px-3 text-xs text-ink">
            <span class="text-xs text-muted">sampai</span>
            <input type="date" name="sampai" value="{{ $sampai->toDateString() }}" max="{{ now()->toDateString() }}"
                   class="h-10 rounded-xl border border-line bg-white px-3 text-xs text-ink">
            <x-button variant="secondary" type="submit">Terapkan</x-button>
            <x-button :href="route('admin.laporan.export', ['tab' => $tab] + $param)">
                <x-lucide-download class="size-4" /> Ekspor laporan
            </x-button>
        </form>

        <div class="mt-4 flex gap-3">
            <a href="{{ route('admin.laporan.index', ['tab' => 'aktivitas'] + $param) }}"
               class="inline-flex h-9 items-center rounded-xl px-4 text-xs font-semibold {{ $tabClass('aktivitas') }}">Aktivitas membaca</a>
            <a href="{{ route('admin.laporan.index', ['tab' => 'koleksi'] + $param) }}"
               class="inline-flex h-9 items-center rounded-xl px-4 text-xs font-semibold {{ $tabClass('koleksi') }}">Koleksi &amp; stok</a>
        </div>
    </div>

    @if ($tab === 'aktivitas')
        <section class="grid gap-4 sm:grid-cols-3">
            <x-stat-card icon="book-open" label="Sesi membaca" :value="number_format($sesi, 0, ',', '.')" note="Dalam rentang terpilih" />
            <x-stat-card icon="clock" label="Total durasi" :value="$fmt($durasi)" note="Akumulasi durasi baca" />
            <x-stat-card icon="users" label="Anggota membaca" :value="number_format($anggota, 0, ',', '.')" note="Anggota unik pada periode" />
        </section>

        <section class="grid items-start gap-6 lg:grid-cols-3">
            <div class="rounded-xl border border-line bg-white p-6 lg:col-span-2">
                <h3 class="text-sm font-semibold text-ink">Aktivitas membaca</h3>
                <p class="mt-1 text-[11px] text-muted">
                    Jumlah sesi &bull; {{ $dari->isoFormat('D MMM') }} - {{ $sampai->isoFormat('D MMM YYYY') }}
                </p>

                <div class="mt-6 flex h-44 items-end gap-1.5 overflow-x-auto">
                    @foreach ($grafik as $g)
                        <div class="flex h-full min-w-5 flex-1 flex-col items-center justify-end gap-2">
                            <span class="text-[10px] text-muted">{{ $g['total'] }}</span>
                            <div class="w-full max-w-10 rounded-md {{ $loop->last ? 'bg-brand' : 'bg-soft' }}"
                                 style="height: {{ max(4, $g['total'] / $maxGrafik * 100) }}%"></div>
                            <span class="text-[10px] text-muted">{{ $g['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="rounded-xl border border-line bg-white p-6">
                <h3 class="text-sm font-semibold text-ink">Sumber laporan</h3>
                <dl class="mt-4 space-y-4 text-[11px] leading-snug">
                    <div>
                        <dt class="font-semibold text-brand">online_readings</dt>
                        <dd class="mt-0.5 text-muted">Sesi, durasi, dan halaman terakhir yang dibaca.</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-brand">book_files + books</dt>
                        <dd class="mt-0.5 text-muted">Judul dan format buku digital.</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-brand">members</dt>
                        <dd class="mt-0.5 text-muted">Jumlah anggota unik yang membaca.</dd>
                    </div>
                </dl>
            </div>
        </section>

        <section class="rounded-xl border border-line bg-white" style="padding: 24px;">
            <h3 class="text-sm font-semibold text-ink">Ringkasan bacaan digital</h3>

            <div class="overflow-x-auto" style="margin-top: 16px;">
                <table class="w-full text-left text-xs" style="min-width: 560px; border-collapse: collapse;">
                    <thead>
                        <tr class="bg-surface text-muted">
                            <th class="font-medium" style="padding: 10px 16px; border-radius: 8px 0 0 8px; width: 38%;">Judul buku</th>
                            <th class="font-medium" style="padding: 10px 16px;">Format</th>
                            <th class="font-medium" style="padding: 10px 16px;">Sesi</th>
                            <th class="font-medium" style="padding: 10px 16px;">Durasi</th>
                            <th class="font-medium" style="padding: 10px 16px; border-radius: 0 8px 8px 0;">Halaman</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($ringkasan as $r)
                            <tr style="height: 52px; border-bottom: 1px solid #E2E8F0;">
                                <td class="font-semibold text-ink" style="padding: 0 16px;">{{ $r->judul }}</td>
                                <td style="padding: 0 16px;"><x-badge variant="info" class="uppercase">{{ $r->format }}</x-badge></td>
                                <td class="text-muted" style="padding: 0 16px;">{{ $r->sesi }}</td>
                                <td class="text-muted" style="padding: 0 16px;">{{ $fmt($r->durasi) }}</td>
                                <td class="text-muted" style="padding: 0 16px;">{{ $r->jumlah_halaman ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center" style="padding: 48px 16px;">
                                    <x-lucide-chart-column class="mx-auto size-8 text-line" />
                                    <p class="mt-3 text-sm font-medium text-ink">Belum ada aktivitas membaca</p>
                                    <p class="mt-1 text-xs text-muted">Coba ubah rentang tanggal.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <p class="mt-4 text-[11px] text-muted">
                Menampilkan {{ $ringkasan->count() }} buku paling sering dibaca &bull; Diperbarui {{ now()->isoFormat('D MMM YYYY, HH.mm') }} WIB
            </p>
        </section>
    @else
        <section class="grid gap-4 sm:grid-cols-3">
            <x-stat-card icon="book-open" label="Judul buku" :value="number_format($judul, 0, ',', '.')" note="Koleksi terdaftar" />
            <x-stat-card icon="barcode" label="Total stok" :value="number_format($stok, 0, ',', '.')" note="Seluruh eksemplar" />
            <x-stat-card icon="check" label="Stok tersedia" :value="number_format($tersedia, 0, ',', '.')"
                         :note="number_format($stok - $tersedia, 0, ',', '.') . ' sedang dipinjam'" />
        </section>

        <section class="rounded-xl border border-line bg-white" style="padding: 24px;">
            <h3 class="text-sm font-semibold text-ink">Stok per buku</h3>

            <div class="overflow-x-auto" style="margin-top: 16px;">
                <table class="w-full text-left text-xs" style="min-width: 560px; border-collapse: collapse;">
                    <thead>
                        <tr class="bg-surface text-muted">
                            <th class="font-medium" style="padding: 10px 16px; border-radius: 8px 0 0 8px; width: 45%;">Judul buku</th>
                            <th class="font-medium" style="padding: 10px 16px;">Total stok</th>
                            <th class="font-medium" style="padding: 10px 16px;">Tersedia</th>
                            <th class="font-medium" style="padding: 10px 16px; border-radius: 0 8px 8px 0;">Dipinjam</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($books as $b)
                            <tr style="height: 52px; border-bottom: 1px solid #E2E8F0;">
                                <td style="padding: 6px 16px;">
                                    <p class="font-semibold text-ink">{{ $b->judul }}</p>
                                    <p class="mt-0.5 text-[11px] text-muted">{{ $b->isbn }}</p>
                                </td>
                                <td class="text-muted" style="padding: 0 16px;">{{ $b->total_stok }}</td>
                                <td style="padding: 0 16px;">
                                    <x-badge :variant="$b->stok_tersedia > 0 ? 'success' : 'neutral'">{{ $b->stok_tersedia }}</x-badge>
                                </td>
                                <td class="text-muted" style="padding: 0 16px;">{{ $b->total_stok - $b->stok_tersedia }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted" style="padding: 48px 16px;">Belum ada data buku.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($books->hasPages())
                <div style="margin-top: 16px;">{{ $books->links() }}</div>
            @endif
        </section>
    @endif

    <p class="text-[11px] text-muted">Sumber data: online_readings + book_files + books + book_copies.</p>
@endsection