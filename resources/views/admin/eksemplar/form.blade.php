@extends('layouts.panel')

@php
    $edit = $copy->exists;
    $judulHalaman = $edit ? 'Edit eksemplar' : 'Tambah eksemplar';
    $pernahDipinjam = $edit ? (int) $copy->borrowing_items_count : 0;

    // Dikirim controller: true saat edit, dan saat tambah dari halaman buku
    $kunciBuku = $kunciBuku ?? $edit;

    $urlKembali = $copy->book_id
        ? route('admin.buku.show', $copy->book_id)
        : route('admin.buku.index');

    $input = 'mt-2 h-10 w-full rounded-xl border bg-white px-3 text-sm text-ink placeholder:text-muted focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
    $inputKunci = 'mt-2 h-10 w-full cursor-not-allowed select-none rounded-xl border border-line bg-surface px-3 text-sm text-muted focus:outline-none';
    $label = 'block text-xs font-medium text-ink';
    $border = fn ($f) => $errors->has($f) ? 'border-red-400' : 'border-line';
    $nama = fn($v) => ucfirst(str_replace('_', ' ', $v));

    $kondisiDipilih = old('kondisi', $copy->kondisi ?? ($kondisis[0] ?? null));
    $statusDipilih = old(
        'status',
        $copy->status ?? (in_array('tersedia', $statuses) ? 'tersedia' : $statuses[0] ?? null),
    );
@endphp

@section('title', $judulHalaman)
@section('breadcrumb', $judulHalaman)

