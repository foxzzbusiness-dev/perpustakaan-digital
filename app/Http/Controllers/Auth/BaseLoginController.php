<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

abstract class BaseLoginController extends Controller
{
    /** admin | petugas | anggota (sesuai roles.nama_role) */
    abstract protected function peran(): string;

    /** Nama route tujuan setelah login berhasil. */
    abstract protected function tujuan(): string;

    public function show()
    {
        return view('auth.' . $this->peran(), ['koleksi' => Book::count()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required'    => 'Alamat email wajib diisi.',
            'email.email'       => 'Format email belum benar.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $berhasil = Auth::attempt(
            ['email' => $data['email'], 'password' => $data['password'], 'status' => 'active'],
            $request->boolean('remember')
        );

        if (! $berhasil) {
            throw ValidationException::withMessages([
                'email' => 'Email atau password salah, atau akun tidak aktif.',
            ]);
        }

        if (Auth::user()->role?->nama_role !== $this->peran()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => 'Akun ini bukan akun ' . $this->peran() . '.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route($this->tujuan()));
    }
}