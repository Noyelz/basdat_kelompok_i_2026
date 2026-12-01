@php
    use App\Support\AnalitikDw;

    $n = $data['nasional'];
    $s = $data['penyaluran'];
    $b = $data['pembayaran'];

    // Kanal yang paling banyak dipakai di periode pertama dan terakhir (tren DW 3).
    $pangsa = fn (array $p, string $kanal) => $p['total'] > 0 ? (int) round(($p['kanal'][$kanal] ?? 0) / $p['total'] * 100) : 0;
    $awal = $b['periode'][0] ?? null;
    $akhir = count($b['periode']) > 1 ? end($b['periode']) : null;
    $gagal = $b['pesanan'] - $b['berhasil'];
    $lamaFitrah = $s['fitrah']['lama'];
@endphp

<section class="ringkas">
    <div>
        <h1>Indonesia</h1>
        <p class="sub">{{ $periodeTeks }} · {{ $n['provinsi_menerima'] }} provinsi, {{ $angka($n['panti_menerima']) }} panti menerima</p>
        @include('analitik._lingkaran', ['cakupan' => $n['wilayah'], 'ukuran' => 150])
    </div>
    @if (($q['jenis'] ?? null) !== 'mal')
        <div class="angka">
            <small>Zakat fitrah tersalur</small>
            <strong>{{ AnalitikDw::beras($n['fitrah']['kg_tersalur']) }} beras</strong>
            <span>dari {{ AnalitikDw::beras($n['fitrah']['kg']) }} yang dibayarkan · {{ $angka($n['fitrah']['transaksi']) }} transaksi</span>
        </div>
    @endif
    @if (($q['jenis'] ?? null) !== 'fitrah')
        <div class="angka maal">
            <small>Zakat maal tersalur</small>
            <strong>{{ AnalitikDw::rupiah($n['maal']['rp_tersalur']) }}</strong>
            <span>dari {{ AnalitikDw::rupiah($n['maal']['rp']) }} yang dibayarkan · {{ $angka($n['maal']['transaksi']) }} transaksi</span>
        </div>
    @endif
</section>

<ol class="temuan">
    <li>
        <b>{{ ($q['jenis'] ?? null) === 'mal' ? $persen($s['maal']['rp_tersalur'], $s['maal']['rp']) : $persen($s['fitrah']['kg_tersalur'], $s['fitrah']['kg']) }}%</b>
        <p>
            @if ($s['fitrah']['kg'] > 0)
                {{ $persen($s['fitrah']['kg_tersalur'], $s['fitrah']['kg']) }}% beras fitrah sudah sampai di panti{{ $lamaFitrah !== null ? ', rata-rata '.$angka($lamaFitrah, 1).' hari setelah dibayar' : '' }}.
            @endif
            @if ($s['maal']['rp'] > 0)
                Zakat maal {{ $persen($s['maal']['rp_tersalur'], $s['maal']['rp']) }}% sudah diserahkan ke panti.
            @endif
            <a href="{{ $ke(['tab' => 'penyaluran']) }}">Lihat DW 1 Penyaluran →</a>
        </p>
    </li>
    <li>
        <b>{{ $persen($n['wilayah']['menerima'], $n['wilayah']['total']) }}%</b>
        <p>
            {{ $angka($n['wilayah']['menerima']) }} dari {{ $angka($n['wilayah']['total']) }} kabupaten/kota sudah menerima zakat.
            {{ $angka($n['wilayah']['belum']) }} kabupaten/kota punya panti mitra tetapi belum menerima, dan {{ $angka($n['wilayah']['tanpa_panti']) }} belum punya panti mitra sama sekali.
            <a href="{{ $ke(['tab' => 'pemerataan']) }}">Lihat peta di DW 2 →</a>
        </p>
    </li>
    <li>
        <b>{{ $persen($gagal, $b['pesanan']) }}%</b>
        <p>
            {{ $angka($gagal) }} dari {{ $angka($b['pesanan']) }} pesanan tidak dibayar (batal, kedaluwarsa, atau masih menunggu).
            @if ($awal && $akhir)
                Pemakaian e-wallet bergeser dari {{ $pangsa($awal, 'ewallet') }}% pembayaran pada {{ $awal['label'] }} menjadi {{ $pangsa($akhir, 'ewallet') }}% pada {{ $akhir['label'] }}.
            @endif
            <a href="{{ $ke(['tab' => 'pembayaran']) }}">Lihat DW 3 Pembayaran →</a>
        </p>
    </li>
</ol>
