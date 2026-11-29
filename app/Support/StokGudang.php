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
        return array_map(fn (array $baris): string => $baris['tersedia'], self::ringkasan([$gudangId])[$gudangId] ?? []);
    }

    /**
     * Ringkasan beberapa gudang sekaligus dalam satu query.
     *
     * @param  array<int, int>  $gudangIds
     * @return array<int, array<int, array{tersedia: string, harga_beli: string}>> [gudang_id][katalog_beras_id];
     *                                                                         harga_beli = lot tertua yang masih tersedia (FIFO)
     */
    public static function ringkasan(array $gudangIds): array
    {
        $ditahan = DB::table('reservasi_stok')
            ->where('status', 'active')
            ->groupBy('lot_beras_id')
            ->selectRaw('lot_beras_id, SUM(jumlah_kg) AS jumlah');

        $lot = DB::table('lot_beras')
            ->join('pembelian_beras', 'pembelian_beras.id', '=', 'lot_beras.pembelian_beras_id')
            ->join('katalog_beras', 'katalog_beras.id', '=', 'lot_beras.katalog_beras_id')
            ->leftJoinSub($ditahan, 'ditahan', 'ditahan.lot_beras_id', '=', 'lot_beras.id')
            ->whereIn('pembelian_beras.gudang_id', $gudangIds)
            ->where('katalog_beras.is_active', true)
            ->where('lot_beras.sisa_kg', '>', 0)
            ->orderBy('lot_beras.tanggal_masuk')
            ->orderBy('lot_beras.id')
            ->get([
                'pembelian_beras.gudang_id',
                'lot_beras.katalog_beras_id',
                'lot_beras.sisa_kg',
                'lot_beras.harga_beli_per_kg',
                'ditahan.jumlah AS ditahan_kg',
            ]);

        $hasil = [];
        foreach ($lot as $baris) {
            $tersedia = bcsub((string) $baris->sisa_kg, (string) ($baris->ditahan_kg ?? '0'), 2);
            if (bccomp($tersedia, '0', 2) <= 0) {
                continue;
            }
            $gudang = (int) $baris->gudang_id;
            $katalog = (int) $baris->katalog_beras_id;
            $hasil[$gudang][$katalog] ??= ['tersedia' => '0.00', 'harga_beli' => (string) $baris->harga_beli_per_kg];
            $hasil[$gudang][$katalog]['tersedia'] = bcadd($hasil[$gudang][$katalog]['tersedia'], $tersedia, 2);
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
