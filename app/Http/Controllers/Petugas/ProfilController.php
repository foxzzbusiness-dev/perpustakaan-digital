<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProfilController extends Controller
{
    public function show()
    {
        $user = auth()->user()->load('role');

        return view('petugas.profil.index', [
            'user'            => $user,
            'totalPinjam'     => DB::table('borrowings')->where('petugas_id', $user->id)->count(),
            'totalKembali'    => DB::table('return_details')->where('petugas_id', $user->id)->count(),
            'pinjamHariIni'   => DB::table('borrowings')
                                    ->where('petugas_id', $user->id)
                                    ->whereDate('tanggal_pinjam', today())
                                    ->count(),
            'kembaliHariIni'  => DB::table('return_details')
                                    ->where('petugas_id', $user->id)
                                    ->whereDate('tanggal_dikembalikan', today())
                                    ->count(),
        ]);
    }

    public function update(Request $request)
    {
        $user = auth()->user();

        $request->merge([
            'nama_lengkap' => preg_replace('/\s+/u', ' ', trim((string) $request->input('nama_lengkap'))),
            'email'        => strtolower(trim((string) $request->input('email'))),
        ]);

        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'email'        => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
        ], [
            'nama_lengkap.required' => 'Nama lengkap belum diisi.',
            'nama_lengkap.string'   => 'Nama lengkap harus berupa teks.',
            'nama_lengkap.max'      => 'Nama lengkap maksimal 150 karakter.',

            'email.required' => 'Email belum diisi.',
            'email.email'    => 'Format email tidak valid, contoh: nama@email.com.',
            'email.max'      => 'Email maksimal 150 karakter.',
            'email.unique'   => 'Email ini sudah dipakai akun lain (mungkin berada di arsip).',
        ]);

        $user->update($data);

        return redirect()->route('petugas.profil.show')->with('success', 'Profil berhasil diperbarui.');
    }

    public function password(Request $request)
    {
        $request->validateWithBag('password', [
            'password_lama' => ['required', 'current_password'],
            'password'      => ['required', 'string', 'min:8', 'confirmed', 'different:password_lama'],
        ], [
            'password_lama.required'         => 'Password lama belum diisi.',
            'password_lama.current_password' => 'Password lama tidak cocok.',
            'password.required'              => 'Password baru belum diisi.',
            'password.string'                => 'Password baru harus berupa teks.',
            'password.min'                   => 'Password baru minimal 8 karakter.',
            'password.confirmed'             => 'Konfirmasi password tidak sama.',
            'password.different'             => 'Password baru harus berbeda dari password lama.',
        ]);

        auth()->user()->update(['password' => $request->password]);

        return redirect()->route('petugas.profil.show')->with('success', 'Password berhasil diganti.');
    }
}