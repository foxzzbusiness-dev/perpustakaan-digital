<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Petugas\PelayananController as PelayananPetugas;

/**
 * Admin memakai logika pelayanan yang sama persis dengan petugas
 * (peminjaman, pengembalian, perpanjangan, denda). Yang beda hanya awalan route dan layout.
 */
class PelayananController extends PelayananPetugas
{
    protected string $awalan = 'admin';
}