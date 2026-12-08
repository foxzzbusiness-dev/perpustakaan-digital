<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\Request;

class KatalogController extends Controller
{
    private const BATAS_TAMU = 8;

    public function index(Request $request)
    {
        $penuh = auth()->check();
        $urut = in_array($request->urut, ['judul_asc', 'judul_desc']) ? $request->urut : 'terbaru';
        $format = in_array($request->format, ['cetak', 'digital']) ? $request->format : null;

        $query = Book::with(['authors', 'categories', 'publisher', 'files'])
            ->when($request->q, function ($query, $q) {
                $query->where(function ($w) use ($q) {
                    $w->where('judul', 'like', "%{$q}%")
                        ->orWhere('isbn', 'like', "%{$q}%")
                        ->orWhereHas('authors', fn($a) => $a->where('nama_penulis', 'like', "%{$q}%"));
                });
            })
            ->when($request->kategori, fn($query, $k) =>
            $query->whereHas('categories', fn($c) => $c->where('categories.id', $k)))
            ->when($format === 'digital', fn($query) => $query->whereHas('files'))
            ->when($format === 'cetak', fn($query) => $query->where('total_stok', '>', 0))
            ->when($urut === 'judul_asc', fn($query) => $query->orderBy('judul'))
            ->when($urut === 'judul_desc', fn($query) => $query->orderByDesc('judul'))
            ->when($urut === 'terbaru', fn($query) => $query->latest('id'));

        $total = (clone $query)->count();
        $books = $penuh
            ? $query->paginate(8)->withQueryString()
            : $query->limit(self::BATAS_TAMU)->get();

        return view('anggota.katalog.index', [
            'books'    => $books,
            'total'    => $total,
            'penuh'    => $penuh,
            'batas'    => self::BATAS_TAMU,
            'urut'     => $urut,
            'format'   => $format,
            'kategori' => Category::orderBy('nama_kategori')->get(),
        ]);
    }

    public function show(Book $book)
    {
        $book->load(['authors', 'categories', 'publisher', 'files']);

        $user = auth()->user();

        $copies = $user
            ? $book->copies()->with('bookshelf')->orderBy('kode_barcode')->get()
            : collect();

        return view('anggota.katalog.show', [
            'book'   => $book,
            'user'   => $user,
            'member' => $user?->member,
            'copies' => $copies,
        ]);
    }
    
}
