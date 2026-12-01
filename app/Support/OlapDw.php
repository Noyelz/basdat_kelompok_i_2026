<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Operasi OLAP untuk dashboard /analitik. Hanya membaca zakat_dw.
 *
 * Filter $f (semua opsional):
 *  - tahun, kuartal, bulan : posisi drill-down waktu (Semua → Tahun → Kuartal → Bulan → Hari)
 *  - jenis                 : slice jenis zakat ('fitrah' atau 'mal')
 *  - kanal                 : slice kanal pembayaran (khusus DW 3)
 * Fitrah selalu dalam kg beras, maal dalam rupiah; keduanya tidak pernah dijumlahkan.
 */
class OlapDw
{
    public const NAMA_KUARTAL = [1 => 'Kuartal 1', 'Kuartal 2', 'Kuartal 3', 'Kuartal 4'];

    /** Tingkat waktu yang ditampilkan untuk filter saat ini (satu tingkat di bawah posisi drill-down). */
    public static function tingkat(array $f): string
    {
        return match (true) {
            ! empty($f['bulan']) => 'hari',
            ! empty($f['kuartal']) => 'bulan',
            ! empty($f['tahun']) => 'kuartal',
            default => 'tahun',
        };
    }

    /** Gabungkan fakta dengan dim_waktu dan terapkan posisi drill-down waktu. */
    public static function waktu(Builder $q, array $f, string $kolom = 'f.waktu_key'): Builder
    {
        $q->join('dim_waktu as w', 'w.waktu_key', '=', $kolom);
        foreach (['tahun', 'kuartal', 'bulan', 'hari'] as $k) {
            if (! empty($f[$k])) {
                $q->where("w.$k", (int) $f[$k]);
            }
        }

        return $q;
    }

    /** @return array<string, int> kode → jenis_zakat_key */
    private static function jenis(): array
    {
        return DB::connection('dw')->table('dim_jenis_zakat')->pluck('jenis_zakat_key', 'kode')->all();
    }

    private static function sliceJenis(Builder $q, array $f, array $jenis, string $kolom = 'f.jenis_zakat_key'): Builder
    {
        return $q->when($f['jenis'] ?? null, fn ($q, $kode) => $q->where($kolom, $jenis[$kode] ?? 0));
    }

    /** Label periode: 2025, "Kuartal 1", "Maret", atau "15 Mar". */
    private static function labelPeriode(string $tingkat, int $nilai, array $f): string
    {
        return match ($tingkat) {
            'tahun' => (string) $nilai,
            'kuartal' => self::NAMA_KUARTAL[$nilai] ?? "K$nilai",
            'bulan' => \Carbon\CarbonImmutable::create(2000, $nilai, 1)->locale('id')->translatedFormat('F'),
            default => $nilai.' '.\Carbon\CarbonImmutable::create(2000, (int) $f['bulan'], 1)->locale('id')->translatedFormat('M'),
        };
    }

