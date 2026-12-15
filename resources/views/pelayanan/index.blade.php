@extends($layout)

@php
    $input = 'mt-2 h-10 w-full rounded-xl border border-line bg-white px-3 text-sm text-ink placeholder:text-muted focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
    $label = 'block text-xs font-medium text-ink';
    $rp = fn ($n) => 'Rp' . number_format($n, 0, ',', '.');
@endphp

@section('title', 'Pelayanan')
@section('breadcrumb', 'Pelayanan')

@section('content')
    <div>
        <h1 class="text-2xl font-bold text-ink">Pelayanan peminjaman</h1>
        <p class="mt-2 text-sm text-muted">Catat peminjaman buku, proses pengembalian, dan kelola denda.</p>
    </div>

    {{-- Peminjaman baru --}}
    <section class="rounded-xl border border-line bg-white p-6">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold text-ink">Peminjaman baru</h2>
                <p class="mt-1 text-[11px] text-muted">Isi detail anggota, buku, dan tanggal layanan.</p>
            </div>
            <x-badge variant="info">Satu transaksi</x-badge>
        </div>

        <form method="POST" action="{{ route($awalan . '.pelayanan.store') }}" class="mt-5" autocomplete="off">
            @csrf
            <input type="hidden" name="member_id" id="member_id" value="{{ old('member_id') }}">

            <p class="text-[10px] font-semibold uppercase tracking-wider text-muted">Anggota</p>
            <div class="mt-2 grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="cari_anggota" class="{{ $label }}">Anggota</label>
                    <input id="cari_anggota" list="daftar-anggota" value="{{ old('cari_anggota') }}" name="cari_anggota"
                           placeholder="Cari nama atau nomor kartu" class="{{ $input }}">
                    <datalist id="daftar-anggota">
                        @foreach ($members as $m)
                            <option value="{{ $m['label'] }}"></option>
                        @endforeach
                    </datalist>
                    @error('member_id') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="kartu" class="{{ $label }}">Nomor kartu anggota</label>
                    <input id="kartu" type="text" readonly placeholder="AGT000" class="{{ $input }} bg-surface text-muted">
                </div>
            </div>

            <p class="mt-6 text-[10px] font-semibold uppercase tracking-wider text-muted">Eksemplar</p>
            <div class="mt-2 grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="judul" class="{{ $label }}">Judul buku</label>
                    <select id="judul" class="{{ $input }}">
                        <option value="">Pilih judul buku</option>
                        @foreach ($books as $b)
                            <option value="{{ $b->id }}">{{ $b->judul }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="kode_barcode" class="{{ $label }}">Barcode eksemplar</label>
                    <input id="kode_barcode" name="kode_barcode" type="text" value="{{ old('kode_barcode') }}"
                           placeholder="Scan atau ketik, contoh BM-001" class="{{ $input }} uppercase">
                    <p id="info-stok" class="mt-1.5 text-[11px] text-muted">Pilih judul untuk mengisi barcode otomatis.</p>
                    @error('kode_barcode') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <p class="mt-6 text-[10px] font-semibold uppercase tracking-wider text-muted">Tanggal peminjaman</p>
            <div class="mt-2 grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="{{ $label }}">Tanggal pinjam</label>
                    <input type="text" readonly value="{{ today()->isoFormat('D MMM YYYY') }}" class="{{ $input }} bg-surface text-muted">
                </div>
                <div>
                    <label class="{{ $label }}">Tanggal pengembalian</label>
                    <input type="text" readonly value="{{ today()->addDays($aturan->lama_pinjam_hari)->isoFormat('D MMM YYYY') }}" class="{{ $input }} bg-surface text-muted">
                </div>
            </div>

            <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-[11px] text-muted">
                    Status aktif setelah disimpan. Lama pinjam {{ $aturan->lama_pinjam_hari }} hari,
                    denda {{ $rp($aturan->denda_per_hari) }} per hari.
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
            <x-search-input name="q" value="{{ request('q') }}" placeholder="Cari anggota, buku, atau kode..." class="flex-1" />
            <select name="status" onchange="this.form.submit()" class="h-10 rounded-xl border border-line bg-white px-3 text-sm text-ink">
                <option value="">Semua status</option>
                @foreach (['Aktif', 'Terlambat', 'Selesai'] as $s)
                    <option value="{{ $s }}" @selected($status === $s)>{{ $s }}</option>
                @endforeach
            </select>
            <x-button variant="secondary" type="submit">Filter</x-button>
            <x-reset-filter :href="route($awalan . '.pelayanan.index')" :keys="['q', 'status']" />
        </form>

        <div class="overflow-x-auto" style="margin-top: 20px;">
            <table class="w-full text-left text-xs" style="min-width: 760px; border-collapse: collapse;">
                <thead>
                    <tr class="bg-surface text-muted">
                        <th class="font-medium" style="padding: 10px 16px; border-radius: 8px 0 0 8px;">Anggota</th>
                        <th class="font-medium" style="padding: 10px 16px;">Buku & barcode</th>
                        <th class="font-medium" style="padding: 10px 16px;">Tanggal pinjam</th>
                        <th class="font-medium" style="padding: 10px 16px;">Tanggal kembali</th>
                        <th class="font-medium" style="padding: 10px 16px;">Status</th>
                        <th class="font-medium" style="padding: 10px 16px; border-radius: 0 8px 8px 0;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($borrowings as $b)
                        @php
                            $tampil = $b->status_tampil;
                            $item = $b->items->first();
                            $lebih = $b->items->count() - 1;
                            $belumLunas = (float) $b->fines->where('status', 'belum_lunas')->sum('jumlah_denda');
                        @endphp
                        <tr style="height: 64px; border-bottom: 1px solid #E2E8F0;">
                            <td style="padding: 8px 16px;">
                                <p class="font-semibold text-ink">{{ $b->member?->user?->nama_lengkap ?? '-' }}</p>
                                <p class="mt-0.5 text-[11px] text-muted">{{ $b->member?->nomor_kartu_anggota }}</p>
                            </td>
                            <td style="padding: 8px 16px;">
                                <p class="font-medium text-ink">{{ $item?->bookCopy?->book?->judul ?? '-' }}{{ $lebih > 0 ? ' +' . $lebih : '' }}</p>
                                <p class="mt-0.5 text-[11px] text-muted">{{ $item?->bookCopy?->kode_barcode }}</p>
                            </td>
                            <td class="text-muted" style="padding: 0 16px;">{{ $b->tanggal_pinjam->isoFormat('D MMM YYYY') }}</td>
                            <td class="text-muted" style="padding: 0 16px;">{{ $b->batas_pengembalian->isoFormat('D MMM YYYY') }}</td>
                            <td style="padding: 8px 16px;">
                                @if ($tampil === 'Terlambat')
                                    <span class="inline-flex rounded-md bg-orange-50 px-2.5 py-1 text-xs font-medium text-orange-600">Terlambat {{ $b->hari_terlambat }} hari</span>
                                @elseif ($tampil === 'Aktif')
                                    <x-badge variant="info">Aktif</x-badge>
                                @else
                                    <x-badge variant="success">Selesai</x-badge>
                                @endif
                                @if ($belumLunas > 0)
                                    <p class="mt-1 text-[11px] font-medium text-red-600">Denda {{ $rp($belumLunas) }}</p>
                                @endif
                            </td>
                            <td style="padding: 8px 16px;">
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                    @if ($b->status === 'Aktif')
                                        <a href="{{ route($awalan . '.pelayanan.kembali', $b) }}" class="cursor-pointer font-semibold text-brand hover:underline">Kembalikan</a>
                                        @if ($tampil === 'Aktif' && $b->jumlah_perpanjangan < $aturan->maks_perpanjangan_kali)
                                            <form method="POST" action="{{ route($awalan . '.pelayanan.perpanjang', $b) }}"
                                                  data-konfirmasi
                                                  data-judul="Perpanjang peminjaman?"
                                                  data-pesan="{{ $b->kode_transaksi }} akan diperpanjang {{ $aturan->maks_perpanjangan_hari }} hari."
                                                  data-ikon="question"
                                                  data-tombol="Ya, perpanjang">
                                                @csrf
                                                <button class="cursor-pointer font-semibold text-muted hover:text-ink">Perpanjang</button>
                                            </form>
                                        @endif
                                    @endif
                                    @if ($belumLunas > 0)
                                        <form method="POST" action="{{ route($awalan . '.pelayanan.bayar', $b) }}"
                                              data-konfirmasi
                                              data-judul="Terima pembayaran denda?"
                                              data-pesan="Denda {{ $rp($belumLunas) }} untuk {{ $b->kode_transaksi }} akan ditandai lunas."
                                              data-ikon="question"
                                              data-tombol="Ya, terima">
                                            @csrf
                                            <button class="cursor-pointer font-semibold text-red-600 hover:underline">Terima denda</button>
                                        </form>
                                    @endif
                                    @if ($b->status === 'Selesai' && $belumLunas == 0)
                                        <span class="text-muted">-</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center" style="padding: 56px 16px;">
                                <x-lucide-clipboard-list class="mx-auto size-8 text-line" />
                                <p class="mt-3 text-sm font-medium text-ink">Belum ada transaksi</p>
                                <p class="mt-1 text-xs text-muted">Catat peminjaman pertama lewat form di atas.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($borrowings->hasPages())
            <div style="margin-top: 16px;">{{ $borrowings->links() }}</div>
        @endif
    </section>

    <script>
        const members = @json($members);
        const copies = @json($copies);

        const cari = document.getElementById('cari_anggota');
        const memberId = document.getElementById('member_id');
        const kartu = document.getElementById('kartu');
        const judul = document.getElementById('judul');
        const barcode = document.getElementById('kode_barcode');
        const info = document.getElementById('info-stok');

        function cocokAnggota() {
            const v = cari.value.trim().toLowerCase();
            const m = members.find(x => x.label.toLowerCase() === v || x.kartu.toLowerCase() === v);
            memberId.value = m ? m.id : '';
            kartu.value = m ? m.kartu : '';
        }
        cari.addEventListener('input', cocokAnggota);
        cocokAnggota();

        judul.addEventListener('change', () => {
            const daftar = copies.filter(c => String(c.book_id) === judul.value);
            barcode.value = daftar.length ? daftar[0].kode : '';
            info.textContent = judul.value ? daftar.length + ' eksemplar tersedia. Barcode terisi otomatis, boleh diganti.' : 'Pilih judul untuk mengisi barcode otomatis.';
        });

        barcode.addEventListener('input', () => {
            barcode.value = barcode.value.toUpperCase();
            const c = copies.find(x => x.kode === barcode.value.trim());
            if (c) { judul.value = String(c.book_id); info.textContent = 'Barcode cocok dan tersedia.'; }
        });
    </script>
@endsection