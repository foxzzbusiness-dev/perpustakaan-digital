<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_chapters', function (Blueprint $t) {
            $t->id();
            $t->foreignId('book_file_id')->constrained('book_files')->cascadeOnDelete();
            $t->string('judul', 200);
            $t->unsignedInteger('halaman')->default(1);
            $t->unsignedSmallInteger('urutan')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_chapters');
    }
};