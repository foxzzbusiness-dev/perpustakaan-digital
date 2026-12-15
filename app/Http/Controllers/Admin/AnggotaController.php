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
        return view('admin.anggota.form', [
            'member'     => new Member(),
            'saranKartu' => $this->kartuBerikutnya(),
        ]);
    }

    public function store(Request $request)
    {
        $this->bersihkan($request);

        // Nomor kartu tidak diisi pengguna: dibuat otomatis oleh sistem
        $data = $request->validate($this->memberRules() + [
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'email'        => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'password'     => ['required', 'string', 'min:8'],
            'status'       => ['required', Rule::in(['active', 'inactive'])],
        ], $this->messages());

        DB::transaction(function () use ($data) {
            $user = User::create([
                'nama_lengkap' => $data['nama_lengkap'],
                'email'        => $data['email'],
                'password'     => $data['password'],
                'role_id'      => $this->roleAnggota(),
                'status'       => $data['status'],
            ]);

            Member::create([
                'user_id'             => $user->id,
                'nomor_kartu_anggota' => $this->kartuBerikutnya(kunci: true),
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
            'saranKartu'  => null,
            'pinjamAktif' => $aktif,
        ]);
    }

    public function update(Request $request, Member $member)
    {
        $this->bersihkan($request);
        $user = $member->user;

        $data = $request->validate($this->memberRules() + [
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

            // Nomor kartu sengaja tidak diubah
            $member->update([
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

    /**
     * Nomor kartu berikutnya: AGT + angka tertinggi yang pernah dipakai + 1.
     * Anggota yang diarsipkan ikut dihitung, supaya nomor tidak pernah dipakai ulang.
     *
     * AGT001, AGT002 sudah ada => AGT003
     */
    private function kartuBerikutnya(bool $kunci = false): string
    {
        $query = Member::withTrashed();

        // Di dalam transaksi: kunci baris supaya dua simpanan bersamaan tidak mendapat nomor sama
        if ($kunci) {
            $query->lockForUpdate();
        }

        $maks = $query->pluck('nomor_kartu_anggota')
            ->map(fn ($k) => preg_match('/^AGT(\d+)$/i', (string) $k, $m) ? (int) $m[1] : 0)
            ->max() ?? 0;

        return 'AGT' . str_pad($maks + 1, 3, '0', STR_PAD_LEFT);
    }

    private function memberRules(): array
    {
        return [
            'no_telepon'          => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9\s\-]+$/'],
            'alamat'              => ['nullable', 'string', 'max:500'],
            'maksimal_peminjaman' => ['required', 'integer', 'min:1', 'max:20'],
        ];
    }

    private function messages(): array
    {
        return [
            'nama_lengkap.required' => 'Nama lengkap belum diisi.',
            'nama_lengkap.string'   => 'Nama lengkap harus berupa teks.',
            'nama_lengkap.max'      => 'Nama lengkap maksimal 150 karakter.',

            'email.required' => 'Email belum diisi.',
            'email.email'    => 'Format email tidak valid, contoh: nama@email.com.',
            'email.max'      => 'Email maksimal 150 karakter.',
            'email.unique'   => 'Email ini sudah dipakai akun lain (mungkin berada di arsip).',

            'password.required' => 'Password belum diisi untuk anggota baru.',
            'password.string'   => 'Password harus berupa teks.',
            'password.min'      => 'Password minimal 8 karakter.',

            'status.required' => 'Status akun belum dipilih.',
            'status.in'       => 'Status yang dipilih tidak valid.',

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
            'no_telepon'   => $rapi($request->input('no_telepon')),
            'alamat'       => $rapi($request->input('alamat')),
            'nama_lengkap' => $rapi($request->input('nama_lengkap')),
            'email'        => strtolower(trim((string) $request->input('email'))),
        ]);
    }
}