<?php

namespace App\Console\Commands;

use App\Support\EtlDw;
use Illuminate\Console\Command;

class EtlDataWarehouse extends Command
{
    protected $signature = 'app:etl-dw';

    protected $description = 'Isi ulang data warehouse zakat_dw dari database website (full refresh)';

    public function handle(): int
    {
        $mulai = microtime(true);
        $jumlah = (new EtlDw)->jalankan();
        $this->table(['Tabel', 'Baris'], collect($jumlah)->map(fn ($n, $t) => [$t, number_format($n, 0, ',', '.')])->values()->all());
        $this->info(sprintf('ETL selesai dalam %.1f detik.', microtime(true) - $mulai));

        return self::SUCCESS;
    }
}
