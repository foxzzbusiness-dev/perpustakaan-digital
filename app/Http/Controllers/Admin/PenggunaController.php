<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PenggunaController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->status;

        $users = User::with('role')
            ->when($status === 'arsip', fn ($q) => $q->onlyTrashed())
            ->when(in_array($status, ['active', 'inactive']), fn ($q) => $q->where('status', $status))
            ->when($request->role, fn ($q, $r) => $q->where('role_id', $r))
            ->when($request->q, function ($query, $kata) {
                $query->where(function ($w) use ($kata) {
                    $w->where('nama_lengkap', 'like', "%{$kata}%")
                      ->orWhere('email', 'like', "%{$kata}%");
                });
            })
            ->orderBy('nama_lengkap')
            ->paginate(6)
            ->withQueryString();

        return view('admin.pengguna.index', [
            'users'  => $users,
            'roles'  => Role::orderBy('id')->get(),
            'status' => $status,
            'total'  => User::count(),
        ]);
    }

    public function create()
    {
        return view('admin.pengguna.form', [
            'user'  => new User(),
            'roles' => Role::orderBy('id')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(wajibPassword: true), $this->messages());

        User::create($data);

        return redirect()->route('admin.pengguna.index')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(User $user)
    {
        $user->load('role')->loadCount([]);

        return view('admin.pengguna.form', [
            'user'  => $user,
            'roles' => Role::orderBy('id')->get(),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate($this->rules(wajibPassword: false, user: $user), $this->messages());

        $menurunkan = (int) $data['role_id'] !== $this->roleAdmin() || $data['status'] !== 'active';
        if ($menurunkan && $this->adminTerakhir($user)) {
            return back()->withInput()->with('error', 'Ini admin aktif terakhir, jadi role dan statusnya tidak dapat diubah.');
        }

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        return redirect()->route('admin.pengguna.index')->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Kamu tidak dapat mengarsipkan akunmu sendiri.');
        }

        if ($this->adminTerakhir($user)) {
            return back()->with('error', 'Ini admin aktif terakhir, jadi tidak dapat diarsipkan.');
        }

        $user->delete();

        return redirect()->route('admin.pengguna.index')->with('success', 'Pengguna berhasil diarsipkan.');
    }

    public function restore(User $user)
    {
        $user->restore();

        return redirect()->route('admin.pengguna.index')->with('success', 'Pengguna berhasil dipulihkan.');
    }

    /* ---------- helper ---------- */

    private function roleAdmin(): int
    {
        return Role::where('nama_role', 'admin')->value('id') ?? 1;
    }

    /** True jika $user adalah satu-satunya admin aktif. */
    private function adminTerakhir(User $user): bool
    {
        if ($user->role_id !== $this->roleAdmin() || $user->status !== 'active') {
            return false;
        }

        return User::where('role_id', $this->roleAdmin())
            ->where('status', 'active')
            ->where('id', '!=', $user->id)
            ->doesntExist();
    }

    private function rules(bool $wajibPassword, ?User $user = null): array
    {
        return [
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'email'        => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user?->id)],
            'password'     => [$wajibPassword ? 'required' : 'nullable', 'string', 'min:8'],
            'role_id'      => ['required', 'exists:roles,id'],
            'status'       => ['required', Rule::in(['active', 'inactive'])],
        ];
    }

    private function messages(): array
    {
        return [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'email.required'        => 'Email wajib diisi.',
            'email.unique'          => 'Email ini sudah dipakai akun lain (mungkin berada di arsip).',
            'password.required'     => 'Password wajib diisi untuk akun baru.',
            'password.min'          => 'Password minimal 8 karakter.',
            'role_id.required'      => 'Pilih role pengguna.',
        ];
    }
}