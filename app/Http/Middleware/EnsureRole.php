<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        // Akun dinonaktifkan saat sedang login: keluarkan.
        if ($user && $user->status !== 'active') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route($user->role?->nama_role === 'petugas' ? 'petugas.login' : 'admin.login')
                ->withErrors(['email' => 'Akun ini sedang dinonaktifkan.']);
        }

        if (! $user || ! in_array($user->role?->nama_role, $roles, true)) {
            abort(403, 'Kamu tidak punya akses ke halaman ini.');
        }

        return $next($request);
    }
}
