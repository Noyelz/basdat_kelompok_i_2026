@php
    $n = $data['nasional'];
    $s = $data['penyaluran'];
    $b = $data['pembayaran'];
    $tampil = ($f['jenis'] ?? null) === 'mal' ? 'maal' : 'fitrah';
    // Batang harian tidak bisa turun lagi: dipencet membuka daftar penyetor hari itu.
    $seri = fn (string $kolom, string $rinci) => array_map(fn ($p) => ['label' => $p['label'], 'nilai' => $p[$kolom],
        'turun' => $p['turun'] ?? ($p[$kolom] > 0 ? ['rinci' => $rinci, 'tgl' => $p['tgl']] : null)], $s['periode']);
    $warnaKanal = ['qris' => '#325c1c', 'va_bank' => '#8fae6e', 'ewallet' => '#d9a520', 'belum' => '#d8d3c3'];
@endphp

<div class="baris kpi">
    <a class="kartu" href="{{ $ke(['rinci' => 'fitrah']) }}#rinci" title="Lihat rincian">
        @include('analitik._ikon', ['n' => 'beras'])
        <small>Total beras fitrah tersalurkan</small>
        <strong>{{ $n['fitrah']['kg'] > 0 ? $beras($n['fitrah']['kg_tersalur']) : '–' }}</strong>
        <span>dari {{ $beras($n['fitrah']['kg']) }} yang terkumpul · {{ $angka($n['fitrah']['transaksi']) }} transaksi</span>
        <div class="meter"><i style="width:{{ $persen($n['fitrah']['kg_tersalur'], $n['fitrah']['kg']) }}%"></i></div>
    </a>
    <a class="kartu" href="{{ $ke(['rinci' => 'maal']) }}#rinci" title="Lihat rincian">
        @include('analitik._ikon', ['n' => 'uang', 'emas' => true])
        <small>Total zakat maal tersalurkan</small>
        <strong>{{ $n['maal']['rp'] > 0 ? str_replace([' miliar', ' triliun'], [' M', ' T'], $rupiah($n['maal']['rp_tersalur'])) : '–' }}</strong>
        <span>dari {{ $rupiah($n['maal']['rp']) }} yang terkumpul · {{ $angka($n['maal']['transaksi']) }} transaksi</span>
        <div class="meter emas"><i style="width:{{ $persen($n['maal']['rp_tersalur'], $n['maal']['rp']) }}%"></i></div>
    </a>
    <a class="kartu" href="{{ $ke(['rinci' => 'daerah']) }}#rinci" title="Lihat rincian">
        @include('analitik._ikon', ['n' => 'peta'])
        <small>Total kab/kota penerima</small>
        <strong>{{ $angka($n['wilayah']['menerima']) }} <span>/ {{ $angka($n['wilayah']['total']) }}</span></strong>
        <span>{{ $angka($n['panti_menerima']) }} panti di {{ $n['provinsi_menerima'] }} provinsi</span>
        <div class="meter"><i style="width:{{ $persen($n['wilayah']['menerima'], $n['wilayah']['total']) }}%"></i></div>
    </a>
    <a class="kartu" href="{{ $ke(['rinci' => 'pesanan']) }}#rinci" title="Lihat rincian">
        @include('analitik._ikon', ['n' => 'centang', 'emas' => true])
        <small>Keberhasilan pembayaran</small>
        <strong>{{ $persen($b['berhasil'], $b['pesanan']) }}%</strong>
        <span>{{ $angka($b['berhasil']) }} dari {{ $angka($b['pesanan']) }} pesanan</span>
        <div class="meter"><i style="width:{{ $persen($b['berhasil'], $b['pesanan']) }}%"></i></div>
    </a>
</div>

<div class="baris lebar-sempit">
    <section class="kartu" data-tampil="{{ $tampil }}">
        <div class="kartu-kepala">
            <h2>Zakat masuk per {{ strtolower(\App\Support\OlapDw::BUTIR[$f['per']]) }}</h2>
            <div class="kartu-kendali">@include('analitik._saklar')@include('analitik._per')</div>
        </div>
        <div class="hanya-fitrah">@include('analitik._kolom', ['item' => $seri('kg', 'fitrah'), 'format' => $beras, 'emas' => false])</div>
        <div class="hanya-maal">@include('analitik._kolom', ['item' => $seri('rp', 'maal'), 'format' => $rupiah, 'emas' => true])</div>
    </section>
    <section class="kartu">
        <div class="kartu-kepala"><div><h2>Cakupan wilayah</h2><p>Kab/kota yang sudah menerima zakat</p></div></div>
        @include('analitik._lingkaran', ['cakupan' => $n['wilayah'], 'ukuran' => 140])
    </section>
</div>

@isset($data['rinci'])
    <div class="baris">@include('analitik._rinci', ['rinci' => $q['rinci'], 'daftar' => $data['rinci']])</div>
@endisset

<div class="baris dua">
    <section class="kartu" data-tampil="{{ $tampil }}">
        <div class="kartu-kepala">
            <div><h2>Panti yang paling banyak menerima</h2><p>5 teratas</p></div>
            <div class="kartu-kendali">@include('analitik._saklar')</div>
        </div>
        @foreach (['fitrah' => $beras, 'maal' => $rupiah] as $jenis => $format)
            @php($daftar = array_slice($s['teratas'][$jenis], 0, 5))
            @php($maks = max(array_merge([1], array_column($daftar, 'nilai'))))
            <div class="hbar hanya-{{ $jenis }}">
                @forelse ($daftar as $i => $r)
                    <span class="nm">{{ $r['nama'] }}<small>{{ $r['kab_kota'] }}, {{ $r['provinsi'] }}</small></span>
                    <span class="jl"><i @class(['emas' => $jenis === 'maal']) style="width:{{ round($r['nilai'] / $maks * 100, 1) }}%;--i:{{ $i }}"></i></span>
                    <span class="ang">{{ $format((float) $r['nilai']) }}</span>
                @empty
                    <p class="kosong">Belum ada panti yang menerima.</p>
                @endforelse
            </div>
        @endforeach
    </section>
    <section class="kartu">
        <div class="kartu-kepala"><div><h2>Metode pembayaran</h2><p>Persentase dari pembayaran yang berhasil</p></div></div>
        @php($kanal = array_values(array_filter($b['kanal'], fn ($k) => $k['berhasil'] > 0)))
        <div class="hbar">
            @forelse ($kanal as $i => $k)
                <span class="nm"><i class="titik" style="background:{{ $warnaKanal[$k['kanal']] ?? '#999' }}"></i>{{ $k['nama'] }}</span>
                <span class="jl"><i style="width:{{ $persen($k['berhasil'], $b['berhasil']) }}%;--i:{{ $i }};background:{{ $warnaKanal[$k['kanal']] ?? '#999' }}"></i></span>
                <span class="ang">{{ $persen($k['berhasil'], $b['berhasil']) }}%</span>
            @empty
                <p class="kosong">Belum ada pembayaran.</p>
            @endforelse
        </div>
    </section>
</div>
