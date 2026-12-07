@extends('layouts.admin')

@php
    $edit = $file->exists;
    $judulHalaman = $edit ? 'Edit file digital' : 'Form file digital';
    $dibaca = $edit ? (int) $file->readings_count : 0;
    $input =
        'mt-2 h-10 w-full rounded-xl border border-line bg-white px-3 text-sm text-ink placeholder:text-muted focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
    $label = 'block text-xs font-medium text-ink';
@endphp

@section('title', $judulHalaman)
@section('breadcrumb', $judulHalaman)

@section('content')
    <div>
        <p class="text-[10px] font-semibold uppercase tracking-wider text-brand">Admin / Manajemen Perpustakaan</p>
        <h1 class="mt-1 text-2xl font-bold text-ink">{{ $judulHalaman }}</h1>
        <p class="mt-3 text-sm text-muted">Berkas yang diunggah di sini dapat dibaca anggota secara online.</p>
    </div>

    <div class="flex flex-wrap gap-3">
        <x-button variant="secondary" :href="route('admin.file.index')">
            <x-lucide-arrow-right class="size-4 rotate-180" /> Kembali ke file digital
        </x-button>
        <x-button type="submit" form="file-form">Simpan file digital</x-button>
    </div>

    @if ($errors->any())
        <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
            Data belum bisa disimpan. Periksa kolom yang ditandai merah di bawah.
        </div>
    @endif

    <div class="grid items-start gap-6 lg:grid-cols-3">
        {{-- Kolom kiri --}}
        <div class="lg:col-span-2">
            <form id="file-form" method="POST" enctype="multipart/form-data"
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

                    <div class="mt-6 space-y-5">
                        {{-- Unggah --}}
                        <div>
                            <label class="{{ $label }}">Berkas {{ $edit ? '' : '*' }}</label>
                            <label for="file"
                                class="mt-2 flex cursor-pointer flex-col items-center rounded-xl border border-dashed border-line bg-surface px-4 py-8 text-center hover:border-brand">
                                <x-lucide-upload class="size-6 text-brand" />
                                <span id="file-nama" class="mt-3 text-sm font-medium text-ink">
                                    {{ $edit ? $file->nama_file : 'Klik untuk memilih file' }}
                                </span>
                                <span class="mt-1 text-[11px] text-muted">
                                    {{ $edit ? strtoupper($file->format) . ' • ' . $file->ukuran_label . ' • klik untuk mengganti berkas' : 'PDF atau EPUB, maksimal 50 MB' }}
                                </span>
                            </label>
                            <input id="file" type="file" name="file" accept=".pdf,.epub" class="hidden"
                                {{ $edit ? '' : 'required' }}>
                            @error('file')
                                <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="book_id" class="{{ $label }}">Buku *</label>
                            <select id="book_id" name="book_id" required class="{{ $input }}">
                                <option value="">Pilih buku</option>
                                @foreach ($books as $b)
                                    <option value="{{ $b->id }}" @selected(old('book_id', $file->book_id) == $b->id)>{{ $b->judul }}
                                    </option>
                                @endforeach
                            </select>
                            @error('book_id')
                                <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="nama_file" class="{{ $label }}">Nama file</label>
                            <input id="nama_file" type="text" name="nama_file" maxlength="150"
                                value="{{ old('nama_file', $file->nama_file) }}"
                                placeholder="Kosongkan untuk memakai nama file asli" class="{{ $input }}">
                            <p class="mt-2 text-[11px] text-muted">Nama yang tampil di daftar dan di halaman baca.</p>
                            @error('nama_file')
                                <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        @if ($edit)
                            <div class="grid gap-5 sm:grid-cols-3">
                                <div>
                                    <label class="{{ $label }}">Format</label>
                                    <input type="text" value="{{ strtoupper($file->format) }}" disabled
                                        class="{{ $input }} bg-surface text-muted">
                                </div>
                                <div>
                                    <label class="{{ $label }}">Ukuran file</label>
                                    <input type="text" value="{{ $file->ukuran_label }}" disabled
                                        class="{{ $input }} bg-surface text-muted">
                                </div>
                                <div>
                                    <label class="{{ $label }}">Lokasi berkas</label>
                                    <input type="text" value="{{ $file->lokasi_berkas ?: 'Penyimpanan lokal' }}"
                                        disabled class="{{ $input }} bg-surface text-muted">
                                </div>
                            </div>
                            <div>
                                <label class="{{ $label }}">File path</label>
                                <input type="text" value="{{ $file->file_path }}" disabled
                                    class="{{ $input }} bg-surface text-muted">
                            </div>
                        @endif
                    </div>

                    <div class="mt-6 flex gap-3">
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
                            <dt class="text-muted">Format</dt>
                            <dd><x-badge variant="info" class="uppercase">{{ $file->format }}</x-badge></dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-muted">Sesi baca</dt>
                            <dd class="font-semibold text-ink">{{ $dibaca }}</dd>
                        </div>
                        @if ($file->created_at)
                            <div class="flex justify-between">
                                <dt class="text-muted">Diunggah</dt>
                                <dd class="font-medium text-ink">{{ $file->created_at->isoFormat('D MMM YYYY') }}</dd>
                            </div>
                        @endif
                    @endif
                </dl>

                <div class="mt-5 flex gap-3 rounded-xl bg-surface p-4 text-[11px] leading-snug text-muted">
                    <x-lucide-info class="size-5 shrink-0 text-brand" />
                    <p>Format, ukuran, dan lokasi berkas dibaca otomatis dari file yang diunggah. File path menunjuk lokasi
                        berkas di penyimpanan, bukan judul buku.</p>
                </div>
                <div>
                    <label for="daftar_isi" class="{{ $label }}">Daftar isi</label>
                    <textarea id="daftar_isi" name="daftar_isi" rows="6"
                        placeholder="Pendahuluan | 1&#10;Mengenal algoritma | 32&#10;Variabel dan tipe data | 58"
                        class="mt-2 w-full rounded-xl border border-line bg-white px-3 py-2 font-mono text-xs text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20">{{ old('daftar_isi', $edit ? $file->chapters->map(fn($c) => $c->judul . ' | ' . $c->halaman)->join("\n") : '') }}</textarea>
                    <p class="mt-2 text-[11px] text-muted">Satu bab per baris: <span class="font-semibold">Judul | nomor
                            halaman</span>. Kosongkan untuk memakai daftar isi bawaan berkas.</p>
                    @error('daftar_isi')
                        <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                @if ($edit)
                    <a href="{{ asset('storage/' . $file->file_path) }}" target="_blank"
                        class="mt-4 inline-flex items-center gap-2 text-xs font-semibold text-brand hover:underline">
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
                        onsubmit="return confirm('Hapus file &quot;{{ addslashes($file->nama_file) }}&quot;? Riwayat baca anggota pada file ini ikut terhapus.')">
                        @csrf @method('DELETE')
                        <input type="hidden" name="paksa" value="1">
                        <x-button type="submit" variant="danger">Hapus file digital</x-button>
                    </form>
                </section>
            @endif
        </div>
    </div>

    <script>
        document.getElementById('file').addEventListener('change', function() {
            const f = this.files[0];
            if (!f) return;
            document.getElementById('file-nama').textContent = f.name;
            const nama = document.getElementById('nama_file');
            if (!nama.value) nama.placeholder = f.name;
        });
    </script>
@endsection
