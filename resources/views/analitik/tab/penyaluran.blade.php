@php
    $s = $data['penyaluran'];
    $p = $s['pivot'];
    $tampil = ($f['jenis'] ?? null) === 'mal' ? 'maal' : 'fitrah';
    $seri = fn (string $kolom) => array_map(fn ($r) => ['label' => $r['label'], 'turun' => $r['turun'], 'nilai' => $r[$kolom]], $s['periode']);
    $statusNama = ['selesai' => 'Sudah diserahkan', 'menunggu_bukti' => 'Menunggu bukti serah terima', 'menunggu_alokasi' => 'Menunggu dialokasikan', 'dalam_perjalanan' => 'Dalam perjalanan'];
    $menunggu = array_sum($s['status']) - ($s['status']['selesai'] ?? 0);
    $maksSel = ['kg' => 1, 'rp' => 1];
    foreach ($p['sel'] as $baris) {
        foreach ($baris as $sel) {
            $maksSel['kg'] = max($maksSel['kg'], $sel['kg']);
            $maksSel['rp'] = max($maksSel['rp'], $sel['rp']);
        }
    }
    $panas = fn (float $v, string $k) => $v > 0 ? round(0.06 + $v / $maksSel[$k] * 0.34, 3) : 0;
@endphp

<div class="baris kpi">
    <div class="kartu">
        <small>Beras fitrah sampai di panti</small>
        <strong>{{ $s['fitrah']['kg'] > 0 ? $persen($s['fitrah']['kg_tersalur'], $s['fitrah']['kg']).'%' : '–' }}</strong>
        <span>{{ $beras($s['fitrah']['kg_tersalur']) }} dari {{ $beras($s['fitrah']['kg']) }}</span>
        <div class="meter"><i style="width:{{ $persen($s['fitrah']['kg_tersalur'], $s['fitrah']['kg']) }}%"></i></div>
    </div>
    <div class="kartu">
        <small>Zakat maal sampai di panti</small>
        <strong>{{ $s['maal']['rp'] > 0 ? $persen($s['maal']['rp_tersalur'], $s['maal']['rp']).'%' : '–' }}</strong>
        <span>{{ $rupiah($s['maal']['rp_tersalur']) }} dari {{ $rupiah($s['maal']['rp']) }}</span>
        <div class="meter emas"><i style="width:{{ $persen($s['maal']['rp_tersalur'], $s['maal']['rp']) }}%"></i></div>
    </div>
    <div class="kartu">
        <small>Rata-rata lama penyaluran</small>
        @php($lama = collect([$s['fitrah']['lama'], $s['maal']['lama']])->filter(fn ($v) => $v !== null))
        <strong>{{ $lama->isNotEmpty() ? $angka($lama->avg(), 1).' hari' : '–' }}</strong>
        <span>dari dibayar sampai diserahkan ke panti</span>
    </div>
    <div class="kartu">
        <small>Belum sampai di panti</small>
        <strong>{{ $angka($menunggu) }}</strong>
        <span>transaksi masih diproses</span>
    </div>
</div>

<section class="kartu" data-tampil="{{ $tampil }}">
    <div class="kartu-kepala">
        <div><h2>Zakat dibayar per {{ strtolower(\App\Support\OlapDw::BUTIR[$f['per']]) }}</h2><p>Klik kolom untuk melihat rinciannya</p></div>
        <div class="kartu-kendali">@include('analitik._saklar')@include('analitik._per')</div>
    </div>
    <div class="hanya-fitrah">@include('analitik._kolom', ['item' => $seri('kg'), 'format' => $beras, 'emas' => false])</div>
    <div class="hanya-maal">@include('analitik._kolom', ['item' => $seri('rp'), 'format' => $rupiah, 'emas' => true])</div>
</section>

