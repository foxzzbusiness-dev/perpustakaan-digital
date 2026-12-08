<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Bookshelf;
use Illuminate\Database\QueryException;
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
                        ->orWhereHas('book', fn($b) => $b->where('judul', 'like', "%{$q}%"));
                });
            })
            ->when($request->status, fn($query, $s) => $query->where('status', $s))
            ->orderBy('kode_barcode')
            ->paginate(8)
            ->withQueryString();

        return view('admin.eksemplar.index', [
            'copies'   => $copies,
            'total'    => BookCopy::count(),
            'statuses' => $this->enumOptions('status', ['tersedia', 'dipinjam']),
        ]);
    }

    public function create()
    {
        return view('admin.eksemplar.form', $this->formData(new BookCopy()) + $this->dataBarcode());
    }


    public function store(Request $request)
    {
        $data = $request->validate([
            'book_id' => [
                'required',
                Rule::exists('books', 'id')->whereNull('deleted_at'),
            ],
            'bookshelf_id' => ['required', 'exists:bookshelves,id'],
            'kondisi'      => ['required', Rule::in($this->enumOptions('kondisi', ['bagus', 'rusak']))],
            'status'       => ['required', Rule::in($this->enumOptions('status', ['tersedia', 'dipinjam']))],
            'jumlah'       => ['required', 'integer', 'min:1', 'max:100'],
        ], [
            'book_id.required' => 'Buku belum dipilih.',
            'book_id.exists'   => 'Buku yang dipilih tidak valid atau sudah diarsipkan.',

            'bookshelf_id.required' => 'Rak buku belum dipilih.',
            'bookshelf_id.exists'   => 'Rak buku yang dipilih tidak valid.',

            'kondisi.required' => 'Kondisi eksemplar belum dipilih.',
            'kondisi.in'       => 'Kondisi yang dipilih tidak valid.',

            'status.required' => 'Status eksemplar belum dipilih.',
            'status.in'       => 'Status yang dipilih tidak valid.',

            'jumlah.required' => 'Jumlah eksemplar belum diisi.',
            'jumlah.integer'  => 'Jumlah eksemplar harus berupa angka bulat.',
            'jumlah.min'      => 'Jumlah eksemplar minimal 1.',
            'jumlah.max'      => 'Jumlah eksemplar maksimal 100 sekali tambah.',
        ]);

        // Ambil data buku yang dipilih.
        $book = Book::findOrFail($data['book_id']);

        // Pastikan ISBN memiliki minimal 3 digit.
        $isbn = preg_replace('/\D/', '', $book->isbn ?? '');

        if (strlen($isbn) < 3) {
            return back()
                ->withErrors([
                    'book_id' => 'ISBN buku harus memiliki minimal 3 digit.',
                ])
                ->withInput();
        }

        // Buat awalan otomatis dari inisial judul dan 3 digit terakhir ISBN.
        $awalan = $this->kodeAwalBuku($book);
        $jumlah = (int) $data['jumlah'];

        // Simpan eksemplar menggunakan transaksi database.
        $daftarKode = DB::transaction(function () use ($data, $awalan, $jumlah) {

            // Cari nomor barcode tertinggi untuk awalan tersebut.
            $maks = 0;

            BookCopy::where('kode_barcode', 'like', $awalan . '-%')
                ->lockForUpdate()
                ->pluck('kode_barcode')
                ->each(function ($kode) use (&$maks, $awalan) {
                    $pecahan = $this->pecahKode($kode);

                    if ($pecahan && $pecahan[0] === $awalan) {
                        $maks = max($maks, $pecahan[1]);
                    }
                });

            $now = now();
            $baris = [];
            $daftar = [];

            // Buat barcode sesuai jumlah eksemplar.
            for ($i = 1; $i <= $jumlah; $i++) {
                $nomor = $maks + $i;

                $kodeBarcode = $awalan . '-' . str_pad(
                    $nomor,
                    3,
                    '0',
                    STR_PAD_LEFT
                );

                $daftar[] = $kodeBarcode;

                $baris[] = [
                    'book_id'      => $data['book_id'],
                    'bookshelf_id' => $data['bookshelf_id'],
                    'kode_barcode' => $kodeBarcode,
                    'kondisi'      => $data['kondisi'],
                    'status'       => $data['status'],
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ];
            }

            // Masukkan semua eksemplar sekaligus.
            BookCopy::insert($baris);

            return $daftar;
        });

        // Sinkronkan stok buku.
        Book::syncStock((int) $data['book_id']);

        $kodePertama = $daftarKode[0];
        $kodeTerakhir = end($daftarKode);

        // Catat aktivitas.
        \App\Models\ActivityLog::catat(
            'Eksemplar buku',
            'tambah',
            $jumlah === 1
                ? $kodePertama
                : "{$jumlah} eksemplar {$kodePertama} - {$kodeTerakhir}"
        );

        // Pesan berhasil.
        $pesan = $jumlah === 1
            ? "Eksemplar {$kodePertama} berhasil ditambahkan."
            : "{$jumlah} eksemplar berhasil ditambahkan ({$kodePertama} sampai {$kodeTerakhir}).";

        return redirect()
            ->route('admin.eksemplar.index')
            ->with('success', $pesan);
    }

    public function edit(BookCopy $copy)
    {
        $copy->loadCount('borrowingItems');

        return view(
            'admin.eksemplar.form',
            $this->formData($copy) + $this->dataBarcode()
        );
    }

    public function update(Request $request, BookCopy $copy)
    {
        $bukuLama = $copy->book_id;

        $data = $this->validatedEdit($request, $copy);

        // Ambil buku yang dipilih.
        $book = Book::findOrFail($data['book_id']);

        // Buat awalan berdasarkan judul dan ISBN.
        $awalan = $this->kodeAwalBuku($book);

        // Ambil nomor urut barcode saat ini.
        $nomor = $this->pecahKode($copy->kode_barcode);

        $nomorUrut = $nomor ? $nomor[1] : 1;

        // Jika buku diganti, cari nomor urut berikutnya.
        if ($bukuLama != $book->id) {
            $barcodeTerakhir = BookCopy::where('kode_barcode', 'like', $awalan . '-%')
                ->lockForUpdate()
                ->get(['kode_barcode']);

            $maks = 0;

            foreach ($barcodeTerakhir as $item) {
                $p = $this->pecahKode($item->kode_barcode);

                if ($p && $p[0] === $awalan) {
                    $maks = max($maks, $p[1]);
                }
            }

            $nomorUrut = $maks + 1;
        }

        // Bentuk barcode baru.
        $data['kode_barcode'] = $awalan . '-' . str_pad($nomorUrut, 3, '0', STR_PAD_LEFT);

        $copy->update($data);

        Book::syncStock($copy->book_id);

        if ($bukuLama != $copy->book_id) {
            Book::syncStock($bukuLama);
        }

        return redirect()
            ->route('admin.eksemplar.index')
            ->with('success', 'Eksemplar berhasil diperbarui.');
    }

    public function destroy(BookCopy $copy)
    {
        if ($copy->borrowingItems()->exists()) {
            return back()->with('error', 'Eksemplar punya riwayat peminjaman, jadi tidak dapat dihapus.');
        }

        $bookId = $copy->book_id;

        try {
            $copy->delete();
        } catch (QueryException $e) {
            return back()->with('error', 'Eksemplar tidak dapat dihapus karena masih terhubung dengan data lain.');
        }

        Book::syncStock($bookId);

        return redirect()->route('admin.eksemplar.index')->with('success', 'Eksemplar berhasil dihapus.');
    }

    /* ---------- helper ---------- */


    private function formData(BookCopy $copy): array
    {
        return [
            'copy' => $copy,

            // Mengambil identitas lengkap buku beserta relasinya.
            'books' => Book::with(['publisher', 'authors'])
                ->orderBy('judul')
                ->orderBy('id')
                ->get(),

            'shelves' => Bookshelf::orderBy('kode_rak')->get(),

            'kondisis' => $this->enumOptions(
                'kondisi',
                ['bagus', 'rusak']
            ),

            'statuses' => $this->enumOptions(
                'status',
                ['tersedia', 'dipinjam']
            ),
        ];
    }

    private function validatedEdit(Request $request, BookCopy $copy): array
    {
        return $request->validate([
            'book_id'      => ['required', 'exists:books,id'],
            'kode_barcode' => ['required', 'string', 'max:50', Rule::unique('book_copies', 'kode_barcode')->ignore($copy->id)],
            'bookshelf_id' => ['required', 'exists:bookshelves,id'],
            'kondisi'      => ['required', Rule::in($this->enumOptions('kondisi', ['bagus', 'rusak']))],
            'status'       => ['required', Rule::in($this->enumOptions('status', ['tersedia', 'dipinjam']))],
        ], [
            'book_id.required'      => 'Pilih buku terlebih dahulu.',
            'kode_barcode.required' => 'Kode barcode wajib diisi.',
            'kode_barcode.unique'   => 'Kode barcode ini sudah dipakai eksemplar lain.',
            'bookshelf_id.required' => 'Pilih rak buku.',
        ]);
    }

    /**
     * Data untuk saran awalan dan pratinjau nomor di form tambah:
     * - awalanBuku    : id buku => awalan (dari kode lama, atau dibuat dari judul)
     * - maksPerAwalan : awalan  => nomor tertinggi yang sudah dipakai
     */
    private function dataBarcode(): array
    {
        $awalanBuku = [];
        $maks = [];

        // Ambil seluruh barcode yang sudah tersimpan.
        $copies = BookCopy::orderBy('id')
            ->get(['book_id', 'kode_barcode']);

        foreach ($copies as $c) {
            $p = $this->pecahKode($c->kode_barcode);

            if (! $p) {
                continue;
            }

            $maks[$p[0]] = max(
                $maks[$p[0]] ?? 0,
                $p[1]
            );
        }

        // Ambil seluruh buku beserta ISBN.
        $books = Book::orderBy('id')
            ->get(['id', 'judul', 'isbn']);

        foreach ($books as $b) {
            $awalanBuku[$b->id] = $this->kodeAwalBuku($b);
        }

        return [
            'awalanBuku' => (object) $awalanBuku,
            'maksPerAwalan' => (object) $maks,
        ];
    }

    private function kodeAwalBuku(Book $book): string
    {
        $awalanJudul = $this->awalanDariJudul($book->judul);

        $isbn = preg_replace('/\D/', '', $book->isbn ?? '');

        if (strlen($isbn) < 3) {
            throw new \InvalidArgumentException(
                "ISBN buku {$book->judul} harus memiliki minimal 3 digit."
            );
        }

        $tigaDigit = substr($isbn, -3);

        return $awalanJudul . '-' . $tigaDigit;
    }

    /**
     * Membaca kode barcode.
     * Contoh: BM-010 => ['BM', 10]
     */

    private function pecahKode(string $kode): ?array
    {
        $kode = strtoupper(trim($kode));

        if (preg_match('/^([A-Z0-9]+(?:-[A-Z0-9]+)*)-(\d+)$/', $kode, $m)) {
            return [$m[1], (int) $m[2]];
        }

        return null;
    }

    /**
     * Membuat awalan barcode dari judul buku.
     *
     * Bumi                         => BM
     * Hujan                        => HJ
     * Clean Architecture           => CA
     * Sejarah Indonesia Modern     => SIM
     */
    private function awalanDariJudul(string $judul): string
    {
        $kata = preg_split(
            '/[^\p{L}\p{N}]+/u',
            trim($judul),
            -1,
            PREG_SPLIT_NO_EMPTY
        );

        if (empty($kata)) {
            return 'BK';
        }

        // Judul terdiri dari beberapa kata.
        if (count($kata) > 1) {
            $inisial = '';

            foreach (array_slice($kata, 0, 4) as $k) {
                $inisial .= mb_strtoupper(mb_substr($k, 0, 1));
            }

            return $inisial;
        }

        // Judul hanya satu kata.
        $huruf = mb_strtoupper($kata[0]);

        if (mb_strlen($huruf) === 1) {
            return $huruf . 'B';
        }

        $hasil = mb_substr($huruf, 0, 1);

        foreach (mb_str_split(mb_substr($huruf, 1)) as $h) {
            if (! in_array($h, ['A', 'I', 'U', 'E', 'O'], true)) {
                return $hasil . $h;
            }
        }

        return mb_substr($huruf, 0, 2);
    }

    /** Membaca nilai enum dari kolom book_copies; kalau bukan enum, pakai cadangan. */
    private function enumOptions(string $kolom, array $cadangan): array
    {
        $row = DB::selectOne('SHOW COLUMNS FROM book_copies WHERE Field = ?', [$kolom]);

        if ($row && preg_match("/^enum\((.*)\)$/i", $row->Type, $m)) {
            return array_map(fn($v) => trim($v, "'"), explode(',', $m[1]));
        }

        return $cadangan;
    }
}
