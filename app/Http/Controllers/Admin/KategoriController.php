<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KategoriController extends Controller
{
    public function index(Request $request)
    {
        $categories = Category::withCount('books')
            ->when($request->q, fn($query, $q) => $query->where('nama_kategori', 'like', "%{$q}%"))
            ->orderBy('nama_kategori')
            ->paginate(6)
            ->withQueryString();

        return view('admin.kategori.index', [
            'categories' => $categories,
            'total'      => Category::count(),
        ]);
    }

    public function create()
    {
        return view('admin.kategori.form', [
            'category' => new Category(),
            'books'    => collect(),
        ]);
    }

    public function store(Request $request)
    {
        Category::create($this->validated($request));

        return redirect()->route('admin.kategori.index')->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function edit(Category $category)
    {
        $category->loadCount('books');

        return view('admin.kategori.form', [
            'category' => $category,
            'books'    => $category->books()->orderBy('judul')->limit(5)->get(),
        ]);
    }

    public function update(Request $request, Category $category)
    {
        $category->update($this->validated($request, $category));

        return redirect()->route('admin.kategori.index')->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Category $category)
    {
        if ($category->books()->exists()) {
            return back()->with('error', 'Kategori masih digunakan oleh buku, jadi tidak dapat dihapus.');
        }

        try {
            $category->delete();
        } catch (QueryException $e) {
            return back()->with('error', 'Kategori tidak dapat dihapus karena masih terhubung dengan data lain.');
        }

        return redirect()->route('admin.kategori.index')->with('success', 'Kategori berhasil dihapus.');
    }

    private function validated(Request $request, ?Category $category = null): array
    {
        // Rapikan spasi: hapus spasi di awal/akhir dan ubah spasi ganda jadi satu
        $request->merge([
            'nama_kategori' => preg_replace('/\s+/u', ' ', trim((string) $request->input('nama_kategori'))),
        ]);

        return $request->validate([
            'nama_kategori' => [
                'required',
                'string',
                'max:100',
                Rule::unique('categories', 'nama_kategori')->ignore($category?->id),
            ],
        ], [
            'nama_kategori.required' => 'Nama kategori belum diisi.',
            'nama_kategori.string'   => 'Nama kategori harus berupa teks.',
            'nama_kategori.max'      => 'Nama kategori maksimal 100 karakter.',
            'nama_kategori.unique'   => 'Nama kategori ini sudah ada.',
        ]);
    }
}
