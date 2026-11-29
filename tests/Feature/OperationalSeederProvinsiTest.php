<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\OperationalSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OperationalSeederProvinsiTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_seeder_creates_one_warehouse_region_and_rate_per_province(): void
    {
        $this->seed(OperationalSeeder::class);

        $this->assertSame(38, DB::table('gudang')->count());
        $this->assertSame(38, DB::table('wilayah_layanan')->count());
        $this->assertSame(38, DB::table('tarif_pengiriman')->whereNull('berlaku_sampai')->count());
        $this->assertDatabaseHas('gudang', ['kode' => 'SBY-PUSAT', 'nama' => 'Gudang Pusat Surabaya', 'provinsi' => 'Jawa Timur']);
        $this->assertDatabaseHas('gudang', ['kode' => 'GDG-PBD', 'provinsi' => 'Papua Barat Daya', 'kota_kabupaten' => 'Kota Sorong']);

        $papua = DB::table('wilayah_layanan')->where('provinsi', 'Papua Pegunungan')->first();
        $this->assertSame(14, (int) $papua->hari_batas_fitrah);
        $this->assertSame(0, (int) $papua->is_active);
        $this->assertSame(5, (int) DB::table('wilayah_layanan')->where('provinsi', 'Jawa Timur')->value('hari_batas_fitrah'));
        $this->assertSame(10, (int) DB::table('wilayah_layanan')->where('provinsi', 'Sulawesi Selatan')->value('hari_batas_fitrah'));

        $this->assertSame(0, DB::table('wilayah_layanan')
            ->join('gudang', 'gudang.id', '=', 'wilayah_layanan.gudang_id')
            ->whereColumn('gudang.provinsi', '!=', 'wilayah_layanan.provinsi')
            ->count());
    }

    public function test_seeder_is_idempotent_and_moves_legacy_java_regions_without_breaking_panti_links(): void
    {
        $sby = DB::table('gudang')->insertGetId([
            'kode' => 'SBY-PUSAT',
            'nama' => 'Gudang Pusat Surabaya',
            'provinsi' => 'Jawa Timur',
            'kota_kabupaten' => 'Kota Surabaya',
            'is_active' => true,
        ]);
        $jabar = DB::table('wilayah_layanan')->insertGetId([
            'gudang_id' => $sby,
            'nama' => 'Jawa Barat',
            'provinsi' => 'Jawa Barat',
            'hari_batas_fitrah' => 10,
            'is_active' => true,
        ]);
        $yayasan = DB::table('yayasan')->insertGetId([
            'nama' => 'Panti Bandung',
            'nomor_izin' => 'PANTI-JABAR',
            'telp' => '081234567890',
            'email' => 'panti-jabar@example.test',
            'kota_kabupaten' => 'Kota Bandung',
            'provinsi' => 'Jawa Barat',
            'alamat_lengkap' => 'Bandung',
            'pj_user_id' => User::factory()->create(['role' => 'pj'])->id,
            'status_verif' => 'verified',
            'is_active' => true,
            'wilayah_layanan_id' => $jabar,
        ]);

        $this->seed(OperationalSeeder::class);
        $this->seed(OperationalSeeder::class);

        $this->assertSame(38, DB::table('gudang')->count());
        $this->assertSame(38, DB::table('wilayah_layanan')->count());
        $this->assertSame(38, DB::table('tarif_pengiriman')->whereNull('berlaku_sampai')->count());
        $this->assertSame($jabar, DB::table('yayasan')->where('id', $yayasan)->value('wilayah_layanan_id'));
        $this->assertSame('GDG-JABAR', DB::table('wilayah_layanan')
            ->join('gudang', 'gudang.id', '=', 'wilayah_layanan.gudang_id')
            ->where('wilayah_layanan.id', $jabar)
            ->value('gudang.kode'));
        $this->assertSame(1, (int) DB::table('wilayah_layanan')->where('id', $jabar)->value('is_active'));
    }

    public function test_new_regions_get_checkout_deadline_from_saved_idulfitri_date(): void
    {
        $this->travelTo('2026-11-24 10:00:00');
        DB::table('pengaturan_operasional')->insert(['kunci' => 'tanggal_idulfitri', 'nilai' => '2027-03-10', 'satuan' => 'tanggal']);

        $this->seed(OperationalSeeder::class);

        $this->assertSame(0, DB::table('wilayah_layanan')->whereNull('batas_checkout_at')->count());
        // Papua Pegunungan: H-14 → 24 Februari 2027 23:59:59 WIB = 16:59:59 UTC
        $this->assertSame('2027-02-24 16:59:59', (string) DB::table('wilayah_layanan')->where('provinsi', 'Papua Pegunungan')->value('batas_checkout_at'));
        // Jawa Timur: H-5 → 5 Maret 2027 23:59:59 WIB
        $this->assertSame('2027-03-05 16:59:59', (string) DB::table('wilayah_layanan')->where('provinsi', 'Jawa Timur')->value('batas_checkout_at'));
    }

    public function test_reference_file_matches_registration_province_names(): void
    {
        $data = require database_path('data/provinsi.php');
        $this->assertCount(38, $data);
        $this->assertCount(38, array_unique(array_column($data, 'kode_gudang')));

        $register = file_get_contents(resource_path('views/auth/register.blade.php'));
        foreach ($data as $provinsi) {
            $this->assertStringContainsString('"'.$provinsi['provinsi'].'": [', $register);
            $this->assertStringContainsString('"'.$provinsi['ibu_kota'].'"', $register);
            $this->assertContains($provinsi['zona_het'], [1, 2, 3]);
        }
    }
}
