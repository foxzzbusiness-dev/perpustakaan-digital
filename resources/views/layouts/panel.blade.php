<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') · Pustaka Digital</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>

<body>
    @php
        $user = auth()->user();
        $peran = $user->role?->nama_role === 'admin' ? 'admin' : 'petugas';
        $admin = $peran === 'admin';
        $labelPeran = ucfirst($peran);

        // [label, route, ikon, pola route yang membuat menu menyala]
        $menu = $admin
            ? [
                ['Dashboard', 'admin.dashboard', 'layout-grid', ['admin.dashboard']],
                ['Data Buku', 'admin.buku.index', 'book-open', ['admin.buku.*', 'admin.eksemplar.*']],
                ['Kategori', 'admin.kategori.index', 'tag', ['admin.kategori.*']],
                ['Penulis', 'admin.penulis.index', 'pencil', ['admin.penulis.*']],
                ['Penerbit', 'admin.penerbit.index', 'building-2', ['admin.penerbit.*']],
                ['Rak Buku', 'admin.rak.index', 'library', ['admin.rak.*']],
                ['File Digital', 'admin.file.index', 'file-text', ['admin.file.*']],
                ['Data Anggota', 'admin.anggota.index', 'users', ['admin.anggota.*']],
                ['Data Petugas', 'admin.petugas.index', 'circle-user-round', ['admin.petugas.*']],
                ['Layanan', 'admin.pelayanan.index', 'clipboard-list', ['admin.pelayanan.*']],
                ['Laporan', 'admin.laporan.index', 'chart-column', ['admin.laporan.*']],
                ['Riwayat Aktivitas', 'admin.riwayat.index', 'clock', ['admin.riwayat.*']],
            ]
            : [
                ['Dashboard', 'petugas.dashboard', 'layout-grid', ['petugas.dashboard']],
                ['Data Buku', 'petugas.buku.index', 'book-open', ['petugas.buku.*']],
                ['Eksemplar', 'petugas.eksemplar.index', 'barcode', ['petugas.eksemplar.*']],
                ['Data Anggota', 'petugas.anggota.index', 'users', ['petugas.anggota.*']],
                ['Pelayanan', 'petugas.pelayanan.index', 'clipboard-list', ['petugas.pelayanan.*']],
            ];
    @endphp

    <div id="overlay" class="fixed inset-0 z-30 hidden bg-ink/50 md:hidden"></div>

    <aside id="sidebar"
        class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-navy text-white transition-transform md:w-16 md:translate-x-0 lg:w-60">
        <div class="flex h-16 items-center gap-3 px-5 md:justify-center md:px-0 lg:justify-start lg:px-5">
            <x-lucide-book-open class="size-5 shrink-0" />
            <div class="md:hidden lg:block">
                <p class="text-sm font-bold leading-none">Pustaka Digital</p>
                <p class="mt-1 text-[10px] uppercase tracking-wider text-white/50">Ruang {{ $labelPeran }}</p>
            </div>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-2">
            @foreach ($menu as [$label, $rute, $ikon, $pola])
                @php
                    $aktif = request()->routeIs(...$pola);
                    $url = Route::has($rute) ? route($rute) : '#';
                @endphp
                <a href="{{ $url }}" title="{{ $label }}"
                    class="flex h-10 items-center gap-3 rounded-xl px-3 text-sm font-medium transition md:justify-center md:px-0 lg:justify-start lg:px-3
                      {{ $aktif ? 'bg-brand text-white' : 'text-white/70 hover:bg-white/10 hover:text-white' }}">
                    <x-dynamic-component :component="'lucide-' . $ikon" class="size-5 shrink-0" />
                    <span class="md:hidden lg:inline">{{ $label }}</span>
                </a>
            @endforeach
        </nav>

        <div class="space-y-3 p-3">
            <div class="hidden rounded-xl bg-white/10 p-3 lg:block">
                <p class="text-xs font-semibold">Akses {{ $peran }}</p>
                <p class="mt-1 text-[11px] leading-snug text-white/60">Kelola koleksi, layani pembaca.</p>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" title="Keluar"
                    class="flex h-10 w-full items-center gap-3 rounded-xl px-3 text-sm font-medium text-white/70 hover:bg-white/10 hover:text-white md:justify-center md:px-0 lg:justify-start lg:px-3">
                    <x-lucide-log-out class="size-5 shrink-0" />
                    <span class="md:hidden lg:inline">Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    <div class="md:pl-16 lg:pl-60">
        <header
            class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-line bg-white px-4 md:px-8">
            <div class="flex items-center gap-3">
                <button id="menu-btn" class="rounded-lg p-2 hover:bg-surface md:hidden" aria-label="Buka menu">
                    <x-lucide-menu class="size-5" />
                </button>
                <nav class="flex items-center gap-2 text-xs text-muted">
                    <span>{{ $labelPeran }}</span>
                    <x-lucide-chevron-right class="size-4" />
                    <span class="font-medium text-ink">@yield('breadcrumb', 'Dashboard')</span>
                </nav>
            </div>

            <div class="flex items-center gap-4 text-xs text-muted">
                <span class="hidden sm:inline">Perpustakaan Digital</span>
                <x-badge variant="info">{{ $labelPeran }}</x-badge>

                <details class="relative">
                    <summary
                        class="flex cursor-pointer list-none items-center gap-2 text-xs font-medium text-ink [&::-webkit-details-marker]:hidden">
                        <x-lucide-circle-user-round class="size-6" />
                        <span class="hidden max-w-32 truncate sm:inline">{{ $user->nama_lengkap }}</span>
                        <x-lucide-chevron-down class="size-4 text-muted" />
                    </summary>

                    <div class="absolute right-0 z-50 mt-3 w-60 rounded-xl border border-line bg-white p-2 shadow-lg">
                        <div class="border-b border-line px-3 py-2">
                            <p class="truncate text-xs font-semibold text-ink">{{ $user->nama_lengkap }}</p>
                            <p class="truncate text-[11px] text-muted">{{ $user->email }}</p>
                            <p class="mt-1 text-[11px] font-medium text-brand">{{ $labelPeran }}</p>
                        </div>

                        <a href="{{ route($peran . '.profil.show') }}"
                            class="mt-1 flex items-center gap-2 rounded-lg px-3 py-2 text-xs text-ink hover:bg-surface">
                            <x-lucide-circle-user-round class="size-4 text-muted" /> Profil saya
                        </a>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"
                                class="mt-1 flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs text-ink hover:bg-surface">
                                <x-lucide-log-out class="size-4 text-muted" /> Keluar
                            </button>
                        </form>
                    </div>
                </details>
            </div>
        </header>

        <main class="mx-auto max-w-6xl space-y-6 p-4 md:p-8">
            @if (session('success'))
                <div class="rounded-xl bg-green-50 px-4 py-3 text-sm text-success">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
            @endif

            @yield('content')
        </main>
    </div>

    <script>
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('overlay');
        const toggle = (buka) => {
            sidebar.classList.toggle('-translate-x-full', !buka);
            overlay.classList.toggle('hidden', !buka);
        };
        document.getElementById('menu-btn').addEventListener('click', () => toggle(true));
        overlay.addEventListener('click', () => toggle(false));
        document.addEventListener('click', (e) => {
            document.querySelectorAll('details[open]').forEach((d) => {
                if (!d.contains(e.target)) d.removeAttribute('open');
            });
        });
    </script>
    @stack('scripts')
</body>

</html>