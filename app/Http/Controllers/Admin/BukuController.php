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
            ->withCount('copies')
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

    public function show(Book $book)
    {
        $book->load(['publisher', 'categories', 'authors']);

        $copies = $book->copies()
            ->with('bookshelf')
            ->orderBy('kode_barcode')
            ->paginate(5)
            ->withQueryString();

        return view('admin.buku.show', [
            'book'   => $book,
            'copies' => $copies,
        ]);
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
            'judul' => ['required', 'string', 'max:200'],
            'isbn'  => [
                'nullable',
                'string',
                'max:20',
                'regex:/^[0-9\-]+$/',   // hanya angka dan tanda hubung
                function ($attribute, $value, $fail) {
                    $digits = str_replace('-', '', $value);

                    if (! preg_match('/^(\d{10}|\d{13})$/', $digits)) {
                        $fail('ISBN harus terdiri dari 10 atau 13 angka (tanda hubung tidak dihitung).');
                    }
                },
                Rule::unique('books', 'isbn')->ignore($book?->id),
            ],
            'deskripsi'      => ['nullable', 'string'],
            'tahun_terbit'   => ['nullable', 'integer', 'between:1900,' . (now()->year + 1)],
            'edisi'          => ['nullable', 'string', 'max:50'],
            'bahasa'         => ['required', 'string', 'max:50'],
            'jumlah_halaman' => ['nullable', 'integer', 'min:1'],
            'harga'          => ['required', 'numeric', 'min:0'],

            // Penerbit opsional
            'publisher_id' => [
                'nullable',
                Rule::exists('publishers', 'id')->whereNull('deleted_at'),
            ],

            // Kategori dan penulis wajib, minimal satu
            'kategori'   => ['required', 'array', 'min:1'],
            'kategori.*' => ['exists:categories,id'],
            'penulis'    => ['nullable', 'array', 'min:1'],
            'penulis.*'  => [Rule::exists('authors', 'id')->whereNull('deleted_at')],

            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'judul.required' => 'Judul buku belum diisi.',
            'judul.string'   => 'Judul buku harus berupa teks.',
            'judul.max'      => 'Judul buku maksimal 200 karakter.',

            'isbn.string' => 'ISBN harus berupa teks.',
            'isbn.max'    => 'ISBN maksimal 20 karakter.',
            'isbn.regex'  => 'ISBN hanya boleh berisi angka dan tanda hubung (-).',
            'isbn.unique' => 'ISBN ini sudah dipakai buku lain (termasuk buku yang diarsipkan).',

            'deskripsi.string' => 'Deskripsi harus berupa teks.',

            'tahun_terbit.required' => 'Tahun terbit belum diisi.',
            'tahun_terbit.integer'  => 'Tahun terbit harus berupa angka.',
            'tahun_terbit.between'  => 'Tahun terbit harus antara 1900 sampai ' . (now()->year + 1) . '.',

            'edisi.string' => 'Edisi harus berupa teks.',
            'edisi.max'    => 'Edisi maksimal 50 karakter.',

            'bahasa.required' => 'Bahasa belum diisi.',
            'bahasa.string'   => 'Bahasa harus berupa teks.',
            'bahasa.max'      => 'Bahasa maksimal 50 karakter.',

            'jumlah_halaman.required' => 'Jumlah halaman belum diisi.',
            'jumlah_halaman.integer'  => 'Jumlah halaman harus berupa angka bulat.',
            'jumlah_halaman.min'      => 'Jumlah halaman minimal 1.',

            'harga.required' => 'Harga belum diisi.',
            'harga.numeric'  => 'Harga harus berupa angka.',
            'harga.min'      => 'Harga tidak boleh negatif.',

            'publisher_id.exists' => 'Penerbit yang dipilih tidak valid atau sudah diarsipkan.',

            'kategori.required' => 'Pilih minimal satu kategori.',
            'kategori.array'    => 'Format kategori tidak valid.',
            'kategori.min'      => 'Pilih minimal satu kategori.',
            'kategori.*.exists' => 'Kategori yang dipilih tidak valid.',

            'penulis.required' => 'Pilih minimal satu penulis.',
            'penulis.array'    => 'Format penulis tidak valid.',
            'penulis.min'      => 'Pilih minimal satu penulis.',
            'penulis.*.exists' => 'Penulis yang dipilih tidak valid atau sudah diarsipkan.',

            'cover.image' => 'File cover harus berupa gambar JPG atau PNG.',
            'cover.mimes' => 'Cover harus berformat JPG, JPEG, atau PNG.',
            'cover.max'   => 'Ukuran cover maksimal 2 MB.',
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
            ])->all() + [
                // Dipastikan ada supaya mengosongkan penerbit/ISBN saat edit benar-benar tersimpan
                'publisher_id' => $v['publisher_id'] ?? null,
            ],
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