<div class="baris lebar-sempit">
    <section class="kartu" data-tampil="{{ $tampil }}">
        <div class="kartu-kepala">
            <div><h2>Panti penerima terbesar</h2><p>Delapan panti teratas pada filter ini</p></div>
            <div class="kartu-kendali">@include('analitik._saklar')</div>
        </div>
        @foreach (['fitrah' => $beras, 'maal' => $rupiah] as $jenis => $format)
            <div class="tabel-wadah hanya-{{ $jenis }}">
                <table class="tabel">
                    <thead><tr><th>Panti</th><th>Kabupaten/kota</th><th class="ang">Transaksi</th><th class="ang">{{ $jenis === 'fitrah' ? 'Beras' : 'Rupiah' }}</th></tr></thead>
                    <tbody>
                        @forelse ($s['teratas'][$jenis] as $r)
                            <tr><td><b>{{ $r['nama'] }}</b></td><td>{{ $r['kab_kota'] }}, {{ $r['provinsi'] }}</td><td class="ang">{{ $angka($r['transaksi']) }}</td><td class="ang"><b>{{ $format((float) $r['nilai']) }}</b></td></tr>
                        @empty
                            <tr><td colspan="4" class="kosong">Belum ada panti penerima.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endforeach
    </section>
    <section class="kartu">
        <div class="kartu-kepala"><div><h2>Status penyaluran</h2><p>Jumlah transaksi per tahap</p></div></div>
        @php($maks = max(array_merge([1], array_values($s['status']))))
        <div class="hbar">
            @php($i = 0)
            @forelse ($s['status'] as $kode => $jumlah)
                <span class="nm">{{ $statusNama[$kode] ?? ucfirst(str_replace('_', ' ', $kode)) }}</span>
                <span class="jl"><i @class(['emas' => $kode !== 'selesai']) style="width:{{ round($jumlah / $maks * 100, 1) }}%;--i:{{ $i++ }}"></i></span>
                <span class="ang">{{ $angka($jumlah) }}</span>
            @empty
                <p class="kosong">Belum ada transaksi.</p>
            @endforelse
        </div>
    </section>
</div>

<section class="kartu" data-tampil="{{ $tampil }}">
    <div class="kartu-kepala">
        <div><h2>Tabel pivot</h2><p>{{ $p['judul_baris'] }} sebagai baris, warna makin tua berarti makin besar</p></div>
        <div class="kartu-kendali">
            @php($arah = $q['pivot'] ?? 'wilayah-waktu')
            <div class="seg" role="group" aria-label="Susunan tabel"><span class="ind"></span>
                <a href="{{ $ke(['pivot' => null]) }}" @if ($arah === 'wilayah-waktu') aria-current="true" @endif>Wilayah × waktu</a>
                <a href="{{ $ke(['pivot' => 'waktu-wilayah']) }}" @if ($arah === 'waktu-wilayah') aria-current="true" @endif>Waktu × wilayah</a>
            </div>
            <div class="seg" role="group" aria-label="Tingkat wilayah"><span class="ind"></span>
                @foreach (['pulau' => 'Pulau', 'provinsi' => 'Provinsi', 'kab' => 'Kab/kota'] as $kode => $nama)
                    <a href="{{ $ke(['wil' => $kode]) }}" @if ($p['wil'] === $kode) aria-current="true" @endif>{{ $nama }}</a>
                @endforeach
            </div>
            @include('analitik._saklar')
        </div>
    </div>
    <div class="tabel-wadah">
        <table class="tabel">
            <thead>
                <tr><th>{{ $p['judul_baris'] }}</th>@foreach ($p['kolom'] as $k)<th class="ang">{{ $k }}</th>@endforeach<th class="ang">Total</th></tr>
            </thead>
            <tbody>
                @forelse ($p['baris'] as $b)
                    @php($sel = $p['sel'][$b] ?? [])
                    <tr>
                        <td><b>{{ $b }}</b></td>
                        @foreach ($p['kolom'] as $k)
                            @php($v = $sel[$k] ?? ['kg' => 0, 'rp' => 0])
                            <td class="ang panas hanya-fitrah" style="--a:{{ $panas($v['kg'], 'kg') }}">{{ $v['kg'] > 0 ? $beras($v['kg']) : '–' }}</td>
                            <td class="ang panas emas hanya-maal" style="--a:{{ $panas($v['rp'], 'rp') }}">{{ $v['rp'] > 0 ? $rupiah($v['rp']) : '–' }}</td>
                        @endforeach
                        <td class="ang hanya-fitrah"><b>{{ $beras(array_sum(array_column($sel, 'kg'))) }}</b></td>
                        <td class="ang hanya-maal"><b>{{ $rupiah(array_sum(array_column($sel, 'rp'))) }}</b></td>
                    </tr>
                @empty
                    <tr><td class="kosong">Belum ada data pada filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
