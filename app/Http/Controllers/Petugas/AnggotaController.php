<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AnggotaController extends Controller
{
    public function index(Request $request)
    {
        $members = Member::with('user')
            ->when($request->q, function ($query, $kata) {
                $query->where(function ($w) use ($kata) {
                    $w->where('nomor_kartu_anggota', 'like', "%{$kata}%")
                        ->orWhereHas('user', fn($u) => $u
                            ->where('nama_lengkap', 'like', "%{$kata}%")
                            ->orWhere('email', 'like', "%{$kata}%"));
                });
            })
            ->orderByDesc('id')
            ->paginate(8)
            ->withQueryString();

        return view('petugas.anggota.index', ['members' => $members, 'total' => Member::count()]);
    }

    public function create()
    {
        return view('petugas.anggota.form', [
            'member'     => new Member(),
            'saranKartu' => 'AGT' . str_pad((Member::withTrashed()->max('id') ?? 0) + 1, 3, '0', STR_PAD_LEFT),
        ]);
    }

    public function store(Request $request)
    {
        $this->bersihkan($request);
        $data = $request->validate([
            'nama_lengkap'        => ['required', 'string', 'max:150'],
            'email'               => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'password'            => ['required', 'string', 'min:8'],
            'nomor_kartu_anggota' => [
                'required',
                'string',
                'max:30',
                'regex:/^[A-Z0-9\-]+$/',
                Rule::unique('members', 'nomor_kartu_anggota'),
            ],
            'no_telepon'          => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9\s\-]+$/'],
            'alamat'              => ['nullable', 'string', 'max:500'],
            'maksimal_peminjaman' => ['required', 'integer', 'min:1', 'max:20'],
        ], $this->pesan());

        DB::transaction(function () use ($data) {
            $user = User::create([
                'nama_lengkap' => $data['nama_lengkap'],
                'email'        => $data['email'],
                'password'     => $data['password'],
                'role_id'      => Role::where('nama_role', 'anggota')->value('id') ?? 3,
                'status'       => 'active',
            ]);

            Member::create([
                'user_id'             => $user->id,
                'nomor_kartu_anggota' => $data['nomor_kartu_anggota'],
                'no_telepon'          => $data['no_telepon'] ?? null,
                'alamat'              => $data['alamat'] ?? null,
                'maksimal_peminjaman' => $data['maksimal_peminjaman'],
            ]);
        });

        return redirect()->route('petugas.anggota.index')->with('success', 'Anggota berhasil ditambahkan.');
    }

    public function edit(Member $member)
    {
        $member->load('user');

        return view('petugas.anggota.form', ['member' => $member, 'saranKartu' => null]);
    }

    public function update(Request $request, Member $member)
    {
        $this->bersihkan($request);
        $data = $request->validate([
            'nama_lengkap'        => ['required', 'string', 'max:150'],
            'email'               => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($member->user_id)],
            'no_telepon'          => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9\s\-]+$/'],
            'alamat'              => ['nullable', 'string', 'max:500'],
            'maksimal_peminjaman' => ['required', 'integer', 'min:1', 'max:20'],
        ], $this->pesan());

        DB::transaction(function () use ($data, $member) {
            $member->user->update(['nama_lengkap' => $data['nama_lengkap'], 'email' => $data['email']]);
            $member->update([
                'no_telepon'          => $data['no_telepon'] ?? null,
                'alamat'              => $data['alamat'] ?? null,
                'maksimal_peminjaman' => $data['maksimal_peminjaman'],
            ]);
        });

        return redirect()->route('petugas.anggota.index')->with('success', 'Data anggota berhasil diperbarui.');
    }

    private function pesan(): array
    {
        return [
            'nama_lengkap.required'        => 'Nama lengkap wajib diisi.',
            'email.required'               => 'Email wajib diisi.',
            'email.unique'                 => 'Email ini sudah dipakai akun lain.',
            'password.required'            => 'Password awal wajib diisi.',
            'password.min'                 => 'Password minimal 8 karakter.',
            'nomor_kartu_anggota.required' => 'Nomor kartu wajib diisi.',
            'nomor_kartu_anggota.unique'   => 'Nomor kartu ini sudah dipakai anggota lain.',
        ];
    }

    private function bersihkan(Request $request): void
    {
        $rapi = fn($v) => preg_replace('/\s+/u', ' ', trim((string) $v));

        $request->merge([
            'nomor_kartu_anggota' => strtoupper(preg_replace('/\s+/u', '', (string) $request->input('nomor_kartu_anggota'))),
            'no_telepon'          => $rapi($request->input('no_telepon')),
            'alamat'              => $rapi($request->input('alamat')),
            'nama_lengkap'        => $rapi($request->input('nama_lengkap')),
            'email'               => strtolower(trim((string) $request->input('email'))),
        ]);
    }
}
