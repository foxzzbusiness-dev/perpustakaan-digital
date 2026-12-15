@extends('layouts.panel')

@php
    $edit = $file->exists;
    $judulHalaman = $edit ? 'Edit file digital' : 'Form file digital';
    $dibaca = $edit ? (int) $file->readings_count : 0;
    $sumber = old('sumber', $file->sumber ?: 'upload');
    $input = 'mt-2 h-10 w-full rounded-xl border bg-white px-3 text-sm text-ink placeholder:text-muted focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
    $label = 'block text-xs font-medium text-ink';
    $border = fn ($f) => $errors->has($f) ? 'border-red-400' : 'border-line';
@endphp

@section('title', $judulHalaman)
@section('breadcrumb', $judulHalaman)

@section('content')
    <div>
        <p class="text-[10px] font-semibold uppercase tracking-wider text-brand">Admin / Manajemen Perpustakaan</p>
        <h1 class="mt-1 text-2xl font-bold text-ink">{{ $judulHalaman }}</h1>
        <p class="mt-3 text-sm text-muted">Berkas dapat diunggah (maksimal 50 MB) atau ditambahkan lewat tautan untuk file yang lebih besar.</p>
    </div>

    <div class="flex flex-wrap gap-3">
        <x-button variant="secondary" :href="route('admin.file.index')">
            <x-lucide-arrow-right class="size-4 rotate-180" /> Kembali ke file digital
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
            <form id="file-form" method="POST" enctype="multipart/form-data" novalidate
                action="{{ $edit ? route('admin.file.update', $file) : route('admin.file.store') }}">
                @csrf
                @if ($edit)
                    @method('PUT')
                @endif

                <section class="rounded-xl border border-line bg-white p-6">
                    <div class="flex items-center gap-3">
                        <span class="flex size-10 items-center justify-center rounded-xl bg-soft text-brand">
                            <x-lucide-file-text class="size-5" />
                        </span>
                        <div>
                            <h2 class="text-sm font-semibold text-ink">Informasi file</h2>
                            <p class="mt-0.5 text-[11px] text-muted">Field bertanda * wajib diisi.</p>
                        </div>
                    </div>

                    <div class="mt-6 space-y-6">
                        {{-- Pilihan cara menambahkan --}}
                        <div>
                            <p class="{{ $label }}">Cara menambahkan file *</p>
                            <div class="mt-2 grid gap-3 sm:grid-cols-2">
                                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-line p-4 hover:bg-surface">
                                    <input type="radio" name="sumber" value="upload" @checked($sumber === 'upload')
                                        class="mt-0.5 size-4 text-brand focus:ring-brand">
                                    <span>
                                        <span class="block text-sm font-medium text-ink">Unggah file</span>
                                        <span class="mt-0.5 block text-[11px] text-muted">PDF atau EPUB, maksimal 50 MB. Bisa dibaca penuh di dalam aplikasi.</span>
                                    </span>
                                </label>
                                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-line p-4 hover:bg-surface">
                                    <input type="radio" name="sumber" value="link" @checked($sumber === 'link')
                                        class="mt-0.5 size-4 text-brand focus:ring-brand">
                                    <span>
                                        <span class="block text-sm font-medium text-ink">Tautan</span>
                                        <span class="mt-0.5 block text-[11px] text-muted">Untuk file lebih dari 50 MB, misalnya Google Drive.</span>
                                    </span>
                                </label>
                            </div>
                            @error('sumber') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                        </div>

                        {{-- Blok unggah --}}
                        <div id="blok-upload" class="{{ $sumber === 'upload' ? '' : 'hidden' }}">
                            <p class="{{ $label }}">Berkas *</p>
                            <label for="file"
                                class="mt-2 flex cursor-pointer flex-col items-center rounded-xl border border-dashed bg-surface px-4 py-8 text-center hover:border-brand {{ $border('file') }}">
                                <x-lucide-upload class="size-6 text-brand" />
                                <span id="file-nama" class="mt-3 text-sm font-medium text-ink">
                                    {{ $edit && $file->sumber === 'upload' ? $file->nama_file : 'Klik untuk memilih file' }}
                                </span>
                                <span class="mt-1 text-[11px] text-muted">
                                    {{ $edit && $file->sumber === 'upload' ? strtoupper($file->format) . ' • ' . $file->ukuran_label . ' • klik untuk mengganti berkas' : 'PDF atau EPUB, maksimal 50 MB' }}
                                </span>
                            </label>
                            <input id="file" type="file" name="file" accept=".pdf,.epub" class="hidden">
                            @error('file') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                        </div>

                        {{-- Blok tautan --}}
                        <div id="blok-link" class="space-y-5 {{ $sumber === 'link' ? '' : 'hidden' }}">
                            <div>
                                <label for="url_eksternal" class="{{ $label }}">Tautan file *</label>
                                <input id="url_eksternal" type="url" name="url_eksternal"
                                    value="{{ old('url_eksternal', $file->url_eksternal) }}"
                                    placeholder="https://drive.google.com/file/d/..."
                                    class="{{ $input }} {{ $border('url_eksternal') }}">
                                <p class="mt-2 text-[11px] text-muted">
                                    Atur akses tautan menjadi "Siapa saja yang memiliki link" agar anggota bisa membukanya.
                                </p>
                                @error('url_eksternal') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="format" class="{{ $label }}">Format file *</label>
                                <select id="format" name="format" class="{{ $input }} {{ $border('format') }}">
                                    <option value="">Pilih format</option>
                                    <option value="pdf" @selected(old('format', $file->format) === 'pdf')>PDF</option>
                                    <option value="epub" @selected(old('format', $file->format) === 'epub')>EPUB</option>
                                </select>
                                @error('format') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                            </div>

                            <div class="flex gap-3 rounded-xl bg-surface p-4 text-[11px] leading-snug text-muted">
                                <x-lucide-info class="size-5 shrink-0 text-brand" />
                                <p>
                                    File dari tautan Google Drive tampil sebagai pratinjau Drive. Progres halaman baca dan
                                    daftar isi otomatis hanya tersedia untuk file yang diunggah.
                                </p>
                            </div>
                        </div>

                        <div>
                            <label for="book_id" class="{{ $label }}">Buku *</label>
                            <select id="book_id" name="book_id" class="{{ $input }} {{ $border('book_id') }}">
                                <option value="">Pilih buku</option>
                                @foreach ($books as $b)
                                    <option value="{{ $b->id }}" @selected(old('book_id', $file->book_id) == $b->id)>{{ $b->judul }}</option>
                                @endforeach
                            </select>
                            @error('book_id') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="nama_file" class="{{ $label }}">Nama file</label>
                            <input id="nama_file" type="text" name="nama_file" maxlength="150"
                                value="{{ old('nama_file', $file->nama_file) }}"
                                placeholder="Kosongkan untuk memakai nama file asli atau judul buku"
                                class="{{ $input }} {{ $border('nama_file') }}">
                            <p class="mt-2 text-[11px] text-muted">Nama yang tampil di daftar dan di halaman baca.</p>
                            @error('nama_file') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="daftar_isi" class="{{ $label }}">Daftar isi</label>
                            <textarea id="daftar_isi" name="daftar_isi" rows="6"
                                placeholder="Pendahuluan | 1&#10;Mengenal algoritma | 32&#10;Variabel dan tipe data | 58"
                                class="mt-2 w-full rounded-xl border bg-white px-3 py-2 font-mono text-xs text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20 {{ $border('daftar_isi') }}">{{ old('daftar_isi', $edit ? $file->chapters->map(fn($c) => $c->judul . ' | ' . $c->halaman)->join("\n") : '') }}</textarea>
                            <p class="mt-2 text-[11px] text-muted">
                                Satu bab per baris: <span class="font-semibold">Judul | nomor halaman</span>.
                                Kosongkan untuk memakai daftar isi bawaan berkas.
                            </p>
                            @error('daftar_isi') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                        </div>

                        @if ($edit)
                            <div class="grid gap-5 sm:grid-cols-3">
                                <div>
                                    <label class="{{ $label }}">Format</label>
                                    <input type="text" value="{{ strtoupper($file->format) }}" disabled
                                        class="{{ $input }} border-line bg-surface text-muted">
                                </div>
                                <div>
                                    <label class="{{ $label }}">Ukuran file</label>
                                    <input type="text" value="{{ $file->sumber === 'link' ? '-' : $file->ukuran_label }}" disabled
                                        class="{{ $input }} border-line bg-surface text-muted">
                                </div>
                                <div>
                                    <label class="{{ $label }}">Lokasi berkas</label>
                                    <input type="text" value="{{ $file->lokasi_berkas ?: 'Penyimpanan lokal' }}" disabled
                                        class="{{ $input }} border-line bg-surface text-muted">
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="mt-8 flex gap-3">
                        <x-button type="submit">Simpan file digital</x-button>
                        <x-button variant="secondary" :href="route('admin.file.index')">Batal</x-button>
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
                            <dt class="text-muted">Sumber</dt>
                            <dd class="font-semibold text-ink">{{ $file->sumber === 'link' ? 'Tautan' : 'Unggah' }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-muted">Format</dt>
                            <dd><x-badge variant="info" class="uppercase">{{ $file->format }}</x-badge></dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-muted">Sesi baca</dt>
                            <dd class="font-semibold text-ink">{{ $dibaca }}</dd>
                        </div>
                        @if ($file->created_at)
                            <div class="flex justify-between">
                                <dt class="text-muted">Ditambahkan</dt>
                                <dd class="font-medium text-ink">{{ $file->created_at->isoFormat('D MMM YYYY') }}</dd>
                            </div>
                        @endif
                    @endif
                </dl>

                <div class="mt-5 flex gap-3 rounded-xl bg-surface p-4 text-[11px] leading-snug text-muted">
                    <x-lucide-info class="size-5 shrink-0 text-brand" />
                    <p>Untuk file yang diunggah, format, ukuran, dan lokasi dibaca otomatis dari berkas. Untuk tautan, format dipilih manual.</p>
                </div>

                @if ($edit)
                    <a href="{{ $file->url_buka }}" target="_blank" rel="noopener"
                        class="mt-4 inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-brand hover:underline">
                        <x-lucide-eye class="size-4" /> Lihat berkas saat ini
                    </a>
                @endif
            </section>

            @if ($edit)
                <section class="rounded-xl border border-line bg-white p-6">
                    <h2 class="text-sm font-semibold text-ink">Hapus file digital</h2>

                    <div class="mt-4 flex gap-3 rounded-xl bg-surface p-4 text-[11px] leading-snug text-muted">
                        <x-lucide-info class="size-5 shrink-0 text-brand" />
                        <p>
                            Menghapus file juga menghapus seluruh riwayat baca anggota pada file ini.
                            @if ($dibaca > 0)
                                <span class="font-medium text-ink">File ini punya {{ $dibaca }} sesi baca.</span>
                            @endif
                        </p>
                    </div>

                    <form method="POST" action="{{ route('admin.file.destroy', $file) }}" class="mt-4"
                        data-konfirmasi
                        data-judul="Hapus file digital ini?"
                        data-pesan="“{{ $file->nama_file }}” akan dihapus permanen, termasuk riwayat baca anggota pada file ini."
                        data-tombol="Ya, hapus">
                        @csrf @method('DELETE')
                        <input type="hidden" name="paksa" value="1">
                        <x-button type="submit" variant="danger">Hapus file digital</x-button>
                    </form>
                </section>
            @endif
        </div>
    </div>

    <script>
        const radios = document.querySelectorAll('input[name="sumber"]');
        const blokUpload = document.getElementById('blok-upload');
        const blokLink = document.getElementById('blok-link');

        function atur() {
            const link = document.querySelector('input[name="sumber"]:checked')?.value === 'link';
            blokUpload.classList.toggle('hidden', link);
            blokLink.classList.toggle('hidden', !link);
        }
        radios.forEach((r) => r.addEventListener('change', atur));
        atur();

        document.getElementById('file').addEventListener('change', function() {
            const f = this.files[0];
            if (!f) return;

            document.getElementById('file-nama').textContent = f.name;

            const nama = document.getElementById('nama_file');
            if (!nama.value) nama.placeholder = f.name;

            // Peringatan dini kalau melebihi 50 MB, sebelum dikirim ke server
            if (f.size > 50 * 1024 * 1024) {
                alert('Ukuran file melebihi 50 MB. Gunakan opsi "Tautan" untuk file yang lebih besar.');
                this.value = '';
                document.getElementById('file-nama').textContent = 'Klik untuk memilih file';
            }
        });
    </script>
@endsection