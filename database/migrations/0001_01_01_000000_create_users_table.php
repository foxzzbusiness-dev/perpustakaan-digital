<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $buat = fn (string $nama, Closure $fn) => Schema::hasTable($nama) || Schema::create($nama, $fn);

        $buat('roles', function (Blueprint $t) {
            $t->id();
            $t->string('nama_role', 50)->unique();
        });

        $buat('users', function (Blueprint $t) {
            $t->id();
            $t->string('nama_lengkap', 150);
            $t->string('email', 150)->unique();
            $t->string('password');
            $t->rememberToken();
            $t->foreignId('role_id')->constrained('roles');
            $t->enum('status', ['active', 'inactive'])->default('active');
            $t->timestamps();
            $t->softDeletes();
        });

        $buat('password_reset_tokens', function (Blueprint $t) {
            $t->string('email')->primary();
            $t->string('token');
            $t->timestamp('created_at')->nullable();
        });

        $buat('sessions', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->foreignId('user_id')->nullable()->index();
            $t->string('ip_address', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->longText('payload');
            $t->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
        Schema::dropIfExists('roles');
    }
};