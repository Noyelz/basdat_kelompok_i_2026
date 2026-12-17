@php
    $b = $data['pembayaran'];
    $warna = ['qris' => '#325c1c', 'va_bank' => '#8fae6e', 'ewallet' => '#d9a520', 'belum' => '#d8d3c3'];
    $kanalGrafik = ['qris', 'va_bank', 'ewallet'];
    $namaKanal = ['qris' => 'QRIS', 'va_bank' => 'Virtual Account', 'ewallet' => 'E-wallet'];
    $maksTotal = max(array_merge([1], array_column($b['periode'], 'total')));
    $langkah = (int) max(1, ceil(count($b['periode']) / 14));
    $maksJam = max(1, max($b['jam']));
    $maksPenyedia = max(array_merge([1], array_column($b['penyedia'], 'jumlah')));
@endphp

<div class="baris kpi">
    <a class="kartu" href="{{ $ke(['rinci' => 'bayar_semua']) }}#rinci" title="Lihat riwayatnya">
        @include('analitik._ikon', ['n' => 'struk'])
        <small>Total transaksi zakat</small>
        <strong>{{ $angka($b['pesanan']) }}</strong>
        <span>{{ $angka($b['pesanan'] - $b['berhasil']) }} batal, kedaluwarsa, atau belum dibayar</span>
    </a>
    <a class="kartu" href="{{ $ke(['rinci' => 'bayar_berhasil']) }}#rinci" title="Lihat riwayatnya">
        @include('analitik._ikon', ['n' => 'centang', 'emas' => true])
        <small>Keberhasilan pembayaran</small>
        <strong>{{ $persen($b['berhasil'], $b['pesanan']) }}%</strong>
        <span>{{ $angka($b['berhasil']) }} dari {{ $angka($b['pesanan']) }} transaksi berhasil</span>
        <div class="meter"><i style="width:{{ $persen($b['berhasil'], $b['pesanan']) }}%"></i></div>
    </a>
    <a class="kartu" href="{{ $ke(['rinci' => 'bayar_terbesar']) }}#rinci" title="Lihat riwayatnya">
        @include('analitik._ikon', ['n' => 'uang'])
        <small>Total pembayaran</small>
        <strong>{{ str_replace([' miliar', ' triliun'], [' M', ' T'], $rupiah($b['rp'])) }}</strong>
        <span>sudah termasuk biaya admin dan ongkir</span>
    </a>
    <a class="kartu" href="{{ $ke(['rinci' => 'bayar_waktu']) }}#rinci" title="Lihat riwayatnya">
        @include('analitik._ikon', ['n' => 'waktu', 'emas' => true])
        <small>Rata-rata waktu pembayaran</small>
        <strong>{{ $b['menit'] !== null ? $angka($b['menit']).' menit' : '–' }}</strong>
        <span>dihitung sejak transaksi dibuat</span>
    </a>
</div>

@isset($data['rinci'])
    @include('analitik._bayar', ['rinci' => $q['rinci'], 'daftar' => $data['rinci']])
@endisset

<section class="kartu">
    <div class="kartu-kepala">
        <h2>Keberhasilan pembayaran per {{ strtolower(\App\Support\OlapDw::BUTIR[$f['per']]) }}</h2>
        <div class="kartu-kendali">
            <div class="legenda-kecil">@foreach ($kanalGrafik as $k)<span><i class="titik" style="background:{{ $warna[$k] }}"></i>{{ $namaKanal[$k] }}</span>@endforeach</div>
            @include('analitik._per')
        </div>
    </div>
    @if ($b['periode'])
        <div class="kolom">
            <div class="kolom-garis"><span><b>{{ $angka($maksTotal) }}</b></span><span><b>{{ $angka($maksTotal / 2) }}</b></span><span><b>0</b></span></div>
            @foreach ($b['periode'] as $i => $p)
                @php
                    $rinci = collect($kanalGrafik)->map(fn ($k) => $namaKanal[$k].' '.$persen($p['kanal'][$k] ?? 0, $p['total']).'%')->implode(', ');
                    // Klik batang: turun satu tingkat (kalau ada) sambil membuka riwayat periode itu.
                    $tujuan = $ke(($p['turun'] ?? ['tgl' => $p['tgl']]) + ['rinci' => 'bayar_berhasil']).'#rinci';
                @endphp
                <a href="{{ $tujuan }}" @class(['kol', 'tumpuk', 'tanpa-label' => $i % $langkah !== 0]) style="--h:{{ round($p['total'] / $maksTotal * 100, 2) }}%;--i:{{ $i }}" data-tip="{{ $p['label'] }}: {{ $angka($p['total']) }} ({{ $rinci }})">
                    <i>@foreach ($kanalGrafik as $k)<b style="height:{{ round(($p['kanal'][$k] ?? 0) / $p['total'] * 100, 2) }}%;background:{{ $warna[$k] }}"></b>@endforeach</i><em>{{ preg_replace('/ (\d{4})$/', "\n$1", $p['label']) }}</em>
                </a>
            @endforeach
        </div>
    @else
        <p class="kosong">Tidak ada pembayaran untuk filter ini.</p>
    @endif
