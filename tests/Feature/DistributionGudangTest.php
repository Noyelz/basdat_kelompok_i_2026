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
