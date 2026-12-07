<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Category;
use App\Models\OnlineReading;

class BerandaController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $member = $user?->role?->nama_role === 'anggota' ? $user->member : null;

        $terakhir = $member
            ? OnlineReading::with('bookFile.book.authors')
                ->where('member_id', $member->id)->latest('waktu_mulai')->first()
            : null;

        $bukuTerakhir = $terakhir?->bookFile?->book;
        $kategoriIds = $bukuTerakhir
            ? $bukuTerakhir->categories()->pluck('categories.id')
            : collect();

        $rekomendasi = Book::with(['authors', 'categories', 'publisher', 'files'])
            ->when($bukuTerakhir, fn ($q) => $q->where('id', '!=', $bukuTerakhir->id))
            ->when($kategoriIds->isNotEmpty(), fn ($q) => $q
                ->withExists(['categories as cocok' => fn ($c) => $c->whereIn('categories.id', $kategoriIds)])
                ->orderByDesc('cocok'))
            ->latest('id')
            ->take(4)
            ->get();

        return view('anggota.beranda', [
            'user'        => $user,
            'member'      => $member,
            'terakhir'    => $terakhir,
            'rekomendasi' => $rekomendasi,
            'kategori'    => Category::orderBy('nama_kategori')->get(),
        ]);
    }
}