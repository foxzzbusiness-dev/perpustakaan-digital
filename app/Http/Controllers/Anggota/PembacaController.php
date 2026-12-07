<?php

namespace App\Http\Controllers\Anggota;

use App\Http\Controllers\Controller;
use App\Models\BookFile;
use App\Models\OnlineReading;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PembacaController extends Controller
{
    public function show(BookFile $file)
    {
        $member = auth()->user()->member;
        abort_if(! $member, 403, 'Akun ini belum punya profil anggota.');
        abort_unless(Storage::disk('public')->exists($file->file_path), 404, 'Berkas belum diunggah. Hubungi petugas.');

        $file->load(['book.authors', 'chapters', 'book.files']);

        $terakhir = OnlineReading::where('member_id', $member->id)
            ->where('book_file_id', $file->id)->latest('id')->first();

        $sesi = OnlineReading::create([
            'member_id'        => $member->id,
            'book_file_id'     => $file->id,
            'waktu_mulai'      => now(),
            'halaman_terakhir' => $terakhir?->halaman_terakhir ?: 1,
            'durasi_detik'     => 0,
        ]);

        return view('anggota.baca.show', [
            'file'    => $file,
            'book'    => $file->book,
            'sesi'    => $sesi,
            'mulai'   => max(1, (int) $sesi->halaman_terakhir),
            'saudara' => $file->book->files->where('id', '!=', $file->id)->first(),
        ]);
    }

    /** Berkas hanya bisa diunduh lewat login, tidak lewat alamat publik. */
    public function berkas(BookFile $file)
    {
        abort_unless(Storage::disk('public')->exists($file->file_path), 404);

        $tipe = $file->format === 'pdf' ? 'application/pdf' : 'application/epub+zip';

        return response()->file(Storage::disk('public')->path($file->file_path), [
            'Content-Type'        => $tipe,
            'Content-Disposition' => 'inline; filename="' . basename($file->file_path) . '"',
        ]);
    }

    public function progres(Request $request, BookFile $file)
    {
        $data = $request->validate([
            'sesi'    => ['required', 'integer'],
            'halaman' => ['required', 'integer', 'min:1', 'max:100000'],
        ]);

        $sesi = OnlineReading::where('id', $data['sesi'])
            ->where('member_id', auth()->user()->member?->id)
            ->where('book_file_id', $file->id)->firstOrFail();

        $sesi->update([
            'halaman_terakhir' => $data['halaman'],
            'waktu_selesai'    => now(),
            'durasi_detik'     => max(0, (int) $sesi->waktu_mulai->diffInSeconds(now())),
        ]);

        return response()->noContent();
    }
}