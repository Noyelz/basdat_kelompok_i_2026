@php
    use App\Http\Controllers\AnalitikController;
    use App\Support\OlapDw;
    use Carbon\CarbonImmutable;

    // Tautan dengan filter sekarang, diubah sebagian. null = hapus parameter itu.
    $ke = function (array $ubah = []) use ($q, $tab) {
        $param = array_merge($q, ['tab' => $tab], $ubah);
        if (($param['tab'] ?? null) === 'ringkasan') {
            unset($param['tab']);
        }

        return route('analitik.index', array_filter($param, fn ($v) => $v !== null && $v !== ''));
    };
    $angka = fn ($n, $d = 0) => number_format($n, $d, ',', '.');
    $persen = fn ($a, $b) => $b > 0 ? (int) round($a / $b * 100) : 0;
    $namaBulan = fn (int $b) => CarbonImmutable::create(2000, $b, 1)->locale('id')->translatedFormat('F');

    // Remah waktu: Semua › 2025 › Kuartal 1 › Maret. Klik remah = roll-up.
    $remah = [['label' => 'Semua tahun', 'url' => $ke(['tahun' => null, 'kuartal' => null, 'bulan' => null])]];
    if (! empty($q['tahun'])) {
        $remah[] = ['label' => (string) $q['tahun'], 'url' => $ke(['kuartal' => null, 'bulan' => null])];
    }
    if (! empty($q['kuartal'])) {
        $remah[] = ['label' => OlapDw::NAMA_KUARTAL[$q['kuartal']], 'url' => $ke(['bulan' => null])];
    }
    if (! empty($q['bulan'])) {
        $remah[] = ['label' => $namaBulan($q['bulan']), 'url' => null];
    }
    // Pilihan satu tingkat di bawahnya = drill-down.
    $turun = match (true) {
        ! empty($q['bulan']) => [],
        ! empty($q['kuartal']) => collect(range($q['kuartal'] * 3 - 2, $q['kuartal'] * 3))->map(fn ($b) => ['label' => $namaBulan($b), 'url' => $ke(['bulan' => $b])])->all(),
        ! empty($q['tahun']) => collect(range(1, 4))->map(fn ($k) => ['label' => OlapDw::NAMA_KUARTAL[$k], 'url' => $ke(['kuartal' => $k])])->all(),
        default => collect($data['tahun'] ?? [])->map(fn ($t) => ['label' => (string) $t, 'url' => $ke(['tahun' => $t])])->all(),
    };
    $periodeTeks = collect($remah)->skip(1)->pluck('label')->implode(' ') ?: 'Januari 2024 sampai sekarang';

    // Operasi OLAP yang sedang dipakai (alat bantu presentasi).
    $dimensiDipotong = array_filter([
        'waktu' => ! empty($q['tahun']) ? 'waktu = '.end($remah)['label'] : null,
        'jenis' => ['fitrah' => 'jenis = fitrah', 'mal' => 'jenis = maal'][$q['jenis'] ?? ''] ?? null,
        'kanal' => ! empty($q['kanal']) ? 'kanal = '.(['qris' => 'QRIS', 'va_bank' => 'Virtual Account', 'ewallet' => 'E-wallet'][$q['kanal']] ?? $q['kanal']) : null,
    ]);
    $operasi = [
        'Drill-down' => ! empty($q['tahun']) ? 'waktu sampai '.end($remah)['label'] : null,
        'Roll-up' => ! empty($q['tahun']) ? 'klik remah waktu untuk naik lagi' : null,
        'Slice' => count($dimensiDipotong) === 1 ? reset($dimensiDipotong) : null,
        'Dice' => count($dimensiDipotong) >= 2 ? implode(', ', $dimensiDipotong) : null,
        'Pivot' => $tab === 'penyaluran' && $kolom !== 'waktu' ? 'baris dan kolom ditukar' : null,
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ AnalitikController::TAB[$tab] }} · Analitik Zakat</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/analitik.css') }}">
    @if ($tab === 'pemerataan')
        @vite('resources/js/peta/main.js')
    @endif
