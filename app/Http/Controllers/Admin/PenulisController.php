<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Author;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PenulisController extends Controller
{
    public function index(Request $request)
    {
        $arsip = $request->status === 'arsip' && Gate::allows('admin');

        $authors = Author::query()
            ->when($arsip, fn ($q) => $q->onlyTrashed())
            ->when($request->q, fn ($q, $kata) => $q->where(function ($w) use ($kata) {
                $w->where('nama_penulis', 'like', "%{$kata}%")
                  ->orWhere('biografi', 'like', "%{$kata}%");
            }))
            ->orderBy('nama_penulis')
            ->orderBy('id')
            ->paginate(6)
            ->withQueryString();

        return view('admin.penulis.index', [
            'authors' => $authors,
            'arsip'   => $arsip,
            'total'   => Author::count(),
        ]);
    }

    public function create()
    {
        return view('admin.penulis.form', [
            'author' => new Author(),
            'books'  => collect(),
        ]);
    }

    public function store(Request $request)
    {
        Author::create($this->validated($request));

        return redirect()->route('admin.penulis.index')->with('success', 'Penulis berhasil ditambahkan.');
    }

    public function edit(Author $author)
    {
        $author->loadCount('books');

        return view('admin.penulis.form', [
            'author' => $author,
            'books'  => $author->books()->orderBy('judul')->limit(5)->get(),
        ]);
    }

    public function update(Request $request, Author $author)
    {
        $author->update($this->validated($request, $author));

        return redirect()->route('admin.penulis.index')->with('success', 'Penulis berhasil diperbarui.');
    }

    public function destroy(Author $author)
    {
        $author->delete();

        return redirect()->route('admin.penulis.index')->with('success', 'Penulis berhasil diarsipkan.');
    }

    public function restore(Author $author)
    {
        $author->restore();

        return redirect()->route('admin.penulis.index')->with('success', 'Penulis berhasil dipulihkan.');
    }

    private function validated(Request $request, ?Author $author = null): array
    {
        // Rapikan spasi pada nama, dan rapikan biografi
        $request->merge([
            'nama_penulis' => preg_replace('/\s+/u', ' ', trim((string) $request->input('nama_penulis'))),
            'biografi'     => trim((string) $request->input('biografi')),
        ]);

        $nama = $request->input('nama_penulis');

        // Apakah sudah ada penulis lain dengan nama yang sama (termasuk yang diarsipkan)?
        $namaKembar = $nama !== '' && Author::withTrashed()
            ->where('nama_penulis', $nama)
            ->when($author, fn ($q) => $q->where('id', '!=', $author->id))
            ->exists();

        return $request->validate([
            // Nama boleh sama dengan penulis lain
            'nama_penulis' => ['required', 'string', 'max:150'],

            // Biografi wajib kalau nama kembar, supaya bisa dibedakan
            'biografi' => [
                Rule::requiredIf($namaKembar),
                'nullable',
                'string',
                'max:1000',
            ],
        ], [
            'nama_penulis.required' => 'Nama penulis belum diisi.',
            'nama_penulis.string'   => 'Nama penulis harus berupa teks.',
            'nama_penulis.max'      => 'Nama penulis maksimal 150 karakter.',

            'biografi.required' => 'Sudah ada penulis dengan nama yang sama. Isi biografi singkat untuk membedakannya.',
            'biografi.string'   => 'Biografi harus berupa teks.',
            'biografi.max'      => 'Biografi maksimal 1000 karakter.',
        ]);
    }
}