<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Riwayat penyaluran (drill-through tab Penyaluran): perjalanan beras, serah terima zakat maal,
 * lama penyaluran, dan yang belum tersalurkan. Transaksinya dipilih dari zakat_dw dengan filter
 * yang sama dengan angkanya; detail kendaraan dan jam dibaca dari database transaksi.
 */
class RiwayatDw
{
    public const JENIS = [
        'kirim_fitrah' => 'Riwayat pengiriman beras fitrah',
        'kirim_maal' => 'Riwayat penyaluran zakat maal',
        'waktu' => 'Waktu penyaluran per transaksi',
        'belum' => 'Zakat yang belum tersalurkan',
    ];

    /**
     * @param  array<string, mixed>  $f  filter dari OlapDw::filter()
     * @param  string|null  $tgl  'YYYY-MM-DD': hanya zakat yang dibayar pada tanggal itu
     */
    public static function ambil(array $f, string $rinci, ?string $tgl = null): LengthAwarePaginator
    {
        return $rinci === 'kirim_fitrah' ? self::perjalanan($f, $tgl) : self::transaksi($f, $rinci, $tgl);
    }

    private static function fakta(array $f, ?string $tgl): Builder
    {
        return OlapDw::wilayah(OlapDw::waktu(DB::connection('dw')->table('fakta_penyaluran as f'), $f), $f)
            ->when($tgl, fn ($q, $v) => $q->where('f.waktu_key', (int) str_replace('-', '', $v)));
    }

    /** Satu baris = satu kendaraan berangkat, beserta semua panti yang disinggahinya. */
    private static function perjalanan(array $f, ?string $tgl): LengthAwarePaginator
    {
        $transaksi = self::fakta($f, $tgl)->where('f.jenis_zakat_key', OlapDw::jenis()['fitrah'] ?? 0)->pluck('f.transaksi_id');
        $trip = DB::table('alokasi_transaksi as a')->join('titik_pengiriman as t', 't.id', '=', 'a.titik_pengiriman_id')
            ->whereIn('a.transaksi_id', $transaksi)->select('t.perjalanan_pengiriman_id');

        $halaman = DB::table('perjalanan_pengiriman as p')->join('gudang as g', 'g.id', '=', 'p.gudang_id')
            ->whereIn('p.id', $trip)
            ->orderByDesc('p.jadwal_berangkat')->orderByDesc('p.id')
            ->select('p.id', 'p.kode_perjalanan', 'p.kendaraan', 'p.jadwal_berangkat', 'p.berangkat_at', 'g.nama as gudang')
            ->paginate(10, ['*'], 'hal')->withQueryString();

        $titik = DB::table('titik_pengiriman as t')->join('yayasan as y', 'y.id', '=', 't.yayasan_id')
            ->whereIn('t.perjalanan_pengiriman_id', collect($halaman->items())->pluck('id'))
            ->orderBy('t.urutan')
            ->get(['t.perjalanan_pengiriman_id', 't.jumlah_kg', 't.diterima_at', 'y.nama', 'y.kota_kabupaten'])
            ->groupBy('perjalanan_pengiriman_id');

        foreach ($halaman->items() as $p) {
            $p->berangkat = $p->berangkat_at ? self::waktuWib($p->berangkat_at) : 'Dijadwalkan '.self::waktuWib($p->jadwal_berangkat);
            $p->titik = ($titik[$p->id] ?? collect())->map(fn ($t) => [
                'panti' => $t->nama, 'kab' => $t->kota_kabupaten, 'kg' => (float) $t->jumlah_kg,
                'diterima' => $t->diterima_at ? self::waktuWib($t->diterima_at) : null,
            ])->all();
            $p->muatan = array_sum(array_column($p->titik, 'kg'));
        }

        return $halaman;
    }

    /** Daftar per transaksi: zakat maal, lama penyaluran, atau yang belum tersalurkan. */
    private static function transaksi(array $f, string $rinci, ?string $tgl): LengthAwarePaginator
    {
        $jenis = OlapDw::jenis();
        $q = self::fakta($f, $tgl)
            ->join('dim_yayasan as y', 'y.yayasan_key', '=', 'f.yayasan_key')
            ->join('dim_waktu as d', 'd.waktu_key', '=', 'f.waktu_key')
            ->select('f.waktu_key', 'f.jenis_zakat_key', 'f.beras_kg AS kg', 'f.nilai_zakat_rp AS rp', 'f.status_penyaluran AS status',
                'f.lama_hari_salur AS lama', 'y.nama AS panti');
        match ($rinci) {
            'kirim_maal' => $q->where('f.jenis_zakat_key', $jenis['mal'] ?? 0)->orderByDesc('f.waktu_key'),
            'waktu' => $q->whereNotNull('f.lama_hari_salur')->orderByDesc('f.lama_hari_salur')->orderByDesc('f.waktu_key'),
            default => $q->where('f.is_tersalur', false)->orderBy('f.waktu_key'),
        };
        $halaman = $q->orderByDesc('f.transaksi_id')->paginate(25, ['*'], 'hal')->withQueryString();

        foreach ($halaman->items() as $r) {
            $dibayar = CarbonImmutable::createFromFormat('Ymd', (string) $r->waktu_key)->locale('id');
            $r->fitrah = (int) $r->jenis_zakat_key === (int) ($jenis['fitrah'] ?? 0);
            $r->dibayar = $dibayar->translatedFormat('j M Y');
            $r->sampai = $r->lama !== null ? $dibayar->addDays((int) $r->lama)->translatedFormat('j M Y') : null;
        }

        return $halaman;
    }

    private static function waktuWib(string $utc): string
    {
        return CarbonImmutable::parse($utc, 'UTC')->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j M Y, H.i');
    }
}
