@extends($layout)

@php
    $input =
        'mt-2 h-10 w-full rounded-xl border bg-white px-3 text-sm text-ink placeholder:text-muted focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
    // Kolom terkunci (terisi otomatis): tanpa bg-white supaya abu-abunya terlihat
    $inputKunci =
        'mt-2 h-10 w-full cursor-not-allowed select-none rounded-xl border border-line bg-surface px-3 text-sm text-muted placeholder:text-muted focus:outline-none';
    $border = fn($f) => $errors->has($f) ? 'border-red-400' : 'border-line';
    $label = 'block text-xs font-medium text-ink';
    $rp = fn($n) => 'Rp' . number_format($n, 0, ',', '.');

    // Semua pesan error yang berasal dari baris buku
    $errItem = collect($errors->getMessages())
        ->filter(fn($v, $k) => str_starts_with($k, 'items'))
        ->flatten()
        ->unique()
        ->values();
@endphp

@section('title', 'Pelayanan')
@section('breadcrumb', 'Pelayanan')

@section('content')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .buku-eks-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 20px;
            align-items: start;
        }

        @media (min-width: 768px) {
            .buku-eks-grid {
                grid-template-columns: minmax(0, 5fr) minmax(0, 7fr);
            }
        }

        .buku-eks-grid>div {
            min-width: 0;
        }

        /* Rapikan Select2 Multiple & tanda silang */
        .select2-container {
            width: 100% !important;
        }

        .select2-container--default .select2-selection--multiple {
            position: relative;
            min-height: 40px;
            max-height: 132px;
            overflow-y: auto;
            border-radius: 0.75rem;
            border: 1px solid #E2E8F0;
            background-color: #FFFFFF;
            padding: 5px 10px;
            font-size: 0.875rem;
            display: block;
        }

        .select2-container--default.select2-container--focus .select2-selection--multiple {
            border-color: #2563EB;
            box-shadow: 0 0 0 2px rgb(37 99 235 / 0.2);
        }

        .select2-container--default.select2-container--disabled .select2-selection--multiple {
            background-color: #F8FAFC;
            cursor: not-allowed;
        }

        .select2-container--default .select2-selection--multiple .select2-selection__rendered {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px;
            padding: 0;
            margin: 0;
            width: 100%;
        }

        .select2-container--default .select2-selection--multiple .select2-selection__choice {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            max-width: 100%;
            background-color: #EFF6FF;
            border: 1px solid #BFDBFE;
            color: #1D4ED8;
            border-radius: 0.5rem;
            font-size: 0.75rem;
            font-weight: 500;
            padding: 3px 8px;
            margin: 0;
            line-height: 1.25;
        }

        .select2-container--default .select2-selection--multiple .select2-selection__choice span {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
            order: 2;
            position: static;
            float: none;
            margin: 0;
            padding: 0;
            border: none;
            background: transparent;
            color: #1D4ED8;
            font-size: 0.875rem;
            line-height: 1;
            flex-shrink: 0;
        }

        .select2-container--default .select2-selection--multiple .select2-selection__choice__remove:hover {
            background: transparent;
            color: #DC2626;
        }

        .select2-container--default .select2-selection--multiple .select2-selection__clear {
            display: none;
        }

        .select2-container--default .select2-search--inline {
            display: inline-flex;
            align-items: center;
            flex: 1 1 140px;
            min-width: 120px;
            margin: 0;
        }

        .select2-container--default .select2-search--inline .select2-search__field {
            width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
            height: 28px !important;
            line-height: 28px !important;
            font-size: 0.875rem !important;
            color: #0F172A;
            text-align: left !important;
        }

        .select2-container--default .select2-search--inline .select2-search__field::placeholder {
            color: #94A3B8;
            text-align: left;
        }

        .select2-dropdown {
            border-color: #E2E8F0;
            border-radius: 0.75rem;
            font-size: 0.875rem;
            overflow: hidden;
        }
    </style>

    <div>
        <h1 class="text-2xl font-bold text-ink">Pelayanan peminjaman</h1>
        <p class="mt-2 text-sm text-muted">Catat peminjaman buku, proses pengembalian, dan kelola denda.</p>
    </div>

    {{-- Peminjaman baru --}}
    <section class="rounded-xl border border-line bg-white p-6">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold text-ink">Peminjaman baru</h2>
                <p class="mt-1 text-[11px] text-muted">Pilih anggota dulu, lalu judul buku dan eksemplar yang dipinjam.</p>
            </div>
            <x-badge variant="info">Satu transaksi</x-badge>
        </div>

        <form method="POST" action="{{ route($awalan . '.pelayanan.store') }}" class="mt-5" autocomplete="off" novalidate>
            @csrf
            <input type="hidden" name="member_id" id="member_id" value="{{ old('member_id') }}">

            {{-- Anggota --}}
            <p class="text-[10px] font-semibold uppercase tracking-wider text-muted">Anggota</p>
            <div class="mt-2">
                <label for="cari_anggota" class="{{ $label }}">Anggota *</label>
                <input id="cari_anggota" list="daftar-anggota" value="{{ old('cari_anggota') }}" name="cari_anggota"
                    placeholder="Cari nama atau nomor kartu" class="{{ $input }} {{ $border('member_id') }}">
                <datalist id="daftar-anggota">
                    @foreach ($members as $m)
                        <option value="{{ $m['label'] }}"></option>
                    @endforeach
                </datalist>
                <p id="info-kuota" class="mt-1.5 text-[11px] text-muted"></p>
                @error('member_id')
                    <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Buku (Select2 di kiri, daftar eksemplar kompak di kanan) --}}
            <p class="mt-6 text-[10px] font-semibold uppercase tracking-wider text-muted">Buku yang dipinjam</p>

            <p id="catatan-anggota" class="mt-2 rounded-xl bg-orange-50 px-4 py-3 text-xs text-orange-700">
                Pilih anggota terlebih dahulu untuk memilih buku.
            </p>

            @if ($errItem->isNotEmpty())
                <div class="mt-2 rounded-xl bg-red-50 px-4 py-3 text-xs text-red-700">
                    <ul class="list-disc space-y-1 pl-4">
                        @foreach ($errItem as $pesan)
                            <li>{{ $pesan }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="mt-2 rounded-xl border border-line p-4">
                <div class="buku-eks-grid">
                    {{-- Kiri: Judul buku --}}
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <label for="pilih_buku" class="{{ $label }}">Judul buku *</label>
                            <button type="button" id="bersihkan-buku"
                                class="hidden shrink-0 cursor-pointer text-[11px] font-medium text-muted hover:text-red-600">
                                Hapus semua
                            </button>
                        </div>
                        <div class="mt-2">
                            <select id="pilih_buku" multiple="multiple" class="w-full">
                                @foreach ($books as $b)
                                    <option value="{{ $b['id'] }}">{{ $b['judul'] }} ({{ $b['tersedia'] }}
                                        tersedia)</option>
                                @endforeach
                            </select>
                        </div>
                        <p class="mt-1.5 text-[11px] text-muted">
                            Cari dan pilih satu atau beberapa judul buku.
                        </p>
                    </div>

                    {{-- Kanan: Daftar eksemplar dari judul terpilih --}}
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="{{ $label }}">Eksemplar tersedia</span>
                            <span id="label-jumlah-eks" class="shrink-0 text-[11px] text-muted">0 dipilih</span>
                        </div>

                        <div id="daftar-eksemplar"
                            class="mt-2 space-y-3 overflow-y-auto rounded-xl border border-line bg-surface/50 p-3"
                            style="max-height: 440px;">
                            <div
                                class="flex min-h-[40px] items-center justify-center rounded-lg border border-dashed border-line bg-white px-4 text-center text-xs text-muted">
                                Pilih judul buku di sebelah kiri untuk melihat daftar eksemplar.
                            </div>
                        </div>
                    </div>
                </div>

                <div id="hidden-items"></div>
            </div>

            <div class="mt-3 flex items-center justify-end">
                <p id="ringkasan-item" class="text-[11px] text-muted">Belum ada buku dipilih.</p>
            </div>

            {{-- Tanggal --}}
            <p class="mt-6 text-[10px] font-semibold uppercase tracking-wider text-muted">Tanggal peminjaman</p>
            <div class="mt-2 grid gap-5 sm:grid-cols-3">
                <div>
                    <label class="{{ $label }}">Tanggal pinjam</label>
                    <input type="text" readonly tabindex="-1" value="{{ today()->isoFormat('D MMM YYYY') }}"
                        onmousedown="return false" onfocus="this.blur()" class="{{ $inputKunci }}">
                </div>
                <div>
                    <label for="lama_pinjam" class="{{ $label }}">Lama peminjaman (hari) *</label>

                    <input id="lama_pinjam" type="text" inputmode="numeric" maxlength="2" name="lama_pinjam"
                        value="{{ old('lama_pinjam') }}" placeholder="Contoh: {{ $aturan->lama_pinjam_hari }}"
                        class="{{ $input }} {{ $border('lama_pinjam') }}">

                    <p class="mt-1.5 text-[11px] text-muted">
                        Wajib diisi. Standar {{ $aturan->lama_pinjam_hari }} hari,
                        maksimal {{ $maksLama }} hari.
                    </p>

                    @error('lama_pinjam')
                        <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="tgl_kembali" class="{{ $label }}">Tanggal pengembalian</label>
                    <input id="tgl_kembali" type="text" readonly tabindex="-1" placeholder="Terisi otomatis"
                        title="Dihitung otomatis dari lama peminjaman" onmousedown="return false" onfocus="this.blur()"
                        class="{{ $inputKunci }}">
                </div>
            </div>

            <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-[11px] text-muted">
                    Status aktif setelah disimpan. Denda keterlambatan {{ $rp($aturan->denda_per_hari) }} per hari
                    untuk setiap buku (maksimal {{ $aturan->maks_hari_denda }} hari).
                </p>
                <x-button type="submit">Simpan peminjaman</x-button>
            </div>
        </form>
    </section>

    {{-- Peminjaman terkini --}}
    <section class="rounded-xl border border-line bg-white" style="padding: 24px;">
        <h2 class="text-sm font-semibold text-ink">Peminjaman terkini</h2>
        <p class="mt-1 text-[11px] text-muted">Ringkasan transaksi perpustakaan.</p>

        <form method="GET" class="mt-4 flex flex-col gap-3 sm:flex-row">
            <x-search-input name="q" value="{{ request('q') }}" placeholder="Cari anggota, buku, atau kode..."
                class="flex-1" />
            <select name="status" onchange="this.form.submit()"
                class="h-10 rounded-xl border border-line bg-white px-3 text-sm text-ink">
                <option value="">Semua status</option>
                @foreach (['Aktif', 'Terlambat', 'Selesai'] as $s)
                    <option value="{{ $s }}" @selected($status === $s)>{{ $s }}</option>
                @endforeach
            </select>
            <x-button variant="secondary" type="submit">Filter</x-button>
            <x-reset-filter :href="route($awalan . '.pelayanan.index')" :keys="['q', 'status']" />
        </form>

        <div class="overflow-x-auto" style="margin-top: 20px;">
            <table class="w-full text-left text-xs" style="min-width: 900px; border-collapse: collapse;">
                <thead>
                    <tr class="bg-surface text-muted">
                        <th class="font-medium" style="padding: 10px 16px;">Anggota</th>
                        <th class="font-medium" style="padding: 10px 16px;">Buku & barcode</th>
                        <th class="font-medium" style="padding: 10px 16px;">Tanggal pinjam</th>
                        <th class="font-medium" style="padding: 10px 16px;">Tanggal kembali</th>
                        <th class="font-medium" style="padding: 10px 16px;">Status</th>
                        <th class="font-medium" style="padding: 10px 16px;">Denda</th>
                        <th class="font-medium" style="padding: 10px 16px;">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($borrowings as $b)
                        @php
                            $tampil = $b->status_tampil;

                            $grup = $b->items->groupBy(fn($i) => $i->bookCopy?->book?->judul ?? '-');

                            $judulPertama = $grup->keys()->first();
                            $jumlahPertama = $grup->first()?->count() ?? 0;

                            $semuaBarcode = $b->items->map(fn($i) => $i->bookCopy?->kode_barcode)->filter()->join(', ');

                            $totalDenda = (float) $b->fines->sum('jumlah_denda');

                            $belumLunas = (float) $b->fines->where('status', 'belum_lunas')->sum('jumlah_denda');

                            $berjalan = 0;

                            if ($b->status === 'Aktif' && $tampil === 'Terlambat') {
                                $dipinjam = $b->items->where('status', 'Dipinjam')->count();

                                $berjalan =
                                    $kalkulator->terlambat($b->batas_pengembalian, today())['jumlah'] * $dipinjam;
                            }
                        @endphp

                        <tr style="height: 64px; border-bottom: 1px solid #E2E8F0;">

                            {{-- Anggota --}}
                            <td style="padding: 8px 16px;">
                                <p class="font-medium text-ink">
                                    {{ $b->member?->user?->nama_lengkap ?? '-' }}
                                </p>

                                <p class="mt-0.5 text-[11px] text-muted">
                                    {{ $b->member?->nomor_kartu_anggota ?? '-' }}
                                </p>
                            </td>

                            {{-- Buku dan barcode --}}
                            <td style="padding: 8px 16px;" title="{{ $semuaBarcode }}">
                                <p class="font-medium text-ink">
                                    {{ $judulPertama }}
                                    {{ $jumlahPertama > 1 ? ' ×' . $jumlahPertama : '' }}

                                    @if ($grup->count() > 1)
                                        <span class="text-muted">
                                            +{{ $grup->count() - 1 }} judul
                                        </span>
                                    @endif
                                </p>

                                @php
                                    $belum = $b->items->where('status', 'Dipinjam')->count();
                                @endphp

                                <p class="mt-0.5 text-[11px] text-muted">
                                    {{ $b->items->count() }} eksemplar

                                    @if ($b->status === 'Aktif' && $belum < $b->items->count())
                                        &bull;
                                        <span class="font-medium text-orange-600">
                                            {{ $belum }} belum kembali
                                        </span>
                                    @else
                                        &bull;
                                        {{ $b->items->first()?->bookCopy?->kode_barcode ?? '-' }}{{ $b->items->count() > 1 ? ' dst.' : '' }}
                                    @endif
                                </p>
                            </td>

                            {{-- Tanggal pinjam --}}
                            <td class="text-muted" style="padding: 0 16px;">
                                {{ $b->tanggal_pinjam->isoFormat('D MMM YYYY') }}
                            </td>

                            {{-- Tanggal kembali --}}
                            <td class="text-muted" style="padding: 0 16px;">
                                {{ $b->batas_pengembalian->isoFormat('D MMM YYYY') }}
                            </td>

                            {{-- Status --}}
                            <td style="padding: 8px 16px;">
                                @if ($tampil === 'Terlambat')
                                    <span
                                        class="inline-flex rounded-md bg-orange-50 px-2.5 py-1 text-xs font-medium text-orange-600">
                                        Terlambat {{ $b->hari_terlambat }} hari
                                    </span>
                                @elseif ($tampil === 'Aktif')
                                    <x-badge variant="info">Aktif</x-badge>
                                @else
                                    <x-badge variant="success">Selesai</x-badge>
                                @endif
                            </td>

                            {{-- Denda --}}
                            <td style="padding: 8px 16px;">
                                @if ($belumLunas > 0)
                                    <p class="font-semibold text-red-600">
                                        {{ $rp($belumLunas) }}
                                    </p>
                                    <p class="mt-0.5 text-[11px] text-red-600">
                                        Belum lunas
                                    </p>
                                @elseif ($totalDenda > 0)
                                    <p class="font-semibold text-success">
                                        {{ $rp($totalDenda) }}
                                    </p>
                                    <p class="mt-0.5 text-[11px] text-success">
                                        Lunas
                                    </p>
                                @elseif ($berjalan > 0)
                                    <p class="font-semibold text-orange-600">
                                        &asymp; {{ $rp($berjalan) }}
                                    </p>
                                    <p class="mt-0.5 text-[11px] text-muted">
                                        Denda berjalan
                                    </p>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>

                            {{-- Aksi --}}
                            <td style="padding: 8px 16px;">
                                <div class="flex items-center gap-3">

                                    {{-- Detail --}}
                                    <button type="button" title="Detail peminjaman" aria-label="Detail peminjaman"
                                        onclick="document.getElementById('detail-{{ $b->id }}').showModal()"
                                        class="cursor-pointer text-muted hover:text-ink">
                                        <x-lucide-eye class="size-5" />
                                    </button>

                                    @if ($b->status === 'Aktif')
                                        {{-- Kembalikan --}}
                                        <a href="{{ route($awalan . '.pelayanan.kembali', $b) }}" title="Kembalikan buku"
                                            aria-label="Kembalikan buku"
                                            class="cursor-pointer text-brand hover:text-blue-800">
                                            <x-lucide-undo-2 class="size-5" />
                                        </a>

                                        {{-- Perpanjang --}}
                                        @if ($tampil === 'Aktif')
                                            <button type="button" title="Perpanjang peminjaman"
                                                aria-label="Perpanjang peminjaman"
                                                data-perpanjang="{{ route($awalan . '.pelayanan.perpanjang', $b) }}"
                                                data-kode="{{ $b->kode_transaksi }}"
                                                data-batas="{{ $b->batas_pengembalian->toDateString() }}"
                                                class="cursor-pointer text-muted hover:text-ink">
                                                <x-lucide-calendar-plus class="size-5" />
                                            </button>
                                        @endif
                                    @endif

                                    {{-- Terima denda --}}
                                    @if ($belumLunas > 0)
                                        <form method="POST" action="{{ route($awalan . '.pelayanan.bayar', $b) }}"
                                            data-konfirmasi data-judul="Terima pembayaran denda?"
                                            data-pesan="Denda {{ $rp($belumLunas) }} untuk {{ $b->kode_transaksi }} akan ditandai lunas."
                                            data-ikon="question" data-tombol="Ya, terima">

                                            @csrf

                                            <button type="submit" title="Terima denda" aria-label="Terima denda"
                                                class="cursor-pointer text-red-600 hover:text-red-800">
                                                <x-lucide-banknote class="size-5" />
                                            </button>
                                        </form>
                                    @endif

                                </div>
                            </td>
                        </tr>

                    @empty
                        <tr>
                            <td colspan="7" class="text-center" style="padding: 56px 16px;">
                                <x-lucide-clipboard-list class="mx-auto size-8 text-line" />

                                <p class="mt-3 text-sm font-medium text-ink">
                                    Belum ada transaksi
                                </p>

                                <p class="mt-1 text-xs text-muted">
                                    Catat peminjaman pertama lewat form di atas.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($borrowings->hasPages())
            <div style="margin-top: 16px;">{{ $borrowings->links() }}</div>
        @endif

        {{-- Detail peminjaman: satu dialog per transaksi --}}
        @foreach ($borrowings as $b)
            @php $lama = (int) abs($b->tanggal_pinjam->diffInDays($b->batas_pengembalian)); @endphp
            <dialog id="detail-{{ $b->id }}"
                class="m-auto w-full max-w-2xl rounded-xl border border-line bg-white p-0 backdrop:bg-ink/50">
                <div class="p-6">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <h3 class="text-sm font-semibold text-ink">Detail peminjaman</h3>
                            <p class="mt-1 text-[11px] text-muted">{{ $b->kode_transaksi }}</p>
                        </div>
                        <button type="button" onclick="this.closest('dialog').close()" title="Tutup"
                            class="cursor-pointer text-muted hover:text-ink">
                            <x-lucide-x class="size-5" />
                        </button>
                    </div>

                    <dl class="mt-5 grid grid-cols-2 gap-4 text-xs sm:grid-cols-3">
                        <div>
                            <dt class="text-muted">Anggota</dt>
                            <dd class="mt-1 font-semibold text-ink">{{ $b->member?->user?->nama_lengkap ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted">Nomor kartu</dt>
                            <dd class="mt-1 font-semibold text-ink">{{ $b->member?->nomor_kartu_anggota ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted">Status</dt>
                            <dd class="mt-1 font-semibold text-ink">{{ $b->status_tampil }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted">Tanggal pinjam</dt>
                            <dd class="mt-1 font-semibold text-ink">{{ $b->tanggal_pinjam->isoFormat('D MMM YYYY') }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted">Batas kembali</dt>
                            <dd class="mt-1 font-semibold text-ink">{{ $b->batas_pengembalian->isoFormat('D MMM YYYY') }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-muted">Durasi</dt>
                            <dd class="mt-1 font-semibold text-ink">{{ $lama }} hari</dd>
                        </div>
                        <div class="col-span-2 sm:col-span-3">
                            <dt class="text-muted">Perpanjangan</dt>
                            <dd class="mt-1 font-semibold text-ink">
                                {{ $b->jumlah_perpanjangan > 0 ? $b->jumlah_perpanjangan . 'x (total +' . $b->hari_perpanjangan . ' hari)' : 'Belum pernah diperpanjang' }}
                            </dd>
                        </div>
                    </dl>

                    <p class="mt-6 text-xs font-semibold text-ink">Buku yang dipinjam ({{ $b->items->count() }} eksemplar)
                    </p>
                    <div class="mt-2 overflow-x-auto rounded-xl border border-line">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="bg-surface text-muted">
                                    <th class="px-3 py-2 font-medium">No</th>
                                    <th class="px-3 py-2 font-medium">Judul</th>
                                    <th class="px-3 py-2 font-medium">Barcode</th>
                                    <th class="px-3 py-2 font-medium">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($b->items as $i)
                                    <tr>
                                        <td class="px-3 py-2 text-muted">{{ $loop->iteration }}</td>
                                        <td class="px-3 py-2 font-medium text-ink">
                                            {{ $i->bookCopy?->book?->judul ?? '-' }}</td>
                                        <td class="px-3 py-2 text-muted">{{ $i->bookCopy?->kode_barcode ?? '-' }}</td>
                                        <td class="px-3 py-2">
                                            <x-badge :variant="$i->status === 'Dipinjam' ? 'info' : 'success'">{{ $i->status }}</x-badge>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($b->fines->isNotEmpty())
                        <p class="mt-6 text-xs font-semibold text-ink">Denda</p>
                        <ul class="mt-2 divide-y divide-line rounded-xl border border-line text-xs">
                            @foreach ($b->fines as $f)
                                <li class="flex items-center justify-between gap-3 px-3 py-2">
                                    <span class="text-ink">
                                        {{ ucfirst($f->jenis) }}{{ $f->jenis === 'terlambat' ? ' (' . $f->hari_terlambat . ' hari)' : '' }}
                                    </span>
                                    <span
                                        class="font-semibold {{ $f->status === 'lunas' ? 'text-success' : 'text-red-600' }}">
                                        {{ $rp($f->jumlah_denda) }} &bull;
                                        {{ $f->status === 'lunas' ? 'Lunas' : 'Belum lunas' }}
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </dialog>
        @endforeach

        {{-- Dialog perpanjang (dipakai bersama) --}}
        <dialog id="dialog-perpanjang"
            class="m-auto w-full max-w-sm rounded-xl border border-line bg-white p-0 backdrop:bg-ink/50">
            <form method="POST" action="#" class="p-6" autocomplete="off" novalidate>
                @csrf
                <h3 class="text-sm font-semibold text-ink">Perpanjang peminjaman</h3>
                <p id="perpanjang-kode" class="mt-1 text-[11px] text-muted"></p>

                <label for="hari_perpanjang" class="mt-4 block text-xs font-medium text-ink">Tambah berapa hari? *</label>
                <input id="hari_perpanjang" name="hari" type="text" inputmode="numeric" maxlength="2"
                    placeholder="Contoh: 3"
                    class="mt-2 h-10 w-full rounded-xl border border-line bg-white px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20">
                <p class="mt-1.5 text-[11px] text-muted">Maksimal {{ $aturan->maks_perpanjangan_hari }} hari.</p>

                <p id="perpanjang-baru" class="mt-3 rounded-xl bg-surface px-3 py-2 text-xs text-muted">Isi jumlah hari.
                </p>

                <div class="mt-5 flex justify-end gap-3">
                    <button type="button" onclick="this.closest('dialog').close()"
                        class="inline-flex h-9 cursor-pointer items-center rounded-xl border border-line bg-white px-4 text-xs font-semibold text-ink hover:bg-surface">Batal</button>
                    <x-button type="submit">Perpanjang</x-button>
                </div>
            </form>
        </dialog>
    </section>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        const members = @json($members);
        const books = @json($books);
        const copies = @json($copies);
        const hariIni = @json(today()->toDateString());
        const maksLama = {{ $maksLama }};
        const oldItems = Object.values(@json(old('items', [])));
        const bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        // Hanya angka, maksimal 2 digit, dan langsung dipaksa ke batas atas (ketik 40, jadi 30)
        function batasiAngka(el, maks) {
            let v = el.value.replace(/\D/g, '').slice(0, 2).replace(/^0+(?=\d)/, '');
            if (v !== '' && parseInt(v, 10) > maks) v = String(maks);
            el.value = v;
        }
        const MAKS_TAMPIL_EKS = 6; // 3 baris x 2 kolom; sisanya diakses lewat scroll

        const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        })[c]);

        // ---------- Anggota ----------
        const cari = document.getElementById('cari_anggota');
        const memberId = document.getElementById('member_id');
        const infoKuota = document.getElementById('info-kuota');
        const catatan = document.getElementById('catatan-anggota');
        let anggota = null;

        const sisaKuota = () => anggota ? Math.max(0, anggota.maks - anggota.sedang) : 0;

        function cocokAnggota() {
            const v = cari.value.trim().toLowerCase();
            anggota = members.find(x => x.label.toLowerCase() === v || x.kartu.toLowerCase() === v) || null;
            memberId.value = anggota ? anggota.id : '';

            if (!anggota) {
                infoKuota.textContent = '';
            } else if (sisaKuota() === 0) {
                infoKuota.textContent =
                    `Kuota pinjam habis (${anggota.sedang} dari ${anggota.maks} buku). Anggota belum bisa meminjam lagi.`;
                infoKuota.className = 'mt-1.5 text-[11px] font-medium text-red-600';
            } else {
                infoKuota.textContent =
                    `Sedang dipinjam ${anggota.sedang} dari ${anggota.maks} buku. Sisa kuota ${sisaKuota()} buku.`;
                infoKuota.className = 'mt-1.5 text-[11px] text-muted';
            }
        }

        // ---------- Select2 Judul Buku & Daftar Eksemplar ----------
        const $buku = $('#pilih_buku');
        const bersihkanBuku = document.getElementById('bersihkan-buku');
        const wadahEks = document.getElementById('daftar-eksemplar');
        const labelEks = document.getElementById('label-jumlah-eks');
        const hiddenItems = document.getElementById('hidden-items');
        const ringkas = document.getElementById('ringkasan-item');
        let terpilihCopyIds = new Set();
        const cariPerBuku = {}; // { [bookId]: string }

        $buku.select2({
            placeholder: 'Cari dan pilih judul buku...',
            width: '100%'
        });

        function rapikanFieldSelect2() {
            const field = document.querySelector('.select2-container--open .select2-search__field') ||
                document.querySelector('.select2-search__field');
            if (field) {
                field.style.width = '100%';
                field.style.textAlign = 'left';
            }
        }

        $buku.on('select2:open', rapikanFieldSelect2);

        function renderEksemplar() {
            const bookIds = ($buku.val() || []).map(String);

            bersihkanBuku.classList.toggle('hidden', bookIds.length === 0);

            const validCopyIds = new Set(
                copies
                .filter(c => bookIds.includes(String(c.book_id)) && terpilihCopyIds.has(String(c.id)))
                .map(c => String(c.id))
            );
            terpilihCopyIds = validCopyIds;

            if (bookIds.length === 0) {
                wadahEks.innerHTML = `
                    <div class="flex min-h-[40px] items-center justify-center rounded-lg border border-dashed border-line bg-white px-4 text-center text-xs text-muted">
                        Pilih judul buku di sebelah kiri untuk melihat daftar eksemplar.
                    </div>`;
                return;
            }

            wadahEks.innerHTML = bookIds.map((bId) => {
                const b = books.find(x => String(x.id) === bId);
                const milik = copies.filter(c => String(c.book_id) === bId);
                const jumlahTerpilihBuku = milik.filter(c => terpilihCopyIds.has(String(c.id))).length;
                const semuaTerpilih = milik.length > 0 && jumlahTerpilihBuku === milik.length;
                const query = (cariPerBuku[bId] || '').trim().toLowerCase();

                // Urutkan: yang cocok dengan pencarian di atas, tapi tetap tampilkan semua (dibatasi scroll)
                const terurut = query ? [...milik].sort((a, bCopy) => {
                        const aMatch = String(a.kode).toLowerCase().includes(query) ? 0 : 1;
                        const bMatch = String(bCopy.kode).toLowerCase().includes(query) ? 0 : 1;
                        return aMatch - bMatch;
                    }) :
                    milik;

                const jumlahCocok = query ?
                    milik.filter(c => String(c.kode).toLowerCase().includes(query)).length :
                    0;

                const sisaScroll = Math.max(0, milik.length - MAKS_TAMPIL_EKS);

                const rowsHtml = terurut.length > 0 ?
                    terurut.map((c) => {
                        const checked = terpilihCopyIds.has(String(c.id)) ? 'checked' : '';
                        const cocok = query && String(c.kode).toLowerCase().includes(query);
                        const highlightClass = cocok ?
                            'border-amber-400 bg-amber-50/70 ring-1 ring-amber-300' :
                            'border-line bg-white';

                        return `
                            <label data-kode="${esc(String(c.kode).toLowerCase())}"
                                   class="flex cursor-pointer items-center justify-between gap-2 rounded-lg border ${highlightClass} px-2.5 py-2 text-xs text-ink transition hover:border-brand/40 has-[:checked]:border-brand has-[:checked]:bg-soft has-[:disabled]:cursor-not-allowed has-[:disabled]:opacity-50">
                                <span class="flex min-w-0 items-center gap-2">
                                    <input type="checkbox" value="${c.id}" data-book="${bId}" data-copy
                                           class="size-4 shrink-0 rounded border-line text-brand focus:ring-brand" ${checked}>
                                    <span class="truncate font-semibold">${esc(c.kode)}</span>
                                </span>
                                <span class="shrink-0 rounded-md bg-emerald-50 px-1.5 py-0.5 text-[10px] font-medium text-emerald-700">
                                    Tersedia
                                </span>
                            </label>`;
                    }).join('') :
                    `<div class="col-span-2 rounded-lg bg-white px-3 py-2.5 text-xs text-muted">Tidak ada eksemplar tersedia.</div>`;

                return `
                    <div class="overflow-hidden rounded-xl border border-line bg-white" data-blok-buku="${bId}">
                        <div class="flex items-center justify-between gap-2 border-b border-line bg-surface px-3 py-2">
                            <div class="flex min-w-0 items-center gap-2">
                                <p class="truncate text-xs font-semibold text-ink">${esc(b ? b.judul : 'Buku')}</p>
                                <span class="shrink-0 rounded-full bg-white px-2 py-0.5 text-[10px] font-medium text-muted ring-1 ring-line">
                                    ${jumlahTerpilihBuku}/${milik.length}
                                </span>
                                ${sisaScroll > 0 ? `<span class="shrink-0 text-[10px] text-muted">scroll +${sisaScroll}</span>` : ''}
                            </div>
                            <button type="button" data-pilih-semua="${bId}" data-semua-aktif="${semuaTerpilih ? '1' : '0'}"
                                    class="shrink-0 cursor-pointer text-[11px] font-semibold text-brand hover:underline">
                                ${semuaTerpilih ? 'Batal pilih' : 'Pilih semua'}
                            </button>
                        </div>

                        <div class="flex items-center gap-2 border-b border-line/70 bg-white px-3 py-2">
                            <input type="text"
                                   data-cari-eks="${bId}"
                                   value="${esc(cariPerBuku[bId] || '')}"
                                   placeholder="Cari kode eksemplar di ${esc(b ? b.judul : 'buku')}..."
                                   class="h-8 w-full rounded-lg border border-line bg-surface/60 px-2.5 text-xs text-ink placeholder:text-muted focus:border-brand focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand/20">
                            ${query ? `
                                                                    <span class="shrink-0 text-[10px] font-medium text-amber-700">${jumlahCocok} cocok</span>
                                                                    <button type="button" data-reset-eks="${bId}" class="shrink-0 cursor-pointer text-[11px] font-medium text-muted hover:text-ink">
                                                                        Reset
                                                                    </button>
                                                                ` : ''}
                        </div>

                        <div data-list-eks="${bId}"
                             class="grid gap-2 overflow-y-auto p-2.5 sm:grid-cols-2"
                             style="max-height: 152px;">${rowsHtml}</div>
                    </div>`;
            }).join('');
        }

        function buatHiddenInput() {
            const bookIds = ($buku.val() || []).map(String);
            hiddenItems.innerHTML = '';

            let idx = 0;
            bookIds.forEach((bId) => {
                const ids = copies
                    .filter(c => String(c.book_id) === bId && terpilihCopyIds.has(String(c.id)))
                    .map(c => c.id);

                if (ids.length === 0) return;

                hiddenItems.insertAdjacentHTML('beforeend',
                    `<input type="hidden" name="items[${idx}][book_id]" value="${bId}">`);
                ids.forEach((id) => {
                    hiddenItems.insertAdjacentHTML('beforeend',
                        `<input type="hidden" name="items[${idx}][copy_ids][]" value="${id}">`);
                });
                idx++;
            });
        }

        function pangkasKuota() {
            const sisa = sisaKuota();
            if (terpilihCopyIds.size <= sisa) return false;

            const arr = [...terpilihCopyIds];
            terpilihCopyIds = new Set(arr.slice(0, sisa));
            wadahEks.querySelectorAll('[data-copy]').forEach((cb) => {
                cb.checked = terpilihCopyIds.has(String(cb.value));
            });
            return true;
        }

        function perbarui() {
            const sisa = sisaKuota();
            const aktif = !!anggota && sisa > 0;
            const bookIds = ($buku.val() || []).map(String);

            catatan.classList.toggle('hidden', !!anggota);
            $buku.prop('disabled', !aktif);
            bersihkanBuku.disabled = !aktif;

            if (pangkasKuota()) {
                renderEksemplar();
            }

            const total = terpilihCopyIds.size;

            wadahEks.querySelectorAll('[data-copy]').forEach((cb) => {
                cb.disabled = !aktif || (!cb.checked && terpilihCopyIds.size >= sisa);
            });

            wadahEks.querySelectorAll('[data-cari-eks]').forEach((inp) => {
                inp.disabled = !aktif;
            });

            wadahEks.querySelectorAll('[data-pilih-semua]').forEach((btn) => {
                btn.disabled = !aktif || terpilihCopyIds.size >= sisa;
                btn.classList.toggle('opacity-50', btn.disabled);
                btn.classList.toggle('cursor-not-allowed', btn.disabled);
            });

            labelEks.textContent = `${total} dipilih`;

            if (!anggota) {
                ringkas.textContent = 'Pilih anggota terlebih dahulu.';
            } else if (total > 0) {
                ringkas.textContent =
                    `Total ${total} eksemplar dari ${bookIds.length} judul. Sisa kuota setelah ini ${Math.max(0, sisa - total)} buku.`;
            } else {
                ringkas.textContent = `Belum ada eksemplar dipilih. Maksimal ${sisa} buku.`;
            }

            buatHiddenInput();
            rapikanFieldSelect2();
        }

        // ---------- Event Listeners ----------
        cari.addEventListener('input', () => {
            cocokAnggota();
            renderEksemplar();
            perbarui();
        });

        $buku.on('change', () => {
            const aktifIds = new Set(($buku.val() || []).map(String));
            Object.keys(cariPerBuku).forEach((id) => {
                if (!aktifIds.has(id)) delete cariPerBuku[id];
            });
            renderEksemplar();
            perbarui();
        });

        bersihkanBuku.addEventListener('click', () => {
            terpilihCopyIds.clear();
            Object.keys(cariPerBuku).forEach((id) => delete cariPerBuku[id]);
            $buku.val(null).trigger('change');
        });

        wadahEks.addEventListener('input', (e) => {
            const inp = e.target.closest('[data-cari-eks]');
            if (!inp) return;

            const bId = String(inp.dataset.cariEks);
            const caretPos = inp.selectionStart;
            cariPerBuku[bId] = inp.value;

            renderEksemplar();
            perbarui();

            const baru = wadahEks.querySelector(`[data-cari-eks="${bId}"]`);
            if (baru) {
                baru.focus();
                if (typeof caretPos === 'number') {
                    baru.setSelectionRange(caretPos, caretPos);
                }
            }

            const listEl = wadahEks.querySelector(`[data-list-eks="${bId}"]`);
            if (listEl) listEl.scrollTop = 0;
        });

        wadahEks.addEventListener('change', (e) => {
            const cb = e.target.closest('[data-copy]');
            if (!cb) return;

            if (cb.checked) {
                if (terpilihCopyIds.size >= sisaKuota()) {
                    cb.checked = false;
                    return;
                }
                terpilihCopyIds.add(String(cb.value));
            } else {
                terpilihCopyIds.delete(String(cb.value));
            }
            renderEksemplar();
            perbarui();
        });

        wadahEks.addEventListener('click', (e) => {
            const resetBtn = e.target.closest('[data-reset-eks]');
            if (resetBtn) {
                const bId = String(resetBtn.dataset.resetEks);
                delete cariPerBuku[bId];
                renderEksemplar();
                perbarui();
                return;
            }

            const btn = e.target.closest('[data-pilih-semua]');
            if (!btn || btn.disabled) return;

            const bId = String(btn.dataset.pilihSemua);
            const checkboxes = [...wadahEks.querySelectorAll(`[data-copy][data-book="${bId}"]`)];
            const semuaSudahCentang = checkboxes.length > 0 && checkboxes.every(cb => cb.checked);

            if (semuaSudahCentang) {
                checkboxes.forEach((cb) => {
                    cb.checked = false;
                    terpilihCopyIds.delete(String(cb.value));
                });
            } else {
                let sisaLonggar = sisaKuota() - terpilihCopyIds.size;
                checkboxes.forEach((cb) => {
                    if (!cb.checked && sisaLonggar > 0) {
                        cb.checked = true;
                        terpilihCopyIds.add(String(cb.value));
                        sisaLonggar--;
                    }
                });
            }

            renderEksemplar();
            perbarui();
        });

        // ---------- Lama peminjaman -> tanggal pengembalian ----------
        const lama = document.getElementById('lama_pinjam');
        const tglKembali = document.getElementById('tgl_kembali');

        function hitungTanggal() {
            const hari = parseInt(lama.value, 10);
            if (!hari || hari < 1) {
                tglKembali.value = '';
                return;
            }
            const [y, m, d] = hariIni.split('-').map(Number);
            const tgl = new Date(y, m - 1, d + hari);
            tglKembali.value = `${tgl.getDate()} ${bulan[tgl.getMonth()]} ${tgl.getFullYear()}`;
        }

        lama.addEventListener('input', () => {
            batasiAngka(lama, maksLama);
            hitungTanggal();
        });
        lama.addEventListener('change', () => {
            const hari = parseInt(lama.value, 10);
            if (lama.value !== '' && hari < 1) lama.value = 1;
            if (hari > maksLama) lama.value = maksLama;
            hitungTanggal();
        });

        // ---------- Dialog detail & perpanjang ----------
        document.querySelectorAll('dialog').forEach((d) =>
            d.addEventListener('click', (e) => {
                if (e.target === d) d.close();
            }));

        const dlgPerpanjang = document.getElementById('dialog-perpanjang');
        const formPerpanjang = dlgPerpanjang.querySelector('form');
        const inputHari = document.getElementById('hari_perpanjang');
        const infoBaru = document.getElementById('perpanjang-baru');
        const maksPerpanjang = {{ (int) $aturan->maks_perpanjangan_hari }};
        let batasLama = null;

        function hitungBatasBaru() {
            const hari = parseInt(inputHari.value, 10);
            infoBaru.className = 'mt-3 rounded-xl bg-surface px-3 py-2 text-xs text-muted';

            if (!hari || hari < 1) {
                infoBaru.textContent = 'Isi jumlah hari.';
                return;
            }
            const [y, m, d] = batasLama.split('-').map(Number);
            const tgl = new Date(y, m - 1, d + hari);
            infoBaru.textContent = `Batas kembali baru: ${tgl.getDate()} ${bulan[tgl.getMonth()]} ${tgl.getFullYear()}`;
        }

        document.querySelectorAll('[data-perpanjang]').forEach((btn) => btn.addEventListener('click', () => {
            formPerpanjang.action = btn.dataset.perpanjang;
            document.getElementById('perpanjang-kode').textContent = btn.dataset.kode;
            batasLama = btn.dataset.batas;
            inputHari.value = '';
            hitungBatasBaru();
            dlgPerpanjang.showModal();
            inputHari.focus();
        }));

        inputHari.addEventListener('input', () => {
            batasiAngka(inputHari, maksPerpanjang);
            hitungBatasBaru();
        });

        formPerpanjang.addEventListener('submit', (e) => {
            if (!parseInt(inputHari.value, 10)) {
                e.preventDefault();
                infoBaru.textContent = 'Jumlah hari perpanjangan belum diisi.';
                infoBaru.className = 'mt-3 rounded-xl bg-red-50 px-3 py-2 text-xs font-medium text-red-700';
            }
        });

        // ---------- Inisialisasi ----------
        cocokAnggota();
        if (oldItems.length > 0) {
            const oldBookIds = oldItems.map(i => String(i.book_id)).filter(Boolean);
            terpilihCopyIds = new Set(oldItems.flatMap(i => (i.copy_ids || []).map(String)));
            $buku.val(oldBookIds).trigger('change.select2');
            renderEksemplar();
        }
        perbarui();
        hitungTanggal();
        rapikanFieldSelect2();
    </script>
@endsection
