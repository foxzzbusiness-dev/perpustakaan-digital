<?php

namespace App\Http\Controllers\Anggota;

use App\Http\Controllers\Controller;
use App\Models\Borrowing;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProfilController extends Controller
{
    public function show()
    {
        $user = auth()->user();
        $member = $user->member;
        abort_if(! $member, 403, 'Akun ini belum punya profil anggota.');

        return view('anggota.profil.index', [
            'user'   => $user,
            'member' => $member,
        ]);
    }

    public function update(Request $request)
    {
        $user = auth()->user();
        $member = $user->member;
        abort_if(! $member, 403);

        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'email'        => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'no_telepon'   => ['nullable', 'string', 'regex:/^[0-9+\-\s]{6,20}$/'],
            'alamat'       => ['nullable', 'string', 'max:500'],
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'email.required'        => 'Alamat email wajib diisi.',
            'email.email'           => 'Format email belum benar.',
            'email.unique'          => 'Email ini sudah dipakai akun lain.',
            'no_telepon.regex'      => 'Nomor telepon hanya boleh angka, spasi, tanda + atau -.',
        ]);

        $user->update([
            'nama_lengkap' => $data['nama_lengkap'],
            'email'        => $data['email'],
        ]);

        $member->update([
            'no_telepon' => $data['no_telepon'] ?? null,
            'alamat'     => $data['alamat'] ?? null,
        ]);

        return redirect()->route('anggota.profil.show')->with('success', 'Profil berhasil diperbarui.');
    }

    public function password(Request $request)
    {
        $request->validateWithBag('password', [
            'password_lama' => ['required', 'current_password'],
            'password'      => ['required', 'string', 'min:8', 'confirmed', 'different:password_lama'],
        ], [
            'password_lama.required'         => 'Password lama wajib diisi.',
            'password_lama.current_password' => 'Password lama tidak cocok.',
            'password.required'              => 'Password baru wajib diisi.',
            'password.min'                   => 'Password baru minimal 8 karakter.',
            'password.confirmed'             => 'Konfirmasi password tidak sama.',
            'password.different'             => 'Password baru harus berbeda dari password lama.',
        ]);

        auth()->user()->update(['password' => $request->password]);

        return redirect()->route('anggota.profil.show')->with('success', 'Password berhasil diganti.');
    }
}