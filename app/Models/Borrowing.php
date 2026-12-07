<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'kode_transaksi', 'member_id', 'petugas_id', 'tanggal_pinjam', 'batas_pengembalian',
    'tanggal_dikembalikan', 'status', 'jumlah_perpanjangan', 'hari_perpanjangan',
])]
class Borrowing extends Model
{
    protected function casts(): array
    {
        return [
            'tanggal_pinjam'       => 'date',
            'batas_pengembalian'   => 'date',
            'tanggal_dikembalikan' => 'date',
        ];
    }

    public function member()  { return $this->belongsTo(Member::class)->withTrashed(); }
    public function petugas() { return $this->belongsTo(User::class, 'petugas_id'); }
    public function items()   { return $this->hasMany(BorrowingItem::class); }
    public function fines()   { return $this->hasMany(Fine::class); }

    /** Aktif | Terlambat | Selesai */
    public function getStatusTampilAttribute(): string
    {
        if ($this->status === 'Selesai') {
            return 'Selesai';
        }

        return $this->batas_pengembalian->lt(today()) ? 'Terlambat' : 'Aktif';
    }

    public function getHariTerlambatAttribute(): int
    {
        return max(0, (int) $this->batas_pengembalian->diffInDays(today(), false));
    }
}