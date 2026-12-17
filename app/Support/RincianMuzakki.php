<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/** Daftar orang dan transaksi di balik empat kartu tab Muzakki; filternya sama dengan OlapDw::muzakki() dan aliran(). */
class RincianMuzakki
{
    public const JENIS = [
        'muzakki' => 'Semua muzakki',
        'berulang' => 'Muzakki yang berzakat lebih dari sekali',
        'transaksi' => 'Semua transaksi muzakki',
        'lintas' => 'Zakat untuk panti di provinsi lain',
    ];

    /** @param  array<string, mixed>  $f  filter dari OlapDw::filter() */
    public static function ambil(array $f, string $rinci): LengthAwarePaginator
    {
        $jenis = OlapDw::jenis();
        $q = OlapDw::wilayah(OlapDw::waktu(DB::connection('dw')->table('fakta_aliran_zakat as f'), $f), $f, 'f.lokasi_panti_key')
            ->when($f['jenis'] ?? null, fn ($q, $kode) => $q->where('f.jenis_zakat_key', $jenis[$kode] ?? 0));

        if (in_array($rinci, ['muzakki', 'berulang'], true)) {
            $q->groupBy('f.muzakki_key')
                ->selectRaw('MAX(f.transaksi_id) AS transaksi_id, MAX(f.waktu_key) AS waktu_key, COUNT(*) AS kali,
                    SUM(CASE WHEN f.jenis_zakat_key = ? THEN f.beras_kg ELSE 0 END) AS kg,
                    SUM(CASE WHEN f.jenis_zakat_key = ? THEN f.nilai_zakat_rp ELSE 0 END) AS rp', [$jenis['fitrah'] ?? 0, $jenis['mal'] ?? 0])
                ->when($rinci === 'berulang', fn ($q) => $q->havingRaw('COUNT(*) > 1'))
                ->orderByDesc('kali')->orderByDesc('waktu_key')->orderByDesc('transaksi_id');
        } else {
            $q->join('dim_yayasan as y', 'y.yayasan_key', '=', 'f.yayasan_key')
                ->leftJoin('dim_lokasi as asal', 'asal.lokasi_key', '=', 'f.lokasi_muzakki_key')
                ->when($rinci === 'lintas', fn ($q) => $q->where('f.is_lintas_provinsi', true))
                ->orderByDesc('f.waktu_key')->orderByDesc('f.transaksi_id')
                ->select('f.transaksi_id', 'f.waktu_key', 'f.beras_kg AS kg', 'f.nilai_zakat_rp AS rp', 'y.nama AS panti',
                    'l.provinsi AS tujuan', 'asal.provinsi AS dari');
            $q->selectRaw('f.jenis_zakat_key = ? AS fitrah', [$jenis['fitrah'] ?? 0]);
        }

        return RincianDw::denganNama($q->paginate(25, ['*'], 'hal')->withQueryString());
    }
}
