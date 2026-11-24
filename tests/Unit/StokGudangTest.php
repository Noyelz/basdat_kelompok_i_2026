<?php

namespace Tests\Unit;

use App\Support\StokGudang;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\BuatDataGudang;
use Tests\TestCase;

class StokGudangTest extends TestCase
{
    use BuatDataGudang;
    use LazilyRefreshDatabase;

    public function test_available_stock_is_counted_per_warehouse_minus_active_reservations(): void
    {
        $this->seedProvinsi();
        $jatim = $this->gudangId('Jawa Timur');
        $bali = $this->gudangId('Bali');
        $papua = $this->gudangId('Papua');
        $katalog = $this->buatKatalog();
        $lotJatim = $this->buatLot($jatim, $katalog, '100.00');
        $this->buatLot($bali, $katalog, '40.00');
        $panti = $this->buatPanti('Jawa Timur', 'Kota Surabaya');
        $this->reservasi($this->buatPesananFitrah($panti, $katalog, '30.00'), $lotJatim, '30.00');
        $this->reservasi($this->buatPesananFitrah($panti, $katalog, '10.00'), $lotJatim, '10.00', 'cancelled');

        $this->assertSame([$katalog => '70.00'], StokGudang::tersedia($jatim));
        $this->assertSame([$katalog => '40.00'], StokGudang::tersedia($bali));
        $this->assertSame([], StokGudang::tersedia($papua));
    }

    public function test_fully_reserved_or_inactive_rice_is_not_listed(): void
    {
        $this->seedProvinsi();
        $jatim = $this->gudangId('Jawa Timur');
        $habis = $this->buatKatalog('Habis');
        $nonaktif = $this->buatKatalog('Nonaktif');
        $lot = $this->buatLot($jatim, $habis, '20.00');
        $this->buatLot($jatim, $nonaktif, '20.00');
        \Illuminate\Support\Facades\DB::table('katalog_beras')->where('id', $nonaktif)->update(['is_active' => false]);
        $this->reservasi($this->buatPesananFitrah($this->buatPanti('Jawa Timur', 'Kota Surabaya'), $habis, '20.00'), $lot, '20.00');

        $this->assertSame([], StokGudang::tersedia($jatim));
    }

    public function test_fifo_lots_only_come_from_the_requested_warehouse(): void
    {
        $this->seedProvinsi();
        $jatim = $this->gudangId('Jawa Timur');
        $bali = $this->gudangId('Bali');
        $katalog = $this->buatKatalog();
        $baru = $this->buatLot($jatim, $katalog, '10.00', tanggal: '2026-03-05');
        $lama = $this->buatLot($jatim, $katalog, '10.00', tanggal: '2026-03-01');
        $this->buatLot($bali, $katalog, '10.00', tanggal: '2026-01-01');
        $kosong = $this->buatLot($jatim, $katalog, '0.00', tanggal: '2026-02-01');

        $this->assertSame([$lama, $baru], StokGudang::lotFifo($jatim, $katalog)->pluck('id')->map(fn ($id) => (int) $id)->all());
        $this->assertNotContains($kosong, StokGudang::lotFifo($jatim, $katalog)->pluck('id')->all());
    }
}
