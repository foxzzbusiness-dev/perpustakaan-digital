<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Fondasi & Komponen · PUSTAKA</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="mx-auto max-w-6xl space-y-8 p-8">

    <header>
        <h1 class="text-2xl font-bold text-navy">PUSTAKA / Sistem informasi perpustakaan digital</h1>
        <p class="mt-3 text-sm text-muted">Fondasi UI • Inter • Lucide 20 px • radius 12 px • spasi 4 / 8 / 12 / 16 / 24 / 32</p>
    </header>

    {{-- Warna --}}
    <section class="grid grid-cols-3 gap-4 sm:grid-cols-5 lg:grid-cols-9">
        @foreach ([
            'navy' => 'bg-navy', 'blue' => 'bg-brand', 'ink' => 'bg-ink',
            'muted' => 'bg-muted', 'line' => 'bg-line', 'bg' => 'bg-surface',
            'white' => 'bg-white', 'soft' => 'bg-soft', 'green' => 'bg-success',
        ] as $nama => $kelas)
            <div>
                <div class="h-8 rounded-lg border border-line {{ $kelas }}"></div>
                <p class="mt-2 text-xs text-muted">{{ $nama }}</p>
            </div>
        @endforeach
    </section>

    {{-- Ikon --}}
    <section class="flex flex-wrap gap-5 text-ink">
        <x-lucide-book-open class="size-5" />
        <x-lucide-layout-grid class="size-5" />
        <x-lucide-search class="size-5" />
        <x-lucide-users class="size-5" />
        <x-lucide-tag class="size-5" />
        <x-lucide-pencil class="size-5" />
        <x-lucide-building-2 class="size-5" />
        <x-lucide-barcode class="size-5" />
        <x-lucide-file-text class="size-5" />
        <x-lucide-chart-column class="size-5" />
        <x-lucide-clock class="size-5" />
        <x-lucide-circle-user-round class="size-5" />
        <x-lucide-menu class="size-5" />
        <x-lucide-arrow-right class="size-5" />
        <x-lucide-chevron-right class="size-5" />
        <x-lucide-chevron-down class="size-5" />
        <x-lucide-plus class="size-5" />
        <x-lucide-list-filter class="size-5" />
        <x-lucide-download class="size-5" />
        <x-lucide-upload class="size-5" />
        <x-lucide-trash-2 class="size-5" />
        <x-lucide-check class="size-5" />
        <x-lucide-info class="size-5" />
        <x-lucide-log-out class="size-5" />
        <x-lucide-house class="size-5" />
        <x-lucide-eye class="size-5" />
        <x-lucide-ellipsis class="size-5" />
    </section>

    {{-- Tombol, badge, input --}}
    <section class="flex flex-wrap items-center gap-4">
        <x-button>Simpan perubahan</x-button>
        <x-button variant="secondary">Batal</x-button>
        <x-button variant="danger">Hapus</x-button>

        <x-badge variant="success">Tersedia</x-badge>
        <x-badge variant="info">Tersedia</x-badge>
        <x-badge variant="neutral">Tersedia</x-badge>

        <x-search-input class="w-72" />
    </section>

    {{-- Cover buku --}}
    <section class="grid grid-cols-2 gap-6 sm:grid-cols-3 lg:grid-cols-6">
        <x-book-cover tone="navy"   category="Teknologi" title="Dasar Pemrograman Web" footer="Pustaka Media / 2024" />
        <x-book-cover tone="green"  category="Pendidikan" title="Ruang untuk Bertumbuh" footer="Cakrawala / 2024" />
        <x-book-cover tone="sky"    category="Sastra" title="Laut dan Cerita" footer="Ruang Aksara / 2024" />
        <x-book-cover tone="peach"  category="Pendidikan" title="Berpikir Kreatif" footer="Rumi Ilmu / 2024" />
        <x-book-cover tone="stone"  category="Sejarah" title="Arsitektur Nusantara" footer="Cakrawala / 2024" />
        <x-book-cover tone="maroon" category="Sejarah" title="Jejak Sejarah Indonesia" footer="Pustaka Media / 2024" />
    </section>
</div>
</body>
</html>