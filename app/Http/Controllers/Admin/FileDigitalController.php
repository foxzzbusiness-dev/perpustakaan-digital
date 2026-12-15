<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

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
        $link = $request->input('sumber') === 'link';
        $data = $request->validate($this->rules($link, wajibFile: ! $link), $this->messages());

        $info = $link
            ? $this->infoLink($data)
            : $this->simpan($request->file('file'), $data['book_id']);

        $nama = $data['nama_file'] ?: ($link
            ? $this->namaDefaultLink($data)
            : $request->file('file')->getClientOriginalName());

        $file = BookFile::create(['book_id' => $data['book_id'], 'nama_file' => $nama] + $info);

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
        $link = $request->input('sumber') === 'link';

        // Dari tautan kembali ke unggah: file wajib dipilih
        $wajibFile = ! $link && $file->sumber === 'link';

        $data = $request->validate($this->rules($link, $wajibFile), $this->messages());

        $baru = [
            'book_id'   => $data['book_id'],
            'nama_file' => $data['nama_file'] ?: $file->nama_file,
        ];
        $hapus = null;

        if ($link) {
            $hapus = $file->file_path; // tadinya unggah: berkas lama dibuang
            $baru += $this->infoLink($data);
        } elseif ($request->hasFile('file')) {
            $hapus = $file->file_path;
            $baru += $this->simpan($request->file('file'), $data['book_id']);
        }

        $file->update($baru);
        $this->hapusBerkas($hapus);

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

    private function rules(bool $link, bool $wajibFile): array
    {
        return [
            'book_id' => ['required', Rule::exists('books', 'id')->whereNull('deleted_at')],
            'nama_file' => ['nullable', 'string', 'max:150'],
            'sumber' => ['required', Rule::in(['upload', 'link'])],

            // Unggah: maksimal 50 MB
            'file' => $link
                ? ['nullable']
                : [$wajibFile ? 'required' : 'nullable', 'file', 'extensions:pdf,epub', 'mimes:pdf,epub', 'max:51200'],

            // Tautan: untuk file lebih dari 50 MB
            'url_eksternal' => $link ? ['required', 'url:https', 'max:500'] : ['nullable'],
            'format'        => $link ? ['required', Rule::in(['pdf', 'epub'])] : ['nullable'],

            'daftar_isi' => ['nullable', 'string', 'max:5000'],
        ];
    }

    private function messages(): array
    {
        return [
            'book_id.required' => 'Buku belum dipilih.',
            'book_id.exists'   => 'Buku yang dipilih tidak valid atau sudah diarsipkan.',

            'nama_file.string' => 'Nama file harus berupa teks.',
            'nama_file.max'    => 'Nama file maksimal 150 karakter.',

            'sumber.required' => 'Pilih cara menambahkan file: unggah atau tautan.',
            'sumber.in'       => 'Cara menambahkan file tidak valid.',

            'file.required'   => 'File belum dipilih. Pilih file PDF atau EPUB, atau gunakan tautan.',
            'file.file'       => 'Yang diunggah harus berupa file.',
            'file.extensions' => 'File harus berformat PDF atau EPUB.',
            'file.mimes'      => 'Isi file tidak sesuai, harus berupa PDF atau EPUB.',
            'file.max'        => 'Ukuran file melebihi 50 MB. Gunakan tautan (misalnya Google Drive) untuk file yang lebih besar.',
            'file.uploaded'   => 'File gagal diunggah. Cek batas upload_max_filesize dan post_max_size di php.ini.',

            'url_eksternal.required' => 'Tautan file belum diisi.',
            'url_eksternal.url'      => 'Tautan harus berupa alamat https yang valid, contoh: https://drive.google.com/...',
            'url_eksternal.max'      => 'Tautan maksimal 500 karakter.',

            'format.required' => 'Format file belum dipilih.',
            'format.in'       => 'Format harus PDF atau EPUB.',

            'daftar_isi.string' => 'Daftar isi harus berupa teks.',
            'daftar_isi.max'    => 'Daftar isi maksimal 5000 karakter.',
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
            'sumber'        => 'upload',
            'file_path'     => 'books/' . $nama,
            'url_eksternal' => null,
            'format'        => $ext,
            'ukuran_file'   => $size,
            'lokasi_berkas' => 'Penyimpanan lokal',
        ];
    }

    private function infoLink(array $data): array
    {
        return [
            'sumber'        => 'link',
            'file_path'     => null,
            'url_eksternal' => $data['url_eksternal'],
            'format'        => $data['format'],
            'ukuran_file'   => 0,
            'lokasi_berkas' => 'Tautan eksternal',
        ];
    }

    private function namaDefaultLink(array $data): string
    {
        $judul = Book::find($data['book_id'])?->judul ?? 'File digital';

        return Str::limit($judul, 100, '') . ' (' . strtoupper($data['format']) . ')';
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