</section>

<div class="baris lebar-sempit">
    <section class="kartu">
        <div class="kartu-kepala"><div><h2>Rata-rata waktu per metode pembayaran</h2><p>"Belum dipilih" = transaksi yang ditinggal sebelum memilih metode</p></div></div>
        <div class="tabel-wadah">
            <table class="tabel">
                <thead><tr><th>Metode</th><th class="ang">Transaksi</th><th class="ang">Berhasil</th><th class="ang">Tingkat berhasil</th><th class="ang">Nilai</th><th class="ang">Rata-rata waktu</th></tr></thead>
                <tbody>
                    @foreach ($b['kanal'] as $k)
                        <tr>
                            <td class="nw"><i class="titik" style="background:{{ $warna[$k['kanal']] ?? '#999' }}"></i><b>{{ $k['nama'] }}</b></td>
                            <td class="ang">{{ $angka($k['pesanan']) }}</td>
                            <td class="ang">{{ $angka($k['berhasil']) }}</td>
                            <td class="ang">{{ $persen($k['berhasil'], $k['pesanan']) }}%</td>
                            <td class="ang">{{ $k['rp'] > 0 ? $rupiah($k['rp']) : '–' }}</td>
                            <td class="ang">{{ $k['menit'] !== null ? $angka($k['menit']).' menit' : '–' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
    <section class="kartu">
        <div class="kartu-kepala"><div><h2>Frekuensi keberhasilan pembayaran</h2><p>Jumlah pembayaran berhasil per bank dan dompet digital</p></div></div>
        <div class="hbar nama-lebar">
            @foreach ($b['penyedia'] as $i => $p)
                <span class="nm" title="{{ $p['nama'] }}">{{ str_replace('Virtual Account', 'VA', $p['nama']) }}</span>
                <span class="jl"><i style="width:{{ round($p['jumlah'] / $maksPenyedia * 100, 1) }}%;--i:{{ $i }};background:{{ $warna[$p['kanal']] ?? '#325c1c' }}"></i></span>
                <span class="ang">{{ $angka($p['jumlah']) }}</span>
            @endforeach
        </div>
    </section>
</div>

<section class="kartu">
    @php($jamRamai = array_search(max($b['jam']), $b['jam'], true))
    <div class="kartu-kepala"><div><h2>Frekuensi waktu pembayaran</h2><p>Menurut jam transaksi dibuat (WIB)@if (max($b['jam']) > 0) · paling ramai pukul {{ sprintf('%02d.00', $jamRamai) }}@endif · klik batang untuk melihat orangnya</p></div></div>
    <div class="kolom" style="height:200px">
        <div class="kolom-garis"><span><b>{{ $angka($maksJam) }}</b></span><span><b>{{ $angka($maksJam / 2) }}</b></span><span><b>0</b></span></div>
        @foreach ($b['jam'] as $j => $jumlah)
            @php($tag = $jumlah > 0 ? 'a' : 'span')
            <{{ $tag }} @if ($jumlah > 0) href="{{ $ke(['rinci' => 'bayar_berhasil', 'jam' => $j]) }}#rinci" @endif @class(['kol', 'tanpa-label' => $j % 3 !== 0, 'emas' => $j === $jamRamai && $jumlah > 0]) style="--h:{{ round($jumlah / $maksJam * 100, 2) }}%;--i:{{ $j }}" data-tip="{{ sprintf('%02d.00', $j) }}: {{ $angka($jumlah) }} pembayaran"><i></i><em>{{ sprintf('%02d', $j) }}</em></{{ $tag }}>
        @endforeach
    </div>
</section>
