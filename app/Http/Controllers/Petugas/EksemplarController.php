<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Bookshelf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EksemplarController extends Controller
{
    public function index(Request $request)
    {
        $copies = BookCopy::with(['book', 'bookshelf'])
            ->when($request->q, function ($query, $q) {
                $query->where(function ($w) use ($q) {
                    $w->where('kode_barcode', 'like', "%{$q}%")
                      ->orWhereHas('book', fn ($b) => $b->where('judul', 'like', "%{$q}%"));
                });
            })
            ->when($request->status, fn ($query, $s) => $query->where('status', $s))
            ->orderBy('kode_barcode')
            ->paginate(8)
            ->withQueryString();

        return view('petugas.eksemplar.index', [
            'copies'   => $copies,
            'total'    => BookCopy::count(),
            'statuses' => $this->enumOptions('status', ['tersedia', 'dipinjam']),
        ]);
    }

    public function edit(BookCopy $copy)
    {
        $copy->load('book');

        return view('petugas.eksemplar.form', [
            'copy'     => $copy,
            'shelves'  => Bookshelf::orderBy('kode_rak')->get(),
            'kondisis' => $this->enumOptions('kondisi', ['bagus', 'rusak']),
            'statuses' => $this->enumOptions('status', ['tersedia', 'dipinjam']),
        ]);
    }

    public function update(Request $request, BookCopy $copy)
    {
        $data = $request->validate([
            'bookshelf_id' => ['required', 'exists:bookshelves,id'],
            'kondisi'      => ['required', Rule::in($this->enumOptions('kondisi', ['bagus', 'rusak']))],
            'status'       => ['required', Rule::in($this->enumOptions('status', ['tersedia', 'dipinjam']))],
        ]);

        $copy->update($data);
        Book::syncStock($copy->book_id);

        return redirect()->route('petugas.eksemplar.index')->with('success', 'Eksemplar berhasil diperbarui.');
    }

    private function enumOptions(string $kolom, array $cadangan): array
    {
        $row = DB::selectOne('SHOW COLUMNS FROM book_copies WHERE Field = ?', [$kolom]);

        if ($row && preg_match("/^enum\((.*)\)$/i", $row->Type, $m)) {
            return array_map(fn ($v) => trim($v, "'"), explode(',', $m[1]));
        }

        return $cadangan;
    }
}