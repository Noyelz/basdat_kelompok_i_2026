<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AlamatLokalTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[TestWith(['http://127.0.0.1:8000', 'http://localhost:8000'])]
    #[TestWith(['http://localhost:8000', 'http://127.0.0.1:8000'])]
    public function test_forms_follow_the_browser_address_on_a_local_machine(string $appUrl, string $dibuka): void
    {
        $this->pasangAppUrl($appUrl);

        // Form yang mengirim ke host lain kehilangan cookie sesi (419 Page Expired).
        $this->get($dibuka.'/lupa-kata-sandi')
            ->assertOk()
            ->assertSee('action="'.$dibuka.'/lupa-kata-sandi"', false);
    }

    public function test_public_app_url_is_still_enforced(): void
    {
        $this->pasangAppUrl('https://zakat.contoh.test');

        $this->get('http://localhost:8000/lupa-kata-sandi')
            ->assertSee('action="https://zakat.contoh.test/lupa-kata-sandi"', false);
    }

    private function pasangAppUrl(string $appUrl): void
    {
        config(['app.url' => $appUrl, 'demo.mailbox' => true]);
        URL::forceRootUrl(null);
        URL::forceScheme(null);
        (new AppServiceProvider($this->app))->boot();
    }
}
