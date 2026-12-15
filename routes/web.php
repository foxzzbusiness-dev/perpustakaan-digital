<?php

use App\Http\Controllers\Admin\AnggotaController;
use App\Http\Controllers\Admin\BukuController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EksemplarController;
use App\Http\Controllers\Admin\FileDigitalController;
use App\Http\Controllers\Admin\KategoriController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\PelayananController as AdminPelayananController;
use App\Http\Controllers\Admin\PenerbitController;
use App\Http\Controllers\Admin\PenulisController;
use App\Http\Controllers\Admin\PetugasController as AdminPetugasController;
use App\Http\Controllers\Admin\ProfilController as AdminProfilController;
use App\Http\Controllers\Admin\RakController;
use App\Http\Controllers\Admin\RiwayatController;
use App\Http\Controllers\Anggota\BukuDigitalController;
use App\Http\Controllers\Anggota\PembacaController;
use App\Http\Controllers\Anggota\PeminjamanController;
use App\Http\Controllers\Anggota\ProfilController;
use App\Http\Controllers\Anggota\RiwayatController as AnggotaRiwayatController;
use App\Http\Controllers\Auth\AdminLoginController;
use App\Http\Controllers\Auth\AnggotaLoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\PetugasLoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\KatalogController;
use App\Http\Controllers\Petugas\AnggotaController as PetugasAnggotaController;
use App\Http\Controllers\Petugas\BukuController as PetugasBukuController;
use App\Http\Controllers\Petugas\DashboardController as PetugasDashboardController;
use App\Http\Controllers\Petugas\EksemplarController as PetugasEksemplarController;
use App\Http\Controllers\Petugas\PelayananController as PetugasPelayananController;
use App\Http\Controllers\Petugas\ProfilController as PetugasProfilController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BerandaController::class, 'index'])->name('beranda');
Route::get('/katalog', [KatalogController::class, 'index'])->name('katalog.index');
Route::get('/katalog/{book}', [KatalogController::class, 'show'])->name('katalog.show');

Route::view('/fondasi', 'fondasi')->name('fondasi');

// Login (hanya untuk tamu): satu halaman per peran
Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [AdminLoginController::class, 'show'])->name('admin.login');
    Route::post('/admin/login', [AdminLoginController::class, 'store'])
        ->middleware('throttle:5,1')->name('admin.login.store');

    Route::get('/petugas/login', [PetugasLoginController::class, 'show'])->name('petugas.login');
    Route::post('/petugas/login', [PetugasLoginController::class, 'store'])
        ->middleware('throttle:5,1')->name('petugas.login.store');

    Route::get('/login', [AnggotaLoginController::class, 'show'])->name('anggota.login');
    Route::post('/login', [AnggotaLoginController::class, 'store'])
        ->middleware('throttle:5,1')->name('anggota.login.store');

    Route::get('/daftar', [RegisterController::class, 'show'])->name('anggota.register');
    Route::post('/daftar', [RegisterController::class, 'store'])
        ->middleware('throttle:5,1')->name('anggota.register.store');
});

Route::post('/logout', LogoutController::class)->middleware('auth')->name('logout');

// Area anggota (wajib login sebagai anggota)
Route::prefix('anggota')->name('anggota.')->middleware(['auth', 'role:anggota'])->group(function () {
    Route::get('/buku-digital', [BukuDigitalController::class, 'index'])->name('digital.index');

    Route::get('/peminjaman', [PeminjamanController::class, 'index'])->name('peminjaman.index');
    Route::post('/peminjaman/{borrowing}/perpanjang', [PeminjamanController::class, 'perpanjang'])->name('peminjaman.perpanjang');

    Route::get('/riwayat-membaca', [AnggotaRiwayatController::class, 'index'])->name('riwayat.index');

    Route::get('/profil', [ProfilController::class, 'show'])->name('profil.show');
    Route::put('/profil', [ProfilController::class, 'update'])->name('profil.update');
    Route::put('/profil/password', [ProfilController::class, 'password'])->name('profil.password');

    Route::get('/baca/{file}', [PembacaController::class, 'show'])->name('baca');
    Route::get('/baca/{file}/berkas', [PembacaController::class, 'berkas'])->name('baca.berkas');
    Route::post('/baca/{file}/progres', [PembacaController::class, 'progres'])->name('baca.progres');
});

