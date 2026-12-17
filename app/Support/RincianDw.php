<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Rincian (drill-through) kartu dan batang harian di tab Ringkasan.
 * Daftar transaksi diambil dari zakat_dw dengan filter yang sama dengan angkanya; nama muzakki
 * dibaca dari database transaksi karena dim_muzakki hanya menyimpan kode samaran.
 * Halaman /analitik hanya untuk panitia dan admin.
 */
class RincianDw
{
    public const JENIS = [
        'fitrah' => 'Penyetor zakat fitrah',
        'maal' => 'Penyetor zakat maal',
        'daerah' => 'Daerah penerima zakat',
        'pesanan' => 'Semua pesanan',
    ];

    private const PER_HALAMAN = 25;

    /**
     * @param  array<string, mixed>  $f  filter dari OlapDw::filter()
     * @param  string|null  $tgl  'YYYY-MM-DD' untuk satu hari saja
     */
    public static function ambil(array $f, string $rinci, ?string $tgl = null): LengthAwarePaginator
    {
        return match ($rinci) {
            'daerah' => self::daerah($f),
            'pesanan' => self::pesanan($f),
            default => self::penyetor($f, $rinci === 'maal' ? 'mal' : 'fitrah', $tgl),
        };
    }

    private static function penyetor(array $f, string $jenis, ?string $tgl): LengthAwarePaginator
    {
        $q = OlapDw::wilayah(OlapDw::waktu(DB::connection('dw')->table('fakta_penyaluran as f'), $f), $f)
            ->join('dim_yayasan as y', 'y.yayasan_key', '=', 'f.yayasan_key')
            ->where('f.jenis_zakat_key', OlapDw::jenis()[$jenis] ?? 0)
            ->when($tgl, fn ($q, $v) => $q->where('f.waktu_key', (int) str_replace('-', '', $v)))
            ->orderByDesc('f.waktu_key')->orderByDesc('f.transaksi_id')
            ->select('f.transaksi_id', 'f.waktu_key', 'f.beras_kg AS kg', 'f.nilai_zakat_rp AS rp', 'f.is_tersalur', 'y.nama AS panti');

        return self::denganNama($q->paginate(self::PER_HALAMAN, ['*'], 'hal')->withQueryString());
    }

    private static function pesanan(array $f): LengthAwarePaginator
    {
        $jenis = OlapDw::jenis();
        $q = OlapDw::waktu(DB::connection('dw')->table('fakta_pembayaran as f'), $f)
            ->when($f['jenis'] ?? null, fn ($q, $kode) => $q->where('f.jenis_zakat_key', $jenis[$kode] ?? 0))
            ->when(! empty($f['pulau']) || ! empty($f['provinsi']), fn ($q) => OlapDw::wilayah($q, $f, 'f.lokasi_muzakki_key'))
            ->join('dim_metode_pembayaran as m', 'm.metode_key', '=', 'f.metode_key')
            ->join('dim_status_pembayaran as s', 's.status_key', '=', 'f.status_key')
            ->orderByDesc('f.waktu_key')->orderByDesc('f.transaksi_id')
            ->select('f.transaksi_id', 'f.waktu_key', 'f.total_dibayar_rp AS rp', 'm.penyedia', 's.nama AS status');

        return self::denganNama($q->paginate(self::PER_HALAMAN, ['*'], 'hal')->withQueryString());
    }

    private static function daerah(array $f): LengthAwarePaginator
    {
        $jenis = OlapDw::jenis();

        return OlapDw::wilayah(OlapDw::waktu(DB::connection('dw')->table('fakta_penyaluran as f'), $f), $f)
            ->when($f['jenis'] ?? null, fn ($q, $kode) => $q->where('f.jenis_zakat_key', $jenis[$kode] ?? 0))
            ->groupBy('f.lokasi_key', 'l.kab_kota', 'l.provinsi')
            ->selectRaw('l.kab_kota, l.provinsi, COUNT(*) AS transaksi, COUNT(DISTINCT f.yayasan_key) AS panti,
                SUM(f.beras_kg) AS kg, SUM(CASE WHEN f.jenis_zakat_key = ? THEN f.nilai_zakat_rp ELSE 0 END) AS rp', [$jenis['mal'] ?? 0])
            ->orderBy('l.provinsi')->orderBy('l.kab_kota')
            ->paginate(self::PER_HALAMAN, ['*'], 'hal')->withQueryString();
    }

    /** Tempelkan nama dan asal muzakki, serta tanggal terbaca, ke tiap baris. */
    public static function denganNama(LengthAwarePaginator $halaman): LengthAwarePaginator
    {
        $orang = DB::table('transaksi_zakat')->join('user', 'user.id', '=', 'transaksi_zakat.user_id')
            ->whereIn('transaksi_zakat.id', collect($halaman->items())->pluck('transaksi_id'))
            ->get(['transaksi_zakat.id', 'user.nama', 'user.kota_kabupaten'])->keyBy('id');

        foreach ($halaman->items() as $baris) {
            $baris->nama = $orang[$baris->transaksi_id]->nama ?? '–';
            $baris->asal = $orang[$baris->transaksi_id]->kota_kabupaten ?? '–';
            $baris->tanggal = CarbonImmutable::createFromFormat('Ymd', (string) $baris->waktu_key)->locale('id')->translatedFormat('j M Y');
        }

        return $halaman;
    }
}
