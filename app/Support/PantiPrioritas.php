<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Urutan panti yang paling kekurangan: penerimaan per mustahik terkecil lebih dulu.
 * "Diterima" = semua pesanan yang sudah dibayar, termasuk yang masih dalam pengiriman.
 */
class PantiPrioritas
{
    /**
     * @param  Collection<int, object>  $panti  perlu properti id dan jumlah_mustahik_layak
     * @param  'fitrah'|'mal'  $jenis  fitrah dihitung dalam kg beras, mal dalam rupiah
     */
    public static function urutkan(Collection $panti, string $jenis): Collection
    {
        $query = DB::table('transaksi_zakat')
            ->where('transaksi_zakat.jenis_zakat', $jenis)
            ->where('transaksi_zakat.status_pembayaran', 'simulated_paid')
            ->whereIn('transaksi_zakat.yayasan_id', $panti->pluck('id'))
            ->groupBy('transaksi_zakat.yayasan_id');
        if ($jenis === 'fitrah') {
            $query->join('transaksi_fitrah', 'transaksi_fitrah.transaksi_id', '=', 'transaksi_zakat.id')
                ->selectRaw('transaksi_zakat.yayasan_id, SUM(transaksi_fitrah.total_beras_kg) AS jumlah');
        } else {
            $query->selectRaw('transaksi_zakat.yayasan_id, SUM(transaksi_zakat.total_nominal) AS jumlah');
        }
        $diterima = $query->pluck('jumlah', 'yayasan_id');

        return $panti
            ->sortBy([
                fn ($a, $b) => (($diterima[$a->id] ?? 0) / max(1, (int) $a->jumlah_mustahik_layak))
                    <=> (($diterima[$b->id] ?? 0) / max(1, (int) $b->jumlah_mustahik_layak)),
                fn ($a, $b) => $a->id <=> $b->id,
            ])
            ->values();
    }
}
