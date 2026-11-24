<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Collection;
use Tests\Concerns\BuatDataGudang;
use Tests\TestCase;

class InventoryStokGudangTest extends TestCase
{
    use BuatDataGudang;
    use LazilyRefreshDatabase;

    public function test_panitia_sees_available_stock_per_warehouse(): void
    {
        $this->seedProvinsi();
        $panitia = User::factory()->create(['role' => 'panitia', 'is_active' => true]);
        $jatim = $this->gudangId('Jawa Timur');
        $bali = $this->gudangId('Bali');
        $katalog = $this->buatKatalog('Beras Medium', '140.00');
        $lotJatim = $this->buatLot($jatim, $katalog, '100.00');
        $this->buatLot($bali, $katalog, '40.00');
        $this->reservasi($this->buatPesananFitrah($this->buatPanti('Jawa Timur', 'Kota Surabaya'), $katalog, '15.00'), $lotJatim, '15.00');

        $semua = $this->actingAs($panitia)->get(route('panitia.gudang.index'));

        $semua->assertOk()
            ->assertSee('Stok per gudang')
            ->assertSee('Total nasional')
            ->assertViewHas('stokGudang', function (Collection $baris) use ($jatim, $bali): bool {
                $perGudang = $baris->keyBy('gudang_id');

                return $baris->count() === 2
                    && $perGudang[$jatim]->tersedia_kg === '85.00'
                    && $perGudang[$jatim]->reservasi_kg === '15.00'
                    && $perGudang[$bali]->tersedia_kg === '40.00';
            });

        $this->actingAs($panitia)->get(route('panitia.gudang.index', ['gudang_id' => $bali]))
            ->assertViewHas('stokGudang', fn (Collection $baris) => $baris->pluck('gudang_id')->map(fn ($id) => (int) $id)->all() === [$bali]);
    }
}
