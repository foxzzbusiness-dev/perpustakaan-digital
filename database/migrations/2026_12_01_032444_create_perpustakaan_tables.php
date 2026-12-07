<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $buat = fn (string $nama, Closure $fn) => Schema::hasTable($nama) || Schema::create($nama, $fn);

        $buat('publishers', function (Blueprint $t) {
            $t->id();
            $t->string('nama_penerbit', 150);
            $t->timestamps();
            $t->softDeletes();
        });

        $buat('authors', function (Blueprint $t) {
            $t->id();
            $t->string('nama_penulis', 150);
            $t->timestamps();
            $t->softDeletes();
        });

        $buat('categories', function (Blueprint $t) {
            $t->id();
            $t->string('nama_kategori', 100);
            $t->timestamps();
        });

        $buat('bookshelves', function (Blueprint $t) {
            $t->id();
            $t->string('kode_rak', 30)->unique();
            $t->string('nama_rak', 100);
            $t->string('keterangan', 255)->nullable();
            $t->timestamps();
        });

        $buat('books', function (Blueprint $t) {
            $t->id();
            $t->string('isbn', 20)->index();
            $t->string('judul', 200);
            $t->text('deskripsi')->nullable();
            $t->year('tahun_terbit')->nullable();
            $t->string('edisi', 50)->nullable();
            $t->string('bahasa', 50)->nullable();
            $t->unsignedInteger('jumlah_halaman')->nullable();
            $t->string('cover', 255)->nullable();
            $t->foreignId('publisher_id')->constrained('publishers');
            $t->integer('total_stok')->default(0);
            $t->integer('stok_tersedia')->default(0);
            $t->timestamps();
        });

        $buat('book_authors', function (Blueprint $t) {
            $t->id();
            $t->foreignId('book_id')->constrained('books')->cascadeOnDelete();
            $t->foreignId('author_id')->constrained('authors')->cascadeOnDelete();
            $t->timestamp('created_at')->nullable()->useCurrent();
        });

        $buat('book_categories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('book_id')->constrained('books')->cascadeOnDelete();
            $t->foreignId('category_id')->constrained('categories');
            $t->timestamp('created_at')->nullable()->useCurrent();
        });

        $buat('book_copies', function (Blueprint $t) {
            $t->id();
            $t->foreignId('book_id')->constrained('books');
            $t->foreignId('bookshelf_id')->constrained('bookshelves');
            $t->string('kode_barcode', 50)->unique();
            $t->enum('kondisi', ['bagus', 'rusak_ringan', 'rusak'])->default('bagus');
            $t->enum('status', ['tersedia', 'dipinjam', 'hilang'])->default('tersedia');
            $t->timestamps();
        });

        $buat('book_files', function (Blueprint $t) {
            $t->id();
            $t->foreignId('book_id')->constrained('books');
            $t->string('nama_file', 150);
            $t->string('file_path', 255);
            $t->string('format', 10);
            $t->decimal('ukuran_file', 15, 2)->default(0);
            $t->string('lokasi_berkas', 100)->nullable();
            $t->timestamps();
        });

        $buat('members', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained('users');
            $t->string('nomor_kartu_anggota', 30)->unique();
            $t->string('no_telepon', 20)->nullable();
            $t->text('alamat')->nullable();
            $t->unsignedInteger('maksimal_peminjaman')->default(5);
            $t->timestamps();
            $t->softDeletes();
        });

        $buat('borrowings', function (Blueprint $t) {
            $t->id();
            $t->string('kode_transaksi', 100)->unique();
            $t->foreignId('member_id')->constrained('members');
            $t->foreignId('petugas_id')->constrained('users');
            $t->date('tanggal_pinjam');
            $t->date('batas_pengembalian');
            $t->date('tanggal_dikembalikan')->nullable();
            $t->enum('status', ['Aktif', 'Selesai'])->default('Aktif');
            $t->timestamps();
        });

        $buat('borrowing_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('borrowing_id')->constrained('borrowings')->cascadeOnDelete();
            $t->foreignId('book_copy_id')->constrained('book_copies');
            $t->enum('status', ['Dipinjam', 'Dikembalikan'])->default('Dipinjam');
            $t->timestamps();
        });

        // Struktur return_details & fines belum pernah ditunjukkan: ini perkiraan.
        $buat('return_details', function (Blueprint $t) {
            $t->id();
            $t->foreignId('borrowing_item_id')->constrained('borrowing_items')->cascadeOnDelete();
            $t->date('tanggal_kembali');
            $t->string('kondisi_kembali', 30)->nullable();
            $t->text('catatan')->nullable();
            $t->timestamps();
        });

        $buat('fines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('return_detail_id')->constrained('return_details')->cascadeOnDelete();
            $t->decimal('jumlah_denda', 12, 2)->default(0);
            $t->string('status', 20)->default('belum_lunas');
            $t->timestamps();
        });

        $buat('loan_settings', function (Blueprint $t) {
            $t->id();
            $t->string('status', 20)->default('active');
            $t->timestamps();
        });

        $buat('online_readings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('member_id')->constrained('members');
            $t->foreignId('book_file_id')->constrained('book_files');
            $t->dateTime('waktu_mulai');
            $t->dateTime('waktu_selesai')->nullable();
            $t->unsignedInteger('halaman_terakhir')->default(0);
            $t->unsignedInteger('durasi_detik')->default(0);
            $t->timestamps();
        });

        $buat('reading_histories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('member_id')->constrained('members');
            $t->foreignId('book_id')->constrained('books');
            $t->dateTime('waktu_mulai');
            $t->dateTime('waktu_selesai')->nullable();
            $t->unsignedInteger('durasi_detik')->default(0);
            $t->unsignedInteger('halaman_terakhir')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach ([
            'reading_histories', 'online_readings', 'loan_settings', 'fines', 'return_details',
            'borrowing_items', 'borrowings', 'members', 'book_files', 'book_copies',
            'book_categories', 'book_authors', 'books', 'bookshelves', 'categories',
            'authors', 'publishers',
        ] as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }
};