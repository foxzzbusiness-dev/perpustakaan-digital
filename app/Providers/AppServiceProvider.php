<?php

namespace App\Providers;

use App\Models\ActivityLog;
use App\Models\Author;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BookFile;
use App\Models\Bookshelf;
use App\Models\Category;
use App\Models\Member;
use App\Models\Publisher;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Dipakai di Blade: @can('admin') ... @endcan
        Gate::define('admin', fn (User $u) => $u->role?->nama_role === 'admin');

        // Model yang dicatat otomatis: [nama modul, cara menulis nama objek]
        $dicatat = [
            Book::class      => ['Data buku',         fn ($m) => $m->judul],
            Member::class    => ['Data anggota',      fn ($m) => 'Profil ' . ($m->user?->nama_lengkap ?? 'anggota')],
            BookCopy::class  => ['Eksemplar buku',    fn ($m) => $m->kode_barcode],
            BookFile::class  => ['File buku digital', fn ($m) => $m->nama_file],
            Author::class    => ['Penulis',           fn ($m) => $m->nama_penulis],
            Publisher::class => ['Penerbit',          fn ($m) => $m->nama_penerbit],
            Category::class  => ['Kategori buku',     fn ($m) => $m->nama_kategori],
            Bookshelf::class => ['Rak buku',          fn ($m) => $m->nama_rak],
        ];

        foreach ($dicatat as $kelas => [$modul, $nama]) {
            $kelas::created(fn ($m) => ActivityLog::catat($modul, 'tambah', $nama($m)));
            $kelas::updated(fn ($m) => ActivityLog::catat($modul, 'ubah', $nama($m)));
            $kelas::deleted(fn ($m) => ActivityLog::catat($modul, 'hapus', $nama($m)));

            if (method_exists($kelas, 'restored')) {
                $kelas::restored(fn ($m) => ActivityLog::catat($modul, 'pulih', $nama($m)));
            }
        }
    }
}