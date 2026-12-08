@extends('layouts.admin')

@section('title', 'Profil Admin')
@section('breadcrumb', 'Profil saya')

@php
    $input = 'h-11 w-full rounded-xl border bg-white pl-10 pr-4 text-xs text-ink placeholder:text-muted focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
    $inputPlain = 'h-11 w-full rounded-xl border bg-white px-4 text-xs text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
    $label = 'block text-[11px] font-medium text-ink';
    $aktif = $user->status === 'active';
@endphp

@section('content')
    <div>
        <p class="text-[10px] font-semibold uppercase tracking-wider text-brand">Admin / Akun</p>
        <h1 class="mt-1 text-2xl font-bold text-ink">Profil admin</h1>
        <p class="mt-1 text-sm text-muted">Kelola informasi akun admin dan pantau aktivitas pengelolaanmu.</p>
    </div>

    @if (session('success'))
        <div class="rounded-xl bg-green-50 px-4 py-3 text-sm text-success">{{ session('success') }}</div>
    @endif

    <div class="grid items-start gap-6 lg:grid-cols-[260px_1fr]">
        {{-- Kolom kiri --}}
        <div class="space-y-4">
            <div class="rounded-xl bg-navy p-5 text-white">
                <x-lucide-shield-check class="size-6" />
                <p class="mt-5 text-[9px] font-semibold uppercase tracking-widest text-white/60">Pustaka Digital</p>
                <p class="mt-1 text-lg font-bold leading-tight">{{ $user->nama_lengkap }}</p>
                <p class="mt-3 text-xs text-white/80">{{ $user->email }}</p>
                <div class="mt-3 flex items-center gap-2">
                    <span class="rounded-full px-2.5 py-0.5 text-[10px] font-semibold {{ $aktif ? 'bg-green-100 text-success' : 'bg-white/20 text-white' }}">
                        {{ $aktif ? 'Aktif' : 'Nonaktif' }}
                    </span>
                    <span class="text-[10px] text-white/70">Admin</span>
                </div>
            </div>

            <div class="divide-y divide-line rounded-xl border border-line bg-white px-5">
                <div class="py-3">
                    <p class="text-[10px] text-muted">Role akun</p>
                    <p class="mt-1 text-xs font-semibold text-ink">{{ ucfirst($user->role?->nama_role ?? 'admin') }}</p>
                </div>
                <div class="py-3">
                    <p class="text-[10px] text-muted">Status akun</p>
                    <p class="mt-1 text-xs font-semibold text-ink">{{ $aktif ? 'Aktif' : 'Nonaktif' }}</p>
                </div>
                <div class="py-3">
                    <p class="text-[10px] text-muted">Akun dibuat</p>
                    <p class="mt-1 text-xs font-semibold text-ink">{{ $user->created_at?->isoFormat('D MMMM YYYY') ?? '-' }}</p>
                </div>
                <div class="py-3">
                    <p class="text-[10px] text-muted">Total aktivitas tercatat</p>
                    <p class="mt-1 text-xs font-semibold text-ink">{{ number_format($totalLog, 0, ',', '.') }}</p>
                </div>
            </div>
        </div>

        {{-- Kolom kanan --}}
        <div class="space-y-6">
            <section class="rounded-xl border border-line bg-white p-6">
                <h2 class="text-sm font-semibold text-ink">Informasi akun</h2>
                <p class="mt-1 text-[11px] text-muted">Pastikan nama dan email selalu diperbarui.</p>

                @if ($errors->any() && ! $errors->hasBag('password'))
                    <div class="mt-4 rounded-xl bg-red-50 px-4 py-3 text-xs text-red-700">Data belum bisa disimpan. Periksa kolom yang ditandai di bawah.</div>
                @endif

                <form method="POST" action="{{ route('admin.profil.update') }}" class="mt-5 space-y-5" novalidate>
                    @csrf @method('PUT')

                    <div>
                        <label for="nama_lengkap" class="{{ $label }}">Nama lengkap</label>
                        <div class="relative mt-2">
                            <x-lucide-user class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-muted" />
                            <input id="nama_lengkap" name="nama_lengkap" type="text" maxlength="150"
                                   value="{{ old('nama_lengkap', $user->nama_lengkap) }}"
                                   class="{{ $input }} {{ $errors->has('nama_lengkap') ? 'border-red-400' : 'border-line' }}">
                        </div>
                        @error('nama_lengkap') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="email" class="{{ $label }}">Alamat email</label>
                        <div class="relative mt-2">
                            <x-lucide-mail class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-muted" />
                            <input id="email" name="email" type="email" maxlength="150"
                                   value="{{ old('email', $user->email) }}"
                                   class="{{ $input }} {{ $errors->has('email') ? 'border-red-400' : 'border-line' }}">
                        </div>
                        @error('email') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex gap-3 border-t border-line pt-5">
                        <x-button type="submit" class="h-9 text-xs">Simpan perubahan</x-button>
                        <x-button variant="secondary" :href="route('admin.profil.show')" class="h-9 text-xs">Batal</x-button>
                    </div>
                    <p class="text-[10px] text-muted">Role dan status akunmu bisa diubah dari menu Data Pengguna.</p>
                </form>
            </section>

            {{-- Ubah password --}}
            <section class="rounded-xl border border-line bg-white p-6">
                <h2 class="text-sm font-semibold text-ink">Ubah password</h2>
                <p class="mt-1 text-[11px] text-muted">Gunakan password yang kuat dan jangan bagikan ke orang lain.</p>

                <form method="POST" action="{{ route('admin.profil.password') }}" class="mt-5 space-y-5" novalidate>
                    @csrf @method('PUT')

                    <div>
                        <label for="password_lama" class="{{ $label }}">Password lama</label>
                        <input id="password_lama" name="password_lama" type="password" autocomplete="current-password"
                               class="mt-2 {{ $inputPlain }} {{ $errors->password->has('password_lama') ? 'border-red-400' : 'border-line' }}">
                        @if ($errors->password->has('password_lama'))
                            <p class="mt-1.5 text-[11px] text-red-600">{{ $errors->password->first('password_lama') }}</p>
                        @endif
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="password" class="{{ $label }}">Password baru</label>
                            <input id="password" name="password" type="password" autocomplete="new-password"
                                   class="mt-2 {{ $inputPlain }} {{ $errors->password->has('password') ? 'border-red-400' : 'border-line' }}">
                            @if ($errors->password->has('password'))
                                <p class="mt-1.5 text-[11px] text-red-600">{{ $errors->password->first('password') }}</p>
                            @endif
                        </div>
                        <div>
                            <label for="password_confirmation" class="{{ $label }}">Ulangi password baru</label>
                            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"
                                   class="mt-2 {{ $inputPlain }} border-line">
                        </div>
                    </div>

                    <div class="border-t border-line pt-5">
                        <x-button type="submit" class="h-9 text-xs">Ganti password</x-button>
                    </div>
                </form>
            </section>

            {{-- Aktivitas terbaru (khusus admin) --}}
            <section class="rounded-xl border border-line bg-white p-6">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-ink">Aktivitas terbaru</h2>
                    <a href="{{ route('admin.riwayat.index') }}" class="text-[11px] font-semibold text-brand hover:underline">Lihat semua</a>
                </div>

                <ul class="mt-4 divide-y divide-line">
                    @forelse ($logTerbaru as $log)
                        <li class="flex items-start justify-between gap-4 py-3">
                            <div>
                                <p class="text-xs font-semibold text-ink">{{ $log->deskripsi }}</p>
                                <p class="mt-0.5 text-[11px] text-muted">{{ $log->modul }} • {{ ucfirst($log->aksi) }}</p>
                            </div>
                            <span class="shrink-0 text-[11px] text-muted">
                                {{ \Illuminate\Support\Carbon::parse($log->created_at)->isoFormat('D MMM, HH:mm') }}
                            </span>
                        </li>
                    @empty
                        <li class="py-6 text-center text-xs text-muted">Belum ada aktivitas tercatat.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
@endsection