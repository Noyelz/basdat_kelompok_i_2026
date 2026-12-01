<?php

namespace App\Http\Controllers;

use App\Support\AnalitikDw;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Peta 3D persebaran zakat. Sementara membaca database website; nanti diganti data warehouse.
 */
class PetaZakatController extends Controller
{
    public function index(): View
    {
        $tahun = DB::table('transaksi_zakat')->whereNotNull('paid_at')->pluck('paid_at')
            ->map(fn ($waktu) => (int) CarbonImmutable::parse($waktu, 'UTC')->timezone('Asia/Jakarta')->year)
            ->push((int) now('Asia/Jakarta')->year)
            ->unique()->sortDesc()->values();

        try {
            $ringkasan = AnalitikDw::nasional();
        } catch (QueryException) {
            $ringkasan = null; // zakat_dw belum dibuat atau belum diisi ETL
        }

        return view('analitik.peta', compact('tahun', 'ringkasan'));
    }

    public function data(Request $request): JsonResponse
    {
        $filter = $request->validate([
            'tahun' => ['nullable', 'integer', 'between:2000,2100'],
            'kuartal' => ['nullable', 'integer', 'between:1,4'],
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'hari' => ['nullable', 'integer', 'between:1,31'],
            'jenis' => ['nullable', 'in:fitrah,mal'],
        ]);

        $panti = DB::table('yayasan')
            ->where('status_verif', 'verified')
            ->where('is_active', true)
            ->groupBy('provinsi', 'kota_kabupaten')
            ->selectRaw('provinsi, kota_kabupaten, COUNT(*) AS panti, SUM(jumlah_mustahik_layak) AS mustahik')
            ->get();

        $transaksi = DB::table('transaksi_zakat')
            ->join('yayasan', 'yayasan.id', '=', 'transaksi_zakat.yayasan_id')
            ->leftJoin('transaksi_fitrah', 'transaksi_fitrah.transaksi_id', '=', 'transaksi_zakat.id')
            ->where('transaksi_zakat.status_pembayaran', 'simulated_paid')
            ->when($filter['jenis'] ?? null, fn ($q, $jenis) => $q->where('transaksi_zakat.jenis_zakat', $jenis));
        if (! empty($filter['tahun'])) {
            [$dari, $sampai] = $this->rentang($filter);
            $transaksi->where('transaksi_zakat.paid_at', '>=', $dari)->where('transaksi_zakat.paid_at', '<', $sampai);
        }
        // Nilai zakat fitrah = nilai berasnya saja (tanpa biaya admin dan ongkos kirim).
        $nilai = "CASE WHEN transaksi_zakat.jenis_zakat = 'fitrah' THEN transaksi_zakat.total_nominal - transaksi_zakat.biaya_admin_snapshot - transaksi_zakat.ongkir_snapshot ELSE transaksi_zakat.total_nominal END";
        $selesai = "transaksi_zakat.status_penyaluran = 'selesai'";
        $masuk = $transaksi
            ->groupBy('yayasan.provinsi', 'yayasan.kota_kabupaten')
            ->selectRaw("yayasan.provinsi, yayasan.kota_kabupaten,
                SUM($nilai) AS uang,
                SUM(CASE WHEN $selesai THEN $nilai ELSE 0 END) AS uang_tersalur,
                SUM(COALESCE(transaksi_fitrah.total_beras_kg, 0)) AS beras,
                SUM(CASE WHEN $selesai THEN COALESCE(transaksi_fitrah.total_beras_kg, 0) ELSE 0 END) AS beras_tersalur,
                COUNT(*) AS transaksi")
            ->get()
            ->keyBy(fn ($b) => $b->provinsi.'|'.$b->kota_kabupaten);

        $kosong = ['panti' => 0, 'mustahik' => 0, 'uang' => 0.0, 'uang_tersalur' => 0.0, 'beras' => 0.0, 'beras_tersalur' => 0.0, 'transaksi' => 0];
        $kabkota = [];
        foreach ($panti as $b) {
            $kabkota[$b->provinsi][$b->kota_kabupaten] = [...$kosong, 'panti' => (int) $b->panti, 'mustahik' => (int) $b->mustahik];
        }
        // Zakat ke panti yang kini nonaktif tetap dihitung.
        foreach ($masuk as $b) {
            $baris = $kabkota[$b->provinsi][$b->kota_kabupaten] ?? $kosong;
            foreach (['uang', 'uang_tersalur', 'beras', 'beras_tersalur'] as $kolom) {
                $baris[$kolom] = round((float) $b->{$kolom}, 2);
            }
            $baris['transaksi'] = (int) $b->transaksi;
            $kabkota[$b->provinsi][$b->kota_kabupaten] = $baris;
        }

        $provinsi = [];
        foreach (require database_path('data/provinsi.php') as $info) {
            $nama = $info['provinsi'];
            $wilayah = collect($kabkota[$nama] ?? []);
            $jumlah = collect($kosong)->map(fn ($nol, $kolom) => $wilayah->sum($kolom))->all();
            $provinsi[$nama] = [
                ...$jumlah,
                'ibu_kota' => $info['ibu_kota'],
                'wilayah_berpanti' => $wilayah->where('panti', '>', 0)->count(),
                'wilayah_menerima' => $wilayah->filter(fn ($w) => $w['transaksi'] > 0)->count(),
            ];
            foreach ($wilayah as $namaWilayah => $w) {
                foreach (['uang', 'beras'] as $dasar) {
                    [$indeks, $kategori] = $this->pemerataan($w, $jumlah, $dasar);
                    $kabkota[$nama][$namaWilayah]['indeks_'.$dasar] = $indeks;
                    $kabkota[$nama][$namaWilayah]['kategori_'.$dasar] = $kategori;
                }
            }
        }

        return response()->json(['provinsi' => $provinsi, 'kabkota' => (object) $kabkota]);
    }

    /**
     * Indeks pemerataan: penerimaan per mustahik wilayah dibanding rata-rata provinsinya (maksimum 100).
     *
     * @return array{0: int, 1: string}
     */
    private function pemerataan(array $wilayah, array $provinsi, string $dasar): array
    {
        if ($wilayah[$dasar] <= 0) {
            return [0, $wilayah['panti'] > 0 ? 'belum' : 'tanpa_panti'];
        }
        $rata = $provinsi[$dasar] / max(1, $provinsi['mustahik']);
        $indeks = (int) min(100, max(1, round($wilayah[$dasar] / max(1, $wilayah['mustahik']) / $rata * 100)));
        $kategori = match (true) {
            $indeks >= 75 => 'sangat',
            $indeks >= 50 => 'cukup',
            $indeks >= 25 => 'kurang',
            default => 'sangat_kurang',
        };

        return [$indeks, $kategori];
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable} rentang [dari, sampai) dalam UTC
     */
    private function rentang(array $filter): array
    {
        $awal = CarbonImmutable::create((int) $filter['tahun'], 1, 1, 0, 0, 0, 'Asia/Jakarta');
        if (! empty($filter['bulan'])) {
            $awal = $awal->month((int) $filter['bulan']);
            if (! empty($filter['hari'])) {
                $awal = $awal->day(min((int) $filter['hari'], $awal->daysInMonth));
                $akhir = $awal->addDay();
            } else {
                $akhir = $awal->addMonth();
            }
        } elseif (! empty($filter['kuartal'])) {
            $awal = $awal->month(((int) $filter['kuartal'] - 1) * 3 + 1);
            $akhir = $awal->addMonths(3);
        } else {
            $akhir = $awal->addYear();
        }

        return [$awal->utc(), $akhir->utc()];
    }
}
