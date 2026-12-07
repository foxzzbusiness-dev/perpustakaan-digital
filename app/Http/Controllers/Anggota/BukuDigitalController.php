<?php

namespace App\Http\Controllers\Anggota;

use App\Http\Controllers\Controller;
use App\Models\Book;
use Illuminate\Http\Request;

class BukuDigitalController extends Controller
{
    public function index(Request $request)
    {
        $format = in_array($request->format, ['pdf', 'epub']) ? $request->format : null;

        $books = Book::with(['authors', 'categories', 'publisher', 'files'])
            ->whereHas('files', fn ($f) => $format ? $f->where('format', $format) : $f)
            ->when($request->q, function ($query, $q) {
                $query->where(function ($w) use ($q) {
                    $w->where('judul', 'like', "%{$q}%")
                      ->orWhereHas('authors', fn ($a) => $a->where('nama_penulis', 'like', "%{$q}%"));
                });
            })
            ->orderBy('judul')
            ->paginate(6)
            ->withQueryString();

        return view('anggota.digital.index', [
            'books'  => $books,
            'format' => $format,
        ]);
    }
}