<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Anggota · Pustaka Digital</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white">
@php
    $input = 'mt-2 w-full rounded-xl border bg-white px-4 text-sm text-ink placeholder:text-muted focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
    $label = 'block text-sm font-semibold text-ink';
@endphp
<div class="grid min-h-screen lg:grid-cols-[1fr_1.1fr]">

    <aside class="relative hidden flex-col justify-between overflow-hidden bg-navy px-14 py-12 text-white lg:flex xl:px-20"
           style="background-image: radial-gradient(circle at 85% 8%, rgba(59,91,219,.4), transparent 45%);">
        <div>
            <a href="{{ route('beranda') }}" class="flex items-center gap-3">
                <span class="flex size-12 items-center justify-center rounded-xl bg-white text-navy"><x-lucide-library class="size-6" /></span>
                <span>
                    <span class="block text-base font-bold leading-none">Pustaka Digital</span>
                    <span class="mt-1.5 block text-xs text-white/70">Sistem Perpustakaan</span>
                </span>
            </a>

            <h1 class="mt-16 text-5xl font-bold leading-[1.1]">Mulai petualangan<br>membacamu.</h1>
            <p class="mt-6 max-w-md text-base leading-relaxed text-white/70">Buat akun anggota gratis dan nikmati seluruh layanan perpustakaan.</p>

            <ul class="mt-10 space-y-4 text-sm text-white/80">
                <li class="flex items-center gap-3"><x-lucide-book-open class="size-5 text-white" /> Baca buku digital kapan pun</li>
                <li class="flex items-center gap-3"><x-lucide-barcode class="size-5 text-white" /> Pinjam buku fisik dengan kartu anggota</li>
                <li class="flex items-center gap-3"><x-lucide-clock class="size-5 text-white" /> Riwayat dan progres baca tersimpan</li>
            </ul>
        </div>

        <div class="flex items-center justify-between border-t border-white/10 pt-6 text-xs text-white/70">
            <span class="inline-flex items-center gap-2"><x-lucide-check class="size-4" /> {{ number_format($koleksi, 0, ',', '.') }} judul koleksi</span>
            <span>&copy; {{ date('Y') }} Pustaka Digital</span>
        </div>
    </aside>

    <main class="flex flex-col px-6 py-8 sm:px-12 xl:px-20">
        <div class="flex items-center justify-between">
            <a href="{{ route('beranda') }}" class="inline-flex items-center gap-1 text-xs font-medium text-muted hover:text-ink">
                <x-lucide-arrow-right class="size-4 rotate-180" /> Kembali ke beranda
            </a>
            <p class="text-sm text-muted">Sudah punya akun? <a href="{{ route('anggota.login') }}" class="font-semibold text-brand hover:underline">Masuk</a></p>
        </div>

        <div class="mx-auto flex w-full max-w-md flex-1 flex-col justify-center py-10">
            <p class="text-xs font-semibold uppercase tracking-widest text-brand">Anggota baru</p>
            <h2 class="mt-2 text-3xl font-bold leading-tight text-navy">Buat akun pembaca</h2>
            <p class="mt-3 text-base leading-relaxed text-muted">Isi data berikut. Setelah mendaftar, kamu bisa langsung masuk.</p>

            @if ($errors->any())
                <div class="mt-6 flex gap-2 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
                    <x-lucide-info class="size-5 shrink-0" />
                    <p>Data belum bisa disimpan. Periksa kolom yang ditandai di bawah.</p>
                </div>
            @endif

            <form method="POST" action="{{ route('anggota.register.store') }}" id="form-daftar" class="mt-8 space-y-5">
                @csrf

                <div>
                    <label for="nama_lengkap" class="{{ $label }}">Nama lengkap</label>
                    <input id="nama_lengkap" name="nama_lengkap" type="text" required maxlength="150" autofocus
                           value="{{ old('nama_lengkap') }}" placeholder="Nama sesuai identitas"
                           class="{{ $input }} {{ $errors->has('nama_lengkap') ? 'border-red-400' : 'border-line' }}" style="height: 50px;">
                    @error('nama_lengkap') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="email" class="{{ $label }}">Alamat email</label>
                    <input id="email" name="email" type="email" required maxlength="150" autocomplete="email"
                           value="{{ old('email') }}" placeholder="nama@email.com"
                           class="{{ $input }} {{ $errors->has('email') ? 'border-red-400' : 'border-line' }}" style="height: 50px;">
                    @error('email') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="no_telepon" class="{{ $label }}">Nomor telepon <span class="font-normal text-muted">(opsional)</span></label>
                    <input id="no_telepon" name="no_telepon" type="text" maxlength="20" inputmode="tel"
                           value="{{ old('no_telepon') }}" placeholder="0812 3456 7890"
                           class="{{ $input }} {{ $errors->has('no_telepon') ? 'border-red-400' : 'border-line' }}" style="height: 50px;">
                    @error('no_telepon') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="alamat" class="{{ $label }}">Alamat <span class="font-normal text-muted">(opsional)</span></label>
                    <textarea id="alamat" name="alamat" rows="2" maxlength="500"
                              class="{{ $input }} border-line py-3">{{ old('alamat') }}</textarea>
                </div>

                <div>
                    <label for="password" class="{{ $label }}">Password</label>
                    <div class="relative">
                        <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password"
                               placeholder="Minimal 8 karakter"
                               class="{{ $input }} pr-12 {{ $errors->has('password') ? 'border-red-400' : 'border-line' }}" style="height: 50px;">
                        <button type="button" id="btn-mata" aria-label="Tampilkan password" class="absolute right-4 top-1/2 mt-1 -translate-y-1/2 text-muted hover:text-ink">
                            <x-lucide-eye id="ikon-lihat" class="size-5" />
                            <x-lucide-eye-off id="ikon-sembunyi" class="hidden size-5" />
                        </button>
                    </div>
                    @error('password') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="{{ $label }}">Ulangi password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                           class="{{ $input }} border-line" style="height: 50px;">
                </div>

                <button type="submit" id="btn-daftar" style="height: 54px;"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-brand text-base font-semibold text-white shadow-lg shadow-brand/30 transition hover:bg-blue-700 disabled:opacity-70">
                    <span id="teks-daftar">Buat akun</span>
                    <x-lucide-arrow-right class="size-5" />
                </button>
            </form>

            <p class="mt-6 text-center text-xs text-muted">Dengan mendaftar, kamu setuju mematuhi tata tertib perpustakaan.</p>
        </div>
    </main>
</div>

<script>
    const pw = document.getElementById('password');
    document.getElementById('btn-mata').addEventListener('click', () => {
        const tampil = pw.type === 'password';
        pw.type = tampil ? 'text' : 'password';
        document.getElementById('password_confirmation').type = tampil ? 'text' : 'password';
        document.getElementById('ikon-lihat').classList.toggle('hidden', tampil);
        document.getElementById('ikon-sembunyi').classList.toggle('hidden', ! tampil);
    });
    document.getElementById('form-daftar').addEventListener('submit', () => {
        document.getElementById('btn-daftar').disabled = true;
        document.getElementById('teks-daftar').textContent = 'Memproses...';
    });
</script>
</body>
</html>