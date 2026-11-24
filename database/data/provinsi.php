<?php

/**
 * Data referensi 38 provinsi: gudang di ibu kota, hari batas checkout fitrah,
 * zona HET beras (Kepbadan Bapanas 299/2025), dan kelompok pulau.
 * Nama provinsi dan ibu kota harus persis sama dengan daftar di form registrasi.
 * Dipakai OperationalSeeder, data demo, dan dimensi lokasi data warehouse.
 */
$baris = [
    // provinsi, ibu_kota, kode_gudang, hari_batas_fitrah, zona_het, kelompok
    ['Aceh', 'Banda Aceh', 'GDG-ACEH', 10, 2, 'Sumatera'],
    ['Sumatera Utara', 'Kota Medan', 'GDG-SUMUT', 10, 2, 'Sumatera'],
    ['Sumatera Barat', 'Kota Padang', 'GDG-SUMBAR', 10, 2, 'Sumatera'],
    ['Riau', 'Kota Pekanbaru', 'GDG-RIAU', 10, 2, 'Sumatera'],
    ['Kepulauan Riau', 'Kota Tanjungpinang', 'GDG-KEPRI', 10, 2, 'Sumatera'],
    ['Jambi', 'Kota Jambi', 'GDG-JAMBI', 10, 2, 'Sumatera'],
    ['Sumatera Selatan', 'Kota Palembang', 'GDG-SUMSEL', 10, 1, 'Sumatera'],
    ['Kepulauan Bangka Belitung', 'Kota Pangkalpinang', 'GDG-BABEL', 10, 2, 'Sumatera'],
    ['Bengkulu', 'Kota Bengkulu', 'GDG-BENGKULU', 10, 2, 'Sumatera'],
    ['Lampung', 'Kota Bandar Lampung', 'GDG-LAMPUNG', 10, 1, 'Sumatera'],
    ['DKI Jakarta', 'Kota Jakarta Pusat', 'GDG-DKI', 10, 1, 'Jawa'],
    ['Jawa Barat', 'Kota Bandung', 'GDG-JABAR', 10, 1, 'Jawa'],
    ['Banten', 'Kota Serang', 'GDG-BANTEN', 10, 1, 'Jawa'],
    ['Jawa Tengah', 'Kota Semarang', 'GDG-JATENG', 7, 1, 'Jawa'],
    ['DI Yogyakarta', 'Kota Yogyakarta', 'GDG-DIY', 7, 1, 'Jawa'],
    ['Jawa Timur', 'Kota Surabaya', 'SBY-PUSAT', 5, 1, 'Jawa'],
    ['Bali', 'Kota Denpasar', 'GDG-BALI', 10, 1, 'Bali & Nusa Tenggara'],
    ['Nusa Tenggara Barat', 'Kota Mataram', 'GDG-NTB', 10, 1, 'Bali & Nusa Tenggara'],
    ['Nusa Tenggara Timur', 'Kota Kupang', 'GDG-NTT', 14, 2, 'Bali & Nusa Tenggara'],
    ['Kalimantan Barat', 'Kota Pontianak', 'GDG-KALBAR', 10, 2, 'Kalimantan'],
    ['Kalimantan Tengah', 'Kota Palangka Raya', 'GDG-KALTENG', 10, 2, 'Kalimantan'],
    ['Kalimantan Selatan', 'Kota Banjarbaru', 'GDG-KALSEL', 10, 2, 'Kalimantan'],
    ['Kalimantan Timur', 'Kota Samarinda', 'GDG-KALTIM', 10, 2, 'Kalimantan'],
    ['Kalimantan Utara', 'Kab. Bulungan', 'GDG-KALTARA', 10, 2, 'Kalimantan'],
    ['Sulawesi Utara', 'Kota Manado', 'GDG-SULUT', 10, 1, 'Sulawesi'],
    ['Gorontalo', 'Kota Gorontalo', 'GDG-GORONTALO', 10, 1, 'Sulawesi'],
    ['Sulawesi Tengah', 'Kota Palu', 'GDG-SULTENG', 10, 1, 'Sulawesi'],
    ['Sulawesi Barat', 'Kab. Mamuju', 'GDG-SULBAR', 10, 1, 'Sulawesi'],
    ['Sulawesi Selatan', 'Kota Makassar', 'GDG-SULSEL', 10, 1, 'Sulawesi'],
    ['Sulawesi Tenggara', 'Kota Kendari', 'GDG-SULTRA', 10, 1, 'Sulawesi'],
    ['Maluku', 'Kota Ambon', 'GDG-MALUKU', 14, 3, 'Maluku'],
    ['Maluku Utara', 'Kota Tidore Kepulauan', 'GDG-MALUT', 14, 3, 'Maluku'],
    ['Papua', 'Kota Jayapura', 'GDG-PAPUA', 14, 3, 'Papua'],
    ['Papua Barat', 'Kab. Manokwari', 'GDG-PABAR', 14, 3, 'Papua'],
    ['Papua Selatan', 'Kab. Merauke', 'GDG-PASEL', 14, 3, 'Papua'],
    ['Papua Tengah', 'Kab. Nabire', 'GDG-PATENG', 14, 3, 'Papua'],
    ['Papua Pegunungan', 'Kab. Jayawijaya', 'GDG-PAPEG', 14, 3, 'Papua'],
    ['Papua Barat Daya', 'Kota Sorong', 'GDG-PBD', 14, 3, 'Papua'],
];

return array_map(fn (array $b): array => [
    'provinsi' => $b[0],
    'ibu_kota' => $b[1],
    'kode_gudang' => $b[2],
    'hari_batas_fitrah' => $b[3],
    'zona_het' => $b[4],
    'kelompok' => $b[5],
], $baris);
