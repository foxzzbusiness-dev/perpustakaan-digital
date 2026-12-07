<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Beranda') · Pustaka Digital</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="flex min-h-screen flex-col">
    @php
        $user = auth()->user();
        $peran = $user?->role?->nama_role;

        // [label, route, pola aktif, perlu login]
        $menu = [
            ['Beranda', 'beranda', 'beranda', false],
            ['Katalog Buku', 'katalog.index', 'katalog.*', false],
            ['Buku Digital', 'anggota.digital.index', 'anggota.digital.*', true],
            ['Peminjaman', 'anggota.peminjaman.index', 'anggota.peminjaman.*', true],
            ['Riwayat Membaca', 'anggota.riwayat.index', 'anggota.riwayat.*', true],
        ];

        $links = collect($menu)->map(function ($m) use ($user) {
            [$label, $rute, $pola, $login] = $m;
            $kunci = $login && !$user;

            return [
                'label' => $label,
                'kunci' => $kunci,
                'aktif' => request()->routeIs($pola),
                'url' => $kunci ? route('anggota.login') : (Route::has($rute) ? route($rute) : '#'),
            ];
        });
    @endphp

    <header class="sticky top-0 z-30 border-b border-line bg-white">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-6 px-4 md:px-8">
            <a href="{{ route('beranda') }}" class="flex items-center gap-2.5">
                <x-lucide-book-open class="size-6 text-brand" />
                <span class="leading-tight">
                    <span class="block text-sm font-bold text-navy">Pustaka</span>
                    <span class="block text-[10px] font-semibold uppercase tracking-wider text-muted">Digital</span>
                </span>
            </a>

            <nav class="hidden items-center gap-7 md:flex">
                @foreach ($links as $l)
                    <a href="{{ $l['url'] }}"
                        class="inline-flex items-center gap-1 text-xs font-medium {{ $l['aktif'] ? 'text-brand' : 'text-muted hover:text-ink' }}">
                        {{ $l['label'] }}
                        @if ($l['kunci'])
                            <x-lucide-lock class="size-3" />
                        @endif
                    </a>
                @endforeach
            </nav>

            <div class="flex items-center gap-3">
                @if ($user)
                    <details class="relative">
                        <summary
                            class="flex cursor-pointer list-none items-center gap-2 text-xs font-medium text-ink [&::-webkit-details-marker]:hidden">
                            <x-lucide-circle-user-round class="size-5" />
                            <span class="hidden max-w-32 truncate sm:inline">{{ $user->nama_lengkap }}</span>
                            <x-lucide-chevron-down class="size-4 text-muted" />
                        </summary>
                        <div class="absolute right-0 mt-3 w-60 rounded-xl border border-line bg-white p-2 shadow-lg">
                            <div class="border-b border-line px-3 py-2">
                                <p class="truncate text-xs font-semibold text-ink">{{ $user->nama_lengkap }}</p>
                                <p class="truncate text-[11px] text-muted">{{ $user->email }}</p>
                                @if ($user->member)
                                    <p class="mt-1 text-[11px] font-medium text-brand">Kartu
                                        {{ $user->member->nomor_kartu_anggota }}</p>
                                @endif
                            </div>
                            @if (in_array($peran, ['admin', 'petugas']))
                                <a href="{{ route($peran . '.dashboard') }}"
                                    class="mt-1 flex items-center gap-2 rounded-lg px-3 py-2 text-xs text-ink hover:bg-surface">
                                    <x-lucide-layout-grid class="size-4 text-muted" /> Ke dashboard {{ $peran }}
                                </a>
                            @endif
                            @if ($peran === 'anggota')
                                <a href="{{ route('anggota.profil.show') }}"
                                    class="mt-1 flex items-center gap-2 rounded-lg px-3 py-2 text-xs text-ink hover:bg-surface">
                                    <x-lucide-circle-user-round class="size-4 text-muted" /> Profil saya
                                </a>
                            @endif
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit"
                                    class="mt-1 flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs text-ink hover:bg-surface">
                                    <x-lucide-log-out class="size-4 text-muted" /> Keluar
                                </button>
                            </form>
                        </div>
                    </details>
                @else
                    <a href="{{ route('anggota.login') }}"
                        class="inline-flex h-9 items-center rounded-xl border border-line bg-white px-4 text-xs font-semibold text-ink hover:bg-surface">Masuk</a>
                    <a href="{{ route('anggota.register') }}"
                        class="hidden h-9 items-center rounded-xl bg-brand px-4 text-xs font-semibold text-white hover:bg-blue-700 sm:inline-flex">Daftar</a>
                @endif
            </div>
        </div>

        <nav class="flex gap-6 overflow-x-auto border-t border-line px-4 py-2.5 md:hidden">
            @foreach ($links as $l)
                <a href="{{ $l['url'] }}"
                    class="inline-flex shrink-0 items-center gap-1 text-xs font-medium {{ $l['aktif'] ? 'text-brand' : 'text-muted' }}">
                    {{ $l['label'] }}
                    @if ($l['kunci'])
                        <x-lucide-lock class="size-3" />
                    @endif
                </a>
            @endforeach
        </nav>
    </header>

    <main class="mx-auto w-full max-w-6xl flex-1 space-y-8 px-4 py-8 md:px-8">
        @if (session('success'))
            <div class="rounded-xl bg-green-50 px-4 py-3 text-sm text-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
        @endif

        @yield('content')
    </main>

    <footer class="border-t border-line bg-white">
        <div
            class="mx-auto flex max-w-6xl flex-col gap-1 px-4 py-5 text-[11px] text-muted sm:flex-row sm:justify-between md:px-8">
            <span>&copy; {{ date('Y') }} Pustaka Digital</span>
            <span>Sistem Informasi Perpustakaan</span>
        </div>
    </footer>
</body>

</html>
