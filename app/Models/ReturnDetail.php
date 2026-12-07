<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['borrowing_item_id', 'petugas_id', 'tanggal_dikembalikan', 'kondisi_kembali', 'hari_terlambat', 'catatan'])]
class ReturnDetail extends Model
{
    protected function casts(): array
    {
        return ['tanggal_dikembalikan' => 'date'];
    }

    public function item()
    {
        return $this->belongsTo(BorrowingItem::class, 'borrowing_item_id');
    }

    public function petugas()
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }
}