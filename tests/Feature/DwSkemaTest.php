<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DwSkemaTest extends TestCase
{
    public function test_dw_migration_creates_seven_dimensions_on_separate_connection(): void
    {
        Artisan::call('migrate', ['--database' => 'dw', '--path' => 'database/migrations/dw', '--force' => true]);

        foreach (['dim_waktu', 'dim_lokasi', 'dim_jenis_zakat', 'dim_yayasan', 'dim_muzakki', 'dim_metode_pembayaran', 'dim_status_pembayaran'] as $tabel) {
            $this->assertTrue(Schema::connection('dw')->hasTable($tabel), $tabel);
            $this->assertFalse(Schema::connection('sqlite')->hasTable($tabel), "{$tabel} tidak boleh ada di database website");
        }
        // Dimensi muzakki tidak menyimpan data pribadi.
        foreach (['nama', 'nik', 'email', 'telp'] as $kolom) {
            $this->assertFalse(Schema::connection('dw')->hasColumn('dim_muzakki', $kolom));
        }
    }
}
