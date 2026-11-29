<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Permintaan kebutuhan panti (beras dan/atau uang), diperiksa panitia. Sifatnya informasi.
     */
    public function up(): void
    {
        Schema::create('permintaan_panti', function (Blueprint $table) {
            $table->id();
            $table->foreignId('yayasan_id')->constrained('yayasan')->cascadeOnDelete();
            $table->foreignId('diajukan_oleh')->constrained('user')->restrictOnDelete();
            $table->decimal('beras_kg', 12, 2)->nullable();
            $table->decimal('nominal', 18, 2)->nullable();
            $table->text('keterangan');
            $table->string('status', 20)->default('menunggu'); // menunggu, disetujui, ditolak, ditutup
            $table->text('catatan')->nullable();
            $table->foreignId('diperiksa_oleh')->nullable()->constrained('user')->nullOnDelete();
            $table->timestamp('diperiksa_at')->nullable();
            $table->timestamps();
            $table->index(['yayasan_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permintaan_panti');
    }
};
