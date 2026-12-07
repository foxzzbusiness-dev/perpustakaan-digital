<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['book_file_id', 'judul', 'halaman', 'urutan'])]
class BookChapter extends Model
{
    public function bookFile()
    {
        return $this->belongsTo(BookFile::class);
    }
}