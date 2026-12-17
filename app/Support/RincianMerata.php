<?php

namespace App\Support;

use Illuminate\Pagination\LengthAwarePaginator;

/** Daftar kab/kota di balik empat kartu tab Pemerataan; hitungannya sama dengan OlapDw::pemerataan(). */
class RincianMerata
{
    public const JENIS = [
        'merata_fitrah' => 'Kab/kota dengan pemerataan beras fitrah minimal 50',
        'merata_maal' => 'Kab/kota dengan pemerataan zakat maal minimal 50',
        'belum_fitrah' => 'Kab/kota yang belum menerima beras fitrah',
        'belum_maal' => 'Kab/kota yang belum menerima zakat maal',
    ];

    /** @param  array<string, mixed>  $f  filter dari OlapDw::filter() */
    public static function ambil(array $f, string $rinci): LengthAwarePaginator
    {
        [$macam, $jenis] = explode('_', $rinci);
        $kab = collect(OlapDw::pemerataan($f)[$jenis]['daftar'] ?? []);
        $kab = match ($macam) {
            'merata' => $kab->where('indeks', '>=', 50),
            'belum' => $kab->where('indeks', 0),
            default => $kab,
        };
        $halaman = LengthAwarePaginator::resolveCurrentPage('hal');

        return (new LengthAwarePaginator($kab->forPage($halaman, 25)->values(), $kab->count(), 25, $halaman,
            ['path' => LengthAwarePaginator::resolveCurrentPath(), 'pageName' => 'hal']))->withQueryString();
    }
}
