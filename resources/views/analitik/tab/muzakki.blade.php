{{-- Muzakki: siapa yang berzakat, seberapa sering, dan dari provinsi mana ke mana. --}}
@php
    $z = $data['muzakki'];
    $a = $data['aliran'];
    $maksFrek = max(1, ...array_values($z['frekuensi']));
@endphp

<div class="baris kpi">
    <a class="kartu" href="{{ $ke(['rinci' => 'muzakki']) }}#rinci" title="Lihat daftarnya">
        @include('analitik._ikon', ['n' => 'orang'])
        <small>Total muzakki</small>
        <strong>{{ $angka($z['aktif']) }}</strong>
        <span>orang yang berzakat pada periode ini</span>
    </a>
    <a class="kartu" href="{{ $ke(['rinci' => 'berulang']) }}#rinci" title="Lihat daftarnya">
        @include('analitik._ikon', ['n' => 'ulang', 'emas' => true])
        <small>Berzakat lebih dari sekali</small>
        <strong>{{ $persen($z['berulang'], $z['aktif']) }}%</strong>
        <span>{{ $angka($z['berulang']) }} dari {{ $angka($z['aktif']) }} muzakki</span>
        <div class="meter emas"><i style="width:{{ $persen($z['berulang'], $z['aktif']) }}%"></i></div>
    </a>
    <a class="kartu" href="{{ $ke(['rinci' => 'transaksi']) }}#rinci" title="Lihat daftarnya">
        @include('analitik._ikon', ['n' => 'struk'])
        <small>Rata-rata transaksi per muzakki</small>
        <strong>{{ $z['aktif'] > 0 ? $angka($a['transaksi'] / $z['aktif'], 1) : '–' }}</strong>
        <span>{{ $angka($a['transaksi']) }} transaksi dari {{ $angka($z['aktif']) }} muzakki</span>
    </a>
    <a class="kartu" href="{{ $ke(['rinci' => 'lintas']) }}#rinci" title="Lihat daftarnya">
        @include('analitik._ikon', ['n' => 'arus', 'emas' => true])
        <small>Zakat untuk provinsi lain</small>
        <strong>{{ $persen($a['lintas'], $a['transaksi']) }}%</strong>
        <span>{{ $angka($a['lintas']) }} dari {{ $angka($a['transaksi']) }} transaksi ditujukan ke panti di luar provinsi muzakki</span>
        <div class="meter emas"><i style="width:{{ $persen($a['lintas'], $a['transaksi']) }}%"></i></div>
    </a>
</div>

@isset($data['rinci'])
    @include('analitik._orang', ['rinci' => $q['rinci'], 'daftar' => $data['rinci']])
@endisset

<div class="baris lebar-sempit">
    <section class="kartu">
        <div class="kartu-kepala"><div><h2>Asal muzakki</h2><p>8 provinsi dengan muzakki terbanyak · dalam provinsi: transaksi ke panti di provinsinya sendiri</p></div></div>
        <div class="tabel-wadah">
            <table class="tabel">
                <thead><tr><th>Provinsi</th><th class="ang">Muzakki</th><th class="ang">Transaksi</th><th class="ang">Beras fitrah</th><th class="ang">Zakat maal</th><th class="ang">Dalam provinsi</th></tr></thead>
                <tbody>
                    @forelse ($z['asal'] as $r)
                        <tr>
                            <td class="nw"><b>{{ $r['provinsi'] }}</b></td>
                            <td class="ang">{{ $angka($r['muzakki']) }}</td>
                            <td class="ang">{{ $angka($r['transaksi']) }}</td>
                            <td class="ang">{{ $r['kg'] > 0 ? $beras($r['kg']) : '–' }}</td>
                            <td class="ang">{{ $r['rp'] > 0 ? $rupiah($r['rp']) : '–' }}</td>
                            <td class="ang">{{ $persen($r['sendiri'], $r['transaksi']) }}%</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="kosong">Tidak ada muzakki untuk filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    <section class="kartu" style="align-self:start">
        <div class="kartu-kepala"><div><h2>Frekuensi berzakat</h2><p>Jumlah muzakki menurut berapa kali berzakat</p></div></div>
        @if ($z['aktif'] > 0)
            <div class="hbar nama-lebar">
                @foreach ($z['frekuensi'] as $label => $n)
                    <span class="nm">{{ str_replace('×', ' kali', $label) }}</span>
                    <span class="jl"><i style="width:{{ round($n / $maksFrek * 100, 1) }}%;--i:{{ $loop->index }}"></i></span>
                    <span class="ang">{{ $angka($n) }}</span>
                @endforeach
            </div>
        @else
            <p class="kosong">Tidak ada muzakki untuk filter ini.</p>
        @endif
    </section>
</div>

<section class="kartu">
    <div class="kartu-kepala"><div><h2>Transaksi lintas provinsi</h2><p>Dari provinsi muzakki ke provinsi panti</p></div></div>
    <div class="tabel-wadah">
        <table class="tabel">
            <thead><tr><th>Provinsi asal</th><th>Provinsi tujuan</th><th class="ang">Transaksi</th><th class="ang">Beras fitrah</th><th class="ang">Zakat maal</th></tr></thead>
            <tbody>
                @forelse ($a['arus'] as $r)
                    <tr>
                        <td>{{ $r['asal'] }}</td><td><b>{{ $r['tujuan'] }}</b></td>
                        <td class="ang">{{ $angka($r['transaksi']) }}</td>
                        <td class="ang">{{ $r['kg'] > 0 ? $beras($r['kg']) : '–' }}</td>
                        <td class="ang">{{ $r['rp'] > 0 ? $rupiah($r['rp']) : '–' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="kosong">Belum ada zakat ke provinsi lain untuk filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
