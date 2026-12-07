<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pengaman: tabel ini harus masih kosong sebelum dirancang ulang.
        foreach (['fines', 'return_details'] as $tabel) {
            if (Schema::hasTable($tabel) && DB::table($tabel)->exists()) {
                throw new RuntimeException("Tabel {$tabel} sudah berisi data, migration dihentikan agar data tidak hilang.");
            }
        }

        Schema::dropIfExists('fines');
        Schema::dropIfExists('return_details');

        // Aturan peminjaman
        if (! Schema::hasTable('loan_settings')) {
            Schema::create('loan_settings', function (Blueprint $t) {
                $t->id();
                $t->string('status', 20)->default('active');
                $t->timestamps();
            });
        }

        Schema::table('loan_settings', function (Blueprint $t) {
            if (! Schema::hasColumn('loan_settings', 'lama_pinjam_hari')) {
                $t->unsignedSmallInteger('lama_pinjam_hari')->default(7)->after('id');
            }
            if (! Schema::hasColumn('loan_settings', 'denda_per_hari')) {
                $t->decimal('denda_per_hari', 12, 2)->default(1000)->after('lama_pinjam_hari');
            }
        });

        // Catatan pengembalian per buku
        Schema::create('return_details', function (Blueprint $t) {
            $t->id();
            $t->foreignId('borrowing_item_id')->unique()->constrained('borrowing_items')->cascadeOnDelete();
            $t->foreignId('petugas_id')->nullable()->constrained('users')->nullOnDelete();
            $t->date('tanggal_dikembalikan');
            $t->string('kondisi_kembali', 30)->default('bagus');
            $t->unsignedSmallInteger('hari_terlambat')->default(0);
            $t->text('catatan')->nullable();
            $t->timestamps();
        });

        // Denda
        Schema::create('fines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('borrowing_id')->constrained('borrowings')->cascadeOnDelete();
            $t->foreignId('return_detail_id')->nullable()->constrained('return_details')->nullOnDelete();
            $t->enum('jenis', ['terlambat', 'rusak', 'hilang'])->default('terlambat');
            $t->unsignedSmallInteger('hari_terlambat')->default(0);
            $t->decimal('jumlah_denda', 12, 2)->default(0);
            $t->enum('status', ['belum_lunas', 'lunas'])->default('belum_lunas');
            $t->date('tanggal_bayar')->nullable();
            $t->foreignId('diterima_oleh')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fines');
        Schema::dropIfExists('return_details');

        Schema::table('loan_settings', function (Blueprint $t) {
            foreach (['lama_pinjam_hari', 'denda_per_hari'] as $kolom) {
                if (Schema::hasColumn('loan_settings', $kolom)) {
                    $t->dropColumn($kolom);
                }
            }
        });
    }
};