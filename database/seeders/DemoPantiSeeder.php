<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Data DEMO: satu panti terverifikasi beserta akun PJ di setiap provinsi (di ibu kotanya).
 * Semua fiktif. Daftar akun: docs/DEMO_AKUN.md. Aman dijalankan berulang.
 * Jalankan setelah OperationalSeeder: php artisan db:seed --class=DemoPantiSeeder
 */
class DemoPantiSeeder extends Seeder
{
    public const KATA_SANDI = 'Panti12345';

    public function run(): void
    {
        $now = now();
        $hash = Hash::make(self::KATA_SANDI);
        $bank = DB::table('bank')->where('kode', 'BSI')->first();

        foreach (array_values(require database_path('data/provinsi.php')) as $nomor => $data) {
            $provinsi = $data['provinsi'];
            $kota = $data['ibu_kota'];
            $email = 'panti.'.Str::slug($provinsi).'@demo.test';
            if (DB::table('user')->where('email', $email)->exists()) {
                continue;
            }
            $namaKota = trim(str_replace(['Kota ', 'Kab. '], '', $kota));

            DB::transaction(function () use ($now, $hash, $bank, $nomor, $provinsi, $kota, $email, $namaKota): void {
                $pj = DB::table('user')->insertGetId([
                    'nama' => 'PJ Panti '.$namaKota,
                    'email' => $email,
                    'pass_hash' => $hash,
                    'telp' => '0800000000'.str_pad((string) ($nomor + 1), 2, '0', STR_PAD_LEFT),
                    'role' => 'pj',
                    'provinsi' => $provinsi,
                    'kota_kabupaten' => $kota,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $mustahik = 30 + (($nomor * 17) % 120);

                DB::table('yayasan')->insert([
                    'nama' => 'Panti Asuhan Harapan '.$namaKota,
                    'nomor_izin' => 'DEMO-PANTI-'.str_pad((string) ($nomor + 1), 3, '0', STR_PAD_LEFT),
                    'telp' => '0800000000'.str_pad((string) ($nomor + 1), 2, '0', STR_PAD_LEFT),
                    'email' => $email,
                    'provinsi' => $provinsi,
                    'kota_kabupaten' => $kota,
                    'alamat_lengkap' => 'Jl. Contoh Demo No. '.($nomor + 1).', '.$namaKota,
                    'bank_id' => $bank?->id,
                    'nama_bank' => $bank?->nama,
                    'no_rek' => '99900000'.str_pad((string) ($nomor + 1), 4, '0', STR_PAD_LEFT),
                    'atas_nama_rek' => 'Panti Demo '.$namaKota,
                    'status_verif' => 'verified',
                    'is_active' => true,
                    'pj_user_id' => $pj,
                    'wilayah_layanan_id' => DB::table('wilayah_layanan')->where('provinsi', $provinsi)->value('id'),
                    'jarak_jalan_km' => 5 + (($nomor * 7) % 30),
                    'jumlah_mustahik_diajukan' => $mustahik,
                    'jumlah_mustahik_layak' => $mustahik,
                    'kapasitas_diajukan_kg' => 500,
                    'kapasitas_penerimaan_kg' => 500,
                    'kebutuhan_saat_ini' => 'Kebutuhan pangan harian dan santunan penerima zakat.',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            });
        }
    }
}
