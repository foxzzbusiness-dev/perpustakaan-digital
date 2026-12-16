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

        // Urut barcode: eksemplar pertama per judul = yang akan dipinjamkan
        $copies = BookCopy::where('status', 'tersedia')->where('kondisi', '!=', 'rusak')
            ->orderBy('kode_barcode')
            ->get(['book_id', 'kode_barcode']);

        return $this->tampil('index', [
            'borrowings' => $borrowings,
            'status'     => $status,
            'aturan'     => $aturan,
            'kalkulator' => new FineCalculator($aturan),
            'members'    => Member::with('user')
                ->whereHas('user', fn($u) => $u->where('status', 'active'))
                ->get()
                ->map(fn($m) => [
                    'id'    => $m->id,
                    'kartu' => $m->nomor_kartu_anggota,
                    'label' => $m->nomor_kartu_anggota . ' · ' . $m->user->nama_lengkap,
                ])->values(),
            'books'      => Book::whereIn('id', $copies->pluck('book_id')->unique())
                ->orderBy('judul')->get(['id', 'judul']),
            'copies'     => $copies->map(fn($c) => ['kode' => $c->kode_barcode, 'book_id' => $c->book_id])->values(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'member_id' => ['required', Rule::exists('members', 'id')->whereNull('deleted_at')],
            'book_id'   => ['required', Rule::exists('books', 'id')->whereNull('deleted_at')],
        ], [
            'member_id.required' => 'Pilih anggota dari daftar yang muncul.',
            'member_id.exists'   => 'Anggota tidak ditemukan atau sudah diarsipkan.',
            'book_id.required'   => 'Judul buku belum dipilih.',
            'book_id.exists'     => 'Buku tidak ditemukan atau sudah diarsipkan.',
        ]);

        $aturan = LoanSetting::aktif();
        $member = Member::with('user')->findOrFail($data['member_id']);

        $this->cekAnggota($member, $aturan);

        [$borrowing, $copy] = DB::transaction(function () use ($member, $data, $aturan) {
            // Server yang memilih eksemplar: yang pertama tersedia dan tidak rusak berat
            $copy = BookCopy::where('book_id', $data['book_id'])
                ->where('status', 'tersedia')
                ->where('kondisi', '!=', 'rusak')
                ->orderBy('kode_barcode')
                ->lockForUpdate()
                ->first();

            if (! $copy) {
                throw ValidationException::withMessages([
                    'book_id' => 'Semua eksemplar buku ini sedang dipinjam atau rusak.',
                ]);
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
                'batas_pengembalian' => today()->addDays($aturan->lama_pinjam_hari),
                'status'             => 'Aktif',
            ]);

            $b->items()->create(['book_copy_id' => $copy->id, 'status' => 'Dipinjam']);
            $copy->update(['status' => 'dipinjam']);
            Book::syncStock($copy->book_id);

            return [$b, $copy];
        });

        ActivityLog::catat('Pelayanan', 'tambah', "Peminjaman {$borrowing->kode_transaksi} ({$member->user->nama_lengkap})");

        return redirect()->route($this->rute('index'))
            ->with('success', "Peminjaman {$borrowing->kode_transaksi} tersimpan (barcode {$copy->kode_barcode}). Batas kembali {$borrowing->batas_pengembalian->isoFormat('D MMM YYYY')}.");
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

        $request->validate([
            'kondisi'   => ['required', 'array'],
            'kondisi.*' => ['in:bagus,rusak_ringan,rusak,hilang'],
        ]);

        $calc  = new FineCalculator(LoanSetting::aktif());
        $items = $borrowing->items()->where('status', 'Dipinjam')->with('bookCopy.book')->get();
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

            $borrowing->update(['status' => 'Selesai', 'tanggal_dikembalikan' => today()]);
        });

        foreach ($items->pluck('bookCopy.book_id')->unique() as $bookId) {
            Book::syncStock($bookId);
        }

        ActivityLog::catat('Pelayanan', 'tambah', "Pengembalian {$borrowing->kode_transaksi}");

        $pesan = 'Pengembalian dicatat.';
        if ($total > 0) {
            $pesan .= ' Denda Rp' . number_format($total, 0, ',', '.') . ' (belum lunas).';
        }

        return redirect()->route($this->rute('index'))->with('success', $pesan);
    }

    public function perpanjang(Borrowing $borrowing)
    {
        $aturan = LoanSetting::aktif();

        $alasan = match (true) {
            $borrowing->status !== 'Aktif' => 'Transaksi ini sudah selesai.',
            $borrowing->batas_pengembalian->lt(today()) => 'Sudah lewat jatuh tempo, tidak bisa diperpanjang.',
            $borrowing->jumlah_perpanjangan >= $aturan->maks_perpanjangan_kali => 'Batas perpanjangan sudah terpakai.',
            $this->dendaBelumLunas($borrowing->member_id) => 'Anggota masih punya denda belum lunas.',
            default => null,
        };

        if ($alasan) {
            return back()->with('error', $alasan);
        }

        $borrowing->update([
            'batas_pengembalian'  => $borrowing->batas_pengembalian->copy()->addDays($aturan->maks_perpanjangan_hari),
            'jumlah_perpanjangan' => $borrowing->jumlah_perpanjangan + 1,
            'hari_perpanjangan'   => $borrowing->hari_perpanjangan + $aturan->maks_perpanjangan_hari,
        ]);

        ActivityLog::catat('Pelayanan', 'ubah', "Perpanjangan {$borrowing->kode_transaksi}");

        return back()->with('success', "Diperpanjang {$aturan->maks_perpanjangan_hari} hari. Batas baru {$borrowing->batas_pengembalian->isoFormat('D MMM YYYY')}.");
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

    private function cekAnggota(Member $member, LoanSetting $aturan): void
    {
        $pesan = null;

        $sedangPinjam = BorrowingItem::where('status', 'Dipinjam')
            ->whereHas('borrowing', fn($q) => $q->where('member_id', $member->id))->count();

        if ($member->user?->status !== 'active') {
            $pesan = 'Akun anggota tidak aktif.';
        } elseif ($sedangPinjam >= $member->maksimal_peminjaman) {
            $pesan = "Batas pinjam tercapai ({$sedangPinjam} dari {$member->maksimal_peminjaman} buku).";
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