// Area petugas (admin tidak bisa masuk)
Route::prefix('petugas')->name('petugas.')->middleware(['auth', 'role:petugas'])->group(function () {
    Route::get('/', [PetugasDashboardController::class, 'index'])->name('dashboard');

    // Buku: lihat saja
    Route::get('/buku', [PetugasBukuController::class, 'index'])->name('buku.index');
    Route::get('/buku/{book}', [PetugasBukuController::class, 'show'])->name('buku.show');

    // Eksemplar: lihat dan ubah
    Route::get('/eksemplar', [PetugasEksemplarController::class, 'index'])->name('eksemplar.index');
    Route::get('/eksemplar/{copy}/edit', [PetugasEksemplarController::class, 'edit'])->name('eksemplar.edit');
    Route::put('/eksemplar/{copy}', [PetugasEksemplarController::class, 'update'])->name('eksemplar.update');

    // Anggota: tambah, lihat, edit
    Route::get('/anggota', [PetugasAnggotaController::class, 'index'])->name('anggota.index');
    Route::get('/anggota/tambah', [PetugasAnggotaController::class, 'create'])->name('anggota.create');
    Route::post('/anggota', [PetugasAnggotaController::class, 'store'])->name('anggota.store');
    Route::get('/anggota/{member}/edit', [PetugasAnggotaController::class, 'edit'])->name('anggota.edit');
    Route::put('/anggota/{member}', [PetugasAnggotaController::class, 'update'])->name('anggota.update');

    // Pelayanan
    Route::get('/pelayanan', [PetugasPelayananController::class, 'index'])->name('pelayanan.index');
    Route::post('/pelayanan', [PetugasPelayananController::class, 'store'])->name('pelayanan.store');
    Route::get('/pelayanan/{borrowing}/kembali', [PetugasPelayananController::class, 'kembali'])->name('pelayanan.kembali');
    Route::post('/pelayanan/{borrowing}/kembali', [PetugasPelayananController::class, 'proses'])->name('pelayanan.proses');
    Route::post('/pelayanan/{borrowing}/perpanjang', [PetugasPelayananController::class, 'perpanjang'])->name('pelayanan.perpanjang');
    Route::post('/pelayanan/{borrowing}/bayar', [PetugasPelayananController::class, 'bayar'])->name('pelayanan.bayar');

    // Profil
    Route::get('/profil', [PetugasProfilController::class, 'show'])->name('profil.show');
    Route::put('/profil', [PetugasProfilController::class, 'update'])->name('profil.update');
    Route::put('/profil/password', [PetugasProfilController::class, 'password'])->name('profil.password');
});

