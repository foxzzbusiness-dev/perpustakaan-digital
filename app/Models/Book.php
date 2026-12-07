<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'isbn', 'judul', 'deskripsi', 'tahun_terbit', 'edisi', 'bahasa',
    'jumlah_halaman', 'harga', 'cover', 'publisher_id', 'total_stok', 'stok_tersedia',
])]
class Book extends Model
{
    use SoftDeletes;

    public function publisher()
    {
        return $this->belongsTo(Publisher::class)->withTrashed();
    }

    public function authors()
    {
        return $this->belongsToMany(Author::class, 'book_authors');
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class, 'book_categories');
    }

    public function copies()
    {
        return $this->hasMany(BookCopy::class);
    }

    public function files()
    {
        return $this->hasMany(BookFile::class);
    }

    public static function syncStock(int $bookId): void
    {
        $total = BookCopy::where('book_id', $bookId)->count();
        $tersedia = BookCopy::where('book_id', $bookId)
            ->where('status', 'tersedia')
            ->count();

        static::whereKey($bookId)->update([
            'total_stok' => $total,
            'stok_tersedia' => $tersedia,
        ]);
    }
}