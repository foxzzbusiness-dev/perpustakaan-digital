@extends('layouts.panel')

@section('title', 'Riwayat Aktivitas')
@section('breadcrumb', 'Riwayat aktivitas')

@php
    $warnaAksi = [
        'tambah' => 'bg-green-50 text-success',
        'ubah'   => 'bg-blue-50 text-brand',
        'hapus'  => 'bg-red-50 text-red-600',
    ];
    $inputFilter = 'h-10 rounded-xl border border-line bg-white px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
@endphp

@section('content')
    <div>
        <p class="text-[10px] font-semibold uppercase tracking-wider text-brand">
            {{ $admin ? 'Admin' : 'Petugas' }} / Manajemen Perpustakaan
        </p>
        <h1 class="mt-1 text-2xl font-bold text-ink">Riwayat aktivitas</h1>
        <p class="mt-3 text-sm text-muted">
            {{ $admin ? 'Semua perubahan data yang dilakukan admin dan petugas.' : 'Riwayat perubahan data dari layanan petugas.' }}
        </p>

        <div class="mt-4 flex flex-wrap items-center gap-3">
            <span class="rounded-lg border border-line bg-white px-3 py-2 text-xs text-ink">
                {{ number_format($total, 0, ',', '.') }} aktivitas tercatat
            </span>

            @if ($admin)
                <form method="POST" action="{{ route('admin.riwayat.bersihkan') }}"
                      data-konfirmasi
                      data-judul="Bersihkan riwayat lama?"
                      data-pesan="Riwayat pelayanan lebih dari 12 bulan dan modul lain lebih dari 6 bulan akan dihapus. Data peminjaman dan denda tidak terpengaruh."
                      data-tombol="Ya, bersihkan">
                    @csrf @method('DELETE')
                    <button type="submit"
                            class="inline-flex h-9 cursor-pointer items-center gap-2 rounded-xl border border-line bg-white px-4 text-xs font-semibold text-ink hover:bg-surface">
                        <x-lucide-trash-2 class="size-4 text-muted" /> Bersihkan riwayat lama
                    </button>
                </form>
            @endif
        </div>
    </div>

    <section class="rounded-xl border border-line bg-white" style="padding: 24px;">
        <form method="GET" action="{{ route('admin.riwayat.index') }}" class="flex flex-col gap-3">
            <div class="flex flex-col gap-3 sm:flex-row">
                <x-search-input name="q" value="{{ request('q') }}" placeholder="Cari aktivitas atau pengguna..." class="flex-1" />
                <select name="modul" onchange="this.form.submit()" class="{{ $inputFilter }}">
                    <option value="">Semua modul</option>
                    @foreach ($moduls as $m)
                        <option value="{{ $m }}" @selected(request('modul') === $m)>{{ $m }}</option>
                    @endforeach
                </select>
                <select name="aksi" onchange="this.form.submit()" class="{{ $inputFilter }}">
                    <option value="">Semua aksi</option>
                    @foreach (['tambah' => 'Tambah', 'ubah' => 'Ubah', 'hapus' => 'Hapus'] as $nilai => $teks)
                        <option value="{{ $nilai }}" @selected(request('aksi') === $nilai)>{{ $teks }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <div class="flex items-center gap-2">
                    <label for="dari" class="text-xs text-muted">Dari</label>
                    <input id="dari" type="date" name="dari" value="{{ request('dari') }}" class="{{ $inputFilter }}">
                </div>
                <div class="flex items-center gap-2">
                    <label for="sampai" class="text-xs text-muted">Sampai</label>
                    <input id="sampai" type="date" name="sampai" value="{{ request('sampai') }}" class="{{ $inputFilter }}">
                </div>
                <x-button variant="secondary" type="submit">Filter</x-button>
                <x-reset-filter :href="route('admin.riwayat.index')" :keys="['q', 'modul', 'aksi', 'dari', 'sampai']" />
            </div>

            @error('sampai') <p class="text-[11px] text-red-600">{{ $message }}</p> @enderror
            @error('dari') <p class="text-[11px] text-red-600">{{ $message }}</p> @enderror
        </form>

        <div class="overflow-x-auto" style="margin-top: 20px;">
            <table class="w-full text-left text-xs" style="min-width: 720px; border-collapse: collapse;">
                <thead>
                    <tr class="bg-surface text-muted">
                        <th class="font-medium" style="padding: 10px 16px; border-radius: 8px 0 0 8px;">Waktu</th>
                        <th class="font-medium" style="padding: 10px 16px;">Pengguna</th>
                        <th class="font-medium" style="padding: 10px 16px;">Modul</th>
                        <th class="font-medium" style="padding: 10px 16px;">Aksi</th>
                        <th class="font-medium" style="padding: 10px 16px; border-radius: 0 8px 8px 0; width: 34%;">Aktivitas</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $l)
                        <tr style="height: 56px; border-bottom: 1px solid #E2E8F0;">
                            <td class="text-muted" style="padding: 0 16px;">{{ $l->created_at->isoFormat('D MMM YYYY, HH.mm') }}</td>
                            <td style="padding: 0 16px;">
                                <p class="font-semibold text-ink">{{ $l->user?->nama_lengkap ?? 'Sistem' }}</p>
                                <p class="text-[11px] text-muted">{{ ucfirst($l->user?->role?->nama_role ?? '-') }}</p>
                            </td>
                            <td style="padding: 0 16px;"><x-badge variant="info">{{ $l->modul }}</x-badge></td>
                            <td style="padding: 0 16px;">
                                <span class="inline-flex rounded-md px-2.5 py-1 text-[11px] font-medium {{ $warnaAksi[$l->aksi] ?? 'bg-surface text-muted' }}">
                                    {{ ucfirst($l->aksi) }}
                                </span>
                            </td>
                            <td class="text-ink" style="padding: 0 16px;">{{ $l->deskripsi }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center" style="padding: 56px 16px;">
                                <x-lucide-clock class="mx-auto size-8 text-line" />
                                <p class="mt-3 text-sm font-medium text-ink">
                                    {{ request()->hasAny(['q', 'modul', 'aksi', 'dari', 'sampai']) ? 'Tidak ada aktivitas yang cocok' : 'Belum ada aktivitas' }}
                                </p>
                                <p class="mt-1 text-xs text-muted">
                                    {{ request()->hasAny(['q', 'modul', 'aksi', 'dari', 'sampai']) ? 'Coba ubah atau reset filter.' : 'Aktivitas muncul setelah ada data yang ditambah, diubah, atau dihapus.' }}
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div style="margin-top: 16px;">
            @if ($logs->total() > 0)
                <p class="text-[11px] text-muted">
                    Menampilkan {{ $logs->firstItem() }}-{{ $logs->lastItem() }} dari {{ number_format($logs->total(), 0, ',', '.') }} aktivitas
                </p>
            @endif
            @if ($logs->hasPages())
                <div style="margin-top: 12px;">{{ $logs->links() }}</div>
            @endif
        </div>
    </section>
@endsection