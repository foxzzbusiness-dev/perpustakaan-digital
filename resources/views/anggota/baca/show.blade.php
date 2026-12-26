@extends('layouts.anggota')

@section('title', $book->judul)

@php
    $format = $file->format;
    $total = max(1, (int) $book->jumlah_halaman);
    $btn = 'inline-flex h-7 items-center justify-center rounded-lg px-2.5 text-[11px] font-semibold';
@endphp

@section('content')
    {{-- Judul --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <a href="{{ route('anggota.digital.index') }}" class="text-brand hover:opacity-70" title="Kembali">
                <x-lucide-arrow-right class="size-5 rotate-180" />
            </a>
            <div>
                <h1 class="text-lg font-bold text-ink">{{ $book->judul }}</h1>
                <p class="text-[10px] text-muted">
                    {{ $book->authors->pluck('nama_penulis')->join(', ') ?: 'Penulis belum diisi' }} &bull;
                    {{ $file->nama_file }}</p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <span class="{{ $btn }} bg-brand text-white">{{ strtoupper($format) }}</span>
            @if ($saudara)
                <a href="{{ route('anggota.baca', $saudara) }}"
                    class="{{ $btn }} border border-line bg-white text-ink hover:bg-soft">{{ strtoupper($saudara->format) }}</a>
            @endif
            <button type="button" id="btn-layar"
                class="flex size-7 items-center justify-center rounded-lg text-muted hover:bg-soft" title="Layar penuh">
                <x-lucide-eye class="size-4" />
            </button>
        </div>
    </div>

    <div id="pembaca" class="space-y-4 bg-surface">
        {{-- Toolbar --}}
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line bg-white px-4 py-2.5">
            <button type="button" id="btn-toc"
                class="inline-flex items-center gap-2 text-[11px] font-semibold text-ink lg:pointer-events-none">
                <x-lucide-list-filter class="size-4 text-muted" /> Daftar isi
            </button>

            <div class="flex items-center gap-2 text-[11px] text-muted">
                <button type="button" id="btn-prev"
                    class="flex size-7 items-center justify-center rounded-lg hover:bg-soft" title="Sebelumnya">
                    <x-lucide-chevron-right class="size-4 rotate-180" />
                </button>
                <input id="input-hal" type="number" min="1" value="{{ $mulai }}"
                    class="h-7 w-14 rounded-md border border-line px-2 text-center text-[11px] text-ink focus:border-brand focus:outline-none">
                <span>/ <span id="total-hal">{{ $total }}</span></span>
                <button type="button" id="btn-next"
                    class="flex size-7 items-center justify-center rounded-lg hover:bg-soft" title="Berikutnya">
                    <x-lucide-chevron-right class="size-4" />
                </button>

                <span class="mx-1 h-4 w-px bg-line"></span>

                <button type="button" id="btn-kecil"
                    class="flex size-7 items-center justify-center rounded-lg text-sm font-bold hover:bg-soft"
                    title="Perkecil">&minus;</button>
                <span id="zoom" class="w-9 text-center">100%</span>
                <button type="button" id="btn-besar"
                    class="flex size-7 items-center justify-center rounded-lg text-sm font-bold hover:bg-soft"
                    title="Perbesar">+</button>
            </div>
        </div>

        <div class="grid items-start gap-4 lg:grid-cols-[200px_1fr]">
            {{-- Daftar isi --}}
            <aside id="panel-toc" class="hidden rounded-xl border border-line bg-white p-4 lg:block">
                <p class="text-[11px] font-semibold text-ink">Daftar isi</p>
                <ol id="toc" class="mt-3 space-y-0.5 text-[11px]">
                    @forelse ($file->chapters as $c)
                        <li><button type="button" data-hal="{{ $c->halaman }}"
                                class="toc-item block w-full rounded-md px-2 py-1.5 text-left text-muted hover:bg-soft">{{ $loop->iteration }}.
                                {{ $c->judul }}</button></li>
                    @empty
                        <li id="toc-kosong" class="px-2 py-1.5 text-muted">Memuat daftar isi...</li>
                    @endforelse
                </ol>
            </aside>

            {{-- Area baca --}}
            <div class="min-w-0 overflow-auto rounded-xl border border-line bg-white p-4 md:p-6" style="min-height: 520px;">
                @if ($format === 'pdf')
                    <canvas id="kanvas" class="mx-auto block"></canvas>
                @else
                    <div id="area-epub" style="height: 640px;"></div>
                @endif
                <p id="status" class="py-10 text-center text-xs text-muted">Memuat buku...</p>
            </div>
        </div>

        {{-- Progres --}}
        <div class="rounded-xl border border-line bg-white p-5">
            <div class="flex items-center justify-between text-[10px] text-muted">
                <span class="font-medium text-ink">Progres membaca &bull; <span id="persen">0</span>% selesai</span>
                <span>Halaman <span id="hal-teks">{{ $mulai }}</span> dari <span
                        id="total-teks">{{ $total }}</span></span>
            </div>
            <div class="mt-2 h-1.5 rounded-full bg-soft">
                <div id="bar" class="h-full rounded-full bg-brand" style="width: 0%"></div>
            </div>
            <div class="mt-4 flex gap-3">
                <button type="button" id="btn-prev2"
                    class="inline-flex h-8 items-center rounded-xl border border-line bg-white px-4 text-[11px] font-semibold text-ink hover:bg-surface [&.hidden]:hidden">Halaman
                    sebelumnya</button>
                <button type="button" id="btn-next2"
                    class="inline-flex h-8 items-center rounded-xl bg-brand px-4 text-[11px] font-semibold text-white hover:bg-blue-700 [&.hidden]:hidden">Halaman
                    berikutnya</button>
            </div>
        </div>
    </div>

    @if ($format === 'pdf')
        <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
    @else
        <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/epub.js/0.3.93/epub.min.js"></script>
    @endif

    <script>
        const FORMAT = @json($format);
        const URL_BERKAS = @json(route('anggota.baca.berkas', $file));
        const URL_PROGRES = @json(route('anggota.baca.progres', $file));
        const SESI = {{ $sesi->id }};
        const CSRF = @json(csrf_token());
        const ADA_BAB = {{ $file->chapters->isNotEmpty() ? 'true' : 'false' }};

        let total = {{ $total }};
        let halaman = {{ $mulai }};
        let zoom = 1;

        const $ = (id) => document.getElementById(id);
        const status = $('status');

        // ---------- tampilan bersama ----------
        function perbarui() {
            const persen = Math.min(100, Math.round(halaman / Math.max(1, total) * 100));
            $('input-hal').value = halaman;
            $('hal-teks').textContent = halaman;
            $('total-hal').textContent = total;
            $('total-teks').textContent = total;
            $('persen').textContent = persen;
            $('bar').style.width = persen + '%';
            $('zoom').textContent = Math.round(zoom * 100) + '%';
            $('btn-next2').classList.toggle('hidden', halaman >= total);
            $('btn-prev2').classList.toggle('hidden', halaman <= 1);
            $('btn-next').classList.toggle('opacity-30', halaman >= total);
            $('btn-next').classList.toggle('pointer-events-none', halaman >= total);

            // Tandai bab aktif
            let aktif = null;
            document.querySelectorAll('.toc-item').forEach(el => {
                el.classList.remove('bg-soft', 'font-semibold', 'text-brand');
                if (Number(el.dataset.hal) <= halaman) aktif = el;
            });
            if (aktif) aktif.classList.add('bg-soft', 'font-semibold', 'text-brand');
        }

        function isiToc(daftar) {
            const ol = $('toc');
            if (!daftar.length) {
                ol.innerHTML = '<li class="px-2 py-1.5 text-muted">Buku ini tidak punya daftar isi.</li>';
                return;
            }
            ol.innerHTML = '';
            daftar.forEach((b, i) => {
                const li = document.createElement('li');
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'toc-item block w-full rounded-md px-2 py-1.5 text-left text-muted hover:bg-soft';
                btn.dataset.hal = b.halaman ?? 0;
                btn.textContent = (i + 1) + '. ' + b.judul;
                btn.addEventListener('click', () => b.buka());
                li.appendChild(btn);
                ol.appendChild(li);
            });
            perbarui();
        }

        // ---------- simpan progres ----------
        let timer = null;

        function kirim(keepalive = false) {
            fetch(URL_PROGRES, {
                method: 'POST',
                keepalive,
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    sesi: SESI,
                    halaman
                }),
            }).catch(() => {});
        }

        function simpan() {
            clearTimeout(timer);
            timer = setTimeout(() => kirim(), 1500);
        }
        window.addEventListener('pagehide', () => kirim(true));

        $('btn-toc').addEventListener('click', () => $('panel-toc').classList.toggle('hidden'));
        $('btn-layar').addEventListener('click', () => {
            document.fullscreenElement ? document.exitFullscreen() : $('pembaca').requestFullscreen?.();
        });

        // ---------- PDF ----------
        async function mulaiPdf() {
            pdfjsLib.GlobalWorkerOptions.workerSrc =
                'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
            const pdf = await pdfjsLib.getDocument(URL_BERKAS).promise;
            total = pdf.numPages;
            halaman = Math.min(Math.max(1, halaman), total);

            const kanvas = $('kanvas');
            const ctx = kanvas.getContext('2d');
            let sibuk = false,
                antre = null;

            async function gambar() {
                if (sibuk) {
                    antre = true;
                    return;
                }
                sibuk = true;
                const p = await pdf.getPage(halaman);
                const lebar = kanvas.parentElement.clientWidth - 32;
                const dasar = p.getViewport({
                    scale: 1
                });
                const skala = Math.min(1.6, lebar / dasar.width) * zoom;
                const vp = p.getViewport({
                    scale: skala
                });
                const dpr = window.devicePixelRatio || 1;
                kanvas.width = vp.width * dpr;
                kanvas.height = vp.height * dpr;
                kanvas.style.width = vp.width + 'px';
                kanvas.style.height = vp.height + 'px';
                await p.render({
                    canvasContext: ctx,
                    viewport: vp,
                    transform: [dpr, 0, 0, dpr, 0, 0]
                }).promise;
                sibuk = false;
                status.classList.add('hidden');
                if (antre) {
                    antre = null;
                    gambar();
                }
            }

            function ke(n) {
                n = Math.min(Math.max(1, n), total);
                if (n === halaman && kanvas.width) return;
                halaman = n;
                if (document.fullscreenElement) $('pembaca').scrollTo({ top: 0 });
                perbarui();
                gambar();
                simpan();
            }

            $('btn-prev').onclick = $('btn-prev2').onclick = () => ke(halaman - 1);
            $('btn-next').onclick = $('btn-next2').onclick = () => ke(halaman + 1);
            $('input-hal').onchange = (e) => ke(parseInt(e.target.value, 10) || 1);
            $('btn-besar').onclick = () => {
                zoom = Math.min(2.5, zoom + 0.1);
                perbarui();
                gambar();
            };
            $('btn-kecil').onclick = () => {
                zoom = Math.max(0.5, zoom - 0.1);
                perbarui();
                gambar();
            };
            document.addEventListener('keydown', (e) => {
                if (e.target.tagName === 'INPUT') return;
                if (e.key === 'ArrowRight') ke(halaman + 1);
                if (e.key === 'ArrowLeft') ke(halaman - 1);
            });
            window.addEventListener('resize', () => gambar());

            // Daftar isi: dari admin, atau bookmark bawaan PDF
            if (ADA_BAB) {
                document.querySelectorAll('.toc-item').forEach(el =>
                    el.addEventListener('click', () => ke(Number(el.dataset.hal))));
            } else {
                const outline = await pdf.getOutline().catch(() => null);
                const daftar = [];
                for (const o of outline || []) {
                    try {
                        const dest = typeof o.dest === 'string' ? await pdf.getDestination(o.dest) : o.dest;
                        const idx = await pdf.getPageIndex(dest[0]);
                        daftar.push({
                            judul: o.title,
                            halaman: idx + 1,
                            buka: () => ke(idx + 1)
                        });
                    } catch (e) {}
                }
                isiToc(daftar);
            }

            perbarui();
            gambar();
            kirim();
        }

        // ---------- EPUB ----------
        async function mulaiEpub() {
            const book = ePub(URL_BERKAS, {
                openAs: 'epub'
            });
            const rendition = book.renderTo('area-epub', {
                width: '100%',
                height: 640,
                flow: 'paginated',
                spread: 'none'
            });
            let siap = false;

            await book.ready;
            await book.locations.generate(1024);
            const cfiAwal = book.locations.cfiFromPercentage(Math.min(0.999, Math.max(0, (halaman - 1) / Math.max(1,
                total))));
            await rendition.display(cfiAwal);
            status.classList.add('hidden');
            siap = true;

            rendition.on('relocated', (loc) => {
                if (!siap) return;
                const pct = book.locations.percentageFromCfi(loc.start.cfi);
                halaman = Math.max(1, Math.round(pct * total));
                if (loc.atEnd) halaman = total;
                perbarui();
                simpan();
            });

            $('btn-prev').onclick = $('btn-prev2').onclick = () => rendition.prev();
            $('btn-next').onclick = $('btn-next2').onclick = () => rendition.next();
            $('input-hal').onchange = (e) => {
                const n = Math.min(Math.max(1, parseInt(e.target.value, 10) || 1), total);
                rendition.display(book.locations.cfiFromPercentage(Math.min(0.999, (n - 1) / total)));
            };
            $('btn-besar').onclick = () => {
                zoom = Math.min(2, zoom + 0.1);
                rendition.themes.fontSize(Math.round(zoom * 100) + '%');
                perbarui();
            };
            $('btn-kecil').onclick = () => {
                zoom = Math.max(0.7, zoom - 0.1);
                rendition.themes.fontSize(Math.round(zoom * 100) + '%');
                perbarui();
            };
            document.addEventListener('keydown', (e) => {
                if (e.target.tagName === 'INPUT') return;
                if (e.key === 'ArrowRight') rendition.next();
                if (e.key === 'ArrowLeft') rendition.prev();
            });

            if (ADA_BAB) {
                document.querySelectorAll('.toc-item').forEach(el =>
                    el.addEventListener('click', () => $('input-hal').onchange({
                        target: {
                            value: el.dataset.hal
                        }
                    })));
            } else {
                const nav = await book.loaded.navigation;
                const daftar = nav.toc.map(t => {
                    const pct = book.locations.percentageFromCfi(book.spine.get(t.href)?.cfiBase ? book
                        .locations.cfiFromPercentage(0) : null);
                    return {
                        judul: t.label.trim(),
                        halaman: 0,
                        buka: () => rendition.display(t.href)
                    };
                });
                isiToc(daftar);
            }

            perbarui();
            kirim();
        }

        perbarui();
        (FORMAT === 'pdf' ? mulaiPdf() : mulaiEpub()).catch((e) => {
            console.error(e);
            status.textContent = 'Buku tidak bisa dibuka. Pastikan berkasnya valid, atau hubungi petugas.';
        });
    </script>
@endsection
