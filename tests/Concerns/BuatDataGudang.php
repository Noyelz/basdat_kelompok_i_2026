<?php

namespace Tests\Concerns;

use App\Models\User;
use Database\Seeders\OperationalSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Pembuat data uji untuk gudang, lot beras, panti, pesanan, dan reservasi.
 */
trait BuatDataGudang
{
    protected function seedProvinsi(): void
    {
        $this->seed(OperationalSeeder::class);
    }

    protected function gudangId(string $provinsi): int
    {
        return (int) DB::table('gudang')->where('provinsi', $provinsi)->value('id');
    }

    protected function wilayahId(string $provinsi): int
    {
        return (int) DB::table('wilayah_layanan')->where('provinsi', $provinsi)->value('id');
    }

    protected function aktifkanWilayah(string $provinsi): void
    {
        DB::table('wilayah_layanan')->where('provinsi', $provinsi)->update([
            'is_active' => true,
            'batas_checkout_at' => now()->addMonth(),
        ]);
    }

    protected function buatKatalog(string $nama = 'Beras Medium', string $stok = '0.00'): int
    {
        return DB::table('katalog_beras')->insertGetId([
            'nama_beras' => $nama,
            'harga_per_kg' => '13650.00',
            'stock' => $stok,
            'is_active' => true,
        ]);
    }

    protected function buatLot(int $gudangId, int $katalogId, string $kg, string $hargaBeli = '13000.00', string $tanggal = '2026-03-01'): int
    {
        $vendorId = DB::table('vendor')->insertGetId(['nama' => 'Vendor '.Str::random(6)]);
        $pembelianId = DB::table('pembelian_beras')->insertGetId([
            'kode_pembelian' => 'BELI-'.Str::random(10),
            'vendor_id' => $vendorId,
            'gudang_id' => $gudangId,
            'dicatat_oleh' => User::factory()->create(['role' => 'panitia'])->id,
            'tanggal_pembelian' => $tanggal,
            'status' => 'diterima',
        ]);

        return DB::table('lot_beras')->insertGetId([
            'kode_lot' => 'LOT-'.Str::random(10),
            'pembelian_beras_id' => $pembelianId,
            'katalog_beras_id' => $katalogId,
            'jumlah_masuk_kg' => $kg,
            'sisa_kg' => $kg,
            'harga_beli_per_kg' => $hargaBeli,
            'tanggal_masuk' => $tanggal,
        ]);
    }

    /**
     * @param  array<string, mixed>  $ubah
     */
    protected function buatPanti(string $provinsi, string $kota, array $ubah = []): int
    {
        return DB::table('yayasan')->insertGetId([
            'nama' => 'Panti '.$kota,
            'nomor_izin' => 'IZIN-'.Str::random(10),
            'telp' => '081234567890',
            'email' => Str::random(8).'@panti.test',
            'kota_kabupaten' => $kota,
            'provinsi' => $provinsi,
            'alamat_lengkap' => $kota,
            'pj_user_id' => User::factory()->create(['role' => 'pj'])->id,
            'status_verif' => 'verified',
            'is_active' => true,
            'jumlah_mustahik_layak' => 50,
            'wilayah_layanan_id' => $this->wilayahId($provinsi),
            'jarak_jalan_km' => '10.00',
            'kapasitas_penerimaan_kg' => '200.00',
            ...$ubah,
        ]);
    }

    /**
     * @param  array<string, mixed>  $ubah
     */
    protected function buatPesananFitrah(int $yayasanId, int $katalogId, string $kg, array $ubah = []): int
    {
        $id = DB::table('transaksi_zakat')->insertGetId([
            'kode_transaksi' => 'ZF-'.Str::ulid(),
            'user_id' => User::factory()->create(['role' => 'pemberi'])->id,
            'yayasan_id' => $yayasanId,
            'jenis_zakat' => 'fitrah',
            'total_nominal' => '50000.00',
            'status_pembayaran' => 'simulated_paid',
            'status_penyaluran' => 'menunggu_alokasi',
            'paid_at' => now(),
            ...$ubah,
        ]);
        DB::table('transaksi_fitrah')->insert([
            'transaksi_id' => $id,
            'katalog_beras_id' => $katalogId,
            'nama_beras_snapshot' => 'Beras Medium',
            'harga_per_kg_snapshot' => '13650.00',
            'jumlah_jiwa' => 1,
            'total_beras_kg' => $kg,
            'total_biaya_fitrah' => '34125.00',
        ]);

        return $id;
    }

    protected function reservasi(int $transaksiId, int $lotId, string $kg, string $status = 'active'): void
    {
        DB::table('reservasi_stok')->insert([
            'transaksi_id' => $transaksiId,
            'lot_beras_id' => $lotId,
            'jumlah_kg' => $kg,
            'harga_beli_per_kg_snapshot' => '13000.00',
            'status' => $status,
        ]);
    }
}
