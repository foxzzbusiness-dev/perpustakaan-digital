<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['lama_pinjam_hari', 'denda_per_hari', 'status'])]
class LoanSetting extends Model
{
    /** Aturan yang sedang aktif (dibuat otomatis kalau belum ada). */
    public static function aktif(): self
    {
        return static::where('status', 'active')->latest('id')->first()
            ?? static::create(['lama_pinjam_hari' => 7, 'denda_per_hari' => 1000, 'status' => 'active']);
    }
}