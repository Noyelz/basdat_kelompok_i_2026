<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class LupaKataSandiTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const PESAN_GENERIK = 'Jika email terdaftar, link reset telah dikirim.';

    protected function setUp(): void
    {
        parent::setUp();
        config(['demo.mailbox' => true, 'app.url' => 'http://portal.test']);
    }

    #[TestWith(['pemberi'])]
    #[TestWith(['pj'])]
    #[TestWith(['panitia'])]
    public function test_active_account_receives_reset_link(string $role): void
    {
        $this->freezeTime();
        $user = $this->buatAkun(['role' => $role]);

        $this->from(route('password.request'))->post(route('password.email'), ['email' => $user->email])
            ->assertRedirectToRoute('password.request')
            ->assertSessionHas('success', self::PESAN_GENERIK);

        $surat = DB::table('kotak_surat_demo')->sole();
        $this->assertSame($user->email, $surat->penerima);
        $this->assertSame('Reset kata sandi Portal Zakat', $surat->subjek);
        $this->assertStringStartsWith('http://portal.test/reset-kata-sandi/', $surat->tautan);
        $token = Str::afterLast($surat->tautan, '/');
        $this->assertSame(64, strlen($token));
        $baris = DB::table('token_reset_sandi')->sole();
        $this->assertSame(hash('sha256', $token), $baris->token_hash);
        $this->assertSame(now()->addMinutes(60)->format('Y-m-d H:i:s'), (string) $baris->expired_at);
    }

    #[TestWith(['unknown'])]
    #[TestWith(['inactive'])]
    #[TestWith(['admin'])]
    public function test_ineligible_email_gets_same_answer_without_link(string $kasus): void
    {
        $email = match ($kasus) {
            'unknown' => 'tidak-ada@contoh.test',
            'inactive' => $this->buatAkun(['is_active' => false])->email,
            'admin' => $this->buatAkun(['role' => 'admin'])->email,
        };

        $this->from(route('password.request'))->post(route('password.email'), ['email' => $email])
            ->assertRedirectToRoute('password.request')
            ->assertSessionHas('success', self::PESAN_GENERIK);

        $this->assertDatabaseEmpty('token_reset_sandi');
        $this->assertDatabaseEmpty('kotak_surat_demo');
    }

    public function test_new_request_replaces_previous_token(): void
    {
        $user = $this->buatAkun();

        $this->post(route('password.email'), ['email' => $user->email]);
        $pertama = DB::table('token_reset_sandi')->value('token_hash');
        $this->post(route('password.email'), ['email' => $user->email]);

        $this->assertDatabaseCount('token_reset_sandi', 1);
        $this->assertNotSame($pertama, DB::table('token_reset_sandi')->value('token_hash'));
    }

    public function test_link_ignores_spoofed_host_header(): void
    {
        $user = $this->buatAkun();

        $this->withHeader('X-Forwarded-Host', 'jahat.test')
            ->post(route('password.email'), ['email' => $user->email]);

        $tautan = DB::table('kotak_surat_demo')->value('tautan');
        $this->assertStringStartsWith('http://portal.test/reset-kata-sandi/', $tautan);
        $this->assertStringNotContainsString('jahat.test', $tautan);
    }

    public function test_request_is_rate_limited(): void
    {
        foreach (range(1, 5) as $ke) {
            $this->post(route('password.email'), ['email' => "orang{$ke}@contoh.test"])->assertRedirect();
        }

        $this->post(route('password.email'), ['email' => 'orang6@contoh.test'])->assertStatus(429);
    }

    /**
     * @param  array<string, mixed>  $ubah
     */
    private function buatAkun(array $ubah = []): User
    {
        return User::factory()->create(['role' => 'pemberi', 'is_active' => true, ...$ubah]);
    }
}
