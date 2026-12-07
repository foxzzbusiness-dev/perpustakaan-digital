<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'modul', 'aksi', 'deskripsi'])]
class ActivityLog extends Model
{
    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public static function catat(string $modul, string $aksi, string $objek): void
    {
        $teks = [
            'tambah' => 'ditambahkan',
            'ubah'   => 'diperbarui',
            'hapus'  => 'dihapus',
            'pulih'  => 'dipulihkan',
        ];

        static::create([
            'user_id'   => auth()->id(),
            'modul'     => $modul,
            'aksi'      => $aksi,
            'deskripsi' => mb_strimwidth($objek . ' ' . ($teks[$aksi] ?? $aksi), 0, 250, '...'),
        ]);
    }
}