// Area admin (petugas tidak bisa masuk)
Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    // Buku
    Route::get('/buku', [BukuController::class, 'index'])->name('buku.index');
    Route::get('/buku/tambah', [BukuController::class, 'create'])->name('buku.create');
    Route::get('/buku/{book}', [BukuController::class, 'show'])->name('buku.show');
    Route::post('/buku', [BukuController::class, 'store'])->name('buku.store');
    Route::get('/buku/{book}/edit', [BukuController::class, 'edit'])->name('buku.edit');
    Route::put('/buku/{book}', [BukuController::class, 'update'])->name('buku.update');
    Route::delete('/buku/{book}', [BukuController::class, 'destroy'])->name('buku.destroy');
    Route::patch('/buku/{book}/pulihkan', [BukuController::class, 'restore'])
        ->withTrashed()->name('buku.restore');

    // Kategori
    Route::get('/kategori', [KategoriController::class, 'index'])->name('kategori.index');
    Route::get('/kategori/tambah', [KategoriController::class, 'create'])->name('kategori.create');
    Route::post('/kategori', [KategoriController::class, 'store'])->name('kategori.store');
    Route::get('/kategori/{category}/edit', [KategoriController::class, 'edit'])->name('kategori.edit');
    Route::put('/kategori/{category}', [KategoriController::class, 'update'])->name('kategori.update');
    Route::delete('/kategori/{category}', [KategoriController::class, 'destroy'])->name('kategori.destroy');

    // Penulis
    Route::get('/penulis', [PenulisController::class, 'index'])->name('penulis.index');
    Route::get('/penulis/tambah', [PenulisController::class, 'create'])->name('penulis.create');
    Route::post('/penulis', [PenulisController::class, 'store'])->name('penulis.store');
    Route::get('/penulis/{author}/edit', [PenulisController::class, 'edit'])->name('penulis.edit');
    Route::put('/penulis/{author}', [PenulisController::class, 'update'])->name('penulis.update');
    Route::delete('/penulis/{author}', [PenulisController::class, 'destroy'])->name('penulis.destroy');
    Route::patch('/penulis/{author}/pulihkan', [PenulisController::class, 'restore'])
        ->withTrashed()->name('penulis.restore');

    // Penerbit
    Route::get('/penerbit', [PenerbitController::class, 'index'])->name('penerbit.index');
    Route::get('/penerbit/tambah', [PenerbitController::class, 'create'])->name('penerbit.create');
    Route::post('/penerbit', [PenerbitController::class, 'store'])->name('penerbit.store');
    Route::get('/penerbit/{publisher}/edit', [PenerbitController::class, 'edit'])->name('penerbit.edit');
    Route::put('/penerbit/{publisher}', [PenerbitController::class, 'update'])->name('penerbit.update');
    Route::delete('/penerbit/{publisher}', [PenerbitController::class, 'destroy'])->name('penerbit.destroy');
    Route::patch('/penerbit/{publisher}/pulihkan', [PenerbitController::class, 'restore'])
        ->withTrashed()->name('penerbit.restore');

    // Rak buku
    Route::get('/rak', [RakController::class, 'index'])->name('rak.index');
    Route::get('/rak/tambah', [RakController::class, 'create'])->name('rak.create');
    Route::post('/rak', [RakController::class, 'store'])->name('rak.store');
    Route::get('/rak/{shelf}/edit', [RakController::class, 'edit'])->name('rak.edit');
    Route::put('/rak/{shelf}', [RakController::class, 'update'])->name('rak.update');
    Route::delete('/rak/{shelf}', [RakController::class, 'destroy'])->name('rak.destroy');

    // Eksemplar (dikelola dari halaman Data Buku)
    Route::redirect('/eksemplar', '/admin/buku');
    Route::get('/eksemplar/tambah', [EksemplarController::class, 'create'])->name('eksemplar.create');
    Route::post('/eksemplar', [EksemplarController::class, 'store'])->name('eksemplar.store');
    Route::get('/eksemplar/{copy}/edit', [EksemplarController::class, 'edit'])->name('eksemplar.edit');
    Route::put('/eksemplar/{copy}', [EksemplarController::class, 'update'])->name('eksemplar.update');
    Route::delete('/eksemplar/{copy}', [EksemplarController::class, 'destroy'])->name('eksemplar.destroy');

    // File digital
    Route::get('/file', [FileDigitalController::class, 'index'])->name('file.index');
    Route::get('/file/tambah', [FileDigitalController::class, 'create'])->name('file.create');
    Route::post('/file', [FileDigitalController::class, 'store'])->name('file.store');
    Route::get('/file/{file}/edit', [FileDigitalController::class, 'edit'])->name('file.edit');
    Route::put('/file/{file}', [FileDigitalController::class, 'update'])->name('file.update');
    Route::delete('/file/{file}', [FileDigitalController::class, 'destroy'])->name('file.destroy');

    // Anggota
    Route::get('/anggota', [AnggotaController::class, 'index'])->name('anggota.index');
    Route::get('/anggota/tambah', [AnggotaController::class, 'create'])->name('anggota.create');
    Route::post('/anggota', [AnggotaController::class, 'store'])->name('anggota.store');
    Route::get('/anggota/{member}/edit', [AnggotaController::class, 'edit'])->name('anggota.edit');
    Route::put('/anggota/{member}', [AnggotaController::class, 'update'])->name('anggota.update');
    Route::delete('/anggota/{member}', [AnggotaController::class, 'destroy'])->name('anggota.destroy');
    Route::patch('/anggota/{member}/pulihkan', [AnggotaController::class, 'restore'])
        ->withTrashed()->name('anggota.restore');

    // Petugas (dulu: Pengguna). Isinya hanya akun dengan role petugas
    Route::get('/petugas', [AdminPetugasController::class, 'index'])->name('petugas.index');
    Route::get('/petugas/tambah', [AdminPetugasController::class, 'create'])->name('petugas.create');
    Route::post('/petugas', [AdminPetugasController::class, 'store'])->name('petugas.store');
    Route::get('/petugas/{user}/edit', [AdminPetugasController::class, 'edit'])->name('petugas.edit');
    Route::put('/petugas/{user}', [AdminPetugasController::class, 'update'])->name('petugas.update');
    Route::delete('/petugas/{user}', [AdminPetugasController::class, 'destroy'])->name('petugas.destroy');
    Route::patch('/petugas/{user}/pulihkan', [AdminPetugasController::class, 'restore'])
        ->withTrashed()->name('petugas.restore');

    // Layanan (peminjaman, pengembalian, denda): cadangan kalau petugas berhalangan
    Route::get('/pelayanan', [AdminPelayananController::class, 'index'])->name('pelayanan.index');
    Route::post('/pelayanan', [AdminPelayananController::class, 'store'])->name('pelayanan.store');
    Route::get('/pelayanan/{borrowing}/kembali', [AdminPelayananController::class, 'kembali'])->name('pelayanan.kembali');
    Route::post('/pelayanan/{borrowing}/kembali', [AdminPelayananController::class, 'proses'])->name('pelayanan.proses');
    Route::post('/pelayanan/{borrowing}/perpanjang', [AdminPelayananController::class, 'perpanjang'])->name('pelayanan.perpanjang');
    Route::post('/pelayanan/{borrowing}/bayar', [AdminPelayananController::class, 'bayar'])->name('pelayanan.bayar');

    // Laporan & riwayat
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/ekspor', [LaporanController::class, 'export'])->name('laporan.export');
    Route::get('/riwayat', [RiwayatController::class, 'index'])->name('riwayat.index');
    Route::delete('/riwayat/bersihkan', [RiwayatController::class, 'bersihkan'])->name('riwayat.bersihkan');

    // Profil
    Route::get('/profil', [AdminProfilController::class, 'show'])->name('profil.show');
    Route::put('/profil', [AdminProfilController::class, 'update'])->name('profil.update');
    Route::put('/profil/password', [AdminProfilController::class, 'password'])->name('profil.password');
});