<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kalau di database ada indeks unik pada nama penulis, buang supaya nama kembar bisa disimpan
        if (Schema::hasIndex('authors', 'authors_nama_penulis_unique')) {
            Schema::table('authors', function (Blueprint $table) {
                $table->dropUnique('authors_nama_penulis_unique');
            });
        }

        Schema::table('authors', function (Blueprint $table) {
            $table->text('biografi')->nullable()->after('nama_penulis');
        });
    }

    public function down(): void
    {
        Schema::table('authors', function (Blueprint $table) {
            $table->dropColumn('biografi');
        });
    }
};