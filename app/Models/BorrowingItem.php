<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['borrowing_id', 'book_copy_id', 'status'])]
class BorrowingItem extends Model
{
    public function borrowing()    { return $this->belongsTo(Borrowing::class); }
    public function bookCopy()     { return $this->belongsTo(BookCopy::class); }
    public function returnDetail() { return $this->hasOne(ReturnDetail::class); }
}