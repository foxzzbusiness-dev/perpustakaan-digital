@props([
    'nama',
    'judul',
    'sub',
    'badge',
    'headline',
    'deskripsi',
    'aksi',
    'bukan',
    'koleksi' => 0,
    'daftar' => null,
])

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk {{ $nama }} · Nusa Pustaka</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-white">
    <div class="grid min-h-screen lg:grid-cols-[1.1fr_1fr]">

        <aside
            class="relative hidden flex-col justify-between overflow-hidden bg-navy px-14 py-12 text-white lg:flex xl:px-20"
            style="background-image: radial-gradient(circle at 85% 8%, rgba(59,91,219,.4), transparent 45%), radial-gradient(circle at 10% 95%, rgba(37,99,235,.25), transparent 40%);">
            <div>
                <div class="flex items-center gap-3">
                    <span class="flex size-12 items-center justify-center rounded-xl bg-white text-navy">
                        <x-lucide-library class="size-6" />
                    </span>
                    <div>
                        <p class="text-base font-bold leading-none">Nusa Pustaka</p>
                        <p class="mt-1.5 text-xs text-white/70">Perpustakaan Digital</p>
                    </div>
                </div>

                <span
                    class="mt-14 inline-flex items-center gap-2 rounded-full bg-white/10 px-4 py-2 text-xs font-medium">
                    <x-lucide-shield-check class="size-4" /> {{ $badge }}
                </span>

                <h1 class="mt-7 text-5xl font-bold leading-[1.1] xl:text-6xl">{!! $headline !!}</h1>
                <p class="mt-6 max-w-md text-base leading-relaxed text-white/70">{{ $deskripsi }}</p>
            </div>

            <div class="relative my-10 w-full max-w-lg">
                <div class="rounded-3xl bg-white/10 p-6">
                    <div class="flex items-center justify-between">
                        <div class="flex gap-2">
                            <span class="size-2.5 rounded-full bg-brand"></span>
                            <span class="size-2.5 rounded-full bg-white/40"></span>
                            <span class="size-2.5 rounded-full bg-white/40"></span>
                        </div>
                        <span class="text-[10px] font-medium tracking-widest text-white/50">DIGITAL LIBRARY</span>
                    </div>
                    <div class="mt-4 flex items-center gap-2 rounded-xl bg-white/10 px-4 py-3 text-xs text-white/60">
                        <x-lucide-search class="size-4" /> Temukan buku favoritmu...
                    </div>
                    <div class="mt-5 flex h-28 items-end gap-3">
                        <span class="h-14 flex-1 rounded-lg bg-white/20"></span>
                        <span class="h-20 flex-1 rounded-lg bg-white/20"></span>
                        <span class="h-10 flex-1 rounded-lg bg-white/20"></span>
                        <span class="h-28 flex-1 rounded-lg bg-brand"></span>
                        <span class="h-16 flex-1 rounded-lg bg-white/20"></span>
                    </div>
                </div>
                <span
                    class="absolute -bottom-5 -left-5 flex size-14 items-center justify-center rounded-2xl bg-brand shadow-xl">
                    <x-lucide-bookmark class="size-6" />
                </span>
                <span
                    class="absolute -bottom-5 -right-5 flex size-14 items-center justify-center rounded-2xl bg-white text-navy shadow-xl">
                    <x-lucide-book-open class="size-6" />
                </span>
            </div>

            <div class="flex items-center justify-between border-t border-white/10 pt-6 text-xs text-white/70">
                <span class="inline-flex items-center gap-2">
                    <x-lucide-check class="size-4" /> {{ number_format($koleksi, 0, ',', '.') }} judul koleksi
                </span>
                <span>&copy; {{ date('Y') }} Nusa Pustaka</span>
            </div>
        </aside>

        <main class="flex flex-col px-6 py-8 sm:px-12 xl:px-20">
            <div class="flex items-center justify-between lg:justify-end">
                <div class="flex items-center gap-2.5 lg:hidden">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-navy text-white">
                        <x-lucide-library class="size-5" />
                    </span>
                    <span class="text-sm font-bold text-navy">Nusa Pustaka</span>
                </div>
                <p class="text-sm text-muted">
                    Punya kendala?
                    <a href="mailto:admin@perpustakaan.test?subject=Bantuan%20login%20{{ $nama }}"
                        class="font-semibold text-brand hover:underline">Hubungi bantuan</a>
                </p>
            </div>

            <div class="mx-auto flex w-full max-w-md flex-1 flex-col justify-center py-10">
                <span
                    class="flex size-14 items-center justify-center rounded-2xl bg-brand text-white shadow-lg shadow-brand/30">
                    <x-lucide-shield-check class="size-7" />
                </span>

                <p class="mt-7 text-xs font-semibold uppercase tracking-widest text-brand">{{ $nama }}</p>
                <h2 class="mt-2 text-3xl font-bold leading-tight text-navy">{{ $judul }}</h2>
                <p class="mt-3 text-base lpeading-relaxed text-muted">{{ $sub }}</p>

                @if (session('status'))
                    <div class="mt-6 rounded-xl bg-green-50 px-4 py-3 text-sm text-success">{{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mt-6 flex gap-2 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
                        <x-lucide-info class="size-5 shrink-0" />
                        <p>{{ $errors->first() }}</p>
                    </div>
                @endif

                <form method="POST" action="{{ $aksi }}" id="form-login" class="mt-8 space-y-6">
                    @csrf

                    <div>
                        <label for="email" class="block text-sm font-semibold text-ink">Alamat email</label>
                        <div class="relative mt-2.5">
                            <x-lucide-mail
                                class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-muted" />
                            <input id="email" type="email" name="email" value="{{ old('email') }}" required
                                autofocus autocomplete="email" placeholder="nama@email.com" style="height: 52px;"
                                class="w-full rounded-xl border bg-white pl-12 pr-4 text-base text-ink placeholder:text-muted focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20 {{ $errors->has('email') ? 'border-red-400' : 'border-line' }}">
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between">
                            <label for="password" class="block text-sm font-semibold text-ink">Password</label>
                            <button type="button" id="btn-lupa"
                                class="text-xs font-semibold text-brand hover:underline">Lupa password?</button>
                        </div>
                        <div class="relative mt-2.5">
                            <x-lucide-lock
                                class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-muted" />
                            <input id="password" type="password" name="password" required
                                autocomplete="current-password" placeholder="Masukkan password" style="height: 52px;"
                                class="w-full rounded-xl border border-line bg-white pl-12 pr-12 text-base text-ink placeholder:text-muted focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20">
                            <button type="button" id="btn-mata" aria-label="Tampilkan password"
                                class="absolute right-4 top-1/2 -translate-y-1/2 text-muted hover:text-ink">
                                <x-lucide-eye id="ikon-lihat" class="size-5" />
                                <x-lucide-eye-off id="ikon-sembunyi" class="hidden size-5" />
                            </button>
                        </div>
                        <p id="info-lupa"
                            class="mt-3 hidden rounded-xl bg-soft px-4 py-3 text-xs leading-relaxed text-muted">
                            Reset password dilakukan oleh admin lewat menu Data Pengguna.
                            <a href="mailto:admin@perpustakaan.test?subject=Reset%20password"
                                class="font-semibold text-brand hover:underline">Hubungi bantuan</a>
                            jika kamu tidak bisa menghubungi admin.
                        </p>
                    </div>

                    <label class="flex cursor-pointer items-center gap-2.5 text-sm text-muted">
                        <input type="checkbox" name="remember" value="1"
                            class="size-4 rounded border-line text-brand focus:ring-brand">
                        Ingat saya di perangkat ini
                    </label>

                    <button type="submit" id="btn-masuk" style="height: 54px;"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-brand text-base font-semibold text-white shadow-lg shadow-brand/30 transition hover:bg-blue-700 disabled:opacity-70">
                        <span id="teks-masuk">Masuk</span>
                        <x-lucide-arrow-right id="ikon-masuk" class="size-5" />
                    </button>
                </form>

                <p class="mt-8 text-center text-sm text-muted">
                    {{ $bukan }}
                    @if ($daftar)
                        <p class="mt-6 text-center text-sm text-muted">
                            Belum punya akun?
                            <a href="{{ $daftar }}" class="font-semibold text-brand hover:underline">Daftar
                                sekarang</a>
                        </p>
                    @endif
                    <a href="{{ route('katalog.index') }}" class="font-semibold text-brand hover:underline text-center mt-6">Jelajahi
                        koleksi buku</a>
                </p>

                <p class="mt-8 flex items-center justify-center gap-2 text-xs text-muted">
                    <x-lucide-shield-check class="size-4" /> Akses aman dan data terenkripsi
                </p>
            </div>
        </main>
    </div>

    <script>
        const pw = document.getElementById('password');
        document.getElementById('btn-mata').addEventListener('click', () => {
            const tampil = pw.type === 'password';
            pw.type = tampil ? 'text' : 'password';
            document.getElementById('ikon-lihat').classList.toggle('hidden', tampil);
            document.getElementById('ikon-sembunyi').classList.toggle('hidden', !tampil);
        });
        document.getElementById('btn-lupa').addEventListener('click', () => {
            document.getElementById('info-lupa').classList.toggle('hidden');
        });
        document.getElementById('form-login').addEventListener('submit', () => {
            const b = document.getElementById('btn-masuk');
            b.disabled = true;
            document.getElementById('teks-masuk').textContent = 'Memeriksa...';
            document.getElementById('ikon-masuk').classList.add('hidden');
        });
    </script>
</body>

</html>
