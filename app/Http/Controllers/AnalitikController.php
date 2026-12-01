<?php

namespace App\Http\Controllers;

use App\Support\AnalitikDw;
use App\Support\OlapDw;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Dashboard OLAP /analitik: satu halaman bertab, semuanya membaca data warehouse zakat_dw.
 * Ringkasan · DW 1 Penyaluran · DW 2 Muzakki & Pemerataan (peta 3D) · DW 3 Pembayaran.
 */
class AnalitikController extends Controller
{
    public const TAB = ['ringkasan' => 'Ringkasan', 'penyaluran' => 'DW 1 · Penyaluran', 'pemerataan' => 'DW 2 · Muzakki & Pemerataan', 'pembayaran' => 'DW 3 · Pembayaran'];

    public function index(Request $request): View
    {
        $q = $request->validate([
            'tab' => ['nullable', 'in:'.implode(',', array_keys(self::TAB))],
            'tahun' => ['nullable', 'integer', 'between:2000,2100'],
            'kuartal' => ['nullable', 'integer', 'between:1,4'],
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'jenis' => ['nullable', 'in:fitrah,mal'],
            'kanal' => ['nullable', 'in:qris,va_bank,ewallet,belum'],
            'baris' => ['nullable', 'in:kelompok,provinsi,waktu'],
            'kolom' => ['nullable', 'in:kelompok,provinsi,waktu'],
        ]);
        $tab = $q['tab'] ?? 'ringkasan';

        // Drill-down waktu harus berurutan: kuartal butuh tahun, bulan butuh kuartal yang cocok.
        if (empty($q['tahun'])) {
            unset($q['kuartal'], $q['bulan']);
        }
        if (! empty($q['bulan'])) {
            $q['kuartal'] = intdiv($q['bulan'] - 1, 3) + 1;
        } elseif (empty($q['kuartal'])) {
            unset($q['bulan']);
        }
        if ($tab !== 'pembayaran') {
            unset($q['kanal']); // kanal hanya ada di fakta pembayaran
        }
        // Pivot: satu sumbu waktu, satu sumbu wilayah.
        $baris = $q['baris'] ?? 'kelompok';
        $kolom = $q['kolom'] ?? 'waktu';
        if (($baris === 'waktu') === ($kolom === 'waktu')) {
            [$baris, $kolom] = ['kelompok', 'waktu'];
        }

        try {
            $data = match ($tab) {
                'ringkasan' => ['nasional' => AnalitikDw::nasional($q), 'penyaluran' => OlapDw::penyaluran($q), 'pembayaran' => OlapDw::pembayaran($q)],
                'penyaluran' => ['penyaluran' => OlapDw::penyaluran($q, $baris, $kolom)],
                'pemerataan' => ['nasional' => AnalitikDw::nasional($q), 'aliran' => OlapDw::aliran($q)],
                'pembayaran' => ['pembayaran' => OlapDw::pembayaran($q)],
            };
            $data['tahun'] = OlapDw::daftarTahun();
            $data['etl'] = AnalitikDw::etlTerakhir();
        } catch (QueryException) {
            $data = null; // zakat_dw belum dibuat atau belum diisi ETL
        }

        return view('analitik.index', ['tab' => $tab, 'q' => $q, 'baris' => $baris, 'kolom' => $kolom, 'data' => $data]);
    }
}
