@extends('layouts.admin')

@section('title', 'Riwayat Aktivitas')
@section('breadcrumb', 'Riwayat aktivitas')

@section('content')
    <div>
        <p class="text-[10px] font-semibold uppercase tracking-wider text-brand">
            {{ $admin ? 'Admin' : 'Petugas' }} / Manajemen Perpustakaan
        </p>
        <h1 class="mt-1 text-2xl font-bold text-ink">Riwayat aktivitas</h1>
        <p class="mt-3 text-sm text-muted">
            {{ $admin ? 'Semua perubahan data yang dilakukan admin dan petugas.' : 'Riwayat perubahan data dari layanan petugas.' }}
        </p>
    </div>

    <section class="rounded-xl border border-line bg-white" style="padding: 24px;">
        <form method="GET" action="{{ route('admin.riwayat.index') }}" class="flex flex-col gap-3 sm:flex-row">
            <x-search-input name="q" value="{{ request('q') }}" placeholder="Cari aktivitas atau pengguna..." class="flex-1" />
            <select name="modul" onchange="this.form.submit()"
                    class="h-10 rounded-xl border border-line bg-white px-3 text-sm text-ink">
                <option value="">Semua modul</option>
                @foreach ($moduls as $m)
                    <option value="{{ $m }}" @selected(request('modul') === $m)>{{ $m }}</option>
                @endforeach
            </select>
            <x-button variant="secondary" type="submit">Filter</x-button>
            <x-reset-filter :href="route('admin.riwayat.index')" />
        </form>

        <div class="overflow-x-auto" style="margin-top: 20px;">
            <table class="w-full text-left text-xs" style="min-width: 640px; border-collapse: collapse;">
                <thead>
                    <tr class="bg-surface text-muted">
                        <th class="font-medium" style="padding: 10px 16px; border-radius: 8px 0 0 8px;">Waktu</th>
                        <th class="font-medium" style="padding: 10px 16px;">Pengguna</th>
                        <th class="font-medium" style="padding: 10px 16px;">Modul</th>
                        <th class="font-medium" style="padding: 10px 16px; border-radius: 0 8px 8px 0; width: 38%;">Aktivitas</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $l)
                        <tr style="height: 56px; border-bottom: 1px solid #E2E8F0;">
                            <td class="text-muted" style="padding: 0 16px;">{{ $l->created_at->isoFormat('D MMM, HH.mm') }}</td>
                            <td style="padding: 0 16px;">
                                <p class="font-semibold text-ink">{{ $l->user?->nama_lengkap ?? 'Sistem' }}</p>
                                <p class="text-[11px] text-muted">{{ ucfirst($l->user?->role?->nama_role ?? '-') }}</p>
                            </td>
                            <td style="padding: 0 16px;"><x-badge variant="info">{{ $l->modul }}</x-badge></td>
                            <td class="text-ink" style="padding: 0 16px;">{{ $l->deskripsi }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center" style="padding: 56px 16px;">
                                <x-lucide-clock class="mx-auto size-8 text-line" />
                                <p class="mt-3 text-sm font-medium text-ink">Belum ada aktivitas</p>
                                <p class="mt-1 text-xs text-muted">Aktivitas muncul setelah ada data yang ditambah, diubah, atau dihapus.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($logs->hasPages())
            <div style="margin-top: 16px;">{{ $logs->links() }}</div>
        @endif
    </section>
@endsection