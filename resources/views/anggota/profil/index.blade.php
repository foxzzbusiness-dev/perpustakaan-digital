@extends('layouts.anggota')

@section('title', 'Profil Saya')

@php
    $input = 'h-11 w-full rounded-xl border bg-white pl-10 pr-4 text-xs text-ink placeholder:text-muted focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
    $inputPlain = 'h-11 w-full rounded-xl border bg-white px-4 text-xs text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
    $label = 'block text-[11px] font-medium text-ink';
    $aktif = $user->status === 'active';
@endphp

@section('content')
    <div>
        <h1 class="text-2xl font-bold text-ink">Profil saya</h1>
        <p class="mt-2 text-sm text-muted">Kelola informasi pribadi dan lihat detail keanggotaan perpustakaan.</p>
    </div>

    <div class="grid items-start gap-6 lg:grid-cols-[260px_1fr]">
        {{-- Kolom kiri --}}
        <div class="space-y-4">
            <div class="rounded-xl bg-navy p-5 text-white">
                <x-lucide-book-open class="size-6" />
                <p class="mt-5 text-[9px] font-semibold uppercase tracking-widest text-white/60">Pustaka Digital</p>
                <p class="mt-1 text-lg font-bold leading-tight">{{ $user->nama_lengkap }}</p>
                <p class="mt-3 text-xs text-white/80">{{ $member->nomor_kartu_anggota }}</p>
                <div class="mt-3 flex items-center gap-2">
                    <span class="rounded-full px-2.5 py-0.5 text-[10px] font-semibold {{ $aktif ? 'bg-green-100 text-success' : 'bg-white/20 text-white' }}">
                        {{ $aktif ? 'Aktif' : 'Nonaktif' }}
                    </span>
                    <span class="text-[10px] text-white/70">Anggota</span>
                </div>
            </div>

            <div class="divide-y divide-line rounded-xl border border-line bg-white px-5">
                <div class="py-3">
                    <p class="text-[10px] text-muted">Maksimal peminjaman</p>
                    <p class="mt-1 text-xs font-semibold text-ink">{{ $member->maksimal_peminjaman }} buku</p>
                </div>
                <div class="py-3">
                    <p class="text-[10px] text-muted">Role akun</p>
                    <p class="mt-1 text-xs font-semibold text-ink">{{ ucfirst($user->role?->nama_role ?? 'anggota') }}</p>
                </div>
                <div class="py-3">
                    <p class="text-[10px] text-muted">Status akun</p>
                    <p class="mt-1 text-xs font-semibold text-ink">{{ $aktif ? 'Aktif' : 'Nonaktif' }}</p>
                </div>
                <div class="py-3">
                    <p class="text-[10px] text-muted">Anggota sejak</p>
                    <p class="mt-1 text-xs font-semibold text-ink">{{ $member->created_at?->isoFormat('D MMMM YYYY') ?? '-' }}</p>
                </div>
            </div>
        </div>

        {{-- Kolom kanan --}}
        <div class="space-y-6">
            <section class="rounded-xl border border-line bg-white p-6">
                <h2 class="text-sm font-semibold text-ink">Informasi pribadi</h2>
                <p class="mt-1 text-[11px] text-muted">Pastikan data kontakmu selalu diperbarui.</p>

                @if ($errors->any() && ! $errors->hasBag('password'))
                    <div class="mt-4 rounded-xl bg-red-50 px-4 py-3 text-xs text-red-700">Data belum bisa disimpan. Periksa kolom yang ditandai di bawah.</div>
                @endif

                <form method="POST" action="{{ route('anggota.profil.update') }}" class="mt-5 space-y-5">
                    @csrf @method('PUT')

                    <div>
                        <label for="nama_lengkap" class="{{ $label }}">Nama lengkap</label>
                        <div class="relative mt-2">
                            <x-lucide-user class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-muted" />
                            <input id="nama_lengkap" name="nama_lengkap" type="text" required maxlength="150"
                                   value="{{ old('nama_lengkap', $user->nama_lengkap) }}"
                                   class="{{ $input }} {{ $errors->has('nama_lengkap') ? 'border-red-400' : 'border-line' }}">
                        </div>
                        @error('nama_lengkap') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="email" class="{{ $label }}">Alamat email</label>
                        <div class="relative mt-2">
                            <x-lucide-mail class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-muted" />
                            <input id="email" name="email" type="email" required maxlength="150"
                                   value="{{ old('email', $user->email) }}"
                                   class="{{ $input }} {{ $errors->has('email') ? 'border-red-400' : 'border-line' }}">
                        </div>
                        @error('email') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="no_telepon" class="{{ $label }}">Nomor telepon</label>
                        <div class="relative mt-2">
                            <x-lucide-phone class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-muted" />
                            <input id="no_telepon" name="no_telepon" type="text" maxlength="20" inputmode="tel"
                                   value="{{ old('no_telepon', $member->no_telepon) }}" placeholder="0812 3456 7890"
                                   class="{{ $input }} {{ $errors->has('no_telepon') ? 'border-red-400' : 'border-line' }}">
                        </div>
                        @error('no_telepon') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="alamat" class="{{ $label }}">Alamat</label>
                        <div class="relative mt-2">
                            <x-lucide-map-pin class="pointer-events-none absolute left-3.5 top-3.5 size-4 text-muted" />
                            <textarea id="alamat" name="alamat" rows="2" maxlength="500" placeholder="Alamat lengkap"
                                      class="w-full rounded-xl border border-line bg-white py-3 pl-10 pr-4 text-xs text-ink placeholder:text-muted focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20">{{ old('alamat', $member->alamat) }}</textarea>
                        </div>
                        @error('alamat') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex gap-3 border-t border-line pt-5">
                        <x-button type="submit" class="h-9 text-xs">Simpan perubahan</x-button>
                        <x-button variant="secondary" :href="route('anggota.profil.show')" class="h-9 text-xs">Batal</x-button>
                    </div>
                    <p class="text-[10px] text-muted">Nomor kartu, role, dan batas peminjaman dikelola oleh petugas perpustakaan.</p>
                </form>
            </section>

            {{-- Ubah password --}}
            <section class="rounded-xl border border-line bg-white p-6">
                <h2 class="text-sm font-semibold text-ink">Ubah password</h2>
                <p class="mt-1 text-[11px] text-muted">Gunakan password yang kuat dan jangan bagikan ke orang lain.</p>

                <form method="POST" action="{{ route('anggota.profil.password') }}" class="mt-5 space-y-5">
                    @csrf @method('PUT')

                    <div>
                        <label for="password_lama" class="{{ $label }}">Password lama</label>
                        <input id="password_lama" name="password_lama" type="password" required autocomplete="current-password"
                               class="mt-2 {{ $inputPlain }} {{ $errors->password->has('password_lama') ? 'border-red-400' : 'border-line' }}">
                        @if ($errors->password->has('password_lama'))
                            <p class="mt-1.5 text-[11px] text-red-600">{{ $errors->password->first('password_lama') }}</p>
                        @endif
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="password" class="{{ $label }}">Password baru</label>
                            <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password"
                                   class="mt-2 {{ $inputPlain }} {{ $errors->password->has('password') ? 'border-red-400' : 'border-line' }}">
                            @if ($errors->password->has('password'))
                                <p class="mt-1.5 text-[11px] text-red-600">{{ $errors->password->first('password') }}</p>
                            @endif
                        </div>
                        <div>
                            <label for="password_confirmation" class="{{ $label }}">Ulangi password baru</label>
                            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                                   class="mt-2 {{ $inputPlain }} border-line">
                        </div>
                    </div>

                    <div class="border-t border-line pt-5">
                        <x-button type="submit" class="h-9 text-xs">Ganti password</x-button>
                    </div>
                </form>
            </section>
        </div>
    </div>
@endsection