<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Pastikan URL selalu menggunakan APP_URL (misal: https://zakat.iyel.uk).
        // Kecuali APP_URL menunjuk komputer sendiri: alamat mengikuti browser, supaya membuka
        // localhost maupun 127.0.0.1 tidak membuat form kehilangan sesi (419 Page Expired).
        $hostAplikasi = parse_url((string) config('app.url'), PHP_URL_HOST);
        if ($hostAplikasi && ! in_array($hostAplikasi, ['localhost', '127.0.0.1'], true)) {
            URL::forceRootUrl(config('app.url'));
        }

        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }
}
