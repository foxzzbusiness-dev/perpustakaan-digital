<?php

namespace App\Http\Controllers\Auth;

class AnggotaLoginController extends BaseLoginController
{
    protected function peran(): string { return 'anggota'; }
    protected function tujuan(): string { return 'beranda'; }
}