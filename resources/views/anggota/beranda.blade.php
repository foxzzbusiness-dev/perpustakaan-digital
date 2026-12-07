@extends('layouts.anggota')

@section('title', 'Beranda')

@section('content')
    {{-- Hero --}}
    <section class="rounded-2xl bg-navy p-6 text-white md:p-10">
        <div class="grid items-center gap-8 lg:grid-cols-[1fr_auto]">
            <div>
                <p class="text-[10px] font-semibold uppercase tracking-widest text-white/60">Ruang baca tanpa batas</p>
                <h1 class="mt-3 text-3xl font-bold leading-tight md:text-4xl">Cerita baru,<br>perspektif baru.</h1>
                <p class="mt-3 max-w-md text-xs leading-relaxed text-white/70">
                    @if ($user)
                        Selamat datang, {{ \Illuminate\Support\Str::of($user->nama_lengkap)->explode(' ')->first() }}.
                    @else
                        Selamat datang.
                    @endif
                    Temukan pengetahuan dan inspirasi dalam satu perpustakaan.
                </p>

                <form method="GET" action="{{ route('katalog.index') }}" class="mt-6 max-w-lg">
                    <x-search-input name="q" placeholder="Cari judul, penulis, atau ISBN..." class="text-black" />
                </form>

                @unless ($user)
                    <div class="mt-5 flex flex-wrap gap-3">
                        <x-button :href="route('anggota.register')">Daftar gratis</x-button>
                        <a href="{{ route('anggota.login') }}"
                            class="inline-flex h-10 items-center rounded-xl border border-white/30 px-5 text-sm font-semibold text-white hover:bg-white/10">Masuk</a>
                    </div>
                @endunless
            </div>

            <div class="hidden gap-4 lg:flex">
                @foreach ($rekomendasi->take(2) as $b)
                    <div class="w-32">
                        <x-book-cover :title="$b->judul" :category="$b->categories->first()?->nama_kategori ?? 'Umum'" :footer="($b->publisher?->nama_penerbit ?? '') . ' / ' . $b->tahun_terbit" :image="$b->cover ? asset('storage/covers/' . $b->cover) : null" />
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Kategori --}}
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('katalog.index') }}"
            class="rounded-full bg-brand px-4 py-1.5 text-[11px] font-semibold text-white">Semua buku</a>
        @foreach ($kategori as $k)
            <a href="{{ route('katalog.index', ['kategori' => $k->id]) }}"
                class="rounded-full border border-line bg-white px-4 py-1.5 text-[11px] font-medium text-ink hover:bg-soft">{{ $k->nama_kategori }}</a>
        @endforeach
    </div>

    {{-- Lanjutkan membaca --}}
    <section>
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-semibold text-ink">Lanjutkan membaca</h2>
            @if ($user && Route::has('anggota.riwayat.index'))
                <a href="{{ route('anggota.riwayat.index') }}"
                    class="text-[11px] font-semibold text-brand hover:underline">Lihat riwayat</a>
            @endif
        </div>

        @if ($terakhir && $terakhir->bookFile?->book)
            @php
                $bk = $terakhir->bookFile->book;
                $pct = min(100, (int) round(($terakhir->halaman_terakhir / max(1, (int) $bk->jumlah_halaman)) * 100));
            @endphp
            <div class="mt-3 flex flex-col gap-4 rounded-xl border border-line bg-white p-5 sm:flex-row sm:items-center">
                <div
                    class="relative flex h-20 w-14 shrink-0 items-center justify-center overflow-hidden rounded-md bg-soft text-brand">
                    <x-lucide-book-open class="size-5" />
                    @if ($bk->cover)
                        <img src="{{ asset('storage/covers/' . $bk->cover) }}" alt="" onerror="this.remove()"
                            class="absolute inset-0 size-full object-cover">
                    @endif
                </div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-ink">{{ $bk->judul }}</p>
                    <p class="mt-0.5 text-[11px] text-muted">
                        {{ $bk->authors->pluck('nama_penulis')->join(', ') ?: 'Penulis belum diisi' }} &bull;
                        {{ strtoupper($terakhir->bookFile->format) }}
                    </p>
                    <div class="mt-3 h-1.5 rounded-full bg-soft">
                        <div class="h-full rounded-full bg-brand" style="width: {{ $pct }}%"></div>
                    </div>
                    <p class="mt-1.5 text-[10px] text-muted">Halaman {{ $terakhir->halaman_terakhir }} dari
                        {{ $bk->jumlah_halaman }} &bull; {{ $pct }}% selesai</p>
                </div>
                @if (Route::has('anggota.baca'))
                    <x-button :href="route('anggota.baca', $terakhir->bookFile)" class="h-9 shrink-0">Lanjut membaca</x-button>
                @else
                    <x-button :href="route('katalog.show', $bk)" class="h-9 shrink-0">Lihat buku</x-button>
                @endif
            </div>
        @elseif ($user)
            <div class="mt-3 rounded-xl border border-dashed border-line bg-white px-5 py-8 text-center">
                <p class="text-sm font-medium text-ink">Belum ada riwayat membaca</p>
                <p class="mt-1 text-xs text-muted">Pilih buku digital dari katalog untuk mulai membaca.</p>
            </div>
        @else
            <div
                class="mt-3 flex flex-col gap-4 rounded-xl border border-line bg-white p-5 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-start gap-3">
                    <x-lucide-lock class="mt-0.5 size-5 shrink-0 text-brand" />
                    <div>
                        <p class="text-sm font-semibold text-ink">Masuk untuk melanjutkan bacaanmu</p>
                        <p class="mt-1 text-xs text-muted">Progres baca, riwayat, dan peminjaman tersimpan di akun anggota.
                        </p>
                    </div>
                </div>
                <div class="flex shrink-0 gap-3">
                    <x-button :href="route('anggota.login')" class="h-9">Masuk</x-button>
                    <x-button variant="secondary" :href="route('anggota.register')" class="h-9">Daftar</x-button>
                </div>
            </div>
        @endif
    </section>

    {{-- Rekomendasi --}}
    <section>
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-semibold text-ink">{{ $user ? 'Rekomendasi untukmu' : 'Koleksi terbaru' }}</h2>
            <a href="{{ route('katalog.index') }}" class="text-[11px] font-semibold text-brand hover:underline">Jelajahi
                katalog</a>
        </div>

        @if ($rekomendasi->isEmpty())
            <p class="mt-3 rounded-xl border border-dashed border-line bg-white px-5 py-8 text-center text-xs text-muted">
                Belum ada buku di koleksi.</p>
        @else
            <div class="mt-3 grid grid-cols-2 gap-4 lg:grid-cols-4">
                @foreach ($rekomendasi as $b)
                    <x-book-card :book="$b" />
                @endforeach
            </div>
        @endif
    </section>
@endsection
