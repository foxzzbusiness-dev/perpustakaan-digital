<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['nama_penulis', 'biografi'])]
class Author extends Model
{
    use SoftDeletes;

    public function books()
    {
        return $this->belongsToMany(Book::class, 'book_authors');
    }

    public function getKodeAttribute(): string
    {
        return 'AUT-' . str_pad($this->id, 3, '0', STR_PAD_LEFT);
    }
}