</head>
<body class="hal-rinci hal-dash">
    <header class="atas">
        <strong>Portal Zakat · Analitik</strong>
        <a href="{{ route('home') }}">← Kembali ke dashboard</a>
    </header>
    <nav class="tab-dw" aria-label="Bagian analitik">
        <div>
            @foreach (AnalitikController::TAB as $kunci => $nama)
                <a href="{{ $ke(['tab' => $kunci, 'baris' => null, 'kolom' => null, 'kanal' => null]) }}" @if ($kunci === $tab) aria-current="page" @endif>{{ $nama }}</a>
            @endforeach
        </div>
    </nav>
    <main class="isi">
        @if (! $data)
            <h1>Analitik zakat</h1>
            <p class="redup">Data warehouse belum tersedia. Jalankan <code>php artisan migrate --database=dw --path=database/migrations/dw</code> lalu <code>php artisan app:etl-dw</code>.</p>
        @else
            <div class="kontrol">
                <div class="kontrol-baris">
                    <span class="kontrol-judul">Waktu</span>
                    <span class="remah-waktu">
                        @foreach ($remah as $r)
                            @if (! $loop->first)<span class="pisah">›</span>@endif
                            @if ($r['url'] && ! $loop->last)<a href="{{ $r['url'] }}">{{ $r['label'] }}</a>@else<b>{{ $r['label'] }}</b>@endif
                        @endforeach
                    </span>
                    @if ($turun)
                        <span class="turun">@foreach ($turun as $t)<a href="{{ $t['url'] }}">{{ $t['label'] }}</a>@endforeach</span>
                    @endif
                </div>
                <div class="kontrol-baris">
                    <span class="kontrol-judul">Jenis zakat</span>
                    <span class="pil">
                        <a href="{{ $ke(['jenis' => null]) }}" @if (empty($q['jenis'])) aria-current="true" @endif>Fitrah dan maal</a>
                        <a href="{{ $ke(['jenis' => 'fitrah']) }}" @if (($q['jenis'] ?? null) === 'fitrah') aria-current="true" @endif>Fitrah (beras)</a>
                        <a href="{{ $ke(['jenis' => 'mal']) }}" @if (($q['jenis'] ?? null) === 'mal') aria-current="true" @endif>Maal (rupiah)</a>
                    </span>
                    @if ($tab === 'pembayaran')
                        <span class="kontrol-judul">Kanal</span>
                        <span class="pil">
                            @foreach (['' => 'Semua', 'qris' => 'QRIS', 'va_bank' => 'Virtual Account', 'ewallet' => 'E-wallet'] as $kode => $nama)
                                <a href="{{ $ke(['kanal' => $kode ?: null]) }}" @if (($q['kanal'] ?? '') === $kode) aria-current="true" @endif>{{ $nama }}</a>
                            @endforeach
                        </span>
                    @endif
                </div>
                <p class="olap">
                    <span class="kontrol-judul">Operasi OLAP</span>
                    @foreach ($operasi as $nama => $ket)
                        <span @class(['aktif' => $ket]) title="{{ $ket ?? '' }}">{{ $nama }}@if ($ket)<small>: {{ $ket }}</small>@endif</span>
                    @endforeach
                </p>
            </div>

            @include('analitik.tab.'.$tab)

            <p class="redup sumber">Sumber: data warehouse zakat_dw @if ($data['etl']) (diperbarui {{ CarbonImmutable::parse($data['etl'], 'UTC')->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H.i') }} WIB) @endif. Fitrah dihitung dari beras (kg), maal dari rupiah; keduanya tidak dijumlahkan.</p>
        @endif
    </main>
    <div id="tip" hidden></div>
    <script>
        // Saklar Fitrah / Maal per bagian.
        document.querySelectorAll('[data-tampil]').forEach((bagian) => {
            bagian.querySelectorAll('[data-pilih]').forEach((tombol) => tombol.addEventListener('click', () => {
                bagian.dataset.tampil = tombol.dataset.pilih;
                bagian.querySelectorAll('[data-pilih]').forEach((t) => t.setAttribute('aria-pressed', String(t === tombol)));
            }));
        });
    </script>
</body>
</html>
