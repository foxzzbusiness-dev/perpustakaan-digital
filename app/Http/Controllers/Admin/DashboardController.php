<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Category;
use App\Models\Member;
use App\Models\OnlineReading;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $mulai = now()->subDays(6)->startOfDay();

        $perHari = OnlineReading::selectRaw('DATE(waktu_mulai) as tgl, COUNT(*) as total')
            ->where('waktu_mulai', '>=', $mulai)
            ->groupBy('tgl')
            ->pluck('total', 'tgl');

        $grafik = collect(range(6, 0))->map(function ($i) use ($perHari) {
            $hari = now()->subDays($i);

            return [
                'label' => $hari->isoFormat('ddd'),
                'total' => (int) ($perHari[$hari->toDateString()] ?? 0),
            ];
        });

        $stat = [
            'judul'    => Book::count(),
            'stok'     => (int) Book::sum('total_stok'),
            'tersedia' => (int) Book::sum('stok_tersedia'),
            'anggota'  => Member::count(),
            'petugas'  => User::where('role_id', 2)->count(),
            'kategori' => Category::count(),
            'sesi'     => OnlineReading::whereDate('waktu_mulai', today())->count(),
        ];

        $komposisi = Category::withCount('books')
            ->orderByDesc('books_count')
            ->take(5)
            ->get();

        $aktivitas = OnlineReading::with(['member.user', 'bookFile.book'])
            ->latest('waktu_mulai')
            ->take(4)
            ->get();

        return view('admin.dashboard', [
            'stat'      => $stat,
            'grafik'    => $grafik,
            'maxGrafik' => max(1, $grafik->max('total')),
            'komposisi' => $komposisi,
            'maxKomp'   => max(1, $komposisi->max('books_count') ?? 1),
            'aktivitas' => $aktivitas,
            'mulai'     => $mulai,
        ]);
    }
}