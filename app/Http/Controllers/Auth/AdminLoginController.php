<?php

namespace App\Http\Controllers\Auth;

class AdminLoginController extends BaseLoginController
{
    protected function peran(): string { return 'admin'; }
    protected function tujuan(): string { return 'admin.dashboard'; }
}