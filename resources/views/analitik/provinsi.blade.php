@php
    use App\Support\AnalitikDw;
    use App\Support\EtlDw;
    use Carbon\CarbonImmutable;

    $bulanPendek = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $angka = fn ($n, $d = 0) => number_format($n, $d, ',', '.');
    $kgPendek = fn ($kg) => $kg >= 1000 ? $angka($kg / 1000, 1).' ton' : $angka($kg, $kg == floor($kg) ? 0 : 1).' kg';

    // Urutan batang per jenis zakat: terbanyak di atas, yang nol di bawah.
    $urut = function (string $kolom) use ($p) {
        $kab = $p['kab'];
        usort($kab, fn ($a, $b) => [$b[$kolom], $a['status'] === 'tanpa_panti', $a['nama']] <=> [$a[$kolom], $b['status'] === 'tanpa_panti', $b['nama']]);
        return $kab;
    };
    $batang = ['fitrah' => $urut('fitrah_kg'), 'maal' => $urut('maal_rp')];
    $menerimaJenis = fn ($kolom) => count(array_filter($p['kab'], fn ($k) => $k[$kolom] > 0));

    // Diagram garis per bulan.
    $W = 920; $H = 250; $kiri = 78; $kanan = 12; $atas = 14; $bawah = 30;
    $n = count($p['bulanan']);
    $x = fn (float $i) => $kiri + ($W - $kiri - $kanan) * $i / max(1, $n);
    $ramadan = [];
    foreach (EtlDw::IDULFITRI as $tahun => $idul) {
        $akhirR = CarbonImmutable::parse($idul);
        $awalR = $akhirR->subDays(30);
        $posisi = fn (CarbonImmutable $t) => ($t->year - 2024) * 12 + $t->month - 1 + ($t->day - 1) / $t->daysInMonth;
        if ($posisi($awalR) < $n) {
            $ramadan[] = [$x($posisi($awalR)), $x(min($n, $posisi($akhirR)))];
        }
    }
    $seri = [];
    foreach (['fitrah' => 'kg', 'maal' => 'rp'] as $jenis => $kolom) {
        $nilai = array_column($p['bulanan'], $kolom);
        $maks = max(1, ...$nilai);
        $y = fn ($v) => $atas + ($H - $atas - $bawah) * (1 - $v / $maks);
        $titik = [];
        foreach ($nilai as $i => $v) {
            $titik[] = [$x($i + 0.5), $y($v), $v, $p['bulanan'][$i]];
        }
        $puncak = array_keys($nilai, max($nilai))[0];
        $seri[$jenis] = ['titik' => $titik, 'maks' => $maks, 'y' => $y, 'puncak' => $p['bulanan'][$puncak], 'kosong' => max($nilai) <= 0];
    }
    $fmt = ['fitrah' => $kgPendek, 'maal' => fn ($v) => AnalitikDw::rupiah($v)];
    $namaBulan = fn ($b) => ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'][$b['bulan']].' '.$b['tahun'];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $p['nama'] }} · Analitik Zakat</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/analitik.css') }}">
    <style>
        body { background:#f9f8f0; color:#263b20; margin:0; }
        .atas { background:#325c1c; color:#fff; padding:12px 20px; display:flex; justify-content:space-between; align-items:center; gap:12px; }
        .atas a { color:#ffc933; font-weight:700; text-decoration:none; }
        .isi { max-width:1200px; margin:0 auto; padding:16px 20px 40px; }
        h1 { font-family:Georgia,serif; color:#325c1c; margin:0; font-size:32px; }
        #panggung { height:min(52vh,460px); min-height:320px; border-radius:14px; background:linear-gradient(#dfeef5,#eef6f0); overflow:hidden; }
        #panggung canvas { width:100%; height:100%; display:block; touch-action:none; }
        #remah { display:none; }
        #legenda { display:flex; flex-wrap:wrap; gap:6px 16px; font-size:12px; margin-top:8px; align-items:center; }
        #legenda span { display:flex; align-items:center; gap:5px; }
        #legenda i { width:13px; height:13px; border-radius:3px; display:inline-block; }
        #legenda i.arsir { background-image:repeating-linear-gradient(45deg,transparent 0 3px,#8f8a78 3px 5px); }
        #tip { position:fixed; z-index:20; pointer-events:none; background:#263b20; color:#fff; border-radius:10px; padding:8px 10px; font-size:12px; max-width:250px; line-height:1.5; }
        .redup { color:#5b6b52; font-size:12px; }
    </style>
    @vite('resources/js/peta/main.js')
</head>
<body>
    <header class="atas">
        <strong>Portal Zakat · Analitik</strong>
        <a href="{{ route('home') }}">← Kembali ke dashboard</a>
    </header>
    <main class="isi">
        <p class="remah-atas"><a href="{{ route('analitik.peta') }}">Indonesia</a> › {{ $p['nama'] }}</p>

        {{-- Peta 3D provinsi: kab/kota diwarnai sudah / belum terjamah. --}}
        <div id="peta-zakat" data-url="{{ route('analitik.peta.data') }}" data-geo="{{ asset('geo') }}" data-peta="{{ route('analitik.peta') }}"
             data-provinsi="{{ $p['nama'] }}" data-status='@json(collect($p['kab'])->pluck('status', 'nama'))'>
            <div id="remah"></div>
            <div id="panggung" role="img" aria-label="Peta {{ $p['nama'] }}: kabupaten/kota yang sudah dan belum menerima zakat"></div>
            <div id="legenda"></div>
        </div>

        <section class="ringkas">
            <div>
                <h1>{{ $p['nama'] }}</h1>
                <p class="sub">{{ $p['kelompok'] }} · gudang beras di {{ $p['ibu_kota'] }} · {{ $angka($p['panti_total']) }} panti mitra</p>
                @include('analitik._lingkaran', ['cakupan' => $p['cakupan'], 'ukuran' => 140])
            </div>
            <div class="angka">
                <small>Zakat fitrah tersalur</small>
                <strong>{{ AnalitikDw::beras($p['fitrah']['kg_tersalur']) }} beras</strong>
                <span>dari {{ AnalitikDw::beras($p['fitrah']['kg']) }} yang dibayarkan · {{ $angka($p['fitrah']['transaksi']) }} transaksi</span>
            </div>
            <div class="angka maal">
                <small>Zakat maal tersalur</small>
                <strong>{{ AnalitikDw::rupiah($p['maal']['rp_tersalur']) }}</strong>
                <span>dari {{ AnalitikDw::rupiah($p['maal']['rp']) }} yang dibayarkan · {{ $angka($p['maal']['transaksi']) }} transaksi</span>
            </div>
        </section>

        {{-- Diagram batang kab/kota --}}
        <section class="bagian" data-tampil="fitrah">
            <div class="bagian-kepala">
                <div>
                    @foreach (['fitrah' => 'fitrah_kg', 'maal' => 'maal_rp'] as $jenis => $kolom)
                        @php $teratas = $batang[$jenis][0]; @endphp
                        <div class="hanya-{{ $jenis }}">
                            <h2>@if ($teratas[$kolom] > 0){{ $teratas['nama'] }} menerima {{ $jenis === 'fitrah' ? 'beras fitrah' : 'zakat maal' }} terbanyak @else Belum ada zakat {{ $jenis }} di provinsi ini @endif</h2>
                            <p class="sub">{{ $menerimaJenis($kolom) }} dari {{ count($p['kab']) }} kabupaten/kota sudah menerima {{ $jenis === 'fitrah' ? 'beras' : 'zakat maal' }}.</p>
                        </div>
                    @endforeach
                </div>
                <div class="saklar" role="group" aria-label="Jenis zakat">
                    <button type="button" data-pilih="fitrah" aria-pressed="true">Fitrah (kg beras)</button>
                    <button type="button" data-pilih="maal" aria-pressed="false">Maal (Rp)</button>
                </div>
            </div>
            @foreach (['fitrah' => 'fitrah_kg', 'maal' => 'maal_rp'] as $jenis => $kolom)
                @php $maks = max(1, $batang[$jenis][0][$kolom]); @endphp
                <div class="batang hanya-{{ $jenis }}">
                    @foreach ($batang[$jenis] as $k)
                        <div class="nama" title="{{ $k['nama'] }}">{{ $k['nama'] }}@if ($k['ibu_kota'])<b>ibu kota</b>@endif</div>
                        <div class="jalur">
                            @if ($k[$kolom] > 0)
                                <div class="batang-isi {{ $jenis }}" style="width:{{ round($k[$kolom] / $maks * 82, 2) }}%"></div>
                                <span class="nilai">{{ $fmt[$jenis]($k[$kolom]) }}</span>
                            @else
                                <span class="kosong">{{ $k['status'] === 'tanpa_panti' ? 'belum ada panti mitra' : ($jenis === 'fitrah' ? 'punya panti, belum menerima beras' : 'punya panti, belum menerima maal') }}</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endforeach
        </section>

        {{-- Diagram garis per bulan --}}
        <section class="bagian garis" data-tampil="fitrah">
            <div class="bagian-kepala">
                <div>
                    <h2 class="hanya-fitrah">@if ($seri['fitrah']['kosong']) Belum ada zakat fitrah @else Beras fitrah memuncak setiap Ramadan @endif</h2>
                    <h2 class="hanya-maal">@if ($seri['maal']['kosong']) Belum ada zakat maal @else Zakat maal tertinggi pada {{ $namaBulan($seri['maal']['puncak']) }} @endif</h2>
                    <p class="sub">Zakat yang dibayarkan per bulan, Januari 2024 sampai sekarang.</p>
                </div>
                <div class="saklar" role="group" aria-label="Jenis zakat">
                    <button type="button" data-pilih="fitrah" aria-pressed="true">Fitrah (kg beras)</button>
                    <button type="button" data-pilih="maal" aria-pressed="false">Maal (Rp)</button>
                </div>
            </div>
            <svg viewBox="0 0 {{ $W }} {{ $H }}" role="img" aria-label="Zakat per bulan">
                @foreach ($ramadan as [$x1, $x2])
                    <rect class="ramadan" x="{{ round($x1, 1) }}" y="{{ $atas }}" width="{{ round($x2 - $x1, 1) }}" height="{{ $H - $atas - $bawah }}"/>
                @endforeach
                @foreach ($p['bulanan'] as $i => $b)
                    @if ($b['bulan'] === 1 || $b['bulan'] === 7)
                        <text class="sumbu" x="{{ round($x($i), 1) }}" y="{{ $H - 10 }}">{{ $bulanPendek[$b['bulan']] }}{{ $b['bulan'] === 1 ? ' '.$b['tahun'] : '' }}</text>
                        <line x1="{{ round($x($i), 1) }}" x2="{{ round($x($i), 1) }}" y1="{{ $H - $bawah }}" y2="{{ $H - $bawah + 4 }}" stroke="#9aa88d"/>
                    @endif
                @endforeach
                <line x1="{{ $kiri }}" x2="{{ $W - $kanan }}" y1="{{ $H - $bawah }}" y2="{{ $H - $bawah }}" stroke="#9aa88d"/>
                @foreach ($seri as $jenis => $s)
                    <g class="hanya-{{ $jenis }}">
                        @foreach ([0.5, 1] as $bagi)
                            @php $yy = round(($s['y'])($s['maks'] * $bagi), 1); @endphp
                            <line x1="{{ $kiri }}" x2="{{ $W - $kanan }}" y1="{{ $yy }}" y2="{{ $yy }}" stroke="#e4ecdb"/>
                            <text class="sumbu" x="{{ $kiri - 8 }}" y="{{ $yy + 4 }}" text-anchor="end">{{ $fmt[$jenis]($s['maks'] * $bagi) }}</text>
                        @endforeach
                        <polyline fill="none" stroke="{{ $jenis === 'fitrah' ? '#325c1c' : '#c8921a' }}" stroke-width="2.2" stroke-linejoin="round"
                                  points="{{ collect($s['titik'])->map(fn ($t) => round($t[0], 1).','.round($t[1], 1))->implode(' ') }}"/>
                        @foreach ($s['titik'] as [$tx, $ty, $v, $b])
                            <circle cx="{{ round($tx, 1) }}" cy="{{ round($ty, 1) }}" r="{{ $v > 0 ? 3 : 1.5 }}" fill="{{ $jenis === 'fitrah' ? '#325c1c' : '#c8921a' }}"><title>{{ $namaBulan($b) }}: {{ $fmt[$jenis]($v) }}</title></circle>
                        @endforeach
                    </g>
                @endforeach
            </svg>
            <p class="ket"><i></i>Ramadan</p>
        </section>

        {{-- Per tahun --}}
        <section class="bagian">
            <div class="bagian-kepala">
                <div>
                    <h2>Per tahun</h2>
                    <p class="sub">Tahun 2026 dihitung sampai hari ini.</p>
                </div>
            </div>
            <table class="tahunan">
                <thead><tr><th>Tahun</th><th class="ang">Beras fitrah</th><th class="ang">Zakat maal</th><th class="ang">Panti menerima</th><th class="ang">Kab/kota terjamah</th></tr></thead>
                <tbody>
                    @forelse ($p['tahunan'] as $t)
                        <tr>
                            <td><b>{{ $t['tahun'] }}</b></td>
                            <td class="ang">{{ $kgPendek($t['kg']) }}</td>
                            <td class="ang">{{ AnalitikDw::rupiah($t['rp']) }}</td>
                            <td class="ang">{{ $angka($t['panti']) }} dari {{ $angka($p['panti_total']) }}</td>
                            <td class="ang">{{ $angka($t['kab']) }} dari {{ count($p['kab']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="redup">Belum ada zakat yang dibayarkan ke provinsi ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
        <p class="redup">Sumber: data warehouse zakat_dw @if ($p['etl']) (diperbarui {{ CarbonImmutable::parse($p['etl'], 'UTC')->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H.i') }} WIB) @endif. Batas wilayah © Badan Informasi Geospasial.</p>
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
