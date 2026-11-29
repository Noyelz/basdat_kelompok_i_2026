<?php

namespace App\Support;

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
}
