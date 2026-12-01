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
    public const TAB = ['ringkasan' => 'Ringkasan', 'penyaluran' => 'Penyaluran', 'pemerataan' => 'Muzakki & pemerataan', 'pembayaran' => 'Pembayaran'];

    public function index(Request $request): View
    {
        $q = $request->validate([
            'tab' => ['nullable', 'in:'.implode(',', array_keys(self::TAB))],
            'periode' => ['nullable', 'regex:/^(12-bulan|tahun-\d{4}|ramadan-\d{4})$/'],
            'dari' => ['nullable', 'date_format:Y-m'],
            'sampai' => ['nullable', 'date_format:Y-m'],
            'per' => ['nullable', 'in:'.implode(',', array_keys(OlapDw::BUTIR))],
            'jenis' => ['nullable', 'in:fitrah,mal'],
            'pulau' => ['nullable', 'string', 'max:40'],
            'provinsi' => ['nullable', 'string', 'max:100'],
            'kanal' => ['nullable', 'in:qris,va_bank,ewallet'],
            'pivot' => ['nullable', 'in:wilayah-waktu,waktu-wilayah'],
            'wil' => ['nullable', 'in:pulau,provinsi,kab'],
        ]);
        $tab = $q['tab'] ?? 'ringkasan';
        if ($tab !== 'pembayaran') {
            unset($q['kanal']); // kanal hanya ada di fakta pembayaran
        }

        try {
            $f = OlapDw::filter($q);
            $data = match ($tab) {
                'ringkasan' => ['nasional' => AnalitikDw::nasional($f), 'penyaluran' => OlapDw::penyaluran($f), 'pembayaran' => OlapDw::pembayaran($f)],
                'penyaluran' => ['penyaluran' => OlapDw::penyaluran($f, $q['pivot'] ?? 'wilayah-waktu', $q['wil'] ?? null)],
                'pemerataan' => ['nasional' => AnalitikDw::nasional($f), 'aliran' => OlapDw::aliran($f)],
                'pembayaran' => ['pembayaran' => OlapDw::pembayaran($f)],
            };
            $pilihan = [
                'bulan' => OlapDw::daftarBulan(),
                'tahun' => OlapDw::daftarTahun(),
                'wilayah' => OlapDw::daftarWilayah($f['pulau'] ?? null),
            ];
            $etl = AnalitikDw::etlTerakhir();
        } catch (QueryException) {
            [$f, $data, $pilihan, $etl] = [[], null, null, null]; // zakat_dw belum dibuat atau belum diisi ETL
        }

        return view('analitik.index', compact('tab', 'q', 'f', 'data', 'pilihan', 'etl'));
    }
}
