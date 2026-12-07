@extends('layouts.anggota')

@section('title', 'Peminjaman Saya')

@php
    $rp = fn ($n) => 'Rp' . number_format($n, 0, ',', '.');
    $tabClass = fn ($aktif) => $aktif
        ? 'border-b-2 border-brand text-brand'
        : 'border-b-2 border-transparent text-muted hover:text-ink';
@endphp

@section('content')
    <div>
        <h1 class="text-2xl font-bold text-ink">Peminjaman saya</h1>
        <p class="mt-2 text-sm text-muted">Pantau buku yang sedang kamu pinjam dan tanggal pengembaliannya.</p>
    </div>

    {{-- Ringkasan --}}
    <section class="rounded-xl bg-navy p-6 text-white md:p-8">
        <p class="text-[10px] font-semibold uppercase tracking-widest text-white/60">Kartu anggota &bull; {{ $member->nomor_kartu_anggota }}</p>
        <div class="mt-4 grid grid-cols-3 gap-4">
            <div>
                <p class="text-2xl font-bold md:text-3xl">{{ $jumlahAktif }} buku</p>
                <p class="mt-1 text-[11px] text-white/60">Sedang dipinjam</p>
            </div>
            <div>
                <p class="text-2xl font-bold md:text-3xl">{{ $member->maksimal_peminjaman }} buku</p>
                <p class="mt-1 text-[11px] text-white/60">Batas peminjaman</p>
            </div>
            <div>
                <p class="text-2xl font-bold md:text-3xl">{{ $sisa }} buku</p>
                <p class="mt-1 text-[11px] text-white/60">Sisa kuota</p>
            </div>
        </div>
    </section>

    @if ($dendaTotal > 0)
        <div class="flex gap-3 rounded-xl bg-orange-50 px-4 py-3 text-xs text-orange-700">
            <x-lucide-info class="size-5 shrink-0" />
            <p>Kamu punya denda belum lunas <span class="font-semibold">{{ $rp($dendaTotal) }}</span>. Bayar ke petugas sebelum meminjam atau memperpanjang.</p>
        </div>
    @endif

    {{-- Tab --}}
    <div class="flex gap-8 border-b border-line">
        <a href="{{ route('anggota.peminjaman.index') }}" class="-mb-px pb-3 text-[11px] font-semibold {{ $tabClass($tab === 'aktif') }}">Aktif ({{ $jumlahAktif }})</a>
        <a href="{{ route('anggota.peminjaman.index', ['tab' => 'kembali']) }}" class="-mb-px pb-3 text-[11px] font-semibold {{ $tabClass($tab === 'kembali') }}">Dikembalikan ({{ $jumlahKembali }})</a>
    </div>

    {{-- Tabel --}}
    <section class="rounded-xl border border-line bg-white p-4 md:p-5">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs" style="min-width: 680px; border-collapse: collapse;">
                <thead>
                    <tr class="bg-surface text-muted">
                        <th class="text-[10px] font-medium" style="padding: 10px 16px; border-radius: 8px 0 0 8px; width: 38%;">Buku</th>
                        <th class="text-[10px] font-medium" style="padding: 10px 16px;">Tanggal pinjam</th>
                        <th class="text-[10px] font-medium" style="padding: 10px 16px;">{{ $tab === 'aktif' ? 'Batas kembali' : 'Tanggal kembali' }}</th>
                        <th class="text-[10px] font-medium" style="padding: 10px 16px; border-radius: 0 8px 8px 0;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $it)
                        @php
                            $b = $it->borrowing;
                            $buku = $it->bookCopy?->book;
                            $telat = $tab === 'aktif' && $b->batas_pengembalian->lt(today());
                            $hariTelat = $telat ? (int) $b->batas_pengembalian->diffInDays(today()) : 0;
                            $denda = (float) $b->fines->where('status', 'belum_lunas')->where('borrowing_item_id', $it->id)->sum('jumlah_denda');
                            $bisaPerpanjang = $tab === 'aktif' && ! $telat && $b->jumlah_perpanjangan < $aturan->maks_perpanjangan_kali;
                        @endphp
                        <tr style="border-bottom: 1px solid #E2E8F0;">
                            <td style="padding: 12px 16px;">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 shrink-0">
                                        @if ($buku)
                                            <a href="{{ route('katalog.show', $buku) }}">
                                                <x-book-cover :title="$buku->judul" :category="$buku->categories->first()?->nama_kategori ?? 'Umum'"
                                                              :image="$buku->cover ? asset('storage/covers/' . $buku->cover) : null" class="!rounded-md" />
                                            </a>
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-semibold text-ink">{{ $buku?->judul ?? '-' }}</p>
                                        <p class="mt-0.5 truncate text-[10px] text-muted">{{ $buku?->authors->pluck('nama_penulis')->join(', ') ?: 'Penulis belum diisi' }}</p>
                                        <p class="mt-0.5 text-[10px] text-muted">{{ $it->bookCopy?->kode_barcode }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="text-muted" style="padding: 12px 16px;">{{ $b->tanggal_pinjam->isoFormat('D MMMM YYYY') }}</td>
                            <td class="font-semibold text-ink" style="padding: 12px 16px;">
                                {{ $tab === 'aktif'
                                    ? $b->batas_pengembalian->isoFormat('D MMMM YYYY')
                                    : ($it->returnDetail?->tanggal_dikembalikan?->isoFormat('D MMMM YYYY') ?? $b->tanggal_dikembalikan?->isoFormat('D MMMM YYYY') ?? '-') }}
                            </td>
                            <td style="padding: 12px 16px;">
                                @if ($tab === 'kembali')
                                    <x-badge variant="success">Dikembalikan</x-badge>
                                @elseif ($telat)
                                    <span class="inline-flex rounded-md bg-orange-50 px-2.5 py-1 text-[11px] font-medium text-orange-600">Terlambat {{ $hariTelat }} hari</span>
                                @else
                                    <span class="inline-flex rounded-md bg-orange-50 px-2.5 py-1 text-[11px] font-medium text-orange-600">Dipinjam</span>
                                @endif

                                @if ($denda > 0)
                                    <p class="mt-1 text-[10px] font-medium text-red-600">Denda {{ $rp($denda) }}</p>
                                @endif

                                @if ($bisaPerpanjang)
                                    <form method="POST" action="{{ route('anggota.peminjaman.perpanjang', $b) }}" class="mt-1.5"
                                          onsubmit="return confirm('Perpanjang {{ $aturan->maks_perpanjangan_hari }} hari?')">
                                        @csrf
                                        <button class="text-[11px] font-semibold text-brand hover:underline">Perpanjang</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center" style="padding: 48px 16px;">
                                <x-lucide-book-open class="mx-auto size-8 text-line" />
                                <p class="mt-3 text-sm font-medium text-ink">
                                    {{ $tab === 'aktif' ? 'Belum ada buku yang sedang dipinjam' : 'Belum ada riwayat pengembalian' }}
                                </p>
                                <p class="mt-1 text-xs text-muted">
                                    @if ($tab === 'aktif')
                                        Pilih buku di <a href="{{ route('katalog.index') }}" class="font-semibold text-brand hover:underline">katalog</a>, lalu pinjam lewat petugas.
                                    @else
                                        Buku yang sudah kamu kembalikan akan tampil di sini.
                                    @endif
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="rounded-xl bg-soft p-5">
        <p class="text-xs font-semibold text-ink">Kembalikan buku tepat waktu</p>
        <p class="mt-1.5 text-[11px] text-muted">
            Pengembalian buku dilakukan melalui petugas perpustakaan. Bawa buku beserta kartu anggota saat berkunjung.
            Denda keterlambatan {{ $rp($aturan->denda_per_hari) }} per hari (maksimal {{ $aturan->maks_hari_denda }} hari).
        </p>
    </div>
@endsection