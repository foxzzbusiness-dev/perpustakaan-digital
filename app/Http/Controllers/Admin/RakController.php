<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bookshelf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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
        $data = $this->validated($request);

        // Dalam transaksi supaya nomor urut tidak bentrok kalau ada dua simpan bersamaan
        DB::transaction(function () use ($data) {
            $data['kode_rak'] = $this->buatKode($data['nama_rak']);
            Bookshelf::create($data);
        });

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
        $data = $this->validated($request);

        DB::transaction(function () use ($data, $shelf) {
            // Kode dibuat ulang hanya kalau 3 huruf pertama nama berubah (Novel A -> Novel B tetap sama)
            if (! str_starts_with($shelf->kode_rak, $this->awalan($data['nama_rak']))) {
                $data['kode_rak'] = $this->buatKode($data['nama_rak'], $shelf->id);
            }

            $shelf->update($data);
        });

        return redirect()->route('admin.rak.index')->with('success', 'Rak buku berhasil diperbarui.');
    }

    private function awalan(string $nama): string
    {
        $huruf = preg_replace('/[^A-Z]/', '', strtoupper(Str::ascii($nama)));

        return 'RAK-' . str_pad(substr($huruf, 0, 3), 3, 'X') . '-';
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

    /* ---------- helper ---------- */

    private function validated(Request $request): array
    {
        // Rapikan spasi berlebih
        $request->merge([
            'nama_rak'   => preg_replace('/\s+/u', ' ', trim((string) $request->input('nama_rak'))),
            'keterangan' => preg_replace('/\s+/u', ' ', trim((string) $request->input('keterangan'))),
        ]);

        return $request->validate([
            // regex: minimal ada satu huruf, supaya kode rak otomatis bermakna
            'nama_rak'   => ['required', 'string', 'max:100', 'regex:/\p{L}/u'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'nama_rak.required' => 'Nama rak belum diisi.',
            'nama_rak.string'   => 'Nama rak harus berupa teks.',
            'nama_rak.max'      => 'Nama rak maksimal 100 karakter.',
            'nama_rak.regex'    => 'Nama rak harus mengandung huruf, contoh: Novel atau Psikologi A.',

            'keterangan.string' => 'Keterangan harus berupa teks.',
            'keterangan.max'    => 'Keterangan maksimal 255 karakter.',
        ]);
    }

    /**
     * Membuat kode rak otomatis: RAK-{3 huruf pertama nama}-{nomor urut 2 digit}
     *
     * Novel (sudah ada RAK-NOV-01)  => RAK-NOV-02
     * Psikologi                     => RAK-PSI-01
     * Ai (kurang dari 3 huruf)      => RAK-AIX-01
     */
    private function buatKode(string $nama): string
    {
        $huruf  = preg_replace('/[^A-Z]/', '', strtoupper(Str::ascii($nama)));
        $tiga   = str_pad(substr($huruf, 0, 3), 3, 'X');
        $awalan = $this->awalan($nama);

        // Cari nomor tertinggi yang sudah dipakai untuk awalan ini
        $maks = Bookshelf::where('kode_rak', 'like', $awalan . '%')
            ->when($abaikanId, fn($q) => $q->where('id', '!=', $abaikanId))
            ->lockForUpdate()
            ->pluck('kode_rak')
            ->map(fn($k) => (int) substr($k, strlen($awalan)))
            ->max() ?? 0;

        return $awalan . str_pad($maks + 1, 2, '0', STR_PAD_LEFT);
    }
}
