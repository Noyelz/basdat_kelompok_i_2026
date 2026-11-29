<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoPantiSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\BuatDataGudang;
use Tests\TestCase;

class PantiOtomatisPermintaanTest extends TestCase
{
    use BuatDataGudang;
    use LazilyRefreshDatabase;

    public function test_fitrah_form_orders_panti_by_least_rice_per_mustahik_and_preselects_it(): void
    {
        $this->seedProvinsi();
        $this->aktifkanWilayah('Jawa Timur');
        $katalog = $this->buatKatalog();
        $this->buatLot($this->gudangId('Jawa Timur'), $katalog, '500.00');
        // 20 kg / 100 orang = 0,2 lebih kekurangan daripada 5 kg / 10 orang = 0,5.
        $besar = $this->buatPanti('Jawa Timur', 'Kota Surabaya', ['jumlah_mustahik_layak' => 100]);
        $kecil = $this->buatPanti('Jawa Timur', 'Kab. Gresik', ['jumlah_mustahik_layak' => 10]);
        $this->buatPesananFitrah($besar, $katalog, '20.00');
        $this->buatPesananFitrah($kecil, $katalog, '5.00');
        $this->buatPesananFitrah($besar, $katalog, '900.00', ['status_pembayaran' => 'cancelled']);

        $this->actingAs($this->muzakki())->get(route('muzakki.fitrah'))
            ->assertOk()
            ->assertSee('Pilih otomatis')
            ->assertViewHas('panti', fn (Collection $panti) => $panti->pluck('id')->all() === [$besar, $kecil])
            ->assertViewHas('otomatisId', $besar);
    }

