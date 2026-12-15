@extends('layouts.panel')

@section('title', 'Data Anggota')
@section('breadcrumb', 'Data anggota')

@section('content')
    <div>
        <p class="text-[10px] font-semibold uppercase tracking-wider text-brand">Admin / Manajemen Perpustakaan</p>
        <h1 class="mt-1 text-2xl font-bold text-ink">Data anggota</h1>
        <p class="mt-3 text-sm text-muted">Kelola profil anggota yang terhubung dengan akun pengguna.</p>

        <div class="mt-4 flex flex-wrap items-center gap-3">
            <x-button :href="route('admin.anggota.create')">
                <x-lucide-plus class="size-4" /> Tambah anggota
            </x-button>
            <span class="rounded-lg border border-line bg-white px-3 py-2 text-xs text-ink">
                {{ number_format($total, 0, ',', '.') }} anggota
            </span>
        </div>
    </div>

    <section class="rounded-xl border border-line bg-white" style="padding: 24px;">
        <form method="GET" action="{{ route('admin.anggota.index') }}" class="flex flex-col gap-3 sm:flex-row">
            <x-search-input name="q" value="{{ request('q') }}" placeholder="Cari anggota..." class="flex-1" />
            <select name="status" onchange="this.form.submit()"
                class="h-10 rounded-xl border border-line bg-white px-3 text-sm text-ink">
                <option value="">Semua anggota</option>
                <option value="active" @selected($filter === 'active')>Aktif</option>
                <option value="inactive" @selected($filter === 'inactive')>Nonaktif</option>
                <option value="arsip" @selected($filter === 'arsip')>Diarsipkan</option>
            </select>
            <x-button variant="secondary" type="submit">Filter</x-button>
            <x-reset-filter :href="route('admin.anggota.index')" />
        </form>

        <div class="overflow-x-auto" style="margin-top: 20px;">
            <table class="w-full text-left text-xs" style="min-width: 600px; border-collapse: collapse;">
                <thead>
                    <tr class="bg-surface text-muted">
                        <th class="font-medium" style="padding: 10px 16px; border-radius: 8px 0 0 8px;">No</th>
                        <th class="font-medium" style="padding: 10px 16px; width: 40%;">Nama /
                            email</th>
                        <th class="font-medium" style="padding: 10px 16px;">Nomor kartu</th>
                        <th class="font-medium" style="padding: 10px 16px;">Status</th>
                        <th class="font-medium" style="padding: 10px 16px; border-radius: 0 8px 8px 0;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($members as $m)
                        <tr style="height: 60px; border-bottom: 1px solid #E2E8F0;">
                            <td class="text-muted" style="padding: 0 16px;">{{ $loop->iteration }}</td>
                            <td style="padding: 8px 16px;">
                                <p class="font-semibold text-ink">{{ $m->user?->nama_lengkap ?? '-' }}</p>
                                <p class="mt-0.5 text-[11px] text-muted">{{ $m->user?->email ?? '-' }}</p>
                            </td>
                            <td class="text-muted" style="padding: 0 16px;">{{ $m->nomor_kartu_anggota }}</td>
                            <td style="padding: 0 16px;">
                                @if ($m->trashed())
                                    <x-badge variant="neutral">Diarsipkan</x-badge>
                                @elseif ($m->user?->status === 'active')
                                    <x-badge variant="success">Aktif</x-badge>
                                @else
                                    <x-badge variant="neutral">Nonaktif</x-badge>
                                @endif
                            </td>
                            <td style="padding: 0 16px;">
                                @if ($m->trashed())
                                    <form method="POST" action="{{ route('admin.anggota.restore', $m) }}" data-konfirmasi
                                        data-judul="Pulihkan anggota ini?"
                                        data-pesan="“{{ $m->user?->nama_lengkap ?? $m->nomor_kartu_anggota }}” akan aktif kembali."
                                        data-ikon="question" data-tombol="Ya, pulihkan">
                                        @csrf @method('PATCH')
                                        <button type="submit"
                                            class="cursor-pointer text-xs font-semibold text-brand hover:underline">Pulihkan</button>
                                    </form>
                                @else
                                    <div class="flex items-center" style="gap: 14px;">
                                        <a href="{{ route('admin.anggota.edit', $m) }}" title="Edit"
                                            class="text-brand hover:text-blue-800">
                                            <x-lucide-pencil class="size-5" />
                                        </a>
                                        <form method="POST" action="{{ route('admin.anggota.destroy', $m) }}"
                                            data-konfirmasi data-judul="Arsipkan anggota ini?"
                                            data-pesan="“{{ $m->user?->nama_lengkap ?? $m->nomor_kartu_anggota }}” akan diarsipkan dan bisa dipulihkan lewat filter Diarsipkan. Anggota yang masih punya peminjaman aktif tidak dapat diarsipkan."
                                            data-tombol="Ya, arsipkan">
                                            @csrf @method('DELETE')
                                            <button type="submit" title="Arsipkan"
                                                class="flex cursor-pointer text-red-600 hover:text-red-800">
                                                <x-lucide-trash-2 class="size-5" />
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center" style="padding: 56px 16px;">
                                <x-lucide-users class="mx-auto size-8 text-line" />
                                <p class="mt-3 text-sm font-medium text-ink">Belum ada anggota</p>
                                <p class="mt-1 text-xs text-muted">
                                    {{ request()->hasAny(['q', 'status']) ? 'Tidak ada anggota yang cocok dengan pencarian.' : 'Klik "Tambah anggota" untuk memulai.' }}
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div style="margin-top: 16px;">
            @if ($members->total() > 0)
                <p class="text-[11px] text-muted">
                    Menampilkan {{ $members->count() }} dari {{ number_format($members->total(), 0, ',', '.') }} anggota
                </p>
            @endif
            @if ($members->hasPages())
                <div style="margin-top: 12px;">{{ $members->links() }}</div>
            @endif
        </div>
    </section>

    <p class="text-[11px] text-muted">Sumber data: members + users + roles.</p>
@endsection
