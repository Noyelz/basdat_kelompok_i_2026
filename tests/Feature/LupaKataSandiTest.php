<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class LupaKataSandiTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const PESAN_GENERIK = 'Jika email terdaftar, link reset telah dikirim.';

    private const PESAN_TOKEN = 'Link reset tidak berlaku atau sudah kedaluwarsa. Minta link baru.';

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

    public function test_valid_link_changes_password_once(): void
    {
        $user = $this->buatAkun();
        $token = $this->mintaToken($user);

        $this->get(route('password.reset', $token))->assertOk()
            ->assertHeader('Referrer-Policy', 'no-referrer');
        $this->post(route('password.update', $token), ['password' => 'SandiBaru123', 'password_confirmation' => 'SandiBaru123'])
            ->assertRedirectToRoute('login')
            ->assertSessionHas('success', 'Kata sandi berhasil diganti. Silakan masuk dengan kata sandi baru.');

        $this->assertTrue(Hash::check('SandiBaru123', $user->fresh()->pass_hash));
        $this->assertFalse(Hash::check('password', $user->fresh()->pass_hash));
        $this->assertDatabaseEmpty('token_reset_sandi');
        $this->assertDatabaseHas('audit_log', ['actor_user_id' => $user->id, 'aksi' => 'akun.sandi_direset', 'jenis_objek' => 'user', 'objek_id' => $user->id]);

        $this->post(route('password.update', $token), ['password' => 'SandiKedua123', 'password_confirmation' => 'SandiKedua123'])
            ->assertRedirectToRoute('password.request')
            ->assertSessionHasErrors(['token' => self::PESAN_TOKEN]);
        $this->assertTrue(Hash::check('SandiBaru123', $user->fresh()->pass_hash));
        $this->assertSame(1, DB::table('audit_log')->where('aksi', 'akun.sandi_direset')->count());
    }

    public function test_expired_link_is_rejected(): void
    {
        $this->freezeTime();
        $user = $this->buatAkun();
        $token = $this->mintaToken($user);
        $this->travel(61)->minutes();

        $this->get(route('password.reset', $token))
            ->assertRedirectToRoute('password.request')
            ->assertSessionHasErrors(['token' => self::PESAN_TOKEN]);
        $this->post(route('password.update', $token), ['password' => 'SandiBaru123', 'password_confirmation' => 'SandiBaru123'])
            ->assertRedirectToRoute('password.request')
            ->assertSessionHasErrors('token');

        $this->assertTrue(Hash::check('password', $user->fresh()->pass_hash));
    }

    public function test_previous_link_is_rejected_after_new_request(): void
    {
        $user = $this->buatAkun();
        $lama = $this->mintaToken($user);
        $baru = $this->mintaToken($user);

        $this->get(route('password.reset', $lama))->assertRedirectToRoute('password.request');
        $this->get(route('password.reset', $baru))->assertOk();
    }

    #[TestWith([['is_active' => false]])]
    #[TestWith([['role' => 'admin']])]
    public function test_link_rejected_when_account_no_longer_eligible(array $perubahan): void
    {
        $user = $this->buatAkun();
        $token = $this->mintaToken($user);
        DB::table('user')->where('id', $user->id)->update($perubahan);

        $this->post(route('password.update', $token), ['password' => 'SandiBaru123', 'password_confirmation' => 'SandiBaru123'])
            ->assertRedirectToRoute('password.request')
            ->assertSessionHasErrors('token');

        $this->assertTrue(Hash::check('password', $user->fresh()->pass_hash));
    }

    #[TestWith(['pendek1', 'pendek1'])]
    #[TestWith(['tanpaangkaaa', 'tanpaangkaaa'])]
    #[TestWith(['SandiBaru123', 'SandiLain123'])]
    public function test_weak_or_mismatched_password_is_rejected(string $password, string $ulang): void
    {
        $user = $this->buatAkun();
        $token = $this->mintaToken($user);

        $this->from(route('password.reset', $token))
            ->post(route('password.update', $token), ['password' => $password, 'password_confirmation' => $ulang])
            ->assertRedirectToRoute('password.reset', $token)
            ->assertSessionHasErrors('password');

        $this->assertDatabaseCount('token_reset_sandi', 1);
        $this->assertTrue(Hash::check('password', $user->fresh()->pass_hash));
    }

    public function test_panitia_keeps_forced_change_flag(): void
    {
        $user = $this->buatAkun(['role' => 'panitia', 'must_change_password' => true]);
        $token = $this->mintaToken($user);

        $this->post(route('password.update', $token), ['password' => 'SandiBaru123', 'password_confirmation' => 'SandiBaru123'])
            ->assertRedirectToRoute('login');

        $this->assertTrue($user->fresh()->must_change_password);
    }

    public function test_mailbox_lists_messages_with_warning(): void
    {
        $user = $this->buatAkun(['nama' => '<b>Budi</b>']);
        $this->post(route('password.email'), ['email' => $user->email]);
        $tautan = DB::table('kotak_surat_demo')->value('tautan');

        $this->get(route('kotak-surat.index'))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('Khusus demo: halaman ini menggantikan email. Siapa pun yang membuka halaman ini bisa memakai link reset di dalamnya.')
            ->assertSee($user->email)
            ->assertSee($tautan, false)
            ->assertSee('Buka link reset')
            ->assertDontSee('<b>Budi</b>', false);
    }

    public function test_login_page_shows_forgot_link_when_enabled(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Lupa kata sandi?');
    }

    public function test_everything_is_hidden_when_disabled(): void
    {
        $user = $this->buatAkun();
        config(['demo.mailbox' => false]);
        $token = str_repeat('a', 64);

        $this->get(route('password.request'))->assertNotFound();
        $this->post(route('password.email'), ['email' => $user->email])->assertNotFound();
        $this->get(route('password.reset', $token))->assertNotFound();
        $this->post(route('password.update', $token), ['password' => 'SandiBaru123', 'password_confirmation' => 'SandiBaru123'])->assertNotFound();
        $this->get(route('kotak-surat.index'))->assertNotFound();
        $this->get(route('login'))->assertOk()->assertDontSee('Lupa kata sandi?');
        $this->assertDatabaseEmpty('token_reset_sandi');
        $this->assertDatabaseEmpty('kotak_surat_demo');
    }

    #[TestWith(['production'])]
    #[TestWith(['staging'])]
    public function test_only_local_environments_can_use_the_feature_even_if_flag_is_on(string $lingkungan): void
    {
        $this->app->detectEnvironment(fn () => $lingkungan);

        $this->get(route('kotak-surat.index'))->assertNotFound();
        $this->get(route('password.request'))->assertNotFound();
    }

    private function mintaToken(User $user): string
    {
        $this->post(route('password.email'), ['email' => $user->email]);

        return Str::afterLast(DB::table('kotak_surat_demo')->orderByDesc('id')->value('tautan'), '/');
    }

    /**
     * @param  array<string, mixed>  $ubah
     */
    private function buatAkun(array $ubah = []): User
    {
        return User::factory()->create(['role' => 'pemberi', 'is_active' => true, ...$ubah]);
    }
}
