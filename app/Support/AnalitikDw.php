<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Query OLAP untuk halaman analitik. Hanya membaca zakat_dw.
 * Fitrah selalu dalam kg beras, maal dalam rupiah; keduanya tidak dijumlahkan.
 */
class AnalitikDw
{
    /**
     * Ringkasan seluruh Indonesia (roll-up ke tingkat nasional).
     *
     * @return array<string, mixed>
     */
    public static function nasional(): array
    {
        $dw = DB::connection('dw');
        $jenis = $dw->table('dim_jenis_zakat')->pluck('jenis_zakat_key', 'kode');

        $fakta = $dw->table('fakta_penyaluran')
            ->groupBy('jenis_zakat_key')
            ->selectRaw('jenis_zakat_key, COUNT(*) AS transaksi, SUM(nilai_zakat_rp) AS rp, SUM(beras_kg) AS kg,
                SUM(CASE WHEN is_tersalur = 1 THEN nilai_zakat_rp ELSE 0 END) AS rp_tersalur,
                SUM(CASE WHEN is_tersalur = 1 THEN beras_kg ELSE 0 END) AS kg_tersalur,
                COUNT(DISTINCT yayasan_key) AS panti')
            ->get()->keyBy('jenis_zakat_key');
        $fitrah = $fakta[$jenis['fitrah'] ?? 0] ?? null;
        $maal = $fakta[$jenis['mal'] ?? 0] ?? null;

        return [
            'wilayah' => self::cakupan($dw->table('dim_lokasi')),
            'fitrah' => ['kg' => (float) ($fitrah->kg ?? 0), 'kg_tersalur' => (float) ($fitrah->kg_tersalur ?? 0), 'transaksi' => (int) ($fitrah->transaksi ?? 0)],
            'maal' => ['rp' => (float) ($maal->rp ?? 0), 'rp_tersalur' => (float) ($maal->rp_tersalur ?? 0), 'transaksi' => (int) ($maal->transaksi ?? 0)],
            'panti_menerima' => (int) $dw->table('fakta_penyaluran')->distinct()->count('yayasan_key'),
            'provinsi_menerima' => (int) $dw->table('fakta_penyaluran')->join('dim_lokasi', 'dim_lokasi.lokasi_key', '=', 'fakta_penyaluran.lokasi_key')->distinct()->count('dim_lokasi.provinsi'),
            'etl' => $dw->table('etl_log')->where('status', 'berhasil')->latest('id')->value('selesai_at'),
        ];
    }

    /** 7265 → "7,3 ton"; di bawah 1 ton tetap kg. */
    public static function beras(float $kg): string
    {
        return $kg >= 1000 ? number_format($kg / 1000, 1, ',', '.').' ton' : number_format($kg, 0, ',', '.').' kg';
    }

    /** 7442966375 → "Rp7,44 miliar". */
    public static function rupiah(float $rp): string
    {
        return match (true) {
            $rp >= 1e12 => 'Rp'.number_format($rp / 1e12, 2, ',', '.').' triliun',
            $rp >= 1e9 => 'Rp'.number_format($rp / 1e9, 2, ',', '.').' miliar',
            $rp >= 1e6 => 'Rp'.number_format($rp / 1e6, 1, ',', '.').' juta',
            default => 'Rp'.number_format($rp, 0, ',', '.'),
        };
    }

    /**
     * Cakupan wilayah: kab/kota yang sudah menerima zakat, yang punya panti tapi belum, dan yang belum punya panti.
     * "Punya panti" diambil dari dim_yayasan (panti terverifikasi dan aktif).
     *
     * @return array{total: int, menerima: int, belum: int, tanpa_panti: int}
     */
    public static function cakupan($lokasi): array
    {
        $dw = DB::connection('dw');
        $kunci = (clone $lokasi)->pluck('lokasi_key');
        $menerima = $dw->table('fakta_penyaluran')->whereIn('lokasi_key', $kunci)->distinct()->pluck('lokasi_key');
        $berpanti = $dw->table('dim_yayasan')->where('status_verif', 'verified')->where('is_active', true)->whereIn('lokasi_key', $kunci)->distinct()->pluck('lokasi_key');
        $menerimaSet = $menerima->flip();
        $belum = $berpanti->reject(fn ($k) => isset($menerimaSet[$k]))->count();
        $total = $kunci->count();

        return ['total' => $total, 'menerima' => $menerima->count(), 'belum' => $belum, 'tanpa_panti' => $total - $menerima->count() - $belum];
    }
}
