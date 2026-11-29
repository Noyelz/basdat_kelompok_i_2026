<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pembayaran simulasi: tidak ada uang yang ditransfer.
 */
class PembayaranSimulasi
{
    private const PREFIKS_VA = [
        'VA_BSI' => '9001',
        'VA_BRI' => '9002',
        'VA_BNI' => '9003',
        'VA_MANDIRI' => '9004',
        'VA_BCA' => '9005',
    ];

    /**
     * Nomor Virtual Account dummy: prefiks bank + id transaksi (12 digit). Null untuk metode non-VA.
     */
    public static function nomorVa(string $kodeMetode, int $transaksiId): ?string
    {
        $prefiks = self::PREFIKS_VA[$kodeMetode] ?? null;

        return $prefiks === null ? null : $prefiks.str_pad((string) $transaksiId, 12, '0', STR_PAD_LEFT);
    }

    /**
     * Catat konfirmasi pembayaran. Dipakai halaman scan publik dan tombol di halaman pembayaran.
     * Stok dan status penyaluran tidak diubah.
     *
     * @return bool false bila sudah dibayar sebelumnya
     *
     * @throws ValidationException bila pesanan atau token sudah tidak berlaku
     */
    public static function catat(int $transaksiId, int $percobaanId, ?int $actorId, ?string $ip, bool $lewatQr = false): bool
    {
        return DB::transaction(function () use ($transaksiId, $percobaanId, $actorId, $ip, $lewatQr): bool {
            $pesanan = DB::table('transaksi_zakat')->where('id', $transaksiId)->lockForUpdate()->first();
            abort_unless($pesanan && $pesanan->mode_pembayaran === 'simulation', 404);
            $attempt = DB::table('percobaan_pembayaran')->where('id', $percobaanId)->lockForUpdate()->first();
            abort_unless($attempt && (int) $attempt->transaksi_id === (int) $pesanan->id, 404);

            if ($pesanan->status_pembayaran === 'simulated_paid' && $attempt->status === 'simulated_paid') {
                return false;
            }

            if ($pesanan->status_pembayaran !== 'pending'
                || $attempt->status !== 'pending'
                || ! CarbonImmutable::parse($pesanan->expired_at)->isFuture()
                || ! CarbonImmutable::parse($attempt->expired_at)->isFuture()) {
                throw ValidationException::withMessages(['qr' => 'QR sudah kedaluwarsa atau pesanan telah dibatalkan. Minta pemilik pesanan membuat QR baru.']);
            }

            // Pembayaran lewat scan tanpa memilih metode dicatat sebagai QRIS.
            $metode = $pesanan->metode_pembayaran_id
                ? DB::table('metode_pembayaran')->where('id', $pesanan->metode_pembayaran_id)->first()
                : DB::table('metode_pembayaran')->where('kode', 'QRIS')->first();

            if (! $metode->is_active) {
                throw ValidationException::withMessages(['metode' => 'Metode pembayaran tidak tersedia.']);
            }
            // Halaman QR yang masih terbuka tidak boleh membayar pesanan yang sudah dipindah ke Virtual Account.
            if ($lewatQr && $metode->kanal === 'va_bank') {
                throw ValidationException::withMessages(['qr' => 'Pesanan ini memakai Virtual Account. Bayar dari halaman pesanan.']);
            }

            DB::table('transaksi_zakat')->where('id', $pesanan->id)->update([
                'status_pembayaran' => 'simulated_paid',
                'metode_pembayaran_id' => $metode->id,
                'metode_pembayaran' => $metode->kode,
                'paid_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('percobaan_pembayaran')->where('id', $attempt->id)->update([
                'status' => 'simulated_paid',
                'completed_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('audit_log')->insert([
                'actor_user_id' => $actorId,
                'aksi' => 'pembayaran.simulasi_dibayar',
                'jenis_objek' => 'transaksi_zakat',
                'objek_id' => $pesanan->id,
                'detail' => json_encode(['percobaan_pembayaran_id' => $attempt->id, 'metode' => $metode->kode], JSON_THROW_ON_ERROR),
                'ip_address' => $ip,
                'created_at' => now(),
            ]);

            return true;
        }, attempts: 3);
    }
}
