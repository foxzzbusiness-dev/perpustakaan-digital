<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\Book;
use Illuminate\Http\Request;

class BukuController extends Controller
{
    public function index(Request $request)
    {
        $books = Book::with(['authors', 'categories', 'publisher'])
            ->when($request->q, function ($query, $q) {
                $query->where(function ($w) use ($q) {
                    $w->where('judul', 'like', "%{$q}%")
                      ->orWhere('isbn', 'like', "%{$q}%")
                      ->orWhereHas('authors', fn ($a) => $a->where('nama_penulis', 'like', "%{$q}%"));
                });
            })
            ->orderBy('judul')
            ->paginate(8)
            ->withQueryString();

        return view('petugas.buku.index', ['books' => $books, 'total' => Book::count()]);
    }

    public function show(Book $book)
    {
        $book->load(['authors', 'categories', 'publisher', 'copies.bookshelf']);

        return view('petugas.buku.show', ['book' => $book]);
    }
}