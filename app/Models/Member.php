<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['user_id', 'nomor_kartu_anggota', 'no_telepon', 'alamat', 'maksimal_peminjaman'])]
class Member extends Model
{
    use SoftDeletes;

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function borrowings()
    {
        return $this->hasMany(Borrowing::class);
    }
}