<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureRole::class,
        ]);

        // Tamu diarahkan ke login sesuai area yang dibuka.
        $middleware->redirectGuestsTo(fn(Request $request) => match (true) {
            $request->is('petugas*') => route('petugas.login'),
            $request->is('admin*')   => route('admin.login'),
            default                  => route('anggota.login'),
        });

        $middleware->redirectUsersTo(fn() => match (auth()->user()?->role?->nama_role) {
            'admin'   => route('admin.dashboard'),
            'petugas' => route('petugas.dashboard'),
            default   => route('beranda'),
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn(Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