    public function test_maal_automatic_choice_goes_to_panti_with_least_money_per_mustahik(): void
    {
        $this->seedProvinsi();
        $sudahBanyak = $this->buatPanti('Jawa Timur', 'Kota Surabaya', ['jumlah_mustahik_layak' => 10]);
        $kekurangan = $this->buatPanti('Bali', 'Kota Denpasar', ['jumlah_mustahik_layak' => 100]);
        $this->bayarMaal($sudahBanyak, '1000000.00'); // 100.000 per orang
        $this->bayarMaal($kekurangan, '2000000.00');  // 20.000 per orang
        $hargaId = DB::table('harga_emas')->insertGetId(['harga_per_gram' => '1000000.00', 'sumber' => 'Uji', 'tanggal_sumber' => now()]);
        $muzakki = $this->muzakki();

        $this->actingAs($muzakki)->get(route('muzakki.maal'))->assertSee('Saat ini: Panti Kota Denpasar');
        $this->actingAs($muzakki)->post(route('muzakki.maal.store'), [
            'harga_emas_id' => $hargaId,
            'subjek' => [['hubungan' => 'diri', 'tabungan' => '100000000', 'emas_gram' => '0', 'investasi' => '0', 'aset_dagang' => '0', 'piutang' => '0', 'utang' => '0', 'sudah_haul' => '1']],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('transaksi_zakat', ['user_id' => $muzakki->id, 'yayasan_id' => $kekurangan]);
    }

    public function test_request_is_shown_to_muzakki_only_after_panitia_approves_it(): void
    {
        [$pj, $panti, $panitia] = $this->siapkanPermintaan();

        $this->actingAs($pj)->post(route('yayasan.permintaan.store'), ['beras_kg' => '150', 'nominal' => '500000', 'keterangan' => 'Untuk santunan bulanan'])
            ->assertSessionHasNoErrors();
        $id = DB::table('permintaan_panti')->sole()->id;
        $this->actingAs($this->muzakki())->get(route('muzakki.maal'))->assertDontSee('Untuk santunan bulanan');
        $this->actingAs($panitia)->get(route('panitia.panti.index'))->assertSee('Untuk santunan bulanan');

        $this->actingAs($panitia)->patch(route('panitia.permintaan.review', $id), ['status' => 'disetujui'])->assertSessionHasNoErrors();

        $this->actingAs($this->muzakki())->get(route('muzakki.maal'))->assertSee('Untuk santunan bulanan')->assertSee('150,00 kg')->assertSee('Rp500.000');
        $this->assertDatabaseHas('permintaan_panti', ['id' => $id, 'yayasan_id' => $panti, 'status' => 'disetujui', 'diperiksa_oleh' => $panitia->id]);
    }

    public function test_old_approved_request_stays_until_the_new_one_is_approved(): void
    {
        [$pj, , $panitia] = $this->siapkanPermintaan();
        $this->actingAs($pj)->post(route('yayasan.permintaan.store'), ['beras_kg' => '10', 'keterangan' => 'Versi lama']);
        $lama = DB::table('permintaan_panti')->max('id');
        $this->actingAs($panitia)->patch(route('panitia.permintaan.review', $lama), ['status' => 'disetujui']);

        $this->actingAs($pj)->post(route('yayasan.permintaan.store'), ['beras_kg' => '20', 'keterangan' => 'Versi baru']);
        $baru = DB::table('permintaan_panti')->max('id');
        $this->actingAs($this->muzakki())->get(route('muzakki.maal'))->assertSee('Versi lama')->assertDontSee('Versi baru');

        $this->actingAs($panitia)->patch(route('panitia.permintaan.review', $baru), ['status' => 'disetujui']);

        $this->assertDatabaseHas('permintaan_panti', ['id' => $lama, 'status' => 'ditutup']);
        $this->actingAs($this->muzakki())->get(route('muzakki.maal'))->assertSee('Versi baru')->assertDontSee('Versi lama');
    }

    public function test_request_rules_rejection_reason_and_ownership(): void
    {
        [$pj, , $panitia] = $this->siapkanPermintaan();

        $this->actingAs($pj)->post(route('yayasan.permintaan.store'), ['keterangan' => 'Tanpa jumlah'])->assertSessionHasErrors('beras_kg');
        $this->assertDatabaseEmpty('permintaan_panti');

        $this->actingAs($pj)->post(route('yayasan.permintaan.store'), ['nominal' => '100000', 'keterangan' => 'A']);
        $this->actingAs($pj)->post(route('yayasan.permintaan.store'), ['nominal' => '200000', 'keterangan' => 'B']);
        $this->assertSame(1, DB::table('permintaan_panti')->where('status', 'menunggu')->count());
        $id = DB::table('permintaan_panti')->where('status', 'menunggu')->value('id');

        $this->actingAs($panitia)->patch(route('panitia.permintaan.review', $id), ['status' => 'ditolak'])->assertSessionHasErrors('catatan');
        $this->actingAs($panitia)->patch(route('panitia.permintaan.review', $id), ['status' => 'ditolak', 'catatan' => 'Data kurang lengkap']);
        $this->actingAs($pj)->get(route('yayasan.dashboard'))->assertSee('Data kurang lengkap');
        $this->actingAs($panitia)->patch(route('panitia.permintaan.review', $id), ['status' => 'disetujui'])->assertStatus(422);

        $pjLain = User::factory()->create(['role' => 'pj', 'is_active' => true]);
        $this->actingAs($pjLain)->post(route('yayasan.permintaan.close', $id))->assertNotFound();
    }

    public function test_demo_seeder_creates_one_verified_panti_per_province_and_is_repeatable(): void
    {
        $this->seedProvinsi();

        $this->seed(DemoPantiSeeder::class);
        $this->seed(DemoPantiSeeder::class);

        $this->assertSame(38, DB::table('yayasan')->where('status_verif', 'verified')->where('is_active', true)->count());
        $this->assertSame(38, DB::table('yayasan')->distinct()->count('provinsi'));
        $this->assertSame(38, DB::table('user')->where('role', 'pj')->count());
        $akun = DB::table('user')->where('email', 'panti.papua-barat-daya@demo.test')->first();
        $this->assertTrue(Hash::check('Panti12345', $akun->pass_hash));
        $this->assertSame(0, DB::table('yayasan')
            ->join('wilayah_layanan', 'wilayah_layanan.id', '=', 'yayasan.wilayah_layanan_id')
            ->whereColumn('wilayah_layanan.provinsi', '!=', 'yayasan.provinsi')->count());
        $dokumen = file_get_contents(base_path('docs/DEMO_AKUN.md'));
        foreach (DB::table('user')->where('role', 'pj')->pluck('email') as $email) {
            $this->assertStringContainsString($email, $dokumen);
        }
    }

    private function muzakki(): User
    {
        return User::factory()->create(['role' => 'pemberi', 'is_active' => true]);
    }

    private function bayarMaal(int $yayasanId, string $nominal): void
    {
        DB::table('transaksi_zakat')->insert([
            'kode_transaksi' => 'ZM-'.\Illuminate\Support\Str::ulid(),
            'user_id' => $this->muzakki()->id,
            'yayasan_id' => $yayasanId,
            'jenis_zakat' => 'mal',
            'total_nominal' => $nominal,
            'status_pembayaran' => 'simulated_paid',
            'status_penyaluran' => 'menunggu_alokasi',
        ]);
    }

    /**
     * @return array{0: User, 1: int, 2: User} PJ, id panti, panitia
     */
    private function siapkanPermintaan(): array
    {
        $this->seedProvinsi();
        $panti = $this->buatPanti('Jawa Timur', 'Kota Surabaya');
        $pj = User::find(DB::table('yayasan')->where('id', $panti)->value('pj_user_id'));
        $pj->forceFill(['is_active' => true])->save();

        return [$pj, $panti, User::factory()->create(['role' => 'panitia', 'is_active' => true])];
    }
}
