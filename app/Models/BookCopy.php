<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['book_id', 'bookshelf_id', 'kode_barcode', 'kondisi', 'status'])]
class BookCopy extends Model
{
    public function book()
    {
        return $this->belongsTo(Book::class)->withTrashed();
    }

    public function bookshelf()
    {
        return $this->belongsTo(Bookshelf::class);
    }

    public function borrowingItems()
    {
        return $this->hasMany(BorrowingItem::class);
    }
}