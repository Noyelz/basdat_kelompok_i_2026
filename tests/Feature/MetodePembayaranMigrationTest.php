<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuatDataGudang;
use Tests\TestCase;

class MetodePembayaranMigrationTest extends TestCase
{
    use BuatDataGudang;
    use LazilyRefreshDatabase;

    public function test_migration_provides_ten_methods_grouped_by_channel(): void
    {
        $baris = DB::table('metode_pembayaran')->orderBy('urutan')->get();

        $this->assertCount(10, $baris);
        $this->assertSame(
            ['qris' => 1, 'va_bank' => 5, 'ewallet' => 4],
            $baris->countBy('kanal')->all()
        );
        $this->assertSame(
            ['QRIS', 'VA_BSI', 'VA_BRI', 'VA_BNI', 'VA_MANDIRI', 'VA_BCA', 'EW_GOPAY', 'EW_OVO', 'EW_DANA', 'EW_SHOPEEPAY'],
            $baris->pluck('kode')->all()
        );
        $this->assertDatabaseHas('metode_pembayaran', ['kode' => 'VA_MANDIRI', 'kanal' => 'va_bank', 'nama' => 'Virtual Account Mandiri', 'is_active' => true]);
        $this->assertDatabaseHas('metode_pembayaran', ['kode' => 'EW_SHOPEEPAY', 'kanal' => 'ewallet', 'nama' => 'ShopeePay']);
    }

    public function test_legacy_orders_are_backfilled(): void
    {
        $migration = require database_path('migrations/2026_11_29_000001_create_metode_pembayaran.php');
        $migration->down();

        $this->seedProvinsi();
        $katalog = $this->buatKatalog();
        $panti = $this->buatPanti('Jawa Timur', 'Kota Surabaya');
        $dibayar = $this->buatPesananFitrah($panti, $katalog, '2.50', ['metode_pembayaran' => 'QR simulasi', 'status_pembayaran' => 'simulated_paid']);
        $batal = $this->buatPesananFitrah($panti, $katalog, '2.50', ['metode_pembayaran' => 'QR simulasi', 'status_pembayaran' => 'cancelled']);
        $menunggu = $this->buatPesananFitrah($panti, $katalog, '2.50', ['metode_pembayaran' => 'QR simulasi', 'status_pembayaran' => 'pending']);

        $migration->up();

        $qris = DB::table('metode_pembayaran')->where('kode', 'QRIS')->value('id');
        foreach ([$dibayar, $batal] as $id) {
            $this->assertDatabaseHas('transaksi_zakat', ['id' => $id, 'metode_pembayaran' => 'QRIS', 'metode_pembayaran_id' => $qris]);
        }
        $this->assertDatabaseHas('transaksi_zakat', ['id' => $menunggu, 'metode_pembayaran' => null, 'metode_pembayaran_id' => null]);
    }
}
