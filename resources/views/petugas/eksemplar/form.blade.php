@extends('layouts.petugas')

@php
    $input = 'mt-2 h-10 w-full rounded-xl border border-line bg-white px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
    $label = 'block text-xs font-medium text-ink';
    $nama = fn ($v) => ucfirst(str_replace('_', ' ', $v));
@endphp

@section('title', 'Ubah eksemplar')
@section('breadcrumb', 'Ubah eksemplar')

@section('content')
    <div>
        <h1 class="text-2xl font-bold text-ink">Ubah eksemplar</h1>
        <p class="mt-2 text-sm text-muted">Perbarui kondisi, status, dan penempatan rak.</p>
    </div>

    <form method="POST" action="{{ route('petugas.eksemplar.update', $copy) }}"
          class="max-w-2xl rounded-xl border border-line bg-white p-6">
        @csrf @method('PUT')

        <div class="rounded-xl bg-surface p-4">
            <p class="text-sm font-semibold text-ink">{{ $copy->kode_barcode }}</p>
            <p class="mt-0.5 text-xs text-muted">{{ $copy->book?->judul }}</p>
        </div>

        <div class="mt-5 space-y-5">
            <div>
                <label for="bookshelf_id" class="{{ $label }}">Rak buku *</label>
                <select id="bookshelf_id" name="bookshelf_id" required class="{{ $input }}">
                    @foreach ($shelves as $s)
                        <option value="{{ $s->id }}" @selected(old('bookshelf_id', $copy->bookshelf_id) == $s->id)>{{ $s->kode_rak }} &bull; {{ $s->nama_rak }}</option>
                    @endforeach
                </select>
                @error('bookshelf_id') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="kondisi" class="{{ $label }}">Kondisi *</label>
                    <select id="kondisi" name="kondisi" required class="{{ $input }}">
                        @foreach ($kondisis as $k)
                            <option value="{{ $k }}" @selected(old('kondisi', $copy->kondisi) === $k)>{{ $nama($k) }}</option>
                        @endforeach
                    </select>
                    @error('kondisi') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="status" class="{{ $label }}">Status *</label>
                    <select id="status" name="status" required class="{{ $input }}">
                        @foreach ($statuses as $s)
                            <option value="{{ $s }}" @selected(old('status', $copy->status) === $s)>{{ $nama($s) }}</option>
                        @endforeach
                    </select>
                    @error('status') <p class="mt-1.5 text-[11px] text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <div class="mt-6 flex gap-3">
            <x-button type="submit">Simpan</x-button>
            <x-button variant="secondary" :href="route('petugas.eksemplar.index')">Batal</x-button>
        </div>
    </form>
@endsection