<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['book_id', 'nama_file', 'file_path', 'format', 'ukuran_file', 'lokasi_berkas', 'sumber', 'url_eksternal'])]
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

    public function getEmbedUrlAttribute(): ?string
    {
        if ($this->sumber !== 'link') {
            return null;
        }

        if (
            preg_match('~drive\.google\.com/file/d/([\w-]+)~', $this->url_eksternal, $m)
            || preg_match('~drive\.google\.com/open\?.*id=([\w-]+)~', $this->url_eksternal, $m)
        ) {
            return "https://drive.google.com/file/d/{$m[1]}/preview";
        }

        return null; // tautan lain: dibuka di tab baru
    }

    public function getUrlBukaAttribute(): string
    {
        return $this->sumber === 'link'
            ? $this->url_eksternal
            : asset('storage/' . $this->file_path);
    }
}
