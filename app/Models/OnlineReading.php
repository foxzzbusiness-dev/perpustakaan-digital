<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['member_id', 'book_file_id', 'waktu_mulai', 'waktu_selesai', 'halaman_terakhir', 'durasi_detik'])]
class OnlineReading extends Model
{
    protected function casts(): array
    {
        return [
            'waktu_mulai' => 'datetime',
            'waktu_selesai' => 'datetime',
        ];
    }

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function bookFile()
    {
        return $this->belongsTo(BookFile::class);
    }
}