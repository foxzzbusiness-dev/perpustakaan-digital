<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['nama_kategori'])]
class Category extends Model
{
    public function books()
    {
        return $this->belongsToMany(Book::class, 'book_categories');
    }
}