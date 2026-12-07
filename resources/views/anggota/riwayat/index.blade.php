@extends('layouts.anggota')

@section('title', 'Riwayat Membaca')

@php
    $tabClass = fn ($aktif) => $aktif
        ? 'border-b-2 border-brand text-brand'
        : 'border-b-2 border-transparent text-muted hover:text-ink';
    $param = fn ($t) => array_filter([
        'tab' => $t === 'semua' ? null : $t,
        'q' => request('q'),
        'urut' => $urut !== 'terbaru' ? $urut : null,
    ]);
    $durasi = function ($detik) {
        $m = intdiv($detik, 60);
        return $m >= 60 ? intdiv($m, 60) . ' j ' . ($m % 60) . ' m' : max(1, $m) . ' menit';
    };
    $bacaAktif = Route::has('anggota.baca');
@endphp

@section('content')
    <div>
        <h1 class="text-2xl font-bold text-ink">Riwayat membaca</h1>
        <p class="mt-2 text-sm text-muted">Kembali ke halaman terakhir dan lanjutkan perjalanan membacamu.</p>
    </div>

    <form method="GET" action="{{ route('anggota.riwayat.index') }}" class="flex flex-col gap-3 sm:flex-row">
        @if ($tab !== 'semua') <input type="hidden" name="tab" value="{{ $tab }}"> @endif
        <x-search-input name="q" value="{{ request('q') }}" placeholder="Cari dalam riwayat membaca..." class="flex-1" />
        <select name="urut" onchange="this.form.submit()"
                class="h-10 rounded-xl border border-line bg-white px-3 text-xs text-ink focus:border-brand focus:outline-none sm:w-44">
            <option value="terbaru" @selected($urut === 'terbaru')>Terakhir dibaca</option>
            <option value="judul" @selected($urut === 'judul')>Judul A-Z</option>
            <option value="progres" @selected($urut === 'progres')>Progres tertinggi</option>
        </select>
    </form>

    <div class="flex gap-8 border-b border-line">
        <a href="{{ route('anggota.riwayat.index', $param('semua')) }}" class="-mb-px pb-3 text-[11px] font-semibold {{ $tabClass($tab === 'semua') }}">Semua ({{ $jumlah['semua'] }})</a>
        <a href="{{ route('anggota.riwayat.index', $param('baca')) }}" class="-mb-px pb-3 text-[11px] font-semibold {{ $tabClass($tab === 'baca') }}">Sedang dibaca ({{ $jumlah['baca'] }})</a>
        <a href="{{ route('anggota.riwayat.index', $param('selesai')) }}" class="-mb-px pb-3 text-[11px] font-semibold {{ $tabClass($tab === 'selesai') }}">Selesai ({{ $jumlah['selesai'] }})</a>
    </div>

    @if ($daftar->isEmpty())
        <div class="rounded-xl border border-dashed border-line bg-white px-5 py-14 text-center">
            <x-lucide-clock class="mx-auto size-8 text-line" />
            <p class="mt-3 text-sm font-medium text-ink">
                {{ $jumlah['semua'] === 0 ? 'Belum ada riwayat membaca' : 'Tidak ada buku yang cocok' }}
            </p>
            <p class="mt-1 text-xs text-muted">
                @if ($jumlah['semua'] === 0)
                    Mulai baca dari <a href="{{ route('anggota.digital.index') }}" class="font-semibold text-brand hover:underline">Buku Digital</a>, progresmu akan tersimpan di sini.
                @else
                    Coba kata kunci atau tab lain.
                @endif
            </p>
        </div>
    @else
        <div class="space-y-4">
            @foreach ($daftar as $r)
                @php
                    $f = $r->bookFile;
                    $b = $f->book;
                @endphp
                <div class="flex flex-col gap-4 rounded-xl border border-line bg-white p-5 sm:flex-row sm:items-center">
                    <a href="{{ route('katalog.show', $b) }}" class="w-14 shrink-0">
                        <x-book-cover :title="$b->judul" :category="$b->categories->first()?->nama_kategori ?? 'Umum'"
                                      :image="$b->cover ? asset('storage/covers/' . $b->cover) : null" class="!rounded-md" />
                    </a>

                    <div class="min-w-0 flex-1">
                        <a href="{{ route('katalog.show', $b) }}" class="text-sm font-semibold text-ink hover:underline">{{ $b->judul }}</a>
                        <p class="mt-0.5 truncate text-[11px] text-muted">
                            {{ $b->authors->pluck('nama_penulis')->join(', ') ?: 'Penulis belum diisi' }} &bull; {{ strtoupper($f->format) }}
                        </p>

                        <div class="mt-3 h-1.5 rounded-full bg-soft">
                            <div class="h-full rounded-full bg-brand" style="width: {{ $r->persen }}%"></div>
                        </div>
                        <p class="mt-1.5 text-[10px] font-medium text-ink">
                            Halaman {{ $r->halaman_terakhir }} dari {{ $b->jumlah_halaman ?? '-' }} &bull; {{ $r->persen }}%
                        </p>
                        <p class="mt-0.5 text-[10px] text-muted">
                            Terakhir dibaca {{ $r->waktu_mulai->isoFormat('D MMM YYYY, HH.mm') }} &bull; total {{ $durasi($r->durasi_total) }}
                        </p>
                    </div>

                    <div class="flex shrink-0 flex-col items-start gap-2 sm:items-end">
                        @if ($r->selesai)
                            <x-badge variant="success">Selesai dibaca</x-badge>
                        @endif

                        @if ($bacaAktif)
                            <x-button :href="route('anggota.baca', $f)" class="h-8 px-4 text-xs">
                                {{ $r->selesai ? 'Baca kembali' : 'Lanjut membaca' }}
                            </x-button>
                        @else
                            <span class="inline-flex h-8 items-center rounded-xl bg-surface px-4 text-xs font-medium text-muted">Segera hadir</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection