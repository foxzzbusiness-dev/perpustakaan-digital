@extends('layouts.petugas')

@section('title', 'Data Anggota')
@section('breadcrumb', 'Data anggota')

@section('content')
    <div>
        <h1 class="text-2xl font-bold text-ink">Data anggota</h1>
        <p class="mt-2 text-sm text-muted">Daftarkan anggota baru dan cari profil anggota.</p>
        <div class="mt-4 flex flex-wrap items-center gap-3">
            <x-button :href="route('petugas.anggota.create')"><x-lucide-plus class="size-4" /> Tambah anggota</x-button>
            <span class="rounded-lg border border-line bg-white px-3 py-2 text-xs text-ink">
                {{ number_format($total, 0, ',', '.') }} anggota
            </span>
        </div>
    </div>

    <section class="rounded-xl border border-line bg-white" style="padding: 24px;">
        <form method="GET" class="flex gap-3">
            <x-search-input name="q" value="{{ request('q') }}" placeholder="Cari nama, email, atau nomor kartu..." class="flex-1" />
            <x-button variant="secondary" type="submit">Cari</x-button>
        </form>

        <div class="overflow-x-auto" style="margin-top: 20px;">
            <table class="w-full text-left text-xs" style="min-width: 600px; border-collapse: collapse;">
                <thead>
                    <tr class="bg-surface text-muted">
                        <th class="font-medium" style="padding: 10px 16px; border-radius: 8px 0 0 8px; width: 40%;">Nama / email</th>
                        <th class="font-medium" style="padding: 10px 16px;">Nomor kartu</th>
                        <th class="font-medium" style="padding: 10px 16px;">Status</th>
                        <th class="font-medium" style="padding: 10px 16px; border-radius: 0 8px 8px 0;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($members as $m)
                        <tr style="height: 60px; border-bottom: 1px solid #E2E8F0;">
                            <td style="padding: 8px 16px;">
                                <p class="font-semibold text-ink">{{ $m->user?->nama_lengkap ?? '-' }}</p>
                                <p class="mt-0.5 text-[11px] text-muted">{{ $m->user?->email }}</p>
                            </td>
                            <td class="text-muted" style="padding: 0 16px;">{{ $m->nomor_kartu_anggota }}</td>
                            <td style="padding: 0 16px;">
                                <x-badge :variant="$m->user?->status === 'active' ? 'success' : 'neutral'">
                                    {{ $m->user?->status === 'active' ? 'Aktif' : 'Nonaktif' }}
                                </x-badge>
                            </td>
                            <td style="padding: 0 16px;">
                                <a href="{{ route('petugas.anggota.edit', $m) }}" title="Edit" class="text-brand hover:text-blue-800">
                                    <x-lucide-pencil class="size-5" />
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted" style="padding: 48px 16px;">Anggota tidak ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($members->hasPages())
            <div style="margin-top: 16px;">{{ $members->links() }}</div>
        @endif
    </section>
@endsection