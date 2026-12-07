<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Harga buku (dasar denda rusak/hilang)
        Schema::table('books', function (Blueprint $t) {
            if (! Schema::hasColumn('books', 'harga')) {
                $t->decimal('harga', 12, 2)->default(0)->after('jumlah_halaman');
            }
        });

        // Aturan denda & perpanjangan
        Schema::table('loan_settings', function (Blueprint $t) {
            $kolom = [
                'maks_hari_denda' => fn () => $t->unsignedSmallInteger('maks_hari_denda')->default(30),
                'denda_rusak_ringan_persen' => fn () => $t->unsignedSmallInteger('denda_rusak_ringan_persen')->default(50),
                'denda_rusak_berat_persen'  => fn () => $t->unsignedSmallInteger('denda_rusak_berat_persen')->default(100),
                'denda_hilang_persen'     => fn () => $t->unsignedSmallInteger('denda_hilang_persen')->default(100),
                'maks_perpanjangan_hari'  => fn () => $t->unsignedSmallInteger('maks_perpanjangan_hari')->default(7),
                'maks_perpanjangan_kali'  => fn () => $t->unsignedSmallInteger('maks_perpanjangan_kali')->default(1),
            ];
            foreach ($kolom as $nama => $buat) {
                if (! Schema::hasColumn('loan_settings', $nama)) {
                    $buat();
                }
            }
        });

        // Catatan perpanjangan
        Schema::table('borrowings', function (Blueprint $t) {
            if (! Schema::hasColumn('borrowings', 'jumlah_perpanjangan')) {
                $t->unsignedSmallInteger('jumlah_perpanjangan')->default(0)->after('status');
                $t->unsignedSmallInteger('hari_perpanjangan')->default(0)->after('jumlah_perpanjangan');
            }
        });

        // Denda per buku (eksemplar)
        Schema::table('fines', function (Blueprint $t) {
            if (! Schema::hasColumn('fines', 'borrowing_item_id')) {
                $t->foreignId('borrowing_item_id')->nullable()->after('borrowing_id')
                  ->constrained('borrowing_items')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('fines', function (Blueprint $t) {
            if (Schema::hasColumn('fines', 'borrowing_item_id')) {
                $t->dropConstrainedForeignId('borrowing_item_id');
            }
        });
        Schema::table('borrowings', fn (Blueprint $t) => $t->dropColumn(['jumlah_perpanjangan', 'hari_perpanjangan']));
        Schema::table('loan_settings', fn (Blueprint $t) => $t->dropColumn([
            'maks_hari_denda', 'denda_rusak_ringan_persen', 'denda_rusak_berat_persen',
            'denda_hilang_persen', 'maks_perpanjangan_hari', 'maks_perpanjangan_kali',
        ]));
        Schema::table('books', fn (Blueprint $t) => $t->dropColumn('harga'));
    }
};