<?php

namespace Database\Seeders;

use App\Support\BatasCheckout;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OperationalSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        foreach ([
            ['kode' => 'BSI', 'nama' => 'Bank Syariah Indonesia'],
            ['kode' => 'BRI', 'nama' => 'Bank Rakyat Indonesia'],
            ['kode' => 'BNI', 'nama' => 'Bank Negara Indonesia'],
            ['kode' => 'MANDIRI', 'nama' => 'Bank Mandiri'],
            ['kode' => 'BCA', 'nama' => 'Bank Central Asia'],
            ['kode' => 'BTN', 'nama' => 'Bank Tabungan Negara'],
            ['kode' => 'BANK_JATIM', 'nama' => 'Bank Jatim'],
        ] as $bank) {
            DB::table('bank')->insertOrIgnore([
                ...$bank,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        foreach (require database_path('data/provinsi.php') as $data) {
            $provinsi = $data['provinsi'];

            DB::table('gudang')->insertOrIgnore([
                'kode' => $data['kode_gudang'],
                'nama' => $data['kode_gudang'] === 'SBY-PUSAT' ? 'Gudang Pusat Surabaya' : 'Gudang '.$provinsi,
                'provinsi' => $provinsi,
                'kota_kabupaten' => $data['ibu_kota'],
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $gudangId = DB::table('gudang')->where('kode', $data['kode_gudang'])->value('id');

            // Wilayah lama (misalnya Jawa Barat di gudang Surabaya) dipindah ke gudang provinsinya;
            // status aktif dan batas checkout dibiarkan agar data pengguna tidak berubah.
            $wilayahId = DB::table('wilayah_layanan')->where('provinsi', $provinsi)->value('id');
            if ($wilayahId) {
                DB::table('wilayah_layanan')->where('id', $wilayahId)->where('gudang_id', '!=', $gudangId)
                    ->update(['gudang_id' => $gudangId, 'updated_at' => $now]);
            } else {
                // Kalau tanggal Idulfitri sudah disimpan admin, wilayah baru langsung punya batas checkout
                // (tetap nonaktif sampai admin mengaktifkannya).
                $tanggalIdulfitri = DB::table('pengaturan_operasional')->where('kunci', 'tanggal_idulfitri')->value('nilai');
                $wilayahId = DB::table('wilayah_layanan')->insertGetId([
                    'gudang_id' => $gudangId,
                    'nama' => $provinsi,
                    'provinsi' => $provinsi,
                    'hari_batas_fitrah' => $data['hari_batas_fitrah'],
                    'batas_checkout_at' => $tanggalIdulfitri
                        ? BatasCheckout::untuk($tanggalIdulfitri, (int) $data['hari_batas_fitrah'])
                        : null,
                    'is_active' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            if (! DB::table('tarif_pengiriman')->where('wilayah_layanan_id', $wilayahId)->whereNull('berlaku_sampai')->exists()) {
                DB::table('tarif_pengiriman')->insert([
                    'wilayah_layanan_id' => $wilayahId,
                    'biaya_tetap' => 3000,
                    'biaya_per_km_kg' => 8,
                    'berlaku_mulai' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        foreach ([
            ['kunci' => 'biaya_admin_rupiah', 'nilai' => '1000', 'satuan' => 'rupiah'],
            ['kunci' => 'persen_keuntungan_beras', 'nilai' => '5', 'satuan' => 'persen'],
            ['kunci' => 'bobot_fitrah_per_jiwa_kg', 'nilai' => '2.5', 'satuan' => 'kg'],
        ] as $pengaturan) {
            DB::table('pengaturan_operasional')->insertOrIgnore([
                ...$pengaturan,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
