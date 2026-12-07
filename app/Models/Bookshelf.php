<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['kode_rak', 'nama_rak', 'keterangan'])]
class Bookshelf extends Model
{
    public function copies()
    {
        return $this->hasMany(BookCopy::class);
    }
}