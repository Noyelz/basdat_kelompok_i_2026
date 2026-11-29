<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuatDataGudang;
use Tests\TestCase;

class DistributionGudangTest extends TestCase
{
    use BuatDataGudang;
    use LazilyRefreshDatabase;

    public function test_cannot_add_order_whose_reserved_rice_is_in_another_warehouse(): void
    {
        [$panitia, $perjalanan, $panti, $pesanan] = $this->siapkanPesananJabar(lotDi: 'Jawa Timur');

        $this->actingAs($panitia)
            ->post(route('panitia.titik.store'), ['perjalanan_id' => $perjalanan, 'yayasan_id' => $panti, 'transaksi_ids' => [$pesanan]])
            ->assertStatus(422)
            ->assertSee('Beras pesanan disiapkan di gudang lain. Buat perjalanan dari gudang asal beras pesanan.');

        $this->assertDatabaseEmpty('titik_pengiriman');
        $this->assertDatabaseEmpty('alokasi_transaksi');
        $this->assertSame('menunggu_alokasi', DB::table('transaksi_zakat')->where('id', $pesanan)->value('status_penyaluran'));
    }

    public function test_distribution_page_shows_origin_warehouse_of_orders_and_trips(): void
    {
        [$panitia] = $this->siapkanPesananJabar(lotDi: 'Jawa Timur');

        $this->actingAs($panitia)->get(route('panitia.distribusi.index'))
            ->assertOk()
            ->assertSee('Gudang asal beras')
            ->assertSee('<td>Gudang Pusat Surabaya</td>', false)
            ->assertSee('TRIP-JABAR · Gudang Jawa Barat');
    }

    public function test_order_with_rice_from_trip_warehouse_is_added(): void
    {
        [$panitia, $perjalanan, $panti, $pesanan] = $this->siapkanPesananJabar(lotDi: 'Jawa Barat');

        $this->actingAs($panitia)
            ->post(route('panitia.titik.store'), ['perjalanan_id' => $perjalanan, 'yayasan_id' => $panti, 'transaksi_ids' => [$pesanan]])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('alokasi_transaksi', 1);
        $this->assertDatabaseHas('alokasi_transaksi', ['transaksi_id' => $pesanan, 'status' => 'dijadwalkan']);
    }

    public function test_legacy_order_reserved_in_old_warehouse_can_still_ship_from_that_warehouse(): void
    {
        // Pesanan lama ke panti Jawa Barat yang berasnya ditahan di Gudang Surabaya (sebelum wilayah Jawa Barat dipindah).
        [$panitia, , $panti, $pesanan] = $this->siapkanPesananJabar(lotDi: 'Jawa Timur');
        $perjalananSurabaya = DB::table('perjalanan_pengiriman')->insertGetId([
            'kode_perjalanan' => 'TRIP-SBY',
            'gudang_id' => $this->gudangId('Jawa Timur'),
            'panitia_id' => $panitia->id,
            'kendaraan' => 'Truk uji',
            'kapasitas_kg' => '1000.00',
            'jadwal_berangkat' => now()->addDay(),
            'status' => 'direncanakan',
        ]);

        $this->actingAs($panitia)
            ->post(route('panitia.titik.store'), ['perjalanan_id' => $perjalananSurabaya, 'yayasan_id' => $panti, 'transaksi_ids' => [$pesanan]])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('alokasi_transaksi', ['transaksi_id' => $pesanan, 'status' => 'dijadwalkan']);
    }

    public function test_panti_outside_trip_route_without_matching_reservation_is_rejected(): void
    {
        // Pesanan tanpa reservasi aktif tidak boleh memakai pengecualian rute.
        [$panitia, , $panti, $pesanan] = $this->siapkanPesananJabar(lotDi: 'Jawa Timur');
        DB::table('reservasi_stok')->where('transaksi_id', $pesanan)->update(['status' => 'cancelled']);
        $perjalananSurabaya = DB::table('perjalanan_pengiriman')->insertGetId([
            'kode_perjalanan' => 'TRIP-SBY',
            'gudang_id' => $this->gudangId('Jawa Timur'),
            'panitia_id' => $panitia->id,
            'kendaraan' => 'Truk uji',
            'kapasitas_kg' => '1000.00',
            'jadwal_berangkat' => now()->addDay(),
            'status' => 'direncanakan',
        ]);

        $this->actingAs($panitia)
            ->post(route('panitia.titik.store'), ['perjalanan_id' => $perjalananSurabaya, 'yayasan_id' => $panti, 'transaksi_ids' => [$pesanan]])
            ->assertStatus(422)
            ->assertSee('Panti harus aktif dan berada pada rute gudang perjalanan.');
        $this->assertDatabaseEmpty('alokasi_transaksi');
    }

    /**
     * Perjalanan dari Gudang Jawa Barat ke panti Jawa Barat, dengan pesanan yang berasnya ditahan di gudang $lotDi.
     *
     * @return array{0: User, 1: int, 2: int, 3: int}
     */
    private function siapkanPesananJabar(string $lotDi): array
    {
        $this->seedProvinsi();
        $panitia = User::factory()->create(['role' => 'panitia', 'is_active' => true]);
        $katalog = $this->buatKatalog();
        $lot = $this->buatLot($this->gudangId($lotDi), $katalog, '50.00');
        $panti = $this->buatPanti('Jawa Barat', 'Kab. Garut');
        $pesanan = $this->buatPesananFitrah($panti, $katalog, '5.00');
        $this->reservasi($pesanan, $lot, '5.00');
        $perjalanan = DB::table('perjalanan_pengiriman')->insertGetId([
            'kode_perjalanan' => 'TRIP-JABAR',
            'gudang_id' => $this->gudangId('Jawa Barat'),
            'panitia_id' => $panitia->id,
            'kendaraan' => 'Truk uji',
            'kapasitas_kg' => '1000.00',
            'jadwal_berangkat' => now()->addDay(),
            'status' => 'direncanakan',
        ]);

        return [$panitia, $perjalanan, $panti, $pesanan];
    }
}
