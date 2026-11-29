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
            ->assertStatus(422)
            ->assertSee('Metode hanya dapat dipilih selagi pesanan menunggu pembayaran.');

        $this->assertDatabaseHas('transaksi_zakat', ['id' => $id, 'metode_pembayaran' => 'VA_BNI']);
    }

    public function test_pending_order_past_deadline_is_rejected(): void
    {
        $this->freezeTime();
        [$muzakki, $id] = $this->buatPesananMenunggu();
        $this->travel(31)->minutes();

        $this->actingAs($muzakki)->post(route('muzakki.payment.method', $id), ['metode' => 'QRIS'])->assertStatus(422);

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
