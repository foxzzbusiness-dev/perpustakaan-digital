<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Borrowing;
use App\Models\Member;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AnggotaController extends Controller
{
    public function index(Request $request)
    {
        $filter = ($request->status === 'arsip' && ! Gate::allows('admin')) ? null : $request->status;

        $members = Member::with('user')
            ->when($filter === 'arsip', fn($q) => $q->onlyTrashed())
            ->when(
                in_array($filter, ['active', 'inactive']),
                fn($q) => $q->whereHas('user', fn($u) => $u->where('status', $filter))
            )
            ->when($request->q, function ($query, $kata) {
                $query->where(function ($w) use ($kata) {
                    $w->where('nomor_kartu_anggota', 'like', "%{$kata}%")
                        ->orWhereHas('user', fn($u) => $u
                            ->where('nama_lengkap', 'like', "%{$kata}%")
                            ->orWhere('email', 'like', "%{$kata}%"));
                });
            })
            ->orderByDesc('id')
            ->paginate(6)
            ->withQueryString();

        return view('admin.anggota.index', [
            'members' => $members,
            'filter'  => $filter,
            'total'   => Member::count(),
        ]);
    }

    public function create()
    {
        $dipakai = Member::withTrashed()->pluck('user_id');

        return view('admin.anggota.form', [
            'member'     => new Member(),
            'users'      => User::where('role_id', $this->roleAnggota())
                ->whereNotIn('id', $dipakai)
                ->orderBy('nama_lengkap')->get(),
            'saranKartu' => 'AGT' . str_pad((Member::withTrashed()->max('id') ?? 0) + 1, 3, '0', STR_PAD_LEFT),
        ]);
    }

    public function store(Request $request)
    {
        $this->bersihkan($request);
        $baru = ! $request->filled('user_id');

        $rules = $this->memberRules() + [
            'user_id' => [
                'nullable',
                Rule::exists('users', 'id')
                    ->where('role_id', $this->roleAnggota())
                    ->whereNull('deleted_at'),
                Rule::unique('members', 'user_id'),
            ],
        ];

        if ($baru) {
            $rules += [
                'nama_lengkap' => ['required', 'string', 'max:150'],
                'email'        => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
                'password'     => ['required', 'string', 'min:8'],
                'status'       => ['required', Rule::in(['active', 'inactive'])],
            ];
        }

        $data = $request->validate($rules, $this->messages());

        DB::transaction(function () use ($data, $baru) {
            $userId = $data['user_id'] ?? null;

            if ($baru) {
                $userId = User::create([
                    'nama_lengkap' => $data['nama_lengkap'],
                    'email'        => $data['email'],
                    'password'     => $data['password'],
                    'role_id'      => $this->roleAnggota(),
                    'status'       => $data['status'],
                ])->id;
            }

            Member::create([
                'user_id'             => $userId,
                'nomor_kartu_anggota' => $data['nomor_kartu_anggota'],
                'no_telepon'          => $data['no_telepon'] ?? null,
                'alamat'              => $data['alamat'] ?? null,
                'maksimal_peminjaman' => $data['maksimal_peminjaman'],
            ]);
        });

        return redirect()->route('admin.anggota.index')->with('success', 'Anggota berhasil ditambahkan.');
    }

    public function edit(Member $member)
    {
        $member->load('user')->loadCount('borrowings');

        $aktif = Borrowing::where('member_id', $member->id)->where('status', 'Aktif')->count();

        return view('admin.anggota.form', [
            'member'      => $member,
            'users'       => collect(),
            'saranKartu'  => null,
            'pinjamAktif' => $aktif,
        ]);
    }

    public function update(Request $request, Member $member)
    {
        $this->bersihkan($request);
        $user = $member->user;

        $data = $request->validate($this->memberRules($member) + [
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'email'        => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'status'       => ['required', Rule::in(['active', 'inactive'])],
        ], $this->messages());

        DB::transaction(function () use ($data, $member, $user) {
            $user->update([
                'nama_lengkap' => $data['nama_lengkap'],
                'email'        => $data['email'],
                'status'       => $data['status'],
            ]);

            $member->update([
                'nomor_kartu_anggota' => $data['nomor_kartu_anggota'],
                'no_telepon'          => $data['no_telepon'] ?? null,
                'alamat'              => $data['alamat'] ?? null,
                'maksimal_peminjaman' => $data['maksimal_peminjaman'],
            ]);
        });

        return redirect()->route('admin.anggota.index')->with('success', 'Data anggota berhasil diperbarui.');
    }

    public function destroy(Member $member)
    {
        if (Borrowing::where('member_id', $member->id)->where('status', 'Aktif')->exists()) {
            return back()->with('error', 'Anggota masih punya peminjaman aktif, jadi belum dapat diarsipkan.');
        }

        $member->delete();

        return redirect()->route('admin.anggota.index')->with('success', 'Anggota berhasil diarsipkan.');
    }

    public function restore(Member $member)
    {
        $member->restore();

        return redirect()->route('admin.anggota.index')->with('success', 'Anggota berhasil dipulihkan.');
    }

    /* ---------- helper ---------- */

    private function roleAnggota(): int
    {
        return Role::where('nama_role', 'anggota')->value('id') ?? 3;
    }

    private function memberRules(?Member $member = null): array
    {
        return [
            'nomor_kartu_anggota' => [
                'required',
                'string',
                'max:30',
                'regex:/^[A-Z0-9\-]+$/',
                Rule::unique('members', 'nomor_kartu_anggota')->ignore($member?->id),
            ],
            'no_telepon'          => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9\s\-]+$/'],
            'alamat'              => ['nullable', 'string', 'max:500'],
            'maksimal_peminjaman' => ['required', 'integer', 'min:1', 'max:20'],
        ];
    }

    private function messages(): array
    {
        return [
            'user_id.exists' => 'Akun yang dipilih tidak valid, sudah diarsipkan, atau bukan akun anggota.',
            'user_id.unique' => 'Akun ini sudah punya profil anggota (mungkin berada di arsip).',

            'nama_lengkap.required' => 'Nama lengkap belum diisi.',
            'nama_lengkap.string'   => 'Nama lengkap harus berupa teks.',
            'nama_lengkap.max'      => 'Nama lengkap maksimal 150 karakter.',

            'email.required' => 'Email belum diisi.',
            'email.email'    => 'Format email tidak valid, contoh: nama@email.com.',
            'email.max'      => 'Email maksimal 150 karakter.',
            'email.unique'   => 'Email ini sudah dipakai akun lain (mungkin berada di arsip).',

            'password.required' => 'Password akun baru belum diisi.',
            'password.string'   => 'Password harus berupa teks.',
            'password.min'      => 'Password minimal 8 karakter.',

            'status.required' => 'Status akun belum dipilih.',
            'status.in'       => 'Status yang dipilih tidak valid.',

            'nomor_kartu_anggota.required' => 'Nomor kartu anggota belum diisi.',
            'nomor_kartu_anggota.string'   => 'Nomor kartu anggota harus berupa teks.',
            'nomor_kartu_anggota.max'      => 'Nomor kartu anggota maksimal 30 karakter.',
            'nomor_kartu_anggota.regex'    => 'Nomor kartu hanya boleh berisi huruf, angka, dan tanda hubung (-), tanpa spasi.',
            'nomor_kartu_anggota.unique'   => 'Nomor kartu ini sudah dipakai anggota lain (mungkin berada di arsip).',

            'no_telepon.string' => 'Nomor telepon harus berupa teks.',
            'no_telepon.max'    => 'Nomor telepon maksimal 20 karakter.',
            'no_telepon.regex'  => 'Nomor telepon hanya boleh berisi angka, spasi, tanda hubung (-), dan awalan +.',

            'alamat.string' => 'Alamat harus berupa teks.',
            'alamat.max'    => 'Alamat maksimal 500 karakter.',

            'maksimal_peminjaman.required' => 'Maksimal peminjaman belum diisi.',
            'maksimal_peminjaman.integer'  => 'Maksimal peminjaman harus berupa angka bulat.',
            'maksimal_peminjaman.min'      => 'Maksimal peminjaman minimal 1 buku.',
            'maksimal_peminjaman.max'      => 'Maksimal peminjaman tidak boleh lebih dari 20 buku.',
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
