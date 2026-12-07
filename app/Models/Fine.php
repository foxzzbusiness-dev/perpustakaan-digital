<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['borrowing_id', 'borrowing_item_id', 'return_detail_id', 'jenis', 'hari_terlambat', 'jumlah_denda', 'status', 'tanggal_bayar', 'diterima_oleh'])]
class Fine extends Model
{
    protected function casts(): array
    {
        return ['tanggal_bayar' => 'date', 'jumlah_denda' => 'decimal:2'];
    }

    public function borrowing()
    {
        return $this->belongsTo(Borrowing::class);
    }

    public function returnDetail()
    {
        return $this->belongsTo(ReturnDetail::class);
    }
}