@extends('layouts.admin')

@section('title', 'Dashboard')
@section('breadcrumb', 'Dashboard')

@section('content')
    {{-- Judul --}}
    <div>
        <p class="text-[10px] font-semibold uppercase tracking-wider text-brand">Admin / Manajemen Perpustakaan</p>
        <h1 class="mt-1 text-2xl font-bold text-ink">Dashboard</h1>
        <p class="mt-1 text-sm text-muted">
            Selamat pagi, {{ auth()->user()?->nama_lengkap ?? 'Admin' }}. Ini ringkasan perpustakaan hari ini.
        </p>
        <div class="mt-3 flex flex-wrap gap-2 text-xs">
            <span class="rounded-lg border border-line bg-white px-3 py-2">
                {{ $mulai->isoFormat('D') }}–{{ now()->isoFormat('D MMMM YYYY') }}
            </span>
            <span class="rounded-lg border border-line bg-white px-3 py-2">{{ now()->isoFormat('dddd, D MMMM') }}</span>
        </div>
    </div>

    {{-- Banner --}}
    <section class="flex flex-col gap-4 rounded-xl bg-navy p-6 text-white sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-lg font-bold">Satu ruang. Ribuan pengetahuan.</h2>
            <p class="mt-1 text-xs text-white/70">Kelola koleksi fisik dan digital dengan lebih sederhana.</p>
        </div>
        <x-button href="{{ Route::has('admin.buku.index') ? route('admin.buku.index') : '#' }}" class="h-9 shrink-0 self-start">
            Kelola koleksi
        </x-button>
    </section>

    {{-- Statistik: 2 kolom di mobile/tablet, 3 kolom di desktop --}}
    <section class="grid grid-cols-2 gap-4 lg:grid-cols-3">
        <x-stat-card icon="book-open" label="Judul buku" :value="number_format($stat['judul'], 0, ',', '.')" note="Koleksi terdaftar" />
        <x-stat-card icon="barcode" label="Total stok" :value="number_format($stat['stok'], 0, ',', '.')"
                     :note="number_format($stat['tersedia'], 0, ',', '.') . ' eksemplar tersedia'" />
        <x-stat-card icon="users" label="Anggota" :value="number_format($stat['anggota'], 0, ',', '.')" note="Profil anggota terdaftar" />
        <x-stat-card icon="circle-user-round" label="Petugas" :value="$stat['petugas']" note="Akun dengan role petugas" />
        <x-stat-card icon="tag" label="Kategori buku" :value="$stat['kategori']" note="Kategori dalam katalog" />
        <x-stat-card icon="clock" label="Sesi hari ini" :value="$stat['sesi']" note="Aktivitas membaca digital" />
    </section>

    {{-- Grafik + komposisi --}}
    <section class="grid gap-4 lg:grid-cols-3">
        <div class="rounded-xl border border-line bg-white p-5 lg:col-span-2">
            <h3 class="text-sm font-semibold text-ink">Aktivitas membaca</h3>
            <p class="mt-1 text-[11px] text-muted">Jumlah sesi · 7 hari terakhir</p>

            <div class="mt-6 flex h-44 items-end gap-3">
                @foreach ($grafik as $g)
                    @php $terakhir = $loop->last; @endphp
                    <div class="flex h-full flex-1 flex-col items-center justify-end gap-2">
                        <span class="text-[10px] text-muted">{{ $g['total'] }}</span>
                        <div class="w-full max-w-10 rounded-md {{ $terakhir ? 'bg-brand' : 'bg-soft' }}"
                             style="height: {{ max(4, $g['total'] / $maxGrafik * 100) }}%"></div>
                        <span class="text-[10px] text-muted">{{ $g['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="rounded-xl border border-line bg-white p-5">
            <h3 class="text-sm font-semibold text-ink">Komposisi koleksi</h3>
            <div class="mt-5 space-y-4">
                @forelse ($komposisi as $k)
                    <div>
                        <div class="flex justify-between text-[11px]">
                            <span class="text-muted">{{ $k->nama_kategori }}</span>
                            <span class="font-medium text-ink">{{ $k->books_count }}</span>
                        </div>
                        <div class="mt-1.5 h-1.5 rounded-full bg-soft">
                            <div class="h-full rounded-full bg-brand" style="width: {{ $k->books_count / $maxKomp * 100 }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-muted">Belum ada data kategori.</p>
                @endforelse
            </div>
        </div>
    </section>

    {{-- Tabel aktivitas --}}
    <section class="rounded-xl border border-line bg-white p-5">
        <h3 class="text-sm font-semibold text-ink">Aktivitas membaca terbaru</h3>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[560px] text-left text-xs">
                <thead>
                    <tr class="bg-surface text-muted">
                        <th class="rounded-l-lg px-3 py-2 font-medium">Anggota</th>
                        <th class="px-3 py-2 font-medium">Judul buku</th>
                        <th class="px-3 py-2 font-medium">Mulai</th>
                        <th class="px-3 py-2 font-medium">Durasi</th>
                        <th class="rounded-r-lg px-3 py-2 font-medium">Halaman</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($aktivitas as $a)
                        <tr>
                            <td class="px-3 py-3 font-medium text-ink">{{ $a->member?->user?->nama_lengkap ?? '-' }}</td>
                            <td class="px-3 py-3 text-muted">{{ $a->bookFile?->book?->judul ?? '-' }}</td>
                            <td class="px-3 py-3 text-muted">{{ $a->waktu_mulai?->format('H.i') }}</td>
                            <td class="px-3 py-3 text-muted">{{ round($a->durasi_detik / 60) }} menit</td>
                            <td class="px-3 py-3 text-muted">
                                {{ $a->halaman_terakhir }} / {{ $a->bookFile?->book?->jumlah_halaman ?? '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-3 py-6 text-center text-muted">Belum ada aktivitas membaca.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <p class="mt-4 text-[11px] text-muted">Menampilkan {{ $aktivitas->count() }} data terbaru</p>
    </section>
@endsection