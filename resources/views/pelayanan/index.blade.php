@extends($layout)

@php
    $input = 'mt-2 h-10 w-full rounded-xl border bg-white px-3 text-sm text-ink placeholder:text-muted focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
    // Kolom terkunci (terisi otomatis): tanpa bg-white supaya abu-abunya terlihat
    $inputKunci = 'mt-2 h-10 w-full cursor-not-allowed select-none rounded-xl border border-line bg-surface px-3 text-sm text-muted placeholder:text-muted focus:outline-none';
    $border = fn ($f) => $errors->has($f) ? 'border-red-400' : 'border-line';
    $label = 'block text-xs font-medium text-ink';
    $rp = fn ($n) => 'Rp' . number_format($n, 0, ',', '.');

    // Semua pesan error yang berasal dari baris buku
    $errItem = collect($errors->getMessages())
        ->filter(fn ($v, $k) => str_starts_with($k, 'items'))
        ->flatten()->unique()->values();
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
                @error('member_id') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
            </div>

            {{-- Buku (bisa banyak) --}}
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

            <div id="daftar-item" class="mt-2 space-y-3"></div>

            <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                <button type="button" id="tambah-item"
                        class="inline-flex h-9 cursor-pointer items-center gap-2 rounded-xl bg-brand px-4 text-xs font-semibold text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">
                    <x-lucide-plus class="size-4" /> Tambah buku lain
                </button>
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
                    <input id="lama_pinjam" type="number" name="lama_pinjam" min="1" max="{{ $maksLama }}"
                           value="{{ old('lama_pinjam') }}" placeholder="Contoh: {{ $aturan->lama_pinjam_hari }}"
                           class="{{ $input }} {{ $border('lama_pinjam') }}">
                    <p class="mt-1.5 text-[11px] text-muted">Wajib diisi. Standar {{ $aturan->lama_pinjam_hari }} hari, maksimal {{ $maksLama }} hari.</p>
                    @error('lama_pinjam') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="tgl_kembali" class="{{ $label }}">Tanggal pengembalian</label>
                    <input id="tgl_kembali" type="text" readonly tabindex="-1" placeholder="Terisi otomatis"
                           title="Dihitung otomatis dari lama peminjaman"
                           onmousedown="return false" onfocus="this.blur()" class="{{ $inputKunci }}">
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
            <table class="w-full text-left text-xs" style="min-width: 900px; border-collapse: collapse;">
                <thead>
                    <tr class="bg-surface text-muted">
                        <th class="font-medium" style="padding: 10px 16px; border-radius: 8px 0 0 8px;">Anggota</th>
                        <th class="font-medium" style="padding: 10px 16px;">Buku & barcode</th>
                        <th class="font-medium" style="padding: 10px 16px;">Tanggal pinjam</th>
                        <th class="font-medium" style="padding: 10px 16px;">Tanggal kembali</th>
                        <th class="font-medium" style="padding: 10px 16px;">Status</th>
                        <th class="font-medium" style="padding: 10px 16px;">Denda</th>
                        <th class="font-medium" style="padding: 10px 16px; border-radius: 0 8px 8px 0;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($borrowings as $b)
                        @php
                            $tampil = $b->status_tampil;
                            $grup = $b->items->groupBy(fn ($i) => $i->bookCopy?->book?->judul ?? '-');
                            $judulPertama = $grup->keys()->first();
                            $jumlahPertama = $grup->first()?->count() ?? 0;
                            $semuaBarcode = $b->items->map(fn ($i) => $i->bookCopy?->kode_barcode)->filter()->join(', ');
                            $totalDenda = (float) $b->fines->sum('jumlah_denda');
                            $belumLunas = (float) $b->fines->where('status', 'belum_lunas')->sum('jumlah_denda');

                            // Perkiraan denda untuk buku yang sudah lewat jatuh tempo tapi belum dikembalikan
                            $berjalan = 0;
                            if ($b->status === 'Aktif' && $tampil === 'Terlambat') {
                                $dipinjam = $b->items->where('status', 'Dipinjam')->count();
                                $berjalan = $kalkulator->terlambat($b->batas_pengembalian, today())['jumlah'] * $dipinjam;
                            }
                        @endphp
                        <tr style="height: 64px; border-bottom: 1px solid #E2E8F0;">
                            <td style="padding: 8px 16px;">
                                <p class="font-semibold text-ink">{{ $b->member?->user?->nama_lengkap ?? '-' }}</p>
                                <p class="mt-0.5 text-[11px] text-muted">{{ $b->member?->nomor_kartu_anggota }}</p>
                            </td>
                            <td style="padding: 8px 16px;" title="{{ $semuaBarcode }}">
                                <p class="font-medium text-ink">
                                    {{ $judulPertama }}{{ $jumlahPertama > 1 ? ' ×' . $jumlahPertama : '' }}
                                    @if ($grup->count() > 1)
                                        <span class="text-muted">+{{ $grup->count() - 1 }} judul</span>
                                    @endif
                                </p>
                                <p class="mt-0.5 text-[11px] text-muted">
                                    {{ $b->items->count() }} eksemplar &bull; {{ $b->items->first()?->bookCopy?->kode_barcode }}{{ $b->items->count() > 1 ? ' dst.' : '' }}
                                </p>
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
                            </td>
                            <td style="padding: 8px 16px;">
                                @if ($belumLunas > 0)
                                    <p class="font-semibold text-red-600">{{ $rp($belumLunas) }}</p>
                                    <p class="mt-0.5 text-[11px] text-red-600">Belum lunas</p>
                                @elseif ($totalDenda > 0)
                                    <p class="font-semibold text-success">{{ $rp($totalDenda) }}</p>
                                    <p class="mt-0.5 text-[11px] text-success">Lunas</p>
                                @elseif ($berjalan > 0)
                                    <p class="font-semibold text-orange-600">&asymp; {{ $rp($berjalan) }}</p>
                                    <p class="mt-0.5 text-[11px] text-muted">Denda berjalan</p>
                                @else
                                    <span class="text-muted">-</span>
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
                            <td colspan="7" class="text-center" style="padding: 56px 16px;">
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
        const books = @json($books);
        const copies = @json($copies);
        const hariIni = @json(today()->toDateString());
        const maksLama = {{ $maksLama }};
        const awal = Object.values(@json(old('items', [['book_id' => '', 'copy_ids' => []]])));
        const bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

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
                infoKuota.textContent = `Kuota pinjam habis (${anggota.sedang} dari ${anggota.maks} buku). Anggota belum bisa meminjam lagi.`;
                infoKuota.className = 'mt-1.5 text-[11px] font-medium text-red-600';
            } else {
                infoKuota.textContent = `Sedang dipinjam ${anggota.sedang} dari ${anggota.maks} buku. Sisa kuota ${sisaKuota()} buku.`;
                infoKuota.className = 'mt-1.5 text-[11px] text-muted';
            }
        }

        // Kalau anggota diganti dan kuotanya lebih kecil, kurangi centang dari yang paling akhir
        function pangkasKuota() {
            const dicentang = [...daftar.querySelectorAll('[data-copy]:checked')];
            let lebih = dicentang.length - sisaKuota();
            while (lebih > 0) {
                dicentang.pop().checked = false;
                lebih--;
            }
        }

        cari.addEventListener('input', () => {
            cocokAnggota();
            pangkasKuota();
            perbarui();
        });

        // ---------- Baris buku ----------
        const daftar = document.getElementById('daftar-item');
        const tombolTambah = document.getElementById('tambah-item');
        const kelasInput = 'h-10 w-full rounded-xl border border-line bg-white px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20 disabled:cursor-not-allowed disabled:bg-surface disabled:text-muted';
        let nomor = 0;

        function isiEksemplar(baris, bookId, terpilih) {
            const idx = baris.dataset.idx;
            const wadah = baris.querySelector('[data-daftar]');
            const milik = copies.filter(c => String(c.book_id) === String(bookId));

            wadah.innerHTML = milik.map(c => `
                <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-line px-3 py-2 text-xs text-ink has-[:checked]:border-brand has-[:checked]:bg-soft has-[:disabled]:cursor-not-allowed has-[:disabled]:opacity-50">
                    <input type="checkbox" name="items[${idx}][copy_ids][]" value="${c.id}" data-copy
                           class="size-4 rounded border-line text-brand focus:ring-brand"
                           ${terpilih.includes(String(c.id)) ? 'checked' : ''}>
                    <span class="font-semibold">${esc(c.kode)}</span>
                </label>`).join('');

            baris.querySelector('[data-eks]').classList.toggle('hidden', milik.length === 0);
        }

        function tambahItem(nilai) {
            const i = nomor++;
            const baris = document.createElement('div');
            baris.dataset.baris = '1';
            baris.dataset.idx = i;
            baris.className = 'rounded-xl border border-line p-4';
            baris.innerHTML = `
                <div class="flex items-end gap-3">
                    <div class="flex-1">
                        <label class="block text-xs font-medium text-ink">Judul buku *</label>
                        <select name="items[${i}][book_id]" data-pilih class="mt-2 ${kelasInput}">
                            <option value="">Pilih judul buku</option>
                            ${books.map(b => `<option value="${b.id}">${esc(b.judul)} (${b.tersedia} tersedia)</option>`).join('')}
                        </select>
                    </div>
                    <button type="button" data-hapus title="Hapus buku ini"
                            class="h-10 w-10 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-red-200 bg-red-50 text-red-600 hover:bg-red-600 hover:text-white"
                            style="display:flex">
                        <svg xmlns="http://www.w3.org/2000/svg" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                    </button>
                </div>

                <div data-eks class="mt-4 hidden">
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-xs font-medium text-ink">Pilih eksemplar yang dipinjam</p>
                        <button type="button" data-semua class="cursor-pointer text-[11px] font-semibold text-brand hover:underline">Pilih semua</button>
                    </div>
                    <div data-daftar class="mt-2 grid gap-2 sm:grid-cols-2 lg:grid-cols-3"></div>
                </div>

                <p data-info class="mt-3 text-[11px] text-muted">Pilih judul buku.</p>`;
            daftar.appendChild(baris);

            baris.querySelector('[data-pilih]').value = nilai.book_id ?? '';
            isiEksemplar(baris, baris.querySelector('[data-pilih]').value, (nilai.copy_ids || []).map(String));
        }

        function perbarui() {
            const baris = [...daftar.querySelectorAll('[data-baris]')];
            const sisa = sisaKuota();
            const aktif = !!anggota && sisa > 0;
            const dipilih = baris.map(r => r.querySelector('[data-pilih]').value).filter(Boolean);
            const total = daftar.querySelectorAll('[data-copy]:checked').length;
            let judul = 0;

            catatan.classList.toggle('hidden', !!anggota);

            baris.forEach((r) => {
                const pilih = r.querySelector('[data-pilih]');
                const info = r.querySelector('[data-info]');
                const b = books.find(x => String(x.id) === pilih.value);
                const centang = r.querySelectorAll('[data-copy]:checked').length;

                // Buku tidak bisa dipilih sebelum anggota dipilih (atau kalau kuotanya habis)
                pilih.disabled = !aktif;

                // Judul yang sudah dipilih di baris lain tidak bisa dipilih lagi
                [...pilih.options].forEach((o) => {
                    o.disabled = o.value !== '' && o.value !== pilih.value && dipilih.includes(o.value);
                });

                // Kalau kuota sudah penuh, eksemplar yang belum dicentang dikunci
                r.querySelectorAll('[data-copy]').forEach((cb) => {
                    cb.disabled = !aktif || (!cb.checked && total >= sisa);
                });

                // Tombol hapus hanya muncul kalau ada lebih dari satu baris
                r.querySelector('[data-hapus]').style.display = baris.length > 1 ? 'flex' : 'none';

                if (!anggota) {
                    info.textContent = 'Pilih anggota terlebih dahulu.';
                } else if (sisa === 0) {
                    info.textContent = 'Kuota pinjam anggota sudah habis.';
                } else if (!b) {
                    info.textContent = 'Pilih judul buku.';
                } else {
                    info.textContent = `${b.tersedia} eksemplar tersedia, dipilih ${centang}.`;
                }

                if (b) judul++;
            });

            tombolTambah.disabled = !aktif || total >= sisa || baris.length >= books.length;

            const ringkas = document.getElementById('ringkasan-item');
            if (!anggota) {
                ringkas.textContent = 'Pilih anggota terlebih dahulu.';
            } else if (total > 0) {
                ringkas.textContent = `Total ${total} eksemplar dari ${judul} judul. Sisa kuota setelah ini ${Math.max(0, sisa - total)} buku.`;
            } else {
                ringkas.textContent = `Belum ada eksemplar dipilih. Maksimal ${sisa} buku.`;
            }
        }

        daftar.addEventListener('change', (e) => {
            if (e.target.matches('[data-pilih]')) {
                isiEksemplar(e.target.closest('[data-baris]'), e.target.value, []);
            }
            perbarui();
        });

        daftar.addEventListener('click', (e) => {
            const hapus = e.target.closest('[data-hapus]');
            const semua = e.target.closest('[data-semua]');

            if (hapus) {
                hapus.closest('[data-baris]').remove();
                perbarui();
            }

            if (semua) {
                let sisaLonggar = sisaKuota() - daftar.querySelectorAll('[data-copy]:checked').length;
                semua.closest('[data-baris]').querySelectorAll('[data-copy]').forEach((cb) => {
                    if (!cb.checked && sisaLonggar > 0) {
                        cb.checked = true;
                        sisaLonggar--;
                    }
                });
                perbarui();
            }
        });

        tombolTambah.addEventListener('click', () => {
            tambahItem({ book_id: '', copy_ids: [] });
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

        lama.addEventListener('input', hitungTanggal);
        lama.addEventListener('change', () => {
            // Dibiarkan kosong kalau kosong. Kalau terisi, dirapikan ke batas yang diizinkan.
            const hari = parseInt(lama.value, 10);
            if (lama.value !== '' && hari < 1) lama.value = 1;
            if (hari > maksLama) lama.value = maksLama;
            hitungTanggal();
        });

        // ---------- Inisialisasi ----------
        awal.forEach(tambahItem);
        cocokAnggota();
        pangkasKuota();
        perbarui();
        hitungTanggal();
    </script>
@endsection