<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Borrowing;
use App\Models\BorrowingItem;
use App\Models\Fine;
use App\Models\LoanSetting;
use App\Models\Member;
use App\Models\ReturnDetail;
use App\Services\FineCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PelayananController extends Controller
{
    /** Awalan route: 'petugas' di sini, 'admin' di controller turunan. */
    protected string $awalan = 'petugas';

    /** Batas atas lama peminjaman (hari) yang boleh diinput. */
    protected int $maksLamaPinjam = 30;

    /** Batas jumlah baris judul dalam satu transaksi. */
    protected int $maksBaris = 20;

    protected function rute(string $nama): string
    {
        return $this->awalan . '.pelayanan.' . $nama;
    }

    protected function tampil(string $view, array $data)
    {
        return view('pelayanan.' . $view, $data + [
            'awalan' => $this->awalan,
            'layout' => 'layouts.panel',
        ]);
    }

    public function index(Request $request)
    {
        $status = in_array($request->status, ['Aktif', 'Terlambat', 'Selesai']) ? $request->status : null;
        $aturan = LoanSetting::aktif();

        $borrowings = Borrowing::with(['member.user', 'items.bookCopy.book', 'fines'])
            ->when($status === 'Aktif', fn($q) => $q->where('status', 'Aktif')->whereDate('batas_pengembalian', '>=', today()))
            ->when($status === 'Terlambat', fn($q) => $q->where('status', 'Aktif')->whereDate('batas_pengembalian', '<', today()))
            ->when($status === 'Selesai', fn($q) => $q->where('status', 'Selesai'))
            ->when($request->q, function ($query, $kata) {
                $query->where(function ($w) use ($kata) {
                    $w->where('kode_transaksi', 'like', "%{$kata}%")
                        ->orWhereHas('member', fn($m) => $m->where('nomor_kartu_anggota', 'like', "%{$kata}%")
                            ->orWhereHas('user', fn($u) => $u->where('nama_lengkap', 'like', "%{$kata}%")))
                        ->orWhereHas('items.bookCopy', fn($c) => $c->where('kode_barcode', 'like', "%{$kata}%")
                            ->orWhereHas('book', fn($b) => $b->where('judul', 'like', "%{$kata}%")));
                });
            })
            ->latest('tanggal_pinjam')->latest('id')
            ->paginate(6)->withQueryString();

        // Semua eksemplar yang bisa dipinjam, urut barcode
        $copies = BookCopy::where('status', 'tersedia')->where('kondisi', '!=', 'rusak')
            ->orderBy('kode_barcode')
            ->get(['id', 'book_id', 'kode_barcode']);

        $tersedia = $copies->groupBy('book_id')->map->count();

        // Jumlah buku yang sedang dipinjam tiap anggota (untuk sisa kuota)
        $sedang = BorrowingItem::where('borrowing_items.status', 'Dipinjam')
            ->join('borrowings', 'borrowings.id', '=', 'borrowing_items.borrowing_id')
            ->selectRaw('borrowings.member_id as member_id, count(*) as n')
            ->groupBy('borrowings.member_id')
            ->pluck('n', 'member_id');

        return $this->tampil('index', [
            'borrowings' => $borrowings,
            'status'     => $status,
            'aturan'     => $aturan,
            'maksLama'   => $this->maksLamaPinjam,
            'kalkulator' => new FineCalculator($aturan),
            'members'    => Member::with('user')
                ->whereHas('user', fn($u) => $u->where('status', 'active'))
                ->get()
                ->map(fn($m) => [
                    'id'     => $m->id,
                    'kartu'  => $m->nomor_kartu_anggota,
                    'label'  => $m->nomor_kartu_anggota . ' · ' . $m->user->nama_lengkap,
                    'maks'   => (int) $m->maksimal_peminjaman,
                    'sedang' => (int) ($sedang[$m->id] ?? 0),
                ])->values(),
            'books'      => Book::whereIn('id', $tersedia->keys())
                ->orderBy('judul')->get(['id', 'judul'])
                ->map(fn($b) => [
                    'id'       => $b->id,
                    'judul'    => $b->judul,
                    'tersedia' => (int) $tersedia[$b->id],
                ])->values(),
            'copies'     => $copies->map(fn($c) => [
                'id'      => $c->id,
                'kode'    => $c->kode_barcode,
                'book_id' => $c->book_id,
            ])->values(),
        ]);
    }

    public function store(Request $request)
    {
        // Rapikan indeks baris (baris yang dihapus di form meninggalkan celah)
        $request->merge(['items' => array_values((array) $request->input('items', []))]);

        $data = $request->validate([
            'member_id'          => ['required', Rule::exists('members', 'id')->whereNull('deleted_at')],
            'lama_pinjam'        => ['required', 'integer', 'min:1', 'max:' . $this->maksLamaPinjam],
            'items'              => ['required', 'array', 'min:1', 'max:' . $this->maksBaris],
            'items.*.book_id'    => ['required', 'distinct', Rule::exists('books', 'id')->whereNull('deleted_at')],
            'items.*.copy_ids'   => ['required', 'array', 'min:1'],
            'items.*.copy_ids.*' => ['integer', 'distinct', Rule::exists('book_copies', 'id')],
        ], [
            'member_id.required' => 'Anggota belum dipilih. Pilih anggota dari daftar yang muncul.',
            'member_id.exists'   => 'Anggota tidak ditemukan atau sudah diarsipkan.',

            'lama_pinjam.required' => 'Lama peminjaman belum diisi.',
            'lama_pinjam.integer'  => 'Lama peminjaman harus berupa angka bulat.',
            'lama_pinjam.min'      => 'Lama peminjaman minimal 1 hari.',
            'lama_pinjam.max'      => "Lama peminjaman maksimal {$this->maksLamaPinjam} hari.",

            'items.required' => 'Pilih minimal satu buku.',
            'items.min'      => 'Pilih minimal satu buku.',
            'items.max'      => "Maksimal {$this->maksBaris} judul dalam satu transaksi.",

            'items.*.book_id.required' => 'Ada baris yang judul bukunya belum dipilih.',
            'items.*.book_id.distinct' => 'Judul yang sama dipilih lebih dari sekali. Gabungkan jadi satu baris.',
            'items.*.book_id.exists'   => 'Ada buku yang tidak ditemukan atau sudah diarsipkan.',

            'items.*.copy_ids.required' => 'Ada judul buku yang belum dipilih eksemplarnya. Centang minimal satu eksemplar.',
            'items.*.copy_ids.min'      => 'Ada judul buku yang belum dipilih eksemplarnya. Centang minimal satu eksemplar.',
            'items.*.copy_ids.*.exists'   => 'Ada eksemplar yang tidak ditemukan.',
            'items.*.copy_ids.*.distinct' => 'Ada eksemplar yang dipilih lebih dari sekali.',
        ]);

        $aturan    = LoanSetting::aktif();
        $member    = Member::with('user')->findOrFail($data['member_id']);
        $totalBaru = (int) collect($data['items'])->sum(fn($it) => count($it['copy_ids']));

        $this->cekAnggota($member, $aturan, $totalBaru);

        [$borrowing, $total] = DB::transaction(function () use ($member, $data, $aturan) {
            // Pilih dan kunci semua eksemplar lebih dulu, supaya kalau ada yang bermasalah tidak ada yang tersimpan setengah
            $terpilih = [];

            foreach ($data['items'] as $i => $it) {
                $ids = array_map('intval', $it['copy_ids']);

                $copies = BookCopy::whereIn('id', $ids)
                    ->where('book_id', $it['book_id'])          // harus benar milik judul ini
                    ->where('status', 'tersedia')
                    ->where('kondisi', '!=', 'rusak')
                    ->orderBy('kode_barcode')
                    ->lockForUpdate()
                    ->get();

                if ($copies->count() !== count($ids)) {
                    throw ValidationException::withMessages([
                        "items.{$i}.copy_ids" => 'Ada eksemplar yang sudah dipinjam orang lain atau tidak tersedia. Muat ulang halaman, lalu pilih lagi.',
                    ]);
                }

                $terpilih[] = $copies;
            }

            $urut = Borrowing::whereDate('created_at', today())->count() + 1;
            do {
                $trx = 'TRX-' . now()->format('Ymd') . '-' . str_pad($urut++, 3, '0', STR_PAD_LEFT);
            } while (Borrowing::where('kode_transaksi', $trx)->exists());

            $b = Borrowing::create([
                'kode_transaksi'     => $trx,
                'member_id'          => $member->id,
                'petugas_id'         => auth()->id(),
                'tanggal_pinjam'     => today(),
                'batas_pengembalian' => today()->addDays((int) $data['lama_pinjam']),
                'status'             => 'Aktif',
            ]);

            $total = 0;
            $bookIds = [];

            foreach ($terpilih as $copies) {
                foreach ($copies as $copy) {
                    $b->items()->create(['book_copy_id' => $copy->id, 'status' => 'Dipinjam']);
                    $copy->update(['status' => 'dipinjam']);
                    $bookIds[$copy->book_id] = true;
                    $total++;
                }
            }

            foreach (array_keys($bookIds) as $bookId) {
                Book::syncStock($bookId);
            }

            return [$b, $total];
        });

        ActivityLog::catat('Pelayanan', 'tambah', "Peminjaman {$borrowing->kode_transaksi} ({$member->user->nama_lengkap}, {$total} eksemplar)");

        return redirect()->route($this->rute('index'))
            ->with('success', "Peminjaman {$borrowing->kode_transaksi} tersimpan ({$total} eksemplar, {$data['lama_pinjam']} hari). Batas kembali {$borrowing->batas_pengembalian->isoFormat('D MMM YYYY')}.");
    }

    public function kembali(Borrowing $borrowing)
    {
        abort_if($borrowing->status !== 'Aktif', 404);

        $borrowing->load(['member.user', 'items' => fn($q) => $q->where('status', 'Dipinjam'), 'items.bookCopy.book']);
        $aturan = LoanSetting::aktif();
        $telat = (new FineCalculator($aturan))->terlambat($borrowing->batas_pengembalian, today());

        return $this->tampil('kembali', compact('borrowing', 'aturan', 'telat'));
    }

    public function proses(Request $request, Borrowing $borrowing)
    {
        abort_if($borrowing->status !== 'Aktif', 404);

        $data = $request->validate([
            'pilih'     => ['required', 'array', 'min:1'],
            'pilih.*'   => ['integer', 'distinct'],
            'kondisi'   => ['nullable', 'array'],
            'kondisi.*' => ['in:bagus,rusak_ringan,rusak,hilang'],
        ], [
            'pilih.required'  => 'Pilih minimal satu buku yang dikembalikan.',
            'pilih.min'       => 'Pilih minimal satu buku yang dikembalikan.',
            'kondisi.*.in'    => 'Kondisi buku yang dipilih tidak valid.',
        ]);

        // Hanya eksemplar milik transaksi ini yang masih dipinjam
        $items = $borrowing->items()
            ->where('status', 'Dipinjam')
            ->whereIn('id', $data['pilih'])
            ->with('bookCopy.book')
            ->get();

        if ($items->count() !== count($data['pilih'])) {
            return back()->with('error', 'Ada buku yang sudah dikembalikan sebelumnya. Muat ulang halaman, lalu pilih lagi.');
        }

        $calc  = new FineCalculator(LoanSetting::aktif());
        $total = 0.0;

        DB::transaction(function () use ($request, $borrowing, $items, $calc, &$total) {
            $telat = $calc->terlambat($borrowing->batas_pengembalian, today());

            foreach ($items as $item) {
                $kondisi = $request->input("kondisi.{$item->id}", 'bagus');
                $copy = $item->bookCopy;

                $rd = ReturnDetail::create([
                    'borrowing_item_id'    => $item->id,
                    'petugas_id'           => auth()->id(),
                    'tanggal_dikembalikan' => today(),
                    'kondisi_kembali'      => $kondisi,
                    'hari_terlambat'       => $telat['hari'],
                ]);

                $dasar = ['borrowing_id' => $borrowing->id, 'borrowing_item_id' => $item->id, 'return_detail_id' => $rd->id];

                if ($telat['jumlah'] > 0) {
                    Fine::create($dasar + ['jenis' => 'terlambat', 'hari_terlambat' => $telat['hari'], 'jumlah_denda' => $telat['jumlah']]);
                    $total += $telat['jumlah'];
                }

                $denda = $calc->kondisi($kondisi, (float) $copy->book->harga);
                if ($kondisi !== 'bagus' && $denda > 0) {
                    Fine::create($dasar + ['jenis' => $kondisi === 'hilang' ? 'hilang' : 'rusak', 'jumlah_denda' => $denda]);
                    $total += $denda;
                }

                $item->update(['status' => 'Dikembalikan']);
                $copy->update($kondisi === 'hilang'
                    ? ['status' => 'hilang']
                    : ['status' => 'tersedia', 'kondisi' => $kondisi]);
            }

            // Transaksi selesai hanya kalau semua buku sudah kembali
            if ($borrowing->items()->where('status', 'Dipinjam')->doesntExist()) {
                $borrowing->update(['status' => 'Selesai', 'tanggal_dikembalikan' => today()]);
            }
        });

        foreach ($items->pluck('bookCopy.book_id')->unique() as $bookId) {
            Book::syncStock($bookId);
        }

        $sisa = $borrowing->items()->where('status', 'Dipinjam')->count();

        ActivityLog::catat(
            'Pelayanan',
            'tambah',
            "Pengembalian {$borrowing->kode_transaksi} ({$items->count()} eksemplar" . ($sisa ? ", sisa {$sisa}" : ', selesai') . ')'
        );

        $pesan = $sisa === 0
            ? 'Semua buku sudah dikembalikan. Transaksi selesai.'
            : "{$items->count()} buku dikembalikan. Sisa {$sisa} buku masih dipinjam.";

        if ($total > 0) {
            $pesan .= ' Denda Rp' . number_format($total, 0, ',', '.') . ' (belum lunas).';
        }

        return redirect()->route($this->rute('index'))->with('success', $pesan);
    }

    public function perpanjang(Request $request, Borrowing $borrowing)
    {
        $aturan = LoanSetting::aktif();
        $maks   = (int) $aturan->maks_perpanjangan_hari;
        $hari   = (int) $request->input('hari');

        $alasan = match (true) {
            $hari < 1 || $hari > $maks => "Lama perpanjangan harus 1 sampai {$maks} hari.",
            $borrowing->status !== 'Aktif' => 'Transaksi ini sudah selesai.',
            $borrowing->batas_pengembalian->lt(today()) => 'Sudah lewat jatuh tempo, tidak bisa diperpanjang.',
            $borrowing->batas_pengembalian->gt(today()->addDays(3)) => 'Perpanjangan hanya bisa dilakukan 3 hari sebelum jatuh tempo.',
            $this->dendaBelumLunas($borrowing->member_id) => 'Anggota masih punya denda belum lunas.',
            default => null,
        };

        if ($alasan) {
            return back()->with('error', $alasan);
        }

        $borrowing->update([
            'batas_pengembalian'  => $borrowing->batas_pengembalian->copy()->addDays($hari),
            'jumlah_perpanjangan' => $borrowing->jumlah_perpanjangan + 1,
            'hari_perpanjangan'   => $borrowing->hari_perpanjangan + $hari,
        ]);

        ActivityLog::catat('Pelayanan', 'ubah', "Perpanjangan {$borrowing->kode_transaksi} (+{$hari} hari)");

        return back()->with('success', "Diperpanjang {$hari} hari. Batas baru {$borrowing->batas_pengembalian->isoFormat('D MMM YYYY')}.");
    }

    public function bayar(Borrowing $borrowing)
    {
        $n = $borrowing->fines()->where('status', 'belum_lunas')->update([
            'status'        => 'lunas',
            'tanggal_bayar' => today(),
            'diterima_oleh' => auth()->id(),
        ]);

        if ($n) {
            ActivityLog::catat('Pelayanan', 'ubah', "Pembayaran denda {$borrowing->kode_transaksi}");
        }

        return back()->with('success', $n ? 'Denda ditandai lunas.' : 'Tidak ada denda yang belum lunas.');
    }

    /* ---------- helper ---------- */

    private function dendaBelumLunas(int $memberId): bool
    {
        return Fine::where('status', 'belum_lunas')
            ->whereHas('borrowing', fn($q) => $q->where('member_id', $memberId))->exists();
    }

    private function cekAnggota(Member $member, LoanSetting $aturan, int $totalBaru): void
    {
        $pesan = null;

        $sedangPinjam = BorrowingItem::where('status', 'Dipinjam')
            ->whereHas('borrowing', fn($q) => $q->where('member_id', $member->id))->count();

        $sisa = max(0, $member->maksimal_peminjaman - $sedangPinjam);

        if ($member->user?->status !== 'active') {
            $pesan = 'Akun anggota tidak aktif.';
        } elseif ($sedangPinjam + $totalBaru > $member->maksimal_peminjaman) {
            $pesan = "Kuota pinjam anggota {$member->maksimal_peminjaman} buku, sedang dipinjam {$sedangPinjam}, sisa {$sisa}. "
                . "Permintaan {$totalBaru} eksemplar melebihi kuota. Ubah “Maksimal peminjaman” di Data Anggota bila perlu.";
        } elseif ($this->dendaBelumLunas($member->id)) {
            $pesan = 'Anggota masih punya denda belum lunas. Selesaikan dulu lewat tombol Terima denda.';
        } elseif (Borrowing::where('member_id', $member->id)->where('status', 'Aktif')
            ->whereDate('batas_pengembalian', '<', today()->subDays($aturan->maks_hari_denda))->exists()
        ) {
            $pesan = "Ada buku telat lebih dari {$aturan->maks_hari_denda} hari yang belum dikembalikan.";
        }

        if ($pesan) {
            throw ValidationException::withMessages(['member_id' => $pesan]);
        }
    }
}
