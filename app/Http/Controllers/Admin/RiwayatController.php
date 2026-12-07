<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class RiwayatController extends Controller
{
    public function index(Request $request)
    {
        $admin = Gate::allows('admin');

        $logs = ActivityLog::with('user.role')
            // Petugas hanya melihat aktivitas pelayanan (yang dilakukan petugas)
            ->when(! $admin, fn ($q) => $q->whereHas('user.role', fn ($r) => $r->where('nama_role', 'petugas')))
            ->when($request->modul, fn ($q, $m) => $q->where('modul', $m))
            ->when($request->q, function ($q, $kata) {
                $q->where(function ($w) use ($kata) {
                    $w->where('deskripsi', 'like', "%{$kata}%")
                      ->orWhereHas('user', fn ($u) => $u->where('nama_lengkap', 'like', "%{$kata}%"));
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.riwayat.index', [
            'logs'  => $logs,
            'moduls' => ActivityLog::query()->distinct()->orderBy('modul')->pluck('modul'),
            'admin' => $admin,
        ]);
    }
}