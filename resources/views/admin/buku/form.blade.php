@extends('layouts.panel')

@php
    $edit = $book->exists;
    $judulHalaman = $edit ? 'Edit buku' : 'Form buku';
    $input =
        'mt-1.5 h-10 w-full rounded-xl border border-line bg-white px-3 text-sm text-ink placeholder:text-muted focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
    $label = 'block text-xs font-medium text-ink';

    $kategoriTerpilih = collect(old('kategori', $book->categories?->pluck('id')->all() ?? []))
        ->map(fn($v) => (int) $v)
        ->all();
    $penulisTerpilih = collect(old('penulis', $book->authors?->pluck('id')->all() ?? []))
        ->map(fn($v) => (int) $v)
        ->all();
    $coverUrl = $book->cover ? asset('storage/covers/' . $book->cover) : null;
@endphp

@section('title', $judulHalaman)
@section('breadcrumb', $judulHalaman)

@section('content')
    <div>
        <p class="text-[10px] font-semibold uppercase tracking-wider text-brand">Admin / Manajemen Perpustakaan</p>
        <h1 class="mt-1 text-2xl font-bold text-ink">{{ $judulHalaman }}</h1>
        <p class="mt-1 text-sm text-muted">Lengkapi metadata koleksi. Stok dihitung dari data eksemplar.</p>
    </div>

    <form method="POST" enctype="multipart/form-data" novalidate
        action="{{ $edit ? route('admin.buku.update', $book) : route('admin.buku.store') }}">
        @csrf
        @if ($edit)
            @method('PUT')
        @endif

        <div class="flex flex-wrap gap-3">
            <x-button variant="secondary" :href="route('admin.buku.index')">
                <x-lucide-arrow-right class="size-4 rotate-180" /> Kembali ke data buku
            </x-button>
        </div>

        @if ($errors->any())
            <div class="mt-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
                Data belum bisa disimpan. Periksa kolom yang ditandai merah di bawah.
            </div>
        @endif

        <div class="mt-6 grid items-start gap-6 lg:grid-cols-3">
            {{-- Kolom kiri --}}
            <div class="space-y-6 lg:col-span-2">
                <section class="rounded-xl border border-line bg-white p-5">
                    <h2 class="text-sm font-semibold text-ink">Identitas buku</h2>
                    <p class="mt-1 text-[11px] text-muted">Field bertanda * wajib diisi.</p>

                    <div class="mt-4 space-y-4">
                        <div>
                            <label class="{{ $label }}">Judul buku *</label>
                            <input type="text" name="judul" value="{{ old('judul', $book->judul) }}"
                                class="{{ $input }}" required>
                            @error('judul')
                                <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="isbn" class="{{ $label }}">ISBN</label>
                            <input id="isbn" type="text" name="isbn" value="{{ old('isbn', $book->isbn) }}"
                                inputmode="numeric" maxlength="20" autocomplete="off"
                                placeholder="Contoh: 978-602-452-698-6"
                                oninput="this.value = this.value.replace(/[^0-9-]/g, '')" class="{{ $input }}">
                            <p class="mt-1 text-[11px] text-muted">Opsional. Hanya angka dan tanda hubung (-), 10 atau 13
                                angka.</p>
                            @error('isbn')
                                <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="{{ $label }}">Deskripsi</label>
                            <textarea name="deskripsi" rows="4"
                                class="mt-1.5 w-full rounded-xl border border-line bg-white px-3 py-2 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20">{{ old('deskripsi', $book->deskripsi) }}</textarea>
                            @error('deskripsi')
                                <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="{{ $label }}">Tahun terbit</label>
                                <input type="number" name="tahun_terbit"
                                    value="{{ old('tahun_terbit', $book->tahun_terbit) }}" class="{{ $input }}"
                                    required>
                                @error('tahun_terbit')
                                    <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="{{ $label }}">Edisi</label>
                                <input type="text" name="edisi" value="{{ old('edisi', $book->edisi) }}"
                                    placeholder="Edisi Pertama" class="{{ $input }}">
                                @error('edisi')
                                    <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="{{ $label }}">Bahasa *</label>
                                <input type="text" name="bahasa" value="{{ old('bahasa', $book->bahasa) }}"
                                    placeholder="Indonesia" class="{{ $input }}" required>
                                @error('bahasa')
                                    <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="{{ $label }}">Jumlah halaman</label>
                                <input type="number" name="jumlah_halaman" min="1"
                                    value="{{ old('jumlah_halaman', $book->jumlah_halaman) }}" class="{{ $input }}"
                                    required>
                                @error('jumlah_halaman')
                                    <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                        <div>
                            <label class="{{ $label }}">Harga buku (Rp) *</label>
                            <input type="number" name="harga" min="0" step="1000"
                                value="{{ old('harga', $book->harga) }}" class="{{ $input }}" required>
                            <p class="mt-1 text-[11px] text-muted">Dasar denda buku rusak atau hilang.</p>
                            @error('harga')
                                <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </section>

                <section class="rounded-xl border border-line bg-white p-5">
                    <h2 class="text-sm font-semibold text-ink">Ringkasan stok</h2>
                    <p class="mt-3 text-xs font-medium text-brand">
                        Total stok {{ $book->total_stok ?? 0 }} &bull; Stok tersedia {{ $book->stok_tersedia ?? 0 }}
                    </p>
                    <p class="mt-2 text-[11px] text-muted">Hanya baca. Perubahan stok dikelola melalui halaman Eksemplar.
                    </p>
                </section>

                {{-- Tombol bawah (desktop): tepat di bawah kartu kolom kiri --}}
                <div class="hidden gap-3 lg:flex">
                    <x-button type="submit">Simpan buku</x-button>
                    <x-button variant="secondary" :href="route('admin.buku.index')">Batal</x-button>
                </div>
            </div>

            {{-- Kolom kanan --}}
            <div class="space-y-6">
                <section class="rounded-xl border border-line bg-white p-5">
                    <h2 class="text-sm font-semibold text-ink">Cover buku</h2>

                    <div
                        class="relative mx-auto mt-4 flex aspect-[3/4] w-40 items-center justify-center overflow-hidden rounded-xl bg-soft text-brand">
                        <x-lucide-book-open class="size-8" />
                        <img id="cover-preview" src="{{ $coverUrl }}" alt="Preview cover"
                            onerror="this.classList.add('hidden')"
                            class="absolute inset-0 size-full object-cover {{ $coverUrl ? '' : 'hidden' }}">
                    </div>

                    <div class="mt-4 text-center">
                        <label for="cover"
                            class="inline-flex h-9 cursor-pointer items-center rounded-xl border border-line bg-white px-4 text-xs font-semibold text-ink hover:bg-surface">
                            {{ $coverUrl ? 'Ganti cover' : 'Pilih cover' }}
                        </label>
                        <input id="cover" type="file" name="cover" accept="image/png,image/jpeg" class="hidden">
                        <p id="cover-nama" class="mt-2 truncate text-[11px] text-muted"></p>
                        <p class="mt-1 text-[11px] text-muted">JPG atau PNG, maksimal 2 MB.</p>
                        @error('cover')
                            <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </section>

                <section class="rounded-xl border border-line bg-white p-5">
                    <h2 class="text-sm font-semibold text-ink">Klasifikasi</h2>

                    <div class="mt-4 space-y-4">
                        <div>
                            <label class="{{ $label }}">Penerbit <span
                                    class="font-normal text-muted">(opsional)</span></label>
                            <select name="publisher_id" class="{{ $input }}">
                                <option value="">Tanpa penerbit</option>
                                @foreach ($publishers as $p)
                                    <option value="{{ $p->id }}" @selected(old('publisher_id', $book->publisher_id) == $p->id)>
                                        {{ $p->nama_penerbit }}</option>
                                @endforeach
                            </select>
                            @error('publisher_id')
                                <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="{{ $label }}">Kategori *</label>
                            <div class="mt-1.5 max-h-40 space-y-1 overflow-y-auto rounded-xl border border-line p-2">
                                @foreach ($categories as $c)
                                    <label
                                        class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-1.5 text-sm hover:bg-surface">
                                        <input type="checkbox" name="kategori[]" value="{{ $c->id }}"
                                            class="size-4 rounded border-line text-brand focus:ring-brand"
                                            @checked(in_array($c->id, $kategoriTerpilih))>
                                        {{ $c->nama_kategori }}
                                    </label>
                                @endforeach
                            </div>
                            <p class="mt-1 text-[11px] text-muted">Dapat memilih lebih dari satu kategori.</p>
                            @error('kategori')
                                <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="{{ $label }}">Penulis <span
                                    class="font-normal text-muted">(opsional)</span></label></label>

                            <div class="mt-1.5 max-h-40 space-y-1 overflow-y-auto rounded-xl border border-line p-2">
                                @forelse ($authors as $a)
                                    <label
                                        class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-1.5 text-sm hover:bg-surface">
                                        <input type="checkbox" name="penulis[]" value="{{ $a->id }}"
                                            class="size-4 rounded border-line text-brand focus:ring-brand"
                                            @checked(in_array($a->id, $penulisTerpilih))>

                                        <span class="text-sm text-ink">{{ $a->nama_penulis }}</span>

                                        @if ($a->biografi)
                                            <span class="block text-[11px] text-muted">
                                                {{ \Illuminate\Support\Str::limit($a->biografi, 45) }}
                                            </span>
                                        @endif
                                    </label>
                                @empty
                                    <p class="px-2 py-1.5 text-xs text-muted">
                                        Belum ada data penulis.
                                    </p>
                                @endforelse
                            </div>

                            <p class="mt-1 text-[11px] text-muted">
                                Pilih minimal satu penulis.
                            </p>

                            @error('penulis')
                                <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
                            @enderror

                            @error('penulis.*')
                                <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </section>
            </div>
        </div>

        {{-- Tombol bawah (tablet & mobile): di akhir halaman --}}
        <div class="mt-6 flex gap-3 lg:hidden">
            <x-button type="submit">Simpan buku</x-button>
            <x-button variant="secondary" :href="route('admin.buku.index')">Batal</x-button>
        </div>
    </form>

    <script>
        document.getElementById('cover').addEventListener('change', function() {
            const file = this.files[0];
            if (!file) return;
            const img = document.getElementById('cover-preview');
            img.src = URL.createObjectURL(file);
            img.classList.remove('hidden');
            document.getElementById('cover-nama').textContent = file.name;
        });
    </script>
@endsection
