<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\OnlineReading;
use Carbon\Carbon;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        [$dari, $sampai] = $this->rentang($request);
        $tab = $request->tab === 'koleksi' ? 'koleksi' : 'aktivitas';

        $data = ['tab' => $tab, 'dari' => $dari, 'sampai' => $sampai];

        if ($tab === 'aktivitas') {
            $base = $this->bacaan($dari, $sampai);

            $perHari = (clone $base)
                ->selectRaw('DATE(waktu_mulai) as tgl, COUNT(*) as total')
                ->groupBy('tgl')->pluck('total', 'tgl');

            $grafik = collect();
            for ($d = $dari->copy(); $d->lte($sampai); $d->addDay()) {
                $grafik->push([
                    'label' => $d->format('j'),
                    'total' => (int) ($perHari[$d->toDateString()] ?? 0),
                ]);
            }

            $data += [
                'sesi'      => (clone $base)->count(),
                'durasi'    => (int) (clone $base)->sum('durasi_detik'),
                'anggota'   => (clone $base)->distinct('member_id')->count('member_id'),
                'grafik'    => $grafik,
                'maxGrafik' => max(1, $grafik->max('total')),
                'ringkasan' => $this->ringkasan($dari, $sampai),
            ];
        } else {
            $data += [
                'judul'    => Book::count(),
                'stok'     => (int) Book::sum('total_stok'),
                'tersedia' => (int) Book::sum('stok_tersedia'),
                'books'    => Book::orderBy('judul')->paginate(10)->withQueryString(),
            ];
        }

        return view('admin.laporan.index', $data);
    }

    public function export(Request $request)
    {
        [$dari, $sampai] = $this->rentang($request);
        $tab = $request->tab === 'koleksi' ? 'koleksi' : 'aktivitas';
        $nama = "laporan-{$tab}-" . now()->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($tab, $dari, $sampai) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // agar Excel membaca UTF-8

            if ($tab === 'aktivitas') {
                fputcsv($out, ['Judul buku', 'Format', 'Sesi', 'Durasi (menit)', 'Jumlah halaman']);
                foreach ($this->ringkasan($dari, $sampai, null) as $r) {
                    fputcsv($out, [$r->judul, strtoupper($r->format), $r->sesi, round($r->durasi / 60), $r->jumlah_halaman]);
                }
            } else {
                fputcsv($out, ['Judul buku', 'ISBN', 'Total stok', 'Tersedia', 'Dipinjam']);
                foreach (Book::orderBy('judul')->cursor() as $b) {
                    fputcsv($out, [$b->judul, $b->isbn, $b->total_stok, $b->stok_tersedia, $b->total_stok - $b->stok_tersedia]);
                }
            }
            fclose($out);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /* ---------- helper ---------- */

    private function rentang(Request $request): array
    {
        try {
            $sampai = $request->filled('sampai') ? Carbon::parse($request->sampai) : now();
            $dari = $request->filled('dari') ? Carbon::parse($request->dari) : $sampai->copy()->subDays(6);
        } catch (\Throwable $e) {
            $sampai = now();
            $dari = now()->subDays(6);
        }

        $sampai = $sampai->copy()->startOfDay();
        $dari = $dari->copy()->startOfDay();

        if ($dari->gt($sampai)) {
            [$dari, $sampai] = [$sampai, $dari];
        }
        if ($dari->diffInDays($sampai) > 30) {
            $dari = $sampai->copy()->subDays(30);
        }

        return [$dari, $sampai];
    }

    private function bacaan(Carbon $dari, Carbon $sampai)
    {
        return OnlineReading::whereBetween('waktu_mulai', [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay()]);
    }

    private function ringkasan(Carbon $dari, Carbon $sampai, ?int $batas = 10)
    {
        return $this->bacaan($dari, $sampai)
            ->join('book_files', 'book_files.id', '=', 'online_readings.book_file_id')
            ->join('books', 'books.id', '=', 'book_files.book_id')
            ->selectRaw('books.judul, books.jumlah_halaman, book_files.format, COUNT(*) as sesi, SUM(online_readings.durasi_detik) as durasi')
            ->groupBy('book_files.id', 'books.judul', 'books.jumlah_halaman', 'book_files.format')
            ->orderByDesc('sesi')
            ->when($batas, fn ($q) => $q->limit($batas))
            ->get();
    }
}