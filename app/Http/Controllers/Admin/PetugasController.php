<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PetugasController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->status;

        $users = User::where('role_id', $this->rolePetugas())
            ->when($status === 'arsip', fn ($q) => $q->onlyTrashed())
            ->when(in_array($status, ['active', 'inactive']), fn ($q) => $q->where('status', $status))
            ->when($request->q, function ($query, $kata) {
                $query->where(function ($w) use ($kata) {
                    $w->where('nama_lengkap', 'like', "%{$kata}%")
                      ->orWhere('email', 'like', "%{$kata}%");
                });
            })
            ->orderBy('nama_lengkap')
            ->paginate(6)
            ->withQueryString();

        return view('admin.petugas.index', [
            'users'  => $users,
            'status' => $status,
            'total'  => User::where('role_id', $this->rolePetugas())->count(),
        ]);
    }

    public function create()
    {
        return view('admin.petugas.form', ['user' => new User()]);
    }

    public function store(Request $request)
    {
        $this->bersihkan($request);

        $data = $request->validate($this->rules(wajibPassword: true), $this->messages());
        $data['role_id'] = $this->rolePetugas(); // selalu petugas

        User::create($data);

        return redirect()->route('admin.petugas.index')->with('success', 'Petugas berhasil ditambahkan.');
    }

    public function edit(User $user)
    {
        $this->pastikanPetugas($user);

        return view('admin.petugas.form', ['user' => $user]);
    }

    public function update(Request $request, User $user)
    {
        $this->pastikanPetugas($user);
        $this->bersihkan($request);

        $data = $request->validate($this->rules(wajibPassword: false, user: $user), $this->messages());

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        return redirect()->route('admin.petugas.index')->with('success', 'Data petugas berhasil diperbarui.');
    }

    public function destroy(User $user)
    {
        $this->pastikanPetugas($user);

        $user->delete();

        return redirect()->route('admin.petugas.index')->with('success', 'Petugas berhasil diarsipkan.');
    }

    public function restore(User $user)
    {
        $this->pastikanPetugas($user);

        $user->restore();

        return redirect()->route('admin.petugas.index')->with('success', 'Petugas berhasil dipulihkan.');
    }

    /* ---------- helper ---------- */

    private function rolePetugas(): int
    {
        return Role::where('nama_role', 'petugas')->value('id') ?? 2;
    }

    /** Halaman ini hanya untuk petugas: admin dan anggota tidak bisa dibuka lewat URL. */
    private function pastikanPetugas(User $user): void
    {
        abort_unless($user->role_id === $this->rolePetugas(), 404);
    }

    private function bersihkan(Request $request): void
    {
        $request->merge([
            'nama_lengkap' => preg_replace('/\s+/u', ' ', trim((string) $request->input('nama_lengkap'))),
            'email'        => strtolower(trim((string) $request->input('email'))),
        ]);
    }

    private function rules(bool $wajibPassword, ?User $user = null): array
    {
        return [
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'email'        => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user?->id)],
            'password'     => [$wajibPassword ? 'required' : 'nullable', 'string', 'min:8'],
            'status'       => ['required', Rule::in(['active', 'inactive'])],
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

            'password.required' => 'Password belum diisi untuk petugas baru.',
            'password.string'   => 'Password harus berupa teks.',
            'password.min'      => 'Password minimal 8 karakter.',

            'status.required' => 'Status akun belum dipilih.',
            'status.in'       => 'Status yang dipilih tidak valid.',
        ];
    }
}