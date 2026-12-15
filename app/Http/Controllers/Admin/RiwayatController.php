<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;

class RiwayatController extends Controller
{
    public function index(Request $request)
    {
        $admin = Gate::allows('admin');

        $request->validate([
            'dari'   => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ], [
            'dari.date'             => 'Tanggal awal tidak valid.',
            'sampai.date'           => 'Tanggal akhir tidak valid.',
            'sampai.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ]);

        $logs = ActivityLog::with('user.role')
            // Petugas hanya melihat aktivitas pelayanan (yang dilakukan petugas)
            ->when(! $admin, fn ($q) => $q->whereHas('user.role', fn ($r) => $r->where('nama_role', 'petugas')))
            ->when($request->modul, fn ($q, $m) => $q->where('modul', $m))
            ->when(in_array($request->aksi, ['tambah', 'ubah', 'hapus']), fn ($q) => $q->where('aksi', $request->aksi))
            ->when($request->dari, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->sampai, fn ($q, $s) => $q->whereDate('created_at', '<=', $s))
            ->when($request->q, function ($q, $kata) {
                $q->where(function ($w) use ($kata) {
                    $w->where('deskripsi', 'like', "%{$kata}%")
                      ->orWhereHas('user', fn ($u) => $u->where('nama_lengkap', 'like', "%{$kata}%"));
                });
            })
            ->latest()
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.riwayat.index', [
            'logs'   => $logs,
            'moduls' => ActivityLog::query()->distinct()->orderBy('modul')->pluck('modul'),
            'admin'  => $admin,
            'total'  => ActivityLog::count(),
        ]);
    }

    /** Pembersihan manual: aturannya sama dengan jadwal bulanan (php artisan riwayat:bersihkan). */
    public function bersihkan()
    {
        abort_unless(Gate::allows('admin'), 403);

        Artisan::call('riwayat:bersihkan');
        $hasil = trim(Artisan::output());

        ActivityLog::catat('Riwayat', 'hapus', 'Pembersihan riwayat lama dijalankan manual');

        return back()->with('success', $hasil ?: 'Pembersihan selesai.');
    }
}