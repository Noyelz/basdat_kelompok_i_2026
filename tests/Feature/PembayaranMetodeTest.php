<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\PembayaranSimulasi;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concerns\BuatDataGudang;
use Tests\TestCase;

class PembayaranMetodeTest extends TestCase
{
    use BuatDataGudang;
    use LazilyRefreshDatabase;

    public function test_va_number_is_prefix_plus_padded_transaction_id(): void
    {
        $this->assertSame('9005000000000042', PembayaranSimulasi::nomorVa('VA_BCA', 42));
        $this->assertSame('9001000000000001', PembayaranSimulasi::nomorVa('VA_BSI', 1));
        $this->assertNull(PembayaranSimulasi::nomorVa('QRIS', 42));
        $this->assertNull(PembayaranSimulasi::nomorVa('EW_OVO', 42));
    }

    public function test_owner_chooses_va_then_switches_to_qris(): void
    {
        $this->freezeTime();
        [$muzakki, $id] = $this->buatPesananMenunggu();

        $this->actingAs($muzakki)->post(route('muzakki.payment.method', $id), ['metode' => 'VA_BCA'])
            ->assertRedirectToRoute('muzakki.payment.show', $id)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('transaksi_zakat', [
            'id' => $id, 'metode_pembayaran' => 'VA_BCA', 'metode_pembayaran_id' => $this->metodeId('VA_BCA'),
            'payment_gateway_ref' => PembayaranSimulasi::nomorVa('VA_BCA', $id), 'status_pembayaran' => 'pending',
        ]);

        $this->actingAs($muzakki)->post(route('muzakki.payment.method', $id), ['metode' => 'QRIS'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('transaksi_zakat', [
            'id' => $id, 'metode_pembayaran' => 'QRIS', 'metode_pembayaran_id' => $this->metodeId('QRIS'),
            'payment_gateway_ref' => null, 'status_pembayaran' => 'pending',
        ]);
    }

    public function test_other_muzakki_cannot_choose_method(): void
    {
        [, $id] = $this->buatPesananMenunggu();
        $lain = User::factory()->create(['role' => 'pemberi', 'is_active' => true]);

        $this->actingAs($lain)->post(route('muzakki.payment.method', $id), ['metode' => 'QRIS'])->assertNotFound();

        $this->assertDatabaseHas('transaksi_zakat', ['id' => $id, 'metode_pembayaran' => null, 'metode_pembayaran_id' => null]);
    }

    #[TestWith(['simulated_paid'])]
    #[TestWith(['cancelled'])]
    #[TestWith(['expired'])]
    public function test_method_cannot_change_when_order_not_pending(string $status): void
    {
        [$muzakki, $id] = $this->buatPesananMenunggu();
        DB::table('transaksi_zakat')->where('id', $id)->update(['status_pembayaran' => $status, 'metode_pembayaran' => 'VA_BNI', 'metode_pembayaran_id' => $this->metodeId('VA_BNI')]);

        $this->actingAs($muzakki)->post(route('muzakki.payment.method', $id), ['metode' => 'QRIS'])
            ->assertRedirectToRoute('muzakki.payment.show', $id)
            ->assertSessionHasErrors(['metode' => 'Metode hanya dapat dipilih selagi pesanan menunggu pembayaran.']);

        $this->assertDatabaseHas('transaksi_zakat', ['id' => $id, 'metode_pembayaran' => 'VA_BNI']);
    }

    public function test_pending_order_past_deadline_is_rejected(): void
    {
        $this->freezeTime();
        [$muzakki, $id] = $this->buatPesananMenunggu();
        $this->travel(31)->minutes();

        $this->actingAs($muzakki)->post(route('muzakki.payment.method', $id), ['metode' => 'QRIS'])->assertSessionHasErrors('metode');

        $this->assertDatabaseHas('transaksi_zakat', ['id' => $id, 'metode_pembayaran' => null]);
    }

    #[TestWith(['XYZ'])]
    #[TestWith(['EW_OVO'])]
    public function test_unknown_or_inactive_method_is_rejected(string $kode): void
    {
        [$muzakki, $id] = $this->buatPesananMenunggu();
        DB::table('metode_pembayaran')->where('kode', 'EW_OVO')->update(['is_active' => false]);

        $this->actingAs($muzakki)->from(route('muzakki.payment.show', $id))
            ->post(route('muzakki.payment.method', $id), ['metode' => $kode])
            ->assertSessionHasErrors(['metode' => 'Metode pembayaran tidak tersedia.']);

        $this->assertDatabaseHas('transaksi_zakat', ['id' => $id, 'metode_pembayaran' => null]);
    }

    public function test_confirm_button_records_chosen_method(): void
    {
        $this->freezeTime();
        [$muzakki, $id] = $this->buatPesananMenunggu();
        $this->actingAs($muzakki)->post(route('muzakki.payment.method', $id), ['metode' => 'VA_BRI']);

        $this->actingAs($muzakki)->post(route('muzakki.payment.confirm', $id))
            ->assertRedirectToRoute('muzakki.payment.show', $id)
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $pesanan = DB::table('transaksi_zakat')->where('id', $id)->first();
        $this->assertSame('simulated_paid', $pesanan->status_pembayaran);
        $this->assertSame('VA_BRI', $pesanan->metode_pembayaran);
        $this->assertNotNull($pesanan->paid_at);
        $this->assertSame('menunggu_alokasi', $pesanan->status_penyaluran);
        $this->assertDatabaseHas('percobaan_pembayaran', ['transaksi_id' => $id, 'status' => 'simulated_paid']);
        $this->assertDatabaseHas('reservasi_stok', ['transaksi_id' => $id, 'status' => 'active']);
    }

    public function test_confirm_without_method_is_rejected(): void
    {
        [$muzakki, $id] = $this->buatPesananMenunggu();

        $this->actingAs($muzakki)->from(route('muzakki.payment.show', $id))
            ->post(route('muzakki.payment.confirm', $id))
            ->assertSessionHasErrors(['metode' => 'Pilih metode pembayaran terlebih dahulu.']);

        $this->assertDatabaseHas('transaksi_zakat', ['id' => $id, 'status_pembayaran' => 'pending']);
    }

    public function test_second_confirm_does_not_pay_again(): void
    {
        $this->freezeTime();
        [$muzakki, $id] = $this->buatPesananMenunggu();
        $this->actingAs($muzakki)->post(route('muzakki.payment.method', $id), ['metode' => 'QRIS']);
        $this->actingAs($muzakki)->post(route('muzakki.payment.confirm', $id));
        $dibayarPada = DB::table('transaksi_zakat')->where('id', $id)->value('paid_at');
        $this->travel(1)->minutes();

        $this->actingAs($muzakki)->post(route('muzakki.payment.confirm', $id))->assertSessionHasNoErrors();

        $this->assertSame($dibayarPada, DB::table('transaksi_zakat')->where('id', $id)->value('paid_at'));
        $this->assertSame(1, DB::table('audit_log')->where('aksi', 'pembayaran.simulasi_dibayar')->count());
    }

    public function test_expired_order_cannot_be_confirmed(): void
    {
        $this->freezeTime();
        [$muzakki, $id] = $this->buatPesananMenunggu();
        $this->actingAs($muzakki)->post(route('muzakki.payment.method', $id), ['metode' => 'QRIS']);
        $this->travel(31)->minutes();

        $this->actingAs($muzakki)->from(route('muzakki.payment.show', $id))
            ->post(route('muzakki.payment.confirm', $id))
            ->assertSessionHasErrors('qr');

        $this->assertDatabaseMissing('transaksi_zakat', ['id' => $id, 'status_pembayaran' => 'simulated_paid']);
        $this->assertDatabaseHas('transaksi_zakat', ['id' => $id, 'paid_at' => null]);
    }

    public function test_other_muzakki_cannot_confirm(): void
    {
        [, $id] = $this->buatPesananMenunggu();
        DB::table('transaksi_zakat')->where('id', $id)->update(['metode_pembayaran' => 'QRIS', 'metode_pembayaran_id' => $this->metodeId('QRIS')]);
        $lain = User::factory()->create(['role' => 'pemberi', 'is_active' => true]);

        $this->actingAs($lain)->post(route('muzakki.payment.confirm', $id))->assertNotFound();

        $this->assertDatabaseHas('transaksi_zakat', ['id' => $id, 'status_pembayaran' => 'pending']);
    }

    public function test_scan_page_payment_without_method_records_qris(): void
    {
        [, $id, $token] = $this->buatPesananMenunggu();

        $this->post(route('muzakki.payment.pay', $token))->assertRedirectToRoute('muzakki.payment.scan', $token);

        $this->assertDatabaseHas('transaksi_zakat', [
            'id' => $id, 'status_pembayaran' => 'simulated_paid',
            'metode_pembayaran' => 'QRIS', 'metode_pembayaran_id' => $this->metodeId('QRIS'),
        ]);
    }

    public function test_scan_page_payment_keeps_chosen_ewallet(): void
    {
        [$muzakki, $id, $token] = $this->buatPesananMenunggu();
        $this->actingAs($muzakki)->post(route('muzakki.payment.method', $id), ['metode' => 'EW_DANA']);

        $this->post(route('muzakki.payment.pay', $token));

        $this->assertDatabaseHas('transaksi_zakat', ['id' => $id, 'status_pembayaran' => 'simulated_paid', 'metode_pembayaran' => 'EW_DANA']);
    }

    public function test_pending_page_without_method_shows_choices_but_no_pay_button(): void
    {
        [$muzakki, $id] = $this->buatPesananMenunggu();

        $this->actingAs($muzakki)->get(route('muzakki.payment.show', $id))
            ->assertOk()
            ->assertDontSee('Simulasi: tidak ada uang yang ditransfer')
            ->assertSee('QRIS')
            ->assertSee('Transfer Bank (Virtual Account)')
            ->assertSee('E-Wallet')
            ->assertSee('Pakai metode ini')
            ->assertSee('Pilih metode pembayaran terlebih dahulu.')
            ->assertDontSee('Saya sudah bayar (simulasi)')
            ->assertDontSee('data:image/svg+xml', false);
    }

    public function test_va_page_shows_number_without_qr(): void
    {
        [$muzakki, $id] = $this->buatPesananMenunggu();
        $this->actingAs($muzakki)->post(route('muzakki.payment.method', $id), ['metode' => 'VA_MANDIRI']);

        $this->actingAs($muzakki)->get(route('muzakki.payment.show', $id))
            ->assertSee('Virtual Account Mandiri')
            ->assertSee(PembayaranSimulasi::nomorVa('VA_MANDIRI', $id))
            ->assertSee('Salin')
            ->assertSee('Saya sudah bayar (simulasi)')
            ->assertDontSee('data:image/svg+xml', false);
    }

    #[TestWith(['QRIS', 'QRIS'])]
    #[TestWith(['EW_GOPAY', 'GoPay'])]
    public function test_qris_and_ewallet_pages_show_qr(string $kode, string $nama): void
    {
        [$muzakki, $id] = $this->buatPesananMenunggu();
        $this->actingAs($muzakki)->post(route('muzakki.payment.method', $id), ['metode' => $kode]);

        $this->actingAs($muzakki)->get(route('muzakki.payment.show', $id))
            ->assertSee('Metode: '.$nama)
            ->assertSee('data:image/svg+xml', false)
            ->assertSee('Saya sudah bayar (simulasi)');
    }

    public function test_paid_page_shows_used_method(): void
    {
        [$muzakki, $id] = $this->buatPesananMenunggu();
        $this->actingAs($muzakki)->post(route('muzakki.payment.method', $id), ['metode' => 'VA_BNI']);
        $this->actingAs($muzakki)->post(route('muzakki.payment.confirm', $id));

        $this->actingAs($muzakki)->get(route('muzakki.payment.show', $id))
            ->assertSee('Metode: Virtual Account BNI')
            ->assertDontSee('Pakai metode ini')
            ->assertDontSee('Saya sudah bayar (simulasi)');
    }

    public function test_scan_page_shows_label_and_method(): void
    {
        [$muzakki, $id, $token] = $this->buatPesananMenunggu();
        $this->actingAs($muzakki)->post(route('muzakki.payment.method', $id), ['metode' => 'EW_DANA']);

        $this->get(route('muzakki.payment.scan', $token))
            ->assertDontSee('Simulasi: tidak ada uang yang ditransfer')
            ->assertSee('Metode: DANA')
            ->assertSee('Saya sudah bayar (simulasi)');
    }

    public function test_qr_page_cannot_pay_an_order_switched_to_virtual_account(): void
    {
        [$muzakki, $id, $token] = $this->buatPesananMenunggu();
        $this->actingAs($muzakki)->post(route('muzakki.payment.method', $id), ['metode' => 'VA_BCA']);
        $pesan = 'Pesanan ini memakai Virtual Account. Bayar dari halaman pesanan.';

        $this->get(route('muzakki.payment.scan', $token))
            ->assertSee($pesan)
            ->assertDontSee('Saya sudah bayar (simulasi)');
        $this->post(route('muzakki.payment.pay', $token))->assertSessionHasErrors(['qr' => $pesan]);

        $this->assertDatabaseHas('transaksi_zakat', ['id' => $id, 'status_pembayaran' => 'pending']);
    }

    public function test_confirm_on_cancelled_order_without_method_reports_cancellation(): void
    {
        [$muzakki, $id] = $this->buatPesananMenunggu();
        $this->actingAs($muzakki)->post(route('muzakki.payment.cancel', $id));

        $this->actingAs($muzakki)->post(route('muzakki.payment.confirm', $id))
            ->assertSessionHasErrors('qr')
            ->assertSessionDoesntHaveErrors('metode');
    }

    public function test_method_deactivated_after_choosing_cannot_be_paid(): void
    {
        [$muzakki, $id] = $this->buatPesananMenunggu();
        $this->actingAs($muzakki)->post(route('muzakki.payment.method', $id), ['metode' => 'EW_OVO']);
        DB::table('metode_pembayaran')->where('kode', 'EW_OVO')->update(['is_active' => false]);

        $this->actingAs($muzakki)->post(route('muzakki.payment.confirm', $id))
            ->assertSessionHasErrors(['metode' => 'Metode pembayaran tidak tersedia.']);

        $this->assertDatabaseHas('transaksi_zakat', ['id' => $id, 'status_pembayaran' => 'pending']);
    }

    private function metodeId(string $kode): int
    {
        return (int) DB::table('metode_pembayaran')->where('kode', $kode)->value('id');
    }

    /**
     * Pesanan fitrah menunggu pembayaran lengkap dengan token QR.
     *
     * @return array{0: User, 1: int, 2: string} muzakki, id pesanan, token
     */
    private function buatPesananMenunggu(): array
    {
        $this->seedProvinsi();
        $muzakki = User::factory()->create(['role' => 'pemberi', 'is_active' => true]);
        $katalog = $this->buatKatalog('Beras Medium', '50.00');
        $lot = $this->buatLot($this->gudangId('Jawa Timur'), $katalog, '50.00');
        $panti = $this->buatPanti('Jawa Timur', 'Kota Surabaya');
        $token = Str::random(64);
        $id = $this->buatPesananFitrah($panti, $katalog, '2.50', [
            'user_id' => $muzakki->id,
            'status_pembayaran' => 'pending',
            'paid_at' => null,
            'qr_payload' => Crypt::encryptString($token),
            'expired_at' => now()->addMinutes(30),
        ]);
        $this->reservasi($id, $lot, '2.50');
        DB::table('percobaan_pembayaran')->insert([
            'transaksi_id' => $id,
            'token_hash' => hash('sha256', $token),
            'status' => 'pending',
            'expired_at' => now()->addMinutes(30),
        ]);

        return [$muzakki, $id, $token];
    }
}
