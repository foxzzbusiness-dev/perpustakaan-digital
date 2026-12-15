@extends('layouts.panel')

@section('title', 'Data Petugas')
@section('breadcrumb', 'Data petugas')

@section('content')
    <div>
        <p class="text-[10px] font-semibold uppercase tracking-wider text-brand">Admin / Manajemen Perpustakaan</p>
        <h1 class="mt-1 text-2xl font-bold text-ink">Data petugas</h1>
        <p class="mt-3 text-sm text-muted">Kelola akun petugas yang melayani peminjaman dan pengembalian.</p>

        <div class="mt-4 flex flex-wrap items-center gap-3">
            <x-button :href="route('admin.petugas.create')">
                <x-lucide-plus class="size-4" /> Tambah petugas
            </x-button>
            <span class="rounded-lg border border-line bg-white px-3 py-2 text-xs text-ink">
                {{ number_format($total, 0, ',', '.') }} petugas
            </span>
        </div>
    </div>

    <section class="rounded-xl border border-line bg-white" style="padding: 24px;">
        <form method="GET" action="{{ route('admin.petugas.index') }}" class="flex flex-col gap-3 sm:flex-row">
            <x-search-input name="q" value="{{ request('q') }}" placeholder="Cari nama atau email petugas..."
                class="flex-1" />
            <select name="status" onchange="this.form.submit()"
                class="h-10 rounded-xl border border-line bg-white px-3 text-sm text-ink">
                <option value="">Semua petugas</option>
                <option value="active" @selected($status === 'active')>Aktif</option>
                <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
                <option value="arsip" @selected($status === 'arsip')>Diarsipkan</option>
            </select>
            <x-button variant="secondary" type="submit">Filter</x-button>
            <x-reset-filter :href="route('admin.petugas.index')" :keys="['q', 'status']" />
        </form>

        <div class="overflow-x-auto" style="margin-top: 20px;">
            <table class="w-full text-left text-xs" style="min-width: 560px; border-collapse: collapse;">
                <thead>
                    <tr class="bg-surface text-muted">
                        <th class="font-medium" style="padding: 10px 16px; border-radius: 8px 0 0 8px;">No</th>
                        <th class="font-medium" style="padding: 10px 16px; width: 42%;">Nama / email</th>
                        <th class="font-medium" style="padding: 10px 16px;">Status</th>
                        <th class="font-medium" style="padding: 10px 16px;">Dibuat</th>
                        <th class="font-medium" style="padding: 10px 16px; border-radius: 0 8px 8px 0;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $u)
                        <tr style="height: 60px; border-bottom: 1px solid #E2E8F0;">
                            <td class="text-muted" style="padding: 0 16px;">{{ $loop->iteration }}</td>
                            <td style="padding: 8px 16px;">
                                <p class="font-semibold text-ink">{{ $u->nama_lengkap }}</p>
                                <p class="mt-0.5 text-[11px] text-muted">{{ $u->email }}</p>
                            </td>
                            <td style="padding: 0 16px;">
                                @if ($u->trashed())
                                    <x-badge variant="neutral">Diarsipkan</x-badge>
                                @elseif ($u->status === 'active')
                                    <x-badge variant="success">Aktif</x-badge>
                                @else
                                    <x-badge variant="neutral">Nonaktif</x-badge>
                                @endif
                            </td>
                            <td class="text-muted" style="padding: 0 16px;">{{ $u->created_at?->isoFormat('D MMM YYYY') }}
                            </td>
                            <td style="padding: 0 16px;">
                                @if ($u->trashed())
                                    <form method="POST" action="{{ route('admin.petugas.restore', $u) }}" data-konfirmasi
                                        data-judul="Pulihkan petugas ini?"
                                        data-pesan="“{{ $u->nama_lengkap }}” akan aktif kembali." data-ikon="question"
                                        data-tombol="Ya, pulihkan">
                                        @csrf @method('PATCH')
                                        <button type="submit"
                                            class="cursor-pointer text-xs font-semibold text-brand hover:underline">Pulihkan</button>
                                    </form>
                                @else
                                    <div class="flex items-center" style="gap: 14px;">
                                        <a href="{{ route('admin.petugas.edit', $u) }}" title="Edit"
                                            class="cursor-pointer text-brand hover:text-blue-800">
                                            <x-lucide-pencil class="size-5" />
                                        </a>
                                        <form method="POST" action="{{ route('admin.petugas.destroy', $u) }}"
                                            data-konfirmasi data-judul="Arsipkan petugas ini?"
                                            data-pesan="“{{ $u->nama_lengkap }}” akan diarsipkan dan tidak bisa login, tapi bisa dipulihkan lewat filter Diarsipkan."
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
                                <x-lucide-circle-user-round class="mx-auto size-8 text-line" />
                                <p class="mt-3 text-sm font-medium text-ink">Belum ada petugas</p>
                                <p class="mt-1 text-xs text-muted">
                                    {{ request()->hasAny(['q', 'status']) ? 'Tidak ada petugas yang cocok dengan pencarian.' : 'Klik "Tambah petugas" untuk memulai.' }}
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div style="margin-top: 16px;">
            @if ($users->total() > 0)
                <p class="text-[11px] text-muted">
                    Menampilkan {{ $users->count() }} dari {{ number_format($users->total(), 0, ',', '.') }} petugas
                </p>
            @endif
            @if ($users->hasPages())
                <div style="margin-top: 12px;">{{ $users->links() }}</div>
            @endif
        </div>
    </section>

    <p class="text-[11px] text-muted">Sumber data: users dengan role petugas.</p>
@endsection
