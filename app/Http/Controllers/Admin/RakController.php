<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bookshelf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RakController extends Controller
{
    public function index(Request $request)
    {
        $shelves = Bookshelf::withCount('copies')
            ->when($request->q, function ($query, $q) {
                $query->where(function ($w) use ($q) {
                    $w->where('kode_rak', 'like', "%{$q}%")
                      ->orWhere('nama_rak', 'like', "%{$q}%")
                      ->orWhere('keterangan', 'like', "%{$q}%");
                });
            })
            ->orderBy('kode_rak')
            ->paginate(6)
            ->withQueryString();

        return view('admin.rak.index', [
            'shelves' => $shelves,
            'total'   => Bookshelf::count(),
        ]);
    }

    public function create()
    {
        return view('admin.rak.form', [
            'shelf'  => new Bookshelf(),
            'copies' => collect(),
        ]);
    }

    public function store(Request $request)
    {
        Bookshelf::create($this->validated($request));

        return redirect()->route('admin.rak.index')->with('success', 'Rak buku berhasil ditambahkan.');
    }

    public function edit(Bookshelf $shelf)
    {
        $shelf->loadCount('copies');

        return view('admin.rak.form', [
            'shelf'  => $shelf,
            'copies' => $shelf->copies()->with('book')->orderBy('kode_barcode')->limit(5)->get(),
        ]);
    }

    public function update(Request $request, Bookshelf $shelf)
    {
        $shelf->update($this->validated($request, $shelf));

        return redirect()->route('admin.rak.index')->with('success', 'Rak buku berhasil diperbarui.');
    }

    public function destroy(Bookshelf $shelf)
    {
        if ($shelf->copies()->exists()) {
            return back()->with('error', 'Rak masih berisi eksemplar, jadi tidak dapat dihapus.');
        }

        try {
            $shelf->delete();
        } catch (QueryException $e) {
            return back()->with('error', 'Rak tidak dapat dihapus karena masih terhubung dengan data lain.');
        }

        return redirect()->route('admin.rak.index')->with('success', 'Rak buku berhasil dihapus.');
    }

    private function validated(Request $request, ?Bookshelf $shelf = null): array
    {
        return $request->validate([
            'kode_rak' => [
                'required', 'string', 'max:30',
                Rule::unique('bookshelves', 'kode_rak')->ignore($shelf?->id),
            ],
            'nama_rak'   => ['required', 'string', 'max:100'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'kode_rak.required' => 'Kode rak wajib diisi.',
            'kode_rak.unique'   => 'Kode rak ini sudah dipakai rak lain.',
            'nama_rak.required' => 'Nama rak wajib diisi.',
        ]);
    }
}