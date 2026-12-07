<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Author;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BookFile;
use App\Models\BorrowingItem;
use App\Models\Category;
use App\Models\Publisher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BukuController extends Controller
{
    public function index(Request $request)
    {
        $arsip = $request->status === 'arsip';

        $books = Book::with(['categories', 'publisher'])
            ->when($arsip, fn($q) => $q->onlyTrashed())
            ->when($request->q, function ($query, $q) {
                $query->where(function ($w) use ($q) {
                    $w->where('judul', 'like', "%{$q}%")
                        ->orWhere('isbn', 'like', "%{$q}%");
                });
            })
            ->when($request->kategori, fn($query, $k) =>
            $query->whereHas('categories', fn($c) => $c->where('categories.id', $k)))
            ->when($request->penerbit, fn($query, $p) =>
            $query->where('publisher_id', $p))
            ->orderBy('judul')
            ->paginate(6)
            ->withQueryString();

        return view('admin.buku.index', [
            'books'      => $books,
            'arsip'      => $arsip,
            'total'      => Book::count(),
            'categories' => Category::orderBy('nama_kategori')->get(),
            'publishers' => Publisher::orderBy('nama_penerbit')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.buku.form', $this->formData(new Book()));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $book = Book::create($data['buku'] + [
            'cover' => $this->simpanCover($request, $data['buku']['judul']),
        ]);

        $book->categories()->sync($data['kategori']);
        $book->authors()->sync($data['penulis']);

        return redirect()->route('admin.buku.index')->with('success', 'Buku berhasil ditambahkan.');
    }

    public function edit(Book $book)
    {
        $book->load(['categories', 'authors']);

        return view('admin.buku.form', $this->formData($book));
    }

    public function update(Request $request, Book $book)
    {
        $data = $this->validated($request, $book);

        if ($request->hasFile('cover')) {
            $this->hapusCover($book->cover);
            $data['buku']['cover'] = $this->simpanCover($request, $data['buku']['judul']);
        }

        $book->update($data['buku']);
        $book->categories()->sync($data['kategori']);
        $book->authors()->sync($data['penulis']);

        return redirect()->route('admin.buku.index')->with('success', 'Perubahan buku berhasil disimpan.');
    }

    public function destroy(Book $book)
    {
        $copyIds = $book->copies()->pluck('id');

        // 1. Masih ada yang dipinjam: tolak
        $aktif = BorrowingItem::whereIn('book_copy_id', $copyIds)->where('status', 'Dipinjam')->count();
        if ($aktif > 0) {
            return back()->with('error', "Buku ini masih dipinjam ({$aktif} eksemplar). Minta petugas memprosesnya di menu Pelayanan > Kembalikan dulu.");
        }

        // 2. Pernah dipinjam: arsipkan, riwayat tetap utuh
        if (BorrowingItem::whereIn('book_copy_id', $copyIds)->exists()) {
            $book->delete();

            return back()->with('success', 'Buku diarsipkan karena punya riwayat peminjaman. Catatan peminjaman tetap utuh dan buku bisa dipulihkan dari filter Diarsipkan.');
        }

        // 3. Tidak pernah dipinjam: hapus permanen
        $berkas = BookFile::where('book_id', $book->id)->get();
        $cover = $book->cover;

        try {
            DB::transaction(function () use ($book, $berkas) {
                DB::table('book_chapters')->whereIn('book_file_id', $berkas->pluck('id'))->delete();
                DB::table('online_readings')->whereIn('book_file_id', $berkas->pluck('id'))->delete();
                DB::table('reading_histories')->where('book_id', $book->id)->delete();
                DB::table('book_files')->where('book_id', $book->id)->delete();
                BookCopy::where('book_id', $book->id)->delete();
                $book->categories()->detach();
                $book->authors()->detach();
                $book->forceDelete();
            });
        } catch (\Illuminate\Database\QueryException $e) {
            return back()->with('error', 'Buku tidak dapat dihapus karena masih terhubung dengan data lain.');
        }

        foreach ($berkas as $f) {
            Storage::disk('public')->delete($f->file_path);
        }
        $this->hapusCover($cover);

        return back()->with('success', 'Buku beserta eksemplar, file, dan riwayat bacanya dihapus permanen.');
    }

    public function restore(Book $book)
    {
        $book->restore();

        return redirect()->route('admin.buku.index')->with('success', 'Buku dipulihkan dan muncul kembali di katalog.');
    }

    /* ---------- helper ---------- */

    private function formData(Book $book): array
    {
        return [
            'book'       => $book,
            'publishers' => Publisher::orderBy('nama_penerbit')->get(),
            'categories' => Category::orderBy('nama_kategori')->get(),
            'authors'    => Author::orderBy('nama_penulis')->get(),
        ];
    }

    private function validated(Request $request, ?Book $book = null): array
    {
        $v = $request->validate([
            'judul'          => ['required', 'string', 'max:200'],
            'isbn'           => ['required', 'string', 'max:20', Rule::unique('books', 'isbn')->ignore($book?->id)],
            'deskripsi'      => ['nullable', 'string'],
            'tahun_terbit'   => ['required', 'integer', 'between:1900,' . (now()->year + 1)],
            'edisi'          => ['nullable', 'string', 'max:50'],
            'bahasa'         => ['required', 'string', 'max:50'],
            'jumlah_halaman' => ['required', 'integer', 'min:1'],
            'harga'          => ['required', 'numeric', 'min:0'],
            'publisher_id'   => ['required', 'exists:publishers,id'],
            'kategori'       => ['required', 'array', 'min:1'],
            'kategori.*'     => ['exists:categories,id'],
            'penulis'        => ['nullable', 'array'],
            'penulis.*'      => ['exists:authors,id'],
            'cover'          => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'isbn.unique'       => 'ISBN ini sudah dipakai buku lain.',
            'kategori.required' => 'Pilih minimal satu kategori.',
            'cover.max'         => 'Ukuran cover maksimal 2 MB.',
            'cover.image'       => 'File cover harus berupa gambar JPG atau PNG.',
        ]);

        return [
            'buku' => collect($v)->only([
                'judul',
                'isbn',
                'deskripsi',
                'tahun_terbit',
                'edisi',
                'bahasa',
                'jumlah_halaman',
                'harga',
                'publisher_id',
            ])->all(),
            'kategori' => $v['kategori'],
            'penulis'  => $v['penulis'] ?? [],
        ];
    }

    private function simpanCover(Request $request, string $judul): ?string
    {
        if (! $request->hasFile('cover')) {
            return null;
        }

        $file = $request->file('cover');
        $nama = Str::slug($judul) . '-' . time() . '.' . $file->extension();
        $file->storeAs('covers', $nama, 'public');

        return $nama;
    }

    private function hapusCover(?string $nama): void
    {
        if ($nama) {
            Storage::disk('public')->delete('covers/' . $nama);
        }
    }
}
