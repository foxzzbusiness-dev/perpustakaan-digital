<?php

namespace App\Services;

use App\Models\LoanSetting;
use Carbon\Carbon;

class FineCalculator
{
    public function __construct(private LoanSetting $aturan) {}

    /** @return array{hari:int, dihitung:int, jumlah:float} */
    public function terlambat(Carbon $batas, Carbon $kembali): array
    {
        $hari = max(0, (int) $batas->copy()->startOfDay()->diffInDays($kembali->copy()->startOfDay(), false));
        $dihitung = min($hari, $this->aturan->maks_hari_denda);

        return [
            'hari'     => $hari,
            'dihitung' => $dihitung,
            'jumlah'   => $dihitung * (float) $this->aturan->denda_per_hari,
        ];
    }

    /** kondisi: bagus | rusak_ringan | rusak | hilang */
    public function kondisi(string $kondisi, float $harga): float
    {
        $persen = match ($kondisi) {
            'rusak_ringan' => $this->aturan->denda_rusak_ringan_persen,
            'rusak'        => $this->aturan->denda_rusak_berat_persen,
            'hilang'       => $this->aturan->denda_hilang_persen,
            default        => 0,
        };

        // Tidak pernah melebihi harga buku.
        return min($harga, round($harga * $persen / 100, 2));
    }
}