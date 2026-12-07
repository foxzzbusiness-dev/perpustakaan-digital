<?php

namespace App\Http\Controllers\Anggota;

use App\Http\Controllers\Controller;
use App\Models\OnlineReading;
use Illuminate\Http\Request;

class RiwayatController extends Controller
{
    public function index(Request $request)
    {
        $member = auth()->user()->member;
        abort_if(! $member, 403, 'Akun ini belum punya profil anggota.');

        $tab = in_array($request->tab, ['baca', 'selesai']) ? $request->tab : 'semua';
        $urut = in_array($request->urut, ['judul', 'progres']) ? $request->urut : 'terbaru';

        // Sesi terakhir untuk setiap file digital
        $idTerakhir = OnlineReading::where('member_id', $member->id)
            ->selectRaw('MAX(id) as id')->groupBy('book_file_id')->pluck('id');

        $durasi = OnlineReading::where('member_id', $member->id)
            ->selectRaw('book_file_id, SUM(durasi_detik) as total')
            ->groupBy('book_file_id')->pluck('total', 'book_file_id');

        $semua = OnlineReading::with(['bookFile.book.authors', 'bookFile.book.categories', 'bookFile.book.publisher'])
            ->whereIn('id', $idTerakhir)->get()
            ->filter(fn ($r) => $r->bookFile?->book)
            ->map(function ($r) use ($durasi) {
                $total = max(1, (int) $r->bookFile->book->jumlah_halaman);
                $r->persen = min(100, (int) round($r->halaman_terakhir / $total * 100));
                $r->selesai = $r->persen >= 100;
                $r->durasi_total = (int) ($durasi[$r->book_file_id] ?? 0);

                return $r;
            });

        $jumlah = [
            'semua'   => $semua->count(),
            'baca'    => $semua->where('selesai', false)->count(),
            'selesai' => $semua->where('selesai', true)->count(),
        ];

        $daftar = $semua
            ->when($tab === 'baca', fn ($c) => $c->where('selesai', false))
            ->when($tab === 'selesai', fn ($c) => $c->where('selesai', true))
            ->when($request->q, function ($c, $q) {
                $q = mb_strtolower($q);

                return $c->filter(fn ($r) => str_contains(mb_strtolower($r->bookFile->book->judul), $q)
                    || str_contains(mb_strtolower($r->bookFile->book->authors->pluck('nama_penulis')->join(' ')), $q));
            });

        $daftar = match ($urut) {
            'judul'   => $daftar->sortBy(fn ($r) => mb_strtolower($r->bookFile->book->judul)),
            'progres' => $daftar->sortByDesc('persen'),
            default   => $daftar->sortByDesc('waktu_mulai'),
        };

        return view('anggota.riwayat.index', [
            'daftar' => $daftar->values(),
            'jumlah' => $jumlah,
            'tab'    => $tab,
            'urut'   => $urut,
        ]);
    }
}