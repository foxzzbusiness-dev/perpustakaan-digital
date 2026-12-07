<?php

namespace App\Http\Controllers\Anggota;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Borrowing;
use App\Models\BorrowingItem;
use App\Models\Fine;
use App\Models\LoanSetting;
use Illuminate\Http\Request;

class PeminjamanController extends Controller
{
    public function index(Request $request)
    {
        $member = auth()->user()->member;
        abort_if(! $member, 403, 'Akun ini belum punya profil anggota.');

        $tab = $request->tab === 'kembali' ? 'kembali' : 'aktif';
        $aturan = LoanSetting::aktif();

        $items = BorrowingItem::with(['borrowing.fines', 'bookCopy.book.authors', 'bookCopy.book.publisher', 'returnDetail'])
            ->whereHas('borrowing', fn ($q) => $q->where('member_id', $member->id))
            ->where('status', $tab === 'aktif' ? 'Dipinjam' : 'Dikembalikan')
            ->latest('id')
            ->get();

        $jumlahAktif = BorrowingItem::where('status', 'Dipinjam')
            ->whereHas('borrowing', fn ($q) => $q->where('member_id', $member->id))->count();
        $jumlahKembali = BorrowingItem::where('status', 'Dikembalikan')
            ->whereHas('borrowing', fn ($q) => $q->where('member_id', $member->id))->count();

        return view('anggota.peminjaman.index', [
            'member'        => $member,
            'aturan'        => $aturan,
            'tab'           => $tab,
            'items'         => $items,
            'jumlahAktif'   => $jumlahAktif,
            'jumlahKembali' => $jumlahKembali,
            'sisa'          => max(0, $member->maksimal_peminjaman - $jumlahAktif),
            'dendaTotal'    => (float) Fine::where('status', 'belum_lunas')
                ->whereHas('borrowing', fn ($q) => $q->where('member_id', $member->id))->sum('jumlah_denda'),
        ]);
    }

    public function perpanjang(Borrowing $borrowing)
    {
        $member = auth()->user()->member;
        abort_if(! $member || $borrowing->member_id !== $member->id, 403);

        $aturan = LoanSetting::aktif();
        $punyaDenda = Fine::where('status', 'belum_lunas')
            ->whereHas('borrowing', fn ($q) => $q->where('member_id', $member->id))->exists();

        $alasan = match (true) {
            $borrowing->status !== 'Aktif' => 'Peminjaman ini sudah selesai.',
            $borrowing->batas_pengembalian->lt(today()) => 'Sudah lewat jatuh tempo, tidak bisa diperpanjang. Kembalikan buku ke petugas.',
            $borrowing->jumlah_perpanjangan >= $aturan->maks_perpanjangan_kali => 'Batas perpanjangan sudah terpakai.',
            $punyaDenda => 'Selesaikan denda yang belum lunas dulu di petugas.',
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

        ActivityLog::catat('Peminjaman', 'ubah', "Perpanjangan {$borrowing->kode_transaksi} oleh anggota");

        return back()->with('success', "Diperpanjang {$aturan->maks_perpanjangan_hari} hari. Batas baru {$borrowing->batas_pengembalian->isoFormat('D MMM YYYY')}.");
    }
}