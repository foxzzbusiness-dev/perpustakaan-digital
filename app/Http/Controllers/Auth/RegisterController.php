<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Member;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RegisterController extends Controller
{
    public function show()
    {
        return view('auth.register', ['koleksi' => Book::count()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'email'        => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'no_telepon'   => ['nullable', 'string', 'regex:/^[0-9+\-\s]{6,20}$/'],
            'alamat'       => ['nullable', 'string', 'max:500'],
            'password'     => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'email.required'        => 'Alamat email wajib diisi.',
            'email.email'           => 'Format email belum benar.',
            'email.unique'          => 'Email ini sudah terdaftar. Silakan masuk.',
            'no_telepon.regex'      => 'Nomor telepon hanya boleh angka, spasi, tanda + atau -.',
            'password.required'     => 'Password wajib diisi.',
            'password.min'          => 'Password minimal 8 karakter.',
            'password.confirmed'    => 'Konfirmasi password tidak sama.',
        ]);

        DB::transaction(function () use ($data) {
            $user = User::create([
                'nama_lengkap' => $data['nama_lengkap'],
                'email'        => $data['email'],
                'password'     => $data['password'],
                'role_id'      => Role::where('nama_role', 'anggota')->value('id') ?? 3,
                'status'       => 'active',
            ]);

            $urut = (Member::withTrashed()->max('id') ?? 0) + 1;
            do {
                $kartu = 'AGT' . str_pad($urut++, 3, '0', STR_PAD_LEFT);
            } while (Member::withTrashed()->where('nomor_kartu_anggota', $kartu)->exists());

            Member::create([
                'user_id'             => $user->id,
                'nomor_kartu_anggota' => $kartu,
                'no_telepon'          => $data['no_telepon'] ?? null,
                'alamat'              => $data['alamat'] ?? null,
                'maksimal_peminjaman' => 5,
            ]);
        });

        return redirect()->route('anggota.login')
            ->withInput($request->only('email'))
            ->with('status', 'Akun berhasil dibuat. Silakan masuk untuk mulai membaca.');
    }
}