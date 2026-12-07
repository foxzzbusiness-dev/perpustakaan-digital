<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FileDigitalController extends Controller
{
    public function index(Request $request)
    {
        $files = BookFile::with('book')
            ->when($request->q, function ($query, $q) {
                $query->where(function ($w) use ($q) {
                    $w->where('nama_file', 'like', "%{$q}%")
                        ->orWhereHas('book', fn($b) => $b->where('judul', 'like', "%{$q}%"));
                });
            })
            ->when($request->format, fn($query, $f) => $query->where('format', $f))
            ->orderBy('nama_file')
            ->paginate(8)
            ->withQueryString();

        return view('admin.file.index', [
            'files' => $files,
            'total' => BookFile::count(),
        ]);
    }

    public function create()
    {
        return view('admin.file.form', [
            'file'  => new BookFile(),
            'books' => Book::orderBy('judul')->get(['id', 'judul']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(wajibFile: true), $this->messages());
        $upload = $request->file('file');

        $info = $this->simpan($upload, $data['book_id']);

        $file = BookFile::create([
            'book_id'       => $data['book_id'],
            'nama_file'     => $data['nama_file'] ?: $upload->getClientOriginalName(),
            'lokasi_berkas' => 'Penyimpanan lokal',
        ] + $info);

        $this->simpanBab($file, $request->input('daftar_isi'));

        return redirect()->route('admin.file.index')->with('success', 'File digital berhasil ditambahkan.');
    }

    public function edit(BookFile $file)
    {
        $file->loadCount('readings')->load('chapters');

        return view('admin.file.form', [
            'file'  => $file,
            'books' => Book::orderBy('judul')->get(['id', 'judul']),
        ]);
    }

    public function update(Request $request, BookFile $file)
    {
        $data = $request->validate($this->rules(wajibFile: false), $this->messages());

        $baru = [
            'book_id'   => $data['book_id'],
            'nama_file' => $data['nama_file'] ?: $file->nama_file,
        ];

        if ($request->hasFile('file')) {
            $lama = $file->file_path;
            $baru += $this->simpan($request->file('file'), $data['book_id']);
            $baru['lokasi_berkas'] = 'Penyimpanan lokal';
            $file->update($baru);
            $this->hapusBerkas($lama);
        } else {
            $file->update($baru);
        }

        $this->simpanBab($file, $request->input('daftar_isi'));
        return redirect()->route('admin.file.index')->with('success', 'File digital berhasil diperbarui.');
    }

    public function destroy(Request $request, BookFile $file)
    {
        $sesi = $file->readings()->count();

        if ($sesi > 0 && ! $request->boolean('paksa')) {
            return back()->with('error', "File ini punya {$sesi} riwayat baca. Gunakan hapus dengan konfirmasi untuk ikut menghapus riwayatnya.");
        }

        $path = $file->file_path;

        DB::transaction(function () use ($file) {
            $file->readings()->delete();
            $file->delete();
        });

        $this->hapusBerkas($path);

        return redirect()->route('admin.file.index')->with('success', 'File digital dan riwayat bacanya berhasil dihapus.');
    }

    /* ---------- helper ---------- */

    private function rules(bool $wajibFile): array
    {
        return [
            'book_id'   => ['required', 'exists:books,id'],
            'nama_file' => ['nullable', 'string', 'max:150'],
            'file'      => [$wajibFile ? 'required' : 'nullable', 'file', 'extensions:pdf,epub', 'max:51200'],
            'daftar_isi' => ['nullable', 'string', 'max:5000'],
        ];
    }

    private function messages(): array
    {
        return [
            'book_id.required' => 'Pilih buku terlebih dahulu.',
            'file.required'    => 'Pilih file PDF atau EPUB untuk diunggah.',
            'file.extensions'  => 'File harus berformat PDF atau EPUB.',
            'file.max'         => 'Ukuran file maksimal 50 MB.',
            'file.uploaded'    => 'File gagal diunggah. Cek batas upload_max_filesize di php.ini.',
        ];
    }

    private function simpan($upload, int $bookId): array
    {
        $book = Book::find($bookId);
        $ext  = strtolower($upload->getClientOriginalExtension());
        $nama = Str::slug($book->judul) . '-' . time() . '.' . $ext;
        $size = $upload->getSize();

        $upload->storeAs('books', $nama, 'public');

        return [
            'file_path'   => 'books/' . $nama,
            'format'      => $ext,
            'ukuran_file' => $size,
        ];
    }

    private function hapusBerkas(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }

    /** Format per baris: "Judul bab | halaman" */
    private function simpanBab(BookFile $file, ?string $teks): void
    {
        $file->chapters()->delete();

        $urutan = 0;
        foreach (preg_split('/\R/', (string) $teks) as $baris) {
            $baris = trim($baris);
            if ($baris === '') {
                continue;
            }

            [$judul, $hal] = array_pad(array_map('trim', explode('|', $baris, 2)), 2, '1');

            $file->chapters()->create([
                'judul'   => mb_substr($judul, 0, 200),
                'halaman' => max(1, (int) $hal),
                'urutan'  => ++$urutan,
            ]);
        }
    }
}
