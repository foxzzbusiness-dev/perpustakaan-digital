@extends($layout)

@php
    $rp = fn ($n) => 'Rp' . number_format($n, 0, ',', '.');
    $input = 'h-10 rounded-xl border border-line bg-white px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20 disabled:cursor-not-allowed disabled:bg-surface disabled:text-muted';
    $persen = [
        'bagus'        => 0,
        'rusak_ringan' => (float) $aturan->denda_rusak_ringan_persen,
        'rusak'        => (float) $aturan->denda_rusak_berat_persen,
        'hilang'       => (float) $aturan->denda_hilang_persen,
    ];
@endphp

@section('title', 'Pengembalian')
@section('breadcrumb', 'Pengembalian')

@section('content')
    <div>
        <h1 class="text-2xl font-bold text-ink">Pengembalian buku</h1>
        <p class="mt-2 text-sm text-muted">{{ $borrowing->kode_transaksi }} &bull; {{ $borrowing->member?->user?->nama_lengkap }} ({{ $borrowing->member?->nomor_kartu_anggota }})</p>
    </div>

    @if ($errors->any())
        <div class="max-w-3xl rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    <form id="form-kembali" method="POST" action="{{ route($awalan . '.pelayanan.proses', $borrowing) }}"
          class="max-w-3xl rounded-xl border border-line bg-white p-6" novalidate
          data-konfirmasi data-judul="Simpan pengembalian?" data-pesan="Pengembalian dicatat."
          data-ikon="question" data-tombol="Ya, simpan">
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
                Denda keterlambatan {{ $rp($telat['jumlah']) }} per buku yang dikembalikan
                ({{ $telat['dihitung'] }} hari &times; {{ $rp($aturan->denda_per_hari) }}, maksimal {{ $aturan->maks_hari_denda }} hari).
            </p>
        @endif

        <div class="mt-5 flex items-center justify-between gap-3">
            <p class="text-xs font-semibold text-ink">Pilih buku yang dikembalikan ({{ $borrowing->items->count() }} masih dipinjam)</p>
            <button type="button" id="pilih-semua" class="cursor-pointer text-[11px] font-semibold text-brand hover:underline">Pilih semua</button>
        </div>

        <div class="mt-2 divide-y divide-line rounded-xl border border-line">
            @foreach ($borrowing->items as $item)
                @php $harga = (float) $item->bookCopy->book->harga; @endphp
                <div class="flex flex-col gap-3 p-4 sm:flex-row sm:items-start sm:justify-between" data-baris data-harga="{{ $harga }}">
                    <label class="flex flex-1 cursor-pointer items-start gap-3">
                        <input type="checkbox" name="pilih[]" value="{{ $item->id }}" data-cek
                               class="mt-0.5 size-4 shrink-0 rounded border-line text-brand focus:ring-brand">
                        <span>
                            <span class="block text-sm font-semibold text-ink">{{ $item->bookCopy->book->judul }}</span>
                            <span class="mt-0.5 block text-[11px] text-muted">{{ $item->bookCopy->kode_barcode }} &bull; harga {{ $rp($harga) }}</span>
                            @if ($harga <= 0)
                                <span class="mt-1 block text-[11px] text-orange-600">
                                    Harga buku Rp0, jadi denda rusak atau hilang tidak bisa dihitung. Minta admin mengisi harga di Data Buku.
                                </span>
                            @endif
                        </span>
                    </label>

                    <div class="sm:text-right">
                        <select name="kondisi[{{ $item->id }}]" data-kondisi disabled class="{{ $input }}">
                            <option value="bagus">Kondisi baik</option>
                            <option value="rusak_ringan">Rusak ringan (denda {{ $aturan->denda_rusak_ringan_persen }}%)</option>
                            <option value="rusak">Rusak parah (denda {{ $aturan->denda_rusak_berat_persen }}%)</option>
                            <option value="hilang">Hilang (denda {{ $aturan->denda_hilang_persen }}%)</option>
                        </select>
                        <p class="mt-1.5 text-[11px] text-muted" data-denda>Belum dipilih</p>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-3 flex items-center justify-between rounded-xl bg-surface px-4 py-3 text-sm">
            <span id="ringkasan" class="text-muted">Belum ada buku dipilih</span>
            <span class="flex items-center gap-2">
                <span class="text-muted">Total denda</span>
                <span id="total-denda" class="font-bold text-ink">Rp0</span>
            </span>
        </div>

        <p class="mt-2 text-[11px] text-muted">
            Buku yang tidak dicentang tetap berstatus dipinjam dan bisa dikembalikan nanti. Transaksi selesai setelah semua buku kembali.
        </p>

        <div class="mt-5 flex gap-3">
            <x-button type="submit" id="simpan" disabled>Simpan pengembalian</x-button>
            <x-button variant="secondary" :href="route($awalan . '.pelayanan.index')">Batal</x-button>
        </div>
    </form>

    <script>
        const persen = @json($persen);
        const dendaTelat = {{ (float) $telat['jumlah'] }};
        const label = { rusak_ringan: 'rusak ringan', rusak: 'rusak parah', hilang: 'hilang' };
        const form = document.getElementById('form-kembali');
        const simpan = document.getElementById('simpan');
        const baris = [...document.querySelectorAll('[data-baris]')];
        const rp = (n) => 'Rp' + new Intl.NumberFormat('id-ID').format(Math.round(n));

        function hitung() {
            let total = 0;
            let dipilih = 0;

            baris.forEach((r) => {
                const cek = r.querySelector('[data-cek]');
                const sel = r.querySelector('[data-kondisi]');
                const el = r.querySelector('[data-denda]');

                // Kondisi hanya aktif untuk buku yang dicentang (yang tidak aktif tidak ikut terkirim)
                sel.disabled = !cek.checked;
                r.classList.toggle('bg-soft', cek.checked);

                if (!cek.checked) {
                    el.textContent = 'Belum dipilih';
                    el.className = 'mt-1.5 text-[11px] text-muted';
                    return;
                }

                dipilih++;
                const harga = parseFloat(r.dataset.harga) || 0;
                const kondisi = sel.value;
                const rincian = [];
                let denda = 0;

                if (dendaTelat > 0) {
                    denda += dendaTelat;
                    rincian.push('telat ' + rp(dendaTelat));
                }

                const kerusakan = harga * (persen[kondisi] || 0) / 100;
                if (kondisi !== 'bagus' && kerusakan > 0) {
                    denda += kerusakan;
                    rincian.push(label[kondisi] + ' ' + rp(kerusakan));
                }

                el.textContent = denda > 0 ? 'Denda ' + rp(denda) + ' (' + rincian.join(' + ') + ')' : 'Tidak ada denda';
                el.className = 'mt-1.5 text-[11px] ' + (denda > 0 ? 'font-medium text-red-600' : 'text-muted');
                total += denda;
            });

            const sisa = baris.length - dipilih;
            document.getElementById('ringkasan').textContent = dipilih === 0
                ? 'Belum ada buku dipilih'
                : `${dipilih} buku dikembalikan` + (sisa > 0 ? `, ${sisa} masih dipinjam` : ', transaksi selesai');

            const t = document.getElementById('total-denda');
            t.textContent = rp(total);
            t.className = 'font-bold ' + (total > 0 ? 'text-red-600' : 'text-ink');

            // Tombol simpan baru aktif kalau ada buku yang dicentang
            simpan.disabled = dipilih === 0;
            simpan.classList.toggle('opacity-50', dipilih === 0);
            simpan.classList.toggle('cursor-not-allowed', dipilih === 0);

            // Teks dialog konfirmasi SweetAlert ikut menyesuaikan
            form.dataset.pesan = (sisa > 0
                ? `${dipilih} buku dikembalikan, ${sisa} masih dipinjam. `
                : 'Semua buku dikembalikan dan transaksi selesai. ')
                + (total > 0 ? `Total denda ${rp(total)} berstatus belum lunas.` : 'Tanpa denda.');
        }

        baris.forEach((r) => {
            r.querySelector('[data-cek]').addEventListener('change', hitung);
            r.querySelector('[data-kondisi]').addEventListener('change', hitung);
        });

        document.getElementById('pilih-semua').addEventListener('click', () => {
            const semua = baris.every((r) => r.querySelector('[data-cek]').checked);
            baris.forEach((r) => (r.querySelector('[data-cek]').checked = !semua));
            hitung();
        });

        hitung();
    </script>
@endsection