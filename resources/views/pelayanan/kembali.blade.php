@extends($layout)

@php
    $rp = fn ($n) => 'Rp' . number_format($n, 0, ',', '.');
    $input = 'h-10 rounded-xl border border-line bg-white px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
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

    <form id="form-kembali" method="POST" action="{{ route($awalan . '.pelayanan.proses', $borrowing) }}"
          class="max-w-3xl rounded-xl border border-line bg-white p-6"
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
                Denda keterlambatan {{ $rp($telat['jumlah']) }} per buku
                ({{ $telat['dihitung'] }} hari &times; {{ $rp($aturan->denda_per_hari) }}, maksimal {{ $aturan->maks_hari_denda }} hari).
            </p>
        @endif

        <div class="mt-5 divide-y divide-line">
            @foreach ($borrowing->items as $item)
                @php $harga = (float) $item->bookCopy->book->harga; @endphp
                <div class="flex flex-col gap-3 py-4 sm:flex-row sm:items-start sm:justify-between" data-baris data-harga="{{ $harga }}">
                    <div>
                        <p class="text-sm font-semibold text-ink">{{ $item->bookCopy->book->judul }}</p>
                        <p class="mt-0.5 text-[11px] text-muted">{{ $item->bookCopy->kode_barcode }} &bull; harga {{ $rp($harga) }}</p>
                        @if ($harga <= 0)
                            <p class="mt-1 text-[11px] text-orange-600">
                                Harga buku Rp0, jadi denda rusak atau hilang tidak bisa dihitung. Minta admin mengisi harga di Data Buku.
                            </p>
                        @endif
                    </div>
                    <div class="sm:text-right">
                        <select name="kondisi[{{ $item->id }}]" data-kondisi class="{{ $input }}">
                            <option value="bagus">Kondisi baik</option>
                            <option value="rusak_ringan">Rusak ringan (denda {{ $aturan->denda_rusak_ringan_persen }}%)</option>
                            <option value="rusak">Rusak parah (denda {{ $aturan->denda_rusak_berat_persen }}%)</option>
                            <option value="hilang">Hilang (denda {{ $aturan->denda_hilang_persen }}%)</option>
                        </select>
                        <p class="mt-1.5 text-[11px] text-muted" data-denda>Tidak ada denda</p>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-2 flex items-center justify-between rounded-xl bg-surface px-4 py-3 text-sm">
            <span class="text-muted">Total denda</span>
            <span id="total-denda" class="font-bold text-ink">Rp0</span>
        </div>

        <div class="mt-5 flex gap-3">
            <x-button type="submit">Simpan pengembalian</x-button>
            <x-button variant="secondary" :href="route($awalan . '.pelayanan.index')">Batal</x-button>
        </div>
    </form>

    <script>
        const persen = @json($persen);
        const dendaTelat = {{ (float) $telat['jumlah'] }};
        const label = { rusak_ringan: 'rusak ringan', rusak: 'rusak parah', hilang: 'hilang' };
        const form = document.getElementById('form-kembali');
        const rp = (n) => 'Rp' + new Intl.NumberFormat('id-ID').format(Math.round(n));

        function hitung() {
            let total = 0;

            document.querySelectorAll('[data-baris]').forEach((baris) => {
                const harga = parseFloat(baris.dataset.harga) || 0;
                const kondisi = baris.querySelector('[data-kondisi]').value;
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

                const el = baris.querySelector('[data-denda]');
                el.textContent = denda > 0 ? 'Denda ' + rp(denda) + ' (' + rincian.join(' + ') + ')' : 'Tidak ada denda';
                el.className = 'mt-1.5 text-[11px] ' + (denda > 0 ? 'font-medium text-red-600' : 'text-muted');

                total += denda;
            });

            document.getElementById('total-denda').textContent = rp(total);
            document.getElementById('total-denda').className = 'font-bold ' + (total > 0 ? 'text-red-600' : 'text-ink');

            // Teks dialog konfirmasi SweetAlert ikut berubah
            form.dataset.pesan = total > 0
                ? 'Total denda ' + rp(total) + ' akan dicatat dan berstatus belum lunas.'
                : 'Pengembalian dicatat tanpa denda.';
        }

        document.querySelectorAll('[data-kondisi]').forEach((s) => s.addEventListener('change', hitung));
        hitung();
    </script>
@endsection