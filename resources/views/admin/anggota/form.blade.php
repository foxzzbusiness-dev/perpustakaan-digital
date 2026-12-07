@extends('layouts.admin')

@php
    $edit = $member->exists;
    $judulHalaman = $edit ? 'Edit anggota' : 'Form anggota';
    $input = 'mt-2 h-10 w-full rounded-xl border border-line bg-white px-3 text-sm text-ink placeholder:text-muted focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
    $label = 'block text-xs font-medium text-ink';
    $akunBaru = ! $edit && ! old('user_id');
    $statusAkun = old('status', $member->user?->status ?? 'active');
    $pinjamAktif = $pinjamAktif ?? 0;
@endphp

@section('title', $judulHalaman)
@section('breadcrumb', $judulHalaman)

@section('content')
    <div>
        <p class="text-[10px] font-semibold uppercase tracking-wider text-brand">Admin / Manajemen Perpustakaan</p>
        <h1 class="mt-1 text-2xl font-bold text-ink">{{ $judulHalaman }}</h1>
        <p class="mt-3 text-sm text-muted">Profil anggota terhubung dengan satu akun pengguna.</p>
    </div>

    <div class="flex flex-wrap gap-3">
        <x-button variant="secondary" :href="route('admin.anggota.index')">
            <x-lucide-arrow-right class="size-4 rotate-180" /> Kembali ke data anggota
        </x-button>
        <x-button type="submit" form="anggota-form">Simpan anggota</x-button>
    </div>

    @if ($errors->any())
        <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
            Data belum bisa disimpan. Periksa kolom yang ditandai merah di bawah.
        </div>
    @endif

    <div class="grid items-start gap-6 lg:grid-cols-3">
        {{-- Kolom kiri --}}
        <div class="lg:col-span-2">
            <form id="anggota-form" method="POST"
                  action="{{ $edit ? route('admin.anggota.update', $member) : route('admin.anggota.store') }}">
                @csrf
                @if ($edit) @method('PUT') @endif

                <section class="rounded-xl border border-line bg-white p-6">
                    <div class="flex items-center gap-3">
                        <span class="flex size-10 items-center justify-center rounded-xl bg-soft text-brand">
                            <x-lucide-circle-user-round class="size-5" />
                        </span>
                        <div>
                            <h2 class="text-sm font-semibold text-ink">Akun pengguna</h2>
                            <p class="mt-0.5 text-[11px] text-muted">Field bertanda * wajib diisi.</p>
                        </div>
                    </div>

                    <div class="mt-6 space-y-5">
                        {{-- Pilih akun (hanya saat tambah) --}}
                        @if (! $edit)
                            <div>
                                <label for="user_id" class="{{ $label }}">Akun pengguna *</label>
                                <select id="user_id" name="user_id" class="{{ $input }}">
                                    <option value="">+ Buat akun baru</option>
                                    @foreach ($users as $u)
                                        <option value="{{ $u->id }}" @selected(old('user_id') == $u->id)>{{ $u->nama_lengkap }} ({{ $u->email }})</option>
                                    @endforeach
                                </select>
                                <p class="mt-2 text-[11px] text-muted">Pilih akun anggota yang belum punya profil, atau buat akun baru.</p>
                                @error('user_id') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                            </div>
                        @endif

                        {{-- Data akun: tampil saat edit atau saat buat akun baru --}}
                        <div id="blok-akun" class="space-y-5 {{ $edit || $akunBaru ? '' : 'hidden' }}">
                            <div>
                                <label for="nama_lengkap" class="{{ $label }}">Nama lengkap *</label>
                                <input id="nama_lengkap" type="text" name="nama_lengkap" maxlength="150"
                                       value="{{ old('nama_lengkap', $member->user?->nama_lengkap) }}" class="{{ $input }}">
                                <p class="mt-2 text-[11px] text-muted">Tersimpan di tabel pengguna.</p>
                                @error('nama_lengkap') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="email" class="{{ $label }}">Email *</label>
                                <input id="email" type="email" name="email" maxlength="150"
                                       value="{{ old('email', $member->user?->email) }}" class="{{ $input }}">
                                @error('email') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                            </div>

                            @if (! $edit)
                                <div id="blok-password">
                                    <label for="password" class="{{ $label }}">Password akun baru *</label>
                                    <input id="password" type="password" name="password" autocomplete="new-password"
                                           class="{{ $input }}">
                                    <p class="mt-2 text-[11px] text-muted">Minimal 8 karakter.</p>
                                    @error('password') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                                </div>
                            @endif
                        </div>

                        {{-- Data profil --}}
                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label for="nomor_kartu_anggota" class="{{ $label }}">Nomor kartu anggota *</label>
                                <input id="nomor_kartu_anggota" type="text" name="nomor_kartu_anggota" required maxlength="30"
                                       value="{{ old('nomor_kartu_anggota', $member->nomor_kartu_anggota ?? $saranKartu) }}"
                                       class="{{ $input }}">
                                @error('nomor_kartu_anggota') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="no_telepon" class="{{ $label }}">Nomor telepon</label>
                                <input id="no_telepon" type="text" name="no_telepon" maxlength="20"
                                       value="{{ old('no_telepon', $member->no_telepon) }}" placeholder="0812 3456 7890"
                                       class="{{ $input }}">
                                @error('no_telepon') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div>
                            <label for="alamat" class="{{ $label }}">Alamat</label>
                            <textarea id="alamat" name="alamat" rows="3" maxlength="500"
                                      class="mt-2 w-full rounded-xl border border-line bg-white px-3 py-2 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20">{{ old('alamat', $member->alamat) }}</textarea>
                            @error('alamat') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid gap-5 sm:grid-cols-3">
                            <div>
                                <label for="maksimal_peminjaman" class="{{ $label }}">Maksimal peminjaman *</label>
                                <input id="maksimal_peminjaman" type="number" name="maksimal_peminjaman" min="1" max="20" required
                                       value="{{ old('maksimal_peminjaman', $member->maksimal_peminjaman ?? 5) }}"
                                       class="{{ $input }}">
                                @error('maksimal_peminjaman') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="{{ $label }}">Role</label>
                                <input type="text" value="Anggota" disabled class="{{ $input }} bg-surface text-muted">
                                <p class="mt-2 text-[11px] text-muted">Dikelola di Data Pengguna.</p>
                            </div>
                            <div id="blok-status" class="{{ $edit || $akunBaru ? '' : 'hidden' }}">
                                <label for="status" class="{{ $label }}">Status akun *</label>
                                <select id="status" name="status" class="{{ $input }}">
                                    <option value="active" @selected($statusAkun === 'active')>Aktif</option>
                                    <option value="inactive" @selected($statusAkun === 'inactive')>Nonaktif</option>
                                </select>
                                @error('status') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 flex gap-3">
                        <x-button type="submit">Simpan anggota</x-button>
                        <x-button variant="secondary" :href="route('admin.anggota.index')">Batal</x-button>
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
                            <dt class="text-muted">Status akun</dt>
                            <dd>
                                <x-badge :variant="$member->user?->status === 'active' ? 'success' : 'neutral'">
                                    {{ $member->user?->status === 'active' ? 'Aktif' : 'Nonaktif' }}
                                </x-badge>
                            </dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-muted">Total peminjaman</dt>
                            <dd class="font-semibold text-ink">{{ $member->borrowings_count }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-muted">Sedang dipinjam</dt>
                            <dd class="font-semibold text-ink">{{ $pinjamAktif }}</dd>
                        </div>
                        @if ($member->created_at)
                            <div class="flex justify-between">
                                <dt class="text-muted">Terdaftar</dt>
                                <dd class="font-medium text-ink">{{ $member->created_at->isoFormat('D MMM YYYY') }}</dd>
                            </div>
                        @endif
                    @endif
                </dl>

                <div class="mt-5 flex gap-3 rounded-xl bg-surface p-4 text-[11px] leading-snug text-muted">
                    <x-lucide-info class="size-5 shrink-0 text-brand" />
                    <p>Nama, email, role, dan status berasal dari data pengguna. Arsip profil hanya menyembunyikan profil anggota, akunnya tidak dihapus.</p>
                </div>
            </section>

            @if ($edit)
                <section class="rounded-xl border border-line bg-white p-6">
                    <h2 class="text-sm font-semibold text-ink">Arsipkan anggota</h2>

                    <div class="mt-4 flex gap-3 rounded-xl bg-surface p-4 text-[11px] leading-snug text-muted">
                        <x-lucide-info class="size-5 shrink-0 text-brand" />
                        <p>
                            Anggota yang diarsipkan bisa dipulihkan dari filter Diarsipkan.
                            @if ($pinjamAktif > 0)
                                <span class="font-medium text-ink">Masih ada {{ $pinjamAktif }} peminjaman aktif, jadi belum bisa diarsipkan.</span>
                            @endif
                        </p>
                    </div>

                    <form method="POST" action="{{ route('admin.anggota.destroy', $member) }}" class="mt-4"
                          onsubmit="return confirm('Arsipkan anggota ini?')">
                        @csrf @method('DELETE')
                        <x-button type="submit" variant="danger" :disabled="$pinjamAktif > 0">Arsipkan anggota</x-button>
                    </form>
                </section>
            @endif
        </div>
    </div>

    @if (! $edit)
        <script>
            const pilih = document.getElementById('user_id');
            const blokAkun = document.getElementById('blok-akun');
            const blokStatus = document.getElementById('blok-status');

            function atur() {
                const baru = pilih.value === '';
                blokAkun.classList.toggle('hidden', ! baru);
                blokStatus.classList.toggle('hidden', ! baru);
                ['nama_lengkap', 'email', 'password'].forEach(id => {
                    document.getElementById(id).required = baru;
                });
            }
            pilih.addEventListener('change', atur);
            atur();
        </script>
    @endif
@endsection