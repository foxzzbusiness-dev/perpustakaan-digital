<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['book_id', 'nama_file', 'file_path', 'format', 'ukuran_file', 'lokasi_berkas'])]
class BookFile extends Model
{
    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    public function readings()
    {
        return $this->hasMany(OnlineReading::class);
    }

    public function getUkuranLabelAttribute(): string
    {
        $byte = (float) $this->ukuran_file;

        if ($byte >= 1048576) {
            return number_format($byte / 1048576, 1, ',', '.') . ' MB';
        }

        return number_format($byte / 1024, 0, ',', '.') . ' KB';
    }

    public function chapters()
    {
        return $this->hasMany(BookChapter::class)->orderBy('urutan');
    }
}
