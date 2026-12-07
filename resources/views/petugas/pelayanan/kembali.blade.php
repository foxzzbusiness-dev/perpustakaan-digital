@extends('layouts.petugas')

@php
    $rp = fn ($n) => 'Rp' . number_format($n, 0, ',', '.');
    $input = 'h-10 rounded-xl border border-line bg-white px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
@endphp

@section('title', 'Pengembalian')
@section('breadcrumb', 'Pengembalian')

@section('content')
    <div>
        <h1 class="text-2xl font-bold text-ink">Pengembalian buku</h1>
        <p class="mt-2 text-sm text-muted">{{ $borrowing->kode_transaksi }} &bull; {{ $borrowing->member?->user?->nama_lengkap }} ({{ $borrowing->member?->nomor_kartu_anggota }})</p>
    </div>

    <form method="POST" action="{{ route('petugas.pelayanan.proses', $borrowing) }}" class="max-w-3xl rounded-xl border border-line bg-white p-6">
        @csrf

        <dl class="grid grid-cols-2 gap-3 text-xs sm:grid-cols-3">
            <div><dt class="text-muted">Tanggal pinjam</dt><dd class="font-medium text-ink">{{ $borrowing->tanggal_pinjam->isoFormat('D MMM YYYY') }}</dd></div>
            <div><dt class="text-muted">Batas kembali</dt><dd class="font-medium text-ink">{{ $borrowing->batas_pengembalian->isoFormat('D MMM YYYY') }}</dd></div>
            <div>
                <dt class="text-muted">Keterlambatan</dt>
                <dd class="font-medium {{ $telat['hari'] > 0 ? 'text-orange-600' : 'text-ink' }}">
                    {{ $telat['hari'] > 0 ? $telat['hari'] . ' hari' : 'Tepat waktu' }}
                </dd>
            </div>
        </dl>

        @if ($telat['jumlah'] > 0)
            <p class="mt-4 rounded-xl bg-orange-50 px-4 py-3 text-xs text-orange-700">
                Denda keterlambatan {{ $rp($telat['jumlah']) }} per buku
                ({{ $telat['dihitung'] }} hari &times; {{ $rp($aturan->denda_per_hari) }}, maksimal {{ $aturan->maks_hari_denda }} hari).
            </p>
        @endif

        <div class="mt-5 divide-y divide-line">
            @foreach ($borrowing->items as $item)
                <div class="flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-sm font-semibold text-ink">{{ $item->bookCopy->book->judul }}</p>
                        <p class="mt-0.5 text-[11px] text-muted">{{ $item->bookCopy->kode_barcode }} &bull; harga {{ $rp($item->bookCopy->book->harga) }}</p>
                    </div>
                    <select name="kondisi[{{ $item->id }}]" class="{{ $input }}">
                        <option value="bagus">Kondisi baik</option>
                        <option value="rusak_ringan">Rusak ringan (denda {{ $aturan->denda_rusak_ringan_persen }}%)</option>
                        <option value="rusak">Rusak parah (denda {{ $aturan->denda_rusak_berat_persen }}%)</option>
                        <option value="hilang">Hilang (denda {{ $aturan->denda_hilang_persen }}%)</option>
                    </select>
                </div>
            @endforeach
        </div>

        <div class="mt-4 flex gap-3">
            <x-button type="submit">Simpan pengembalian</x-button>
            <x-button variant="secondary" :href="route('petugas.pelayanan.index')">Batal</x-button>
        </div>
    </form>
@endsection