    /**
     * DW 1 Penyaluran: berapa yang dibayar, berapa yang sudah sampai di panti, dan ke panti mana.
     *
     * @return array<string, mixed>
     */
    public static function penyaluran(array $f, string $baris = 'kelompok', string $kolom = 'waktu'): array
    {
        $dw = DB::connection('dw');
        $jenis = self::jenis();
        $kodeDari = array_flip($jenis);
        $dasar = fn () => self::sliceJenis(self::waktu($dw->table('fakta_penyaluran as f'), $f), $f, $jenis);

        // Total per jenis.
        $total = $dasar()->groupBy('f.jenis_zakat_key')
            ->selectRaw('f.jenis_zakat_key, COUNT(*) AS transaksi, SUM(f.beras_kg) AS kg, SUM(f.nilai_zakat_rp) AS rp,
                SUM(CASE WHEN f.is_tersalur = 1 THEN f.beras_kg ELSE 0 END) AS kg_tersalur,
                SUM(CASE WHEN f.is_tersalur = 1 THEN f.nilai_zakat_rp ELSE 0 END) AS rp_tersalur,
                AVG(f.lama_hari_salur) AS lama, COUNT(DISTINCT f.yayasan_key) AS panti')
            ->get()->keyBy(fn ($b) => $kodeDari[$b->jenis_zakat_key]);
        $ringkas = fn (string $kode) => [
            'transaksi' => (int) ($total[$kode]->transaksi ?? 0),
            'kg' => (float) ($total[$kode]->kg ?? 0), 'kg_tersalur' => (float) ($total[$kode]->kg_tersalur ?? 0),
            'rp' => (float) ($total[$kode]->rp ?? 0), 'rp_tersalur' => (float) ($total[$kode]->rp_tersalur ?? 0),
            'lama' => $total[$kode]->lama ?? null, 'panti' => (int) ($total[$kode]->panti ?? 0),
        ];

        // Drill-down waktu: satu tingkat di bawah posisi sekarang.
        $tingkat = self::tingkat($f);
        $periode = $dasar()->groupBy("w.$tingkat")
            ->selectRaw("w.$tingkat AS nilai,
                SUM(CASE WHEN f.jenis_zakat_key = ? THEN f.beras_kg ELSE 0 END) AS kg,
                SUM(CASE WHEN f.jenis_zakat_key = ? THEN f.nilai_zakat_rp ELSE 0 END) AS rp", [$jenis['fitrah'] ?? 0, $jenis['mal'] ?? 0])
            ->orderBy("w.$tingkat")->get()
            ->map(fn ($p) => ['nilai' => (int) $p->nilai, 'label' => self::labelPeriode($tingkat, (int) $p->nilai, $f), 'kg' => (float) $p->kg, 'rp' => (float) $p->rp])->all();

        // Panti penerima terbanyak (fitrah dan maal dipisah).
        $teratas = fn (string $kode, string $ukuran) => $dasar()
            ->where('f.jenis_zakat_key', $jenis[$kode] ?? 0)
            ->join('dim_yayasan as y', 'y.yayasan_key', '=', 'f.yayasan_key')
            ->join('dim_lokasi as l', 'l.lokasi_key', '=', 'f.lokasi_key')
            ->groupBy('f.yayasan_key', 'y.nama', 'l.kab_kota', 'l.provinsi')
            ->selectRaw("y.nama, l.kab_kota, l.provinsi, SUM(f.$ukuran) AS nilai")
            ->orderByDesc('nilai')->limit(8)->get()->map(fn ($r) => (array) $r)->all();

        $status = $dasar()->groupBy('f.status_penyaluran')->selectRaw('f.status_penyaluran AS status, COUNT(*) AS jumlah')
            ->pluck('jumlah', 'status')->map(fn ($n) => (int) $n)->all();

        return [
            'fitrah' => $ringkas('fitrah'), 'maal' => $ringkas('mal'),
            'tingkat' => $tingkat, 'periode' => $periode,
            'teratas' => ['fitrah' => $teratas('fitrah', 'beras_kg'), 'maal' => $teratas('mal', 'nilai_zakat_rp')],
            'status' => $status,
            'pivot' => self::pivot($f, $baris, $kolom),
        ];
    }

    /**
     * Tabel pivot DW 1: baris wilayah (kelompok wilayah atau provinsi) × kolom waktu (tingkat drill-down), atau ditukar.
     * Setiap sel memuat kg fitrah dan rupiah maal; tampilan memilih salah satunya.
     *
     * @return array{baris: list<string>, kolom: list<string>, sel: array<string, array<string, array{kg: float, rp: float}>>, sumbu_baris: string, sumbu_kolom: string}
     */
    public static function pivot(array $f, string $baris = 'kelompok', string $kolom = 'waktu'): array
    {
        $dw = DB::connection('dw');
        $jenis = self::jenis();
        $tingkat = self::tingkat($f);
        $wilayah = $baris === 'provinsi' || $kolom === 'provinsi' ? 'l.provinsi' : 'l.kelompok_wilayah';

        $hasil = self::sliceJenis(self::waktu($dw->table('fakta_penyaluran as f'), $f), $f, $jenis)
            ->join('dim_lokasi as l', 'l.lokasi_key', '=', 'f.lokasi_key')
            ->groupBy($wilayah, "w.$tingkat")
            ->selectRaw("$wilayah AS wilayah, w.$tingkat AS waktu,
                SUM(CASE WHEN f.jenis_zakat_key = ? THEN f.beras_kg ELSE 0 END) AS kg,
                SUM(CASE WHEN f.jenis_zakat_key = ? THEN f.nilai_zakat_rp ELSE 0 END) AS rp", [$jenis['fitrah'] ?? 0, $jenis['mal'] ?? 0])
            ->get();

        $daftarWilayah = $hasil->pluck('wilayah')->unique()->sort()->values()->all();
        $daftarWaktu = $hasil->pluck('waktu')->unique()->sort()->values()->map(fn ($w) => self::labelPeriode($tingkat, (int) $w, $f))->all();
        $sel = [];
        foreach ($hasil as $h) {
            $waktu = self::labelPeriode($tingkat, (int) $h->waktu, $f);
            [$b, $k] = $kolom === 'waktu' ? [$h->wilayah, $waktu] : [$waktu, $h->wilayah];
            $sel[$b][$k] = ['kg' => (float) $h->kg, 'rp' => (float) $h->rp];
        }
        $wilayahSumbu = $wilayah === 'l.provinsi' ? 'Provinsi' : 'Kelompok wilayah';
        $waktuSumbu = ucfirst($tingkat);

        return $kolom === 'waktu'
            ? ['baris' => $daftarWilayah, 'kolom' => $daftarWaktu, 'sel' => $sel, 'sumbu_baris' => $wilayahSumbu, 'sumbu_kolom' => $waktuSumbu]
            : ['baris' => $daftarWaktu, 'kolom' => $daftarWilayah, 'sel' => $sel, 'sumbu_baris' => $waktuSumbu, 'sumbu_kolom' => $wilayahSumbu];
    }

    /**
     * DW 2 Aliran: dari provinsi mana muzakki membayar dan ke provinsi mana zakatnya sampai.
     *
     * @return array<string, mixed>
     */
    public static function aliran(array $f): array
    {
        $dw = DB::connection('dw');
        $jenis = self::jenis();
        $dasar = fn () => self::sliceJenis(self::waktu($dw->table('fakta_aliran_zakat as f'), $f), $f, $jenis);

        $jumlah = (int) $dasar()->count();
        $lintas = (int) $dasar()->where('f.is_lintas_provinsi', true)->count();
        $arus = $dasar()->where('f.is_lintas_provinsi', true)
            ->join('dim_lokasi as asal', 'asal.lokasi_key', '=', 'f.lokasi_muzakki_key')
            ->join('dim_lokasi as tuju', 'tuju.lokasi_key', '=', 'f.lokasi_panti_key')
            ->groupBy('asal.provinsi', 'tuju.provinsi')
            ->selectRaw('asal.provinsi AS asal, tuju.provinsi AS tujuan, COUNT(*) AS transaksi,
                SUM(CASE WHEN f.jenis_zakat_key = ? THEN f.beras_kg ELSE 0 END) AS kg,
                SUM(CASE WHEN f.jenis_zakat_key = ? THEN f.nilai_zakat_rp ELSE 0 END) AS rp', [$jenis['fitrah'] ?? 0, $jenis['mal'] ?? 0])
            ->orderByDesc('transaksi')->limit(8)->get()->map(fn ($r) => (array) $r)->all();

        return ['transaksi' => $jumlah, 'lintas' => $lintas, 'arus' => $arus];
    }

    /**
     * DW 3 Pembayaran: kanal yang dipakai muzakki, berapa yang berhasil, dan kapan mereka membayar.
     *
     * @return array<string, mixed>
     */
    public static function pembayaran(array $f): array
    {
        $dw = DB::connection('dw');
        $jenis = self::jenis();
        $dasar = fn () => self::sliceJenis(self::waktu($dw->table('fakta_pembayaran as f'), $f), $f, $jenis)
            ->join('dim_metode_pembayaran as m', 'm.metode_key', '=', 'f.metode_key')
            ->join('dim_status_pembayaran as s', 's.status_key', '=', 'f.status_key')
            ->when($f['kanal'] ?? null, fn ($q, $kanal) => $q->where('m.kanal', $kanal));

        $kanal = $dasar()->groupBy('m.kanal', 'm.nama_kanal')
            ->selectRaw('m.kanal, m.nama_kanal AS nama, COUNT(*) AS pesanan, SUM(f.is_berhasil) AS berhasil,
                SUM(CASE WHEN f.is_berhasil = 1 THEN f.total_dibayar_rp ELSE 0 END) AS rp,
                AVG(f.menit_sampai_bayar) AS menit')
            ->orderByDesc('berhasil')->get()
            ->map(fn ($k) => ['kanal' => $k->kanal, 'nama' => $k->nama, 'pesanan' => (int) $k->pesanan, 'berhasil' => (int) $k->berhasil,
                'rp' => (float) $k->rp, 'menit' => $k->menit !== null ? (float) $k->menit : null])->all();

        $status = $dasar()->groupBy('s.kode', 's.nama')->selectRaw('s.kode, s.nama, COUNT(*) AS jumlah')
            ->orderByDesc('jumlah')->get()->map(fn ($s) => ['kode' => $s->kode, 'nama' => $s->nama, 'jumlah' => (int) $s->jumlah])->all();

        $penyedia = $dasar()->where('f.is_berhasil', true)->groupBy('m.penyedia', 'm.kanal')
            ->selectRaw('m.penyedia AS nama, m.kanal, COUNT(*) AS jumlah')->orderByDesc('jumlah')->get()
            ->map(fn ($p) => ['nama' => $p->nama, 'kanal' => $p->kanal, 'jumlah' => (int) $p->jumlah])->all();

        // Pangsa kanal (pembayaran berhasil) per periode drill-down: memperlihatkan pergeseran ke e-wallet.
        $tingkat = self::tingkat($f);
        $periode = [];
        foreach ($dasar()->where('f.is_berhasil', true)->groupBy("w.$tingkat", 'm.kanal')
            ->selectRaw("w.$tingkat AS nilai, m.kanal, COUNT(*) AS jumlah")->orderBy("w.$tingkat")->get() as $r) {
            $periode[(int) $r->nilai] ??= ['nilai' => (int) $r->nilai, 'label' => self::labelPeriode($tingkat, (int) $r->nilai, $f), 'kanal' => [], 'total' => 0];
            $periode[(int) $r->nilai]['kanal'][$r->kanal] = (int) $r->jumlah;
            $periode[(int) $r->nilai]['total'] += (int) $r->jumlah;
        }

        $jam = array_fill(0, 24, 0);
        foreach ($dasar()->where('f.is_berhasil', true)->groupBy('f.jam')->selectRaw('f.jam, COUNT(*) AS jumlah')->get() as $r) {
            $jam[(int) $r->jam] = (int) $r->jumlah;
        }

        return [
            'pesanan' => array_sum(array_column($kanal, 'pesanan')),
            'berhasil' => array_sum(array_column($kanal, 'berhasil')),
            'kanal' => $kanal, 'status' => $status, 'penyedia' => $penyedia,
            'tingkat' => $tingkat, 'periode' => array_values($periode), 'jam' => $jam,
        ];
    }

    /** Tahun yang punya data di DW, untuk remah waktu. @return list<int> */
    public static function daftarTahun(): array
    {
        return DB::connection('dw')->table('fakta_pembayaran as f')->join('dim_waktu as w', 'w.waktu_key', '=', 'f.waktu_key')
            ->distinct()->orderBy('w.tahun')->pluck('w.tahun')->map(fn ($t) => (int) $t)->all();
    }
}
