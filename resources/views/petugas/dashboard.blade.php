@extends('layouts.petugas')

@section('title', 'Dashboard')
@section('breadcrumb', 'Dashboard')

@section('content')
    <div>
        <h1 class="text-2xl font-bold text-ink">Dashboard petugas</h1>
        <p class="mt-2 text-sm text-muted">Ringkasan tugas harian dan kondisi koleksi.</p>
    </div>

    <section class="grid gap-4 sm:grid-cols-3">
        <x-stat-card icon="barcode" label="Eksemplar tersedia" :value="number_format($tersedia, 0, ',', '.')"
                     :note="'Dari ' . number_format($totalStok, 0, ',', '.') . ' eksemplar'" />
        <x-stat-card icon="arrow-up-right" label="Peminjaman aktif" :value="number_format($pinjamAktif, 0, ',', '.')" note="Sedang dipinjam" />
        <x-stat-card icon="users" label="Anggota terdaftar" :value="number_format($anggota, 0, ',', '.')"
                     :note="number_format($anggotaAktif, 0, ',', '.') . ' akun aktif'" />
    </section>

    <section class="grid items-start gap-4 lg:grid-cols-2">
        <div class="rounded-xl border border-line bg-white p-6">
            <h2 class="text-sm font-semibold text-ink">Akses cepat</h2>
            <p class="mt-1 text-[11px] text-muted">Pilih tugas pelayanan perpustakaan.</p>

            <div class="mt-4 divide-y divide-line">
                @foreach ([
                    ['Catat peminjaman',  'Anggota & buku',     'petugas.pelayanan.index', 'arrow-up-right'],
                    ['Cari anggota',      'Nama / nomor kartu', 'petugas.anggota.index',   'users'],
                    ['Cek ketersediaan',  'Barcode & rak',      'petugas.eksemplar.index', 'barcode'],
                ] as [$label, $ket, $rute, $ikon])
                    <a href="{{ route($rute) }}" class="flex items-center justify-between py-3 hover:opacity-80">
                        <span>
                            <span class="block text-xs font-semibold text-ink">{{ $label }}</span>
                            <span class="block text-[11px] text-muted">{{ $ket }}</span>
                        </span>
                        <x-dynamic-component :component="'lucide-' . $ikon" class="size-5 text-brand" />
                    </a>
                @endforeach
            </div>
        </div>

        <div class="rounded-xl border border-line bg-white p-6">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold text-ink">Peminjaman berjalan</h2>
                <a href="{{ route('petugas.pelayanan.index') }}" class="text-[11px] font-semibold text-brand hover:underline">Lihat layanan &rarr;</a>
            </div>

            <div class="mt-4 divide-y divide-line">
                @forelse ($berjalan as $b)
                    @php
                        $judul = $b->items->first()?->bookCopy?->book?->judul ?? '-';
                        $lebih = $b->items->count() - 1;
                        $telat = $b->batas_pengembalian->lt(today());
                    @endphp
                    <div class="flex items-center justify-between gap-3 py-3">
                        <div class="min-w-0">
                            <p class="truncate text-xs font-semibold text-ink">{{ $judul }}{{ $lebih > 0 ? ' +' . $lebih . ' buku' : '' }}</p>
                            <p class="mt-0.5 truncate text-[11px] text-muted">
                                {{ $b->member?->user?->nama_lengkap ?? '-' }} &bull; {{ $b->member?->nomor_kartu_anggota }}
                            </p>
                        </div>
                        <x-badge :variant="$telat ? 'neutral' : 'info'" class="shrink-0">
                            {{ $telat ? 'Terlambat' : 'Kembali ' . $b->batas_pengembalian->isoFormat('D MMM YYYY') }}
                        </x-badge>
                    </div>
                @empty
                    <p class="py-8 text-center text-xs text-muted">Belum ada peminjaman yang berjalan.</p>
                @endforelse
            </div>
        </div>
    </section>

    <section class="flex flex-col gap-4 rounded-xl border border-line bg-white p-6 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-sm font-semibold text-ink">Pelayanan cepat dan akurat</h2>
            <p class="mt-1 text-xs text-muted">Periksa nama anggota dan barcode eksemplar sebelum menyimpan transaksi.</p>
        </div>
        <x-button :href="route('petugas.pelayanan.index')" class="shrink-0 self-start">Buat peminjaman</x-button>
    </section>
@endsection