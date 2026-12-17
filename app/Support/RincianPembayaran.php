<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/** Riwayat transaksi di balik kartu dan batang tab Pembayaran; filternya sama dengan OlapDw::pembayaran(). */
class RincianPembayaran
{
    public const JENIS = [
        'bayar_semua' => 'Semua transaksi zakat',
        'bayar_berhasil' => 'Pembayaran yang berhasil',
        'bayar_terbesar' => 'Pembayaran dari yang terbesar',
        'bayar_waktu' => 'Waktu pembayaran, dari yang paling lama',
    ];

    /**
     * @param  array<string, mixed>  $f  filter dari OlapDw::filter()
     * @param  string|null  $tgl  'YYYY-MM-DD' untuk satu hari saja
     * @param  int|string|null  $jam  0–23, satu jam saja
     */
    public static function ambil(array $f, string $rinci, ?string $tgl = null, int|string|null $jam = null): LengthAwarePaginator
    {
        $jenis = OlapDw::jenis();
        $q = OlapDw::waktu(DB::connection('dw')->table('fakta_pembayaran as f'), $f)
            ->when($f['jenis'] ?? null, fn ($q, $kode) => $q->where('f.jenis_zakat_key', $jenis[$kode] ?? 0))
            ->when(! empty($f['pulau']) || ! empty($f['provinsi']), fn ($q) => OlapDw::wilayah($q, $f, 'f.lokasi_muzakki_key'))
            ->join('dim_metode_pembayaran as m', 'm.metode_key', '=', 'f.metode_key')
            ->join('dim_status_pembayaran as s', 's.status_key', '=', 'f.status_key')
            ->when($f['kanal'] ?? null, fn ($q, $kanal) => $q->where('m.kanal', $kanal))
            ->when($tgl, fn ($q, $v) => $q->where('f.waktu_key', (int) str_replace('-', '', $v)))
            ->when($jam !== null, fn ($q) => $q->where('f.jam', (int) $jam))
            ->when($rinci !== 'bayar_semua', fn ($q) => $q->where('f.is_berhasil', true))
            ->select('f.transaksi_id', 'f.waktu_key', 'f.jam', 'f.total_dibayar_rp AS total', 'f.nilai_zakat_rp AS zakat',
                'f.menit_sampai_bayar AS menit', 'm.penyedia', 's.nama AS status');

        match ($rinci) {
            'bayar_terbesar' => $q->orderByDesc('f.total_dibayar_rp'),
            'bayar_waktu' => $q->orderByDesc('f.menit_sampai_bayar'),
            default => $q->orderByDesc('f.waktu_key')->orderByDesc('f.jam'),
        };

        return RincianDw::denganNama($q->orderByDesc('f.transaksi_id')->paginate(25, ['*'], 'hal')->withQueryString());
    }
}
