<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Stok beras per gudang. Lot dianggap milik gudang tempat pembeliannya diterima.
 *
 * stok tersedia di gudang G = SUM(sisa lot dari pembelian di G) − SUM(reservasi aktif atas lot-lot itu)
 */
class StokGudang
{
    /**
     * @return array<int, string> [katalog_beras_id => tersedia_kg], hanya nilai > 0
     */
    public static function tersedia(int $gudangId): array
    {
        $sisa = DB::table('lot_beras')
            ->join('pembelian_beras', 'pembelian_beras.id', '=', 'lot_beras.pembelian_beras_id')
            ->join('katalog_beras', 'katalog_beras.id', '=', 'lot_beras.katalog_beras_id')
            ->where('pembelian_beras.gudang_id', $gudangId)
            ->where('katalog_beras.is_active', true)
            ->groupBy('lot_beras.katalog_beras_id')
            ->selectRaw('lot_beras.katalog_beras_id, SUM(lot_beras.sisa_kg) AS jumlah')
            ->pluck('jumlah', 'katalog_beras_id');

        $ditahan = DB::table('reservasi_stok')
            ->join('lot_beras', 'lot_beras.id', '=', 'reservasi_stok.lot_beras_id')
            ->join('pembelian_beras', 'pembelian_beras.id', '=', 'lot_beras.pembelian_beras_id')
            ->where('pembelian_beras.gudang_id', $gudangId)
            ->where('reservasi_stok.status', 'active')
            ->groupBy('lot_beras.katalog_beras_id')
            ->selectRaw('lot_beras.katalog_beras_id, SUM(reservasi_stok.jumlah_kg) AS jumlah')
            ->pluck('jumlah', 'katalog_beras_id');

        $hasil = [];
        foreach ($sisa as $katalogId => $jumlah) {
            $tersedia = bcsub((string) $jumlah, (string) ($ditahan[$katalogId] ?? '0'), 2);
            if (bccomp($tersedia, '0', 2) > 0) {
                $hasil[(int) $katalogId] = $tersedia;
            }
        }

        return $hasil;
    }

    /**
     * Lot bersisa di satu gudang, urut FIFO (tanggal masuk paling awal, lalu id terkecil).
     */
    public static function lotFifo(int $gudangId, int $katalogId, bool $lock = false): Collection
    {
        $query = DB::table('lot_beras')
            ->join('pembelian_beras', 'pembelian_beras.id', '=', 'lot_beras.pembelian_beras_id')
            ->where('pembelian_beras.gudang_id', $gudangId)
            ->where('lot_beras.katalog_beras_id', $katalogId)
            ->where('lot_beras.sisa_kg', '>', 0)
            ->orderBy('lot_beras.tanggal_masuk')
            ->orderBy('lot_beras.id')
            ->select('lot_beras.id', 'lot_beras.sisa_kg', 'lot_beras.harga_beli_per_kg');

        return $lock ? $query->lockForUpdate()->get() : $query->get();
    }
}
