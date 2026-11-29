<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Referensi metode pembayaran (simulasi) dan relasinya ke pesanan.
     */
    public function up(): void
    {
        Schema::create('metode_pembayaran', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('kanal', 20);
            $table->string('nama', 100);
            $table->boolean('is_active')->default(true);
            $table->unsignedTinyInteger('urutan')->default(0);
            $table->timestamps();
        });

        $now = now();
        $urutan = 0;
        foreach ([
            ['QRIS', 'qris', 'QRIS'],
            ['VA_BSI', 'va_bank', 'Virtual Account BSI'],
            ['VA_BRI', 'va_bank', 'Virtual Account BRI'],
            ['VA_BNI', 'va_bank', 'Virtual Account BNI'],
            ['VA_MANDIRI', 'va_bank', 'Virtual Account Mandiri'],
            ['VA_BCA', 'va_bank', 'Virtual Account BCA'],
            ['EW_GOPAY', 'ewallet', 'GoPay'],
            ['EW_OVO', 'ewallet', 'OVO'],
            ['EW_DANA', 'ewallet', 'DANA'],
            ['EW_SHOPEEPAY', 'ewallet', 'ShopeePay'],
        ] as [$kode, $kanal, $nama]) {
            DB::table('metode_pembayaran')->insert([
                'kode' => $kode,
                'kanal' => $kanal,
                'nama' => $nama,
                'urutan' => ++$urutan,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        Schema::table('transaksi_zakat', function (Blueprint $table) {
            $table->foreignId('metode_pembayaran_id')->nullable()->after('metode_pembayaran')
                ->constrained('metode_pembayaran')->restrictOnDelete();
        });

        // Pesanan lama hanya punya satu cara bayar (QR), jadi yang sudah selesai dicatat sebagai QRIS.
        $qris = DB::table('metode_pembayaran')->where('kode', 'QRIS')->value('id');
        DB::table('transaksi_zakat')
            ->where('metode_pembayaran', 'QR simulasi')
            ->where('status_pembayaran', '!=', 'pending')
            ->update(['metode_pembayaran' => 'QRIS', 'metode_pembayaran_id' => $qris]);
        DB::table('transaksi_zakat')
            ->where('metode_pembayaran', 'QR simulasi')
            ->update(['metode_pembayaran' => null]);
    }

    public function down(): void
    {
        Schema::table('transaksi_zakat', function (Blueprint $table) {
            $table->dropConstrainedForeignId('metode_pembayaran_id');
        });
        Schema::dropIfExists('metode_pembayaran');
    }
};
