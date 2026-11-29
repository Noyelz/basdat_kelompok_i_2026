<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Collection;
use Tests\Concerns\BuatDataGudang;
use Tests\TestCase;

class StokSemuaGudangTest extends TestCase
{
    use BuatDataGudang;
    use LazilyRefreshDatabase;

    public function test_page_lists_all_38_warehouses_with_their_rice_stock_including_empty_ones(): void
    {
        $this->seedProvinsi();
        $panitia = User::factory()->create(['role' => 'panitia', 'is_active' => true]);
        $jatim = $this->gudangId('Jawa Timur');
        $medium = $this->buatKatalog('Beras Medium');
        $premium = $this->buatKatalog('Beras Premium');
        $lot = $this->buatLot($jatim, $medium, '100.00');
        $this->buatLot($jatim, $medium, '20.00');
        $this->buatLot($jatim, $premium, '30.00');
        $this->reservasi($this->buatPesananFitrah($this->buatPanti('Jawa Timur', 'Kota Surabaya'), $medium, '15.00'), $lot, '15.00');

        $this->actingAs($panitia)->get(route('panitia.stok.index'))
            ->assertOk()
            ->assertSee('Stok beras di 38 gudang')
            ->assertSee('Gudang Papua Barat Daya')
            ->assertSee('Kota Sorong')
            ->assertViewHas('daftar', function (Collection $daftar) use ($jatim): bool {
                $surabaya = $daftar->firstWhere('id', $jatim);

                return $daftar->count() === 38
                    && $surabaya->sisa_kg === '150.00'
                    && $surabaya->reservasi_kg === '15.00'
                    && $surabaya->tersedia_kg === '135.00'
                    && $surabaya->rincian->pluck('tersedia_kg', 'nama_beras')->all() === ['Beras Medium' => '105.00', 'Beras Premium' => '30.00']
                    && $daftar->where('sisa_kg', '0.00')->count() === 37;
            })
            ->assertViewHas('total', ['sisa_kg' => '150.00', 'reservasi_kg' => '15.00', 'tersedia_kg' => '135.00', 'terisi' => 1]);
    }

    public function test_only_panitia_can_open_the_page(): void
    {
        $muzakki = User::factory()->create(['role' => 'pemberi', 'is_active' => true]);

        $this->actingAs($muzakki)->get(route('panitia.stok.index'))->assertForbidden();
    }
}
