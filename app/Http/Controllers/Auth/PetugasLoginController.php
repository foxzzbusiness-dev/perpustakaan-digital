<?php

namespace App\Http\Controllers\Auth;

class PetugasLoginController extends BaseLoginController
{
    protected function peran(): string { return 'petugas'; }
    protected function tujuan(): string { return 'petugas.dashboard'; }
}