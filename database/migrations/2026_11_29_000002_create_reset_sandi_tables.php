<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Token reset kata sandi (satu per akun) dan Kotak Surat Demo.
     */
    public function up(): void
    {
        Schema::create('token_reset_sandi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('user')->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expired_at');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('kotak_surat_demo', function (Blueprint $table) {
            $table->id();
            $table->string('penerima', 191);
            $table->string('subjek', 150);
            $table->text('isi');
            $table->string('tautan', 500);
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kotak_surat_demo');
        Schema::dropIfExists('token_reset_sandi');
    }
};
