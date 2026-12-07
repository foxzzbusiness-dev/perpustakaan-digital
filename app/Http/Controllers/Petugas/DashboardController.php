<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\Member;

class DashboardController extends Controller
{
    public function index()
    {
        return view('petugas.dashboard', [
            'tersedia'    => (int) Book::sum('stok_tersedia'),
            'totalStok'   => (int) Book::sum('total_stok'),
            'pinjamAktif' => Borrowing::where('status', 'Aktif')->count(),
            'anggota'     => Member::count(),
            'anggotaAktif' => Member::whereHas('user', fn ($u) => $u->where('status', 'active'))->count(),
            'berjalan'    => Borrowing::with(['member.user', 'items.bookCopy.book'])
                ->where('status', 'Aktif')->orderBy('batas_pengembalian')->take(3)->get(),
        ]);
    }
}