@section('content')
    <div>
        <p class="text-[10px] font-semibold uppercase tracking-wider text-brand">Admin / Manajemen Perpustakaan</p>
        <h1 class="mt-1 text-2xl font-bold text-ink">{{ $judulHalaman }}</h1>
        <p class="mt-3 text-sm text-muted">
            {{ $edit ? 'Ubah data satu salinan fisik.' : 'Setiap eksemplar adalah satu salinan fisik dengan barcode sendiri. Kamu bisa menambah banyak sekaligus.' }}
        </p>
    </div>

    <div class="flex flex-wrap gap-3">
        <x-button variant="secondary" :href="$urlKembali">
            <x-lucide-arrow-right class="size-4 rotate-180" /> Kembali ke buku
        </x-button>
    </div>

    @if ($errors->any())
        <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
            Data belum bisa disimpan. Periksa kolom yang ditandai merah di bawah.
        </div>
    @endif

    <div class="grid items-start gap-6 lg:grid-cols-3">
        {{-- Kolom kiri --}}
        <div class="lg:col-span-2">
            <form id="eksemplar-form" method="POST" novalidate
                action="{{ $edit ? route('admin.eksemplar.update', $copy) : route('admin.eksemplar.store') }}">
                @csrf
                @if ($edit)
                    @method('PUT')
                @endif

                <section class="rounded-xl border border-line bg-white p-6">
                    <div class="flex items-center gap-3">
                        <span class="flex size-10 items-center justify-center rounded-xl bg-soft text-brand">
                            <x-lucide-barcode class="size-5" />
                        </span>
                        <div>
                            <h2 class="text-sm font-semibold text-ink">Informasi eksemplar</h2>
                            <p class="mt-0.5 text-[11px] text-muted">Field bertanda * wajib diisi.</p>
                        </div>
                    </div>

                    <div class="mt-6 space-y-5">

                        <div>
                            <label for="book_id" class="{{ $label }}">Buku *</label>

                            {{-- Terkunci: select tidak ikut terkirim, jadi nilainya dikirim lewat input tersembunyi --}}
                            <select id="book_id" @if ($kunciBuku) disabled @else name="book_id" @endif
                                class="{{ $kunciBuku ? $inputKunci : $input . ' ' . $border('book_id') }}">
                                <option value="">Pilih buku</option>

                                @foreach ($books as $b)
                                    @php
                                        $penulis = $b->authors->pluck('nama_penulis')->join(', ');
                                        $penerbit = $b->publisher?->nama_penerbit ?? '-';
                                        $isbn = $b->isbn ?: '-';
                                        $tahun = $b->tahun_terbit ?? '-';
                                        $kode = $awalanBuku->{$b->id} ?? '-';
                                    @endphp

                                    <option value="{{ $b->id }}" data-judul="{{ $b->judul }}"
                                        data-penulis="{{ $penulis ?: '-' }}" data-penerbit="{{ $penerbit }}"
                                        data-isbn="{{ $isbn }}" data-tahun="{{ $tahun }}"
                                        data-kode="{{ $kode }}" @selected(old('book_id', $copy->book_id) == $b->id)>
                                        {{ $b->judul }}{{ $penulis ? ' — ' . $penulis : '' }}{{ $b->trashed() ? ' (diarsipkan)' : '' }}
                                    </option>
                                @endforeach
                            </select>

                            @if ($kunciBuku)
                                <input type="hidden" name="book_id" value="{{ $copy->book_id }}">
                                <p class="mt-2 text-[11px] text-muted">
                                    Buku terkunci. Eksemplar tidak dapat dipindahkan ke buku lain.
                                </p>
                            @endif

                            @error('book_id')
                                <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p>
                            @enderror

                            {{-- Preview identitas buku --}}
                            <div id="preview-buku" class="mt-4 hidden rounded-xl border border-line bg-soft p-4">
                                <div class="flex items-center gap-2">
                                    <x-lucide-book-open class="size-5 text-brand" />
                                    <h3 class="text-sm font-semibold text-ink">Identitas buku terpilih</h3>
                                </div>

                                <p id="preview-judul" class="mt-3 text-base font-semibold text-ink"></p>

                                <div class="mt-3 grid gap-3 text-xs sm:grid-cols-2">
                                    <div>
                                        <p class="text-muted">Kode buku</p>
                                        <p id="preview-kode" class="mt-1 font-semibold text-brand"></p>
                                    </div>
                                    <div>
                                        <p class="text-muted">Penulis</p>
                                        <p id="preview-penulis" class="mt-1 font-medium text-ink"></p>
                                    </div>
                                    <div>
                                        <p class="text-muted">Penerbit</p>
                                        <p id="preview-penerbit" class="mt-1 font-medium text-ink"></p>
                                    </div>
                                    <div>
                                        <p class="text-muted">Tahun terbit</p>
                                        <p id="preview-tahun" class="mt-1 font-medium text-ink"></p>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <p class="text-muted">ISBN</p>
                                        <p id="preview-isbn" class="mt-1 font-medium text-ink"></p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        @if ($edit)
                            <div>
                                <label for="kode_barcode" class="{{ $label }}">Kode barcode</label>
                                {{-- Dikirim ke server untuk validasi, tapi nilai akhirnya dibuat ulang oleh controller --}}
                                <input id="kode_barcode" type="text" name="kode_barcode" readonly tabindex="-1"
                                    value="{{ old('kode_barcode', $copy->kode_barcode) }}"
                                    onmousedown="return false" onfocus="this.blur()"
                                    class="{{ $inputKunci }} font-semibold">
                                <p class="mt-2 text-[11px] text-muted">
                                    Barcode dibuat otomatis berdasarkan judul dan ISBN buku, dan tidak berubah.
                                </p>
                                @error('kode_barcode')
                                    <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        @else
                            {{-- Mode tambah: awalan + jumlah --}}
                            <div class="grid gap-5 sm:grid-cols-2">
                                <div>
                                    <label for="awalan" class="{{ $label }}">Awalan kode</label>
                                    <input id="awalan" type="text" readonly tabindex="-1"
                                        value="{{ old('awalan') }}" placeholder="Pilih buku dulu"
                                        onmousedown="return false" onfocus="this.blur()"
                                        class="{{ $inputKunci }} uppercase">
                                    <p class="mt-2 text-[11px] text-muted">
                                        Terisi otomatis berdasarkan awalan judul dan 3 digit terakhir ISBN.
                                    </p>
                                </div>

                                <div>
                                    <label for="jumlah" class="{{ $label }}">Jumlah unit *</label>
                                    <input id="jumlah" type="number" name="jumlah" min="1" max="100"
                                        value="{{ old('jumlah', 1) }}"
                                        class="{{ $input }} {{ $border('jumlah') }}">
                                    <p class="mt-2 text-[11px] text-muted">Berapa salinan yang ditambahkan (maksimal 100).</p>
                                    @error('jumlah')
                                        <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <div class="flex gap-3 rounded-xl bg-soft p-4 text-xs text-ink">
                                <x-lucide-barcode class="size-5 shrink-0 text-brand" />
                                <p id="pratinjau" class="leading-relaxed">Pilih buku untuk melihat kode yang akan dibuat.</p>
                            </div>
                        @endif

                        <div>
                            <label for="bookshelf_id" class="{{ $label }}">Rak buku *</label>
                            <select id="bookshelf_id" name="bookshelf_id"
                                class="{{ $input }} {{ $border('bookshelf_id') }}">
                                <option value="">Pilih rak</option>
                                @foreach ($shelves as $s)
                                    <option value="{{ $s->id }}" @selected(old('bookshelf_id', $copy->bookshelf_id) == $s->id)>
                                        {{ $s->kode_rak }} &bull; {{ $s->nama_rak }}
                                    </option>
                                @endforeach
                            </select>
                            @error('bookshelf_id')
                                <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label for="kondisi" class="{{ $label }}">Kondisi *</label>
                                <select id="kondisi" name="kondisi" class="{{ $input }} {{ $border('kondisi') }}">
                                    @foreach ($kondisis as $k)
                                        <option value="{{ $k }}" @selected($kondisiDipilih === $k)>{{ $nama($k) }}</option>
                                    @endforeach
                                </select>
                                @error('kondisi')
                                    <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="status" class="{{ $label }}">Status *</label>
                                <select id="status" name="status" class="{{ $input }} {{ $border('status') }}">
                                    @foreach ($statuses as $s)
                                        <option value="{{ $s }}" @selected($statusDipilih === $s)>{{ $nama($s) }}</option>
                                    @endforeach
                                </select>
                                @error('status')
                                    <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="mt-8 flex gap-3">
                        <x-button type="submit">Simpan eksemplar</x-button>
                        <x-button variant="secondary" :href="$urlKembali">Batal</x-button>
                    </div>
                </section>
            </form>
        </div>

        {{-- Kolom kanan --}}
        <div class="space-y-6">
            <section class="rounded-xl border border-line bg-white p-6">
                <h2 class="text-sm font-semibold text-ink">Ringkasan</h2>

                <dl class="mt-4 space-y-3 text-xs">
                    <div class="flex justify-between">
                        <dt class="text-muted">Data</dt>
                        <dd><x-badge :variant="$edit ? 'info' : 'neutral'">{{ $edit ? 'Tersimpan' : 'Baru' }}</x-badge></dd>
                    </div>
                    @if ($edit)
                        <div class="flex justify-between">
                            <dt class="text-muted">Status</dt>
                            <dd><x-badge :variant="$copy->status === 'tersedia' ? 'success' : 'neutral'">{{ $nama($copy->status) }}</x-badge></dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-muted">Riwayat pinjam</dt>
                            <dd class="font-semibold text-ink">{{ $pernahDipinjam }}x</dd>
                        </div>
                        @if ($copy->created_at)
                            <div class="flex justify-between">
                                <dt class="text-muted">Dibuat</dt>
                                <dd class="font-medium text-ink">{{ $copy->created_at->isoFormat('D MMM YYYY') }}</dd>
                            </div>
                        @endif
                    @endif
                </dl>

                <div class="mt-5 flex gap-3 rounded-xl bg-surface p-4 text-[11px] leading-snug text-muted">
                    <x-lucide-info class="size-5 shrink-0 text-brand" />
                    <p>Total stok dan stok tersedia pada buku dihitung otomatis dari eksemplar berstatus tersedia.</p>
                </div>
            </section>

            @if ($edit)
                <section class="rounded-xl border border-line bg-white p-6">
                    <h2 class="text-sm font-semibold text-ink">Hapus eksemplar</h2>

                    <div class="mt-4 flex gap-3 rounded-xl bg-surface p-4 text-[11px] leading-snug text-muted">
                        <x-lucide-info class="size-5 shrink-0 text-brand" />
                        <p>
                            Eksemplar yang pernah dipinjam tidak dapat dihapus agar riwayat tetap utuh.
                            @if ($pernahDipinjam > 0)
                                <span class="font-medium text-ink">Eksemplar ini punya {{ $pernahDipinjam }} riwayat pinjam.</span>
                            @endif
                        </p>
                    </div>

                    <form method="POST" action="{{ route('admin.eksemplar.destroy', $copy) }}" class="mt-4"
                        data-konfirmasi
                        data-judul="Hapus eksemplar ini?"
                        data-pesan="{{ $copy->kode_barcode }} akan dihapus permanen."
                        data-tombol="Ya, hapus">
                        @csrf @method('DELETE')
                        <x-button type="submit" variant="danger" :disabled="$pernahDipinjam > 0">Hapus eksemplar</x-button>
                    </form>
                </section>
            @endif
        </div>
    </div>

    <script>
        const pilihBuku = document.getElementById('book_id');
        const previewBuku = document.getElementById('preview-buku');

        const pad = (nomor) => String(nomor).padStart(3, '0');

        // Data barcode dari Laravel.
        const awalanBuku = @json($awalanBuku);
        const maksPerAwalan = @json($maksPerAwalan);

        // ==========================================
        // 1. PREVIEW IDENTITAS BUKU
        // ==========================================
        function perbaruiIdentitasBuku() {
            const option = pilihBuku.options[pilihBuku.selectedIndex];

            if (!pilihBuku.value || !option) {
                previewBuku.classList.add('hidden');
                return;
            }

            const data = option.dataset;

            document.getElementById('preview-judul').textContent = data.judul || '-';
            document.getElementById('preview-kode').textContent = data.kode || '-';
            document.getElementById('preview-penulis').textContent = data.penulis || '-';
            document.getElementById('preview-penerbit').textContent = data.penerbit || '-';
            document.getElementById('preview-tahun').textContent = data.tahun || '-';
            document.getElementById('preview-isbn').textContent = data.isbn || '-';

            previewBuku.classList.remove('hidden');
        }

        // ==========================================
        // 2. MODE TAMBAH EKSEMPLAR
        // ==========================================
        @unless ($edit)
            const inputAwalan = document.getElementById('awalan');
            const inputJumlah = document.getElementById('jumlah');
            const pratinjau = document.getElementById('pratinjau');

            function perbaruiBarcodeTambah() {
                const bookId = pilihBuku.value;
                const jumlah = parseInt(inputJumlah.value, 10);

                // Awalan berdasarkan buku yang dipilih.
                const awalan = awalanBuku[bookId] || '';
                inputAwalan.value = awalan;

                if (!bookId || !awalan || !jumlah || jumlah < 1) {
                    pratinjau.textContent = 'Pilih buku dan masukkan jumlah eksemplar untuk melihat preview barcode.';
                    return;
                }

                // Nomor terakhir untuk awalan tersebut.
                const nomorTerakhir = Number(maksPerAwalan[awalan] || 0);
                const nomorMulai = nomorTerakhir + 1;
                const nomorAkhir = nomorMulai + jumlah - 1;

                const kodePertama = `${awalan}-${pad(nomorMulai)}`;
                const kodeTerakhir = `${awalan}-${pad(nomorAkhir)}`;

                pratinjau.textContent = jumlah === 1
                    ? `Akan dibuat barcode: ${kodePertama}`
                    : `Akan dibuat ${jumlah} eksemplar: ${kodePertama} sampai ${kodeTerakhir}`;

                if (nomorTerakhir > 0) {
                    pratinjau.textContent += `. Nomor terakhir yang sudah digunakan: ${awalan}-${pad(nomorTerakhir)}`;
                }
            }

            // Select bisa terkunci (disabled), jadi change tidak selalu terjadi. Inisialisasi di bawah tetap jalan.
            pilihBuku.addEventListener('change', function() {
                perbaruiIdentitasBuku();
                perbaruiBarcodeTambah();
            });
            inputJumlah.addEventListener('input', perbaruiBarcodeTambah);

            perbaruiBarcodeTambah();
        @endunless

        // ==========================================
        // 3. INISIALISASI HALAMAN
        // ==========================================
        perbaruiIdentitasBuku();
    </script>
@endsection