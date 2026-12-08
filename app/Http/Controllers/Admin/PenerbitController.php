<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Publisher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PenerbitController extends Controller
{
    public function index(Request $request)
    {
        $arsip = $request->status === 'arsip' && Gate::allows('admin');

        $publishers = Publisher::withCount('books')
            ->when($arsip, fn($q) => $q->onlyTrashed())
            ->when($request->q, fn($q, $kata) => $q->where('nama_penerbit', 'like', "%{$kata}%"))
            ->orderBy('nama_penerbit')
            ->paginate(6)
            ->withQueryString();

        return view('admin.penerbit.index', [
            'publishers' => $publishers,
            'arsip'      => $arsip,
            'total'      => Publisher::count(),
        ]);
    }

    public function create()
    {
        return view('admin.penerbit.form', [
            'publisher' => new Publisher(),
            'books'     => collect(),
        ]);
    }

    public function store(Request $request)
    {
        Publisher::create($this->validated($request));

        return redirect()->route('admin.penerbit.index')->with('success', 'Penerbit berhasil ditambahkan.');
    }

    public function edit(Publisher $publisher)
    {
        $publisher->loadCount('books');

        return view('admin.penerbit.form', [
            'publisher' => $publisher,
            'books'     => $publisher->books()->orderBy('judul')->limit(5)->get(),
        ]);
    }

    public function update(Request $request, Publisher $publisher)
    {
        $publisher->update($this->validated($request, $publisher));

        return redirect()->route('admin.penerbit.index')->with('success', 'Penerbit berhasil diperbarui.');
    }

    public function destroy(Publisher $publisher)
    {
        $publisher->delete();

        return redirect()->route('admin.penerbit.index')->with('success', 'Penerbit berhasil diarsipkan.');
    }

    public function restore(Publisher $publisher)
    {
        $publisher->restore();

        return redirect()->route('admin.penerbit.index')->with('success', 'Penerbit berhasil dipulihkan.');
    }

    private function validated(Request $request, ?Publisher $publisher = null): array
    {
        // Rapikan spasi: hapus spasi di awal/akhir dan ubah spasi ganda jadi satu
        $request->merge([
            'nama_penerbit' => preg_replace('/\s+/u', ' ', trim((string) $request->input('nama_penerbit'))),
        ]);

        return $request->validate([
            'nama_penerbit' => [
                'required',
                'string',
                'max:150',
                Rule::unique('publishers', 'nama_penerbit')->ignore($publisher?->id),
            ],
        ], [
            'nama_penerbit.required' => 'Nama penerbit belum diisi.',
            'nama_penerbit.string'   => 'Nama penerbit harus berupa teks.',
            'nama_penerbit.max'      => 'Nama penerbit maksimal 150 karakter.',
            'nama_penerbit.unique'   => 'Nama penerbit ini sudah ada (mungkin berada di arsip).',
        ]);
    }
}
