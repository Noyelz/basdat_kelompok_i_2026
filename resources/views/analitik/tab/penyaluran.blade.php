@php
    use App\Support\AnalitikDw;

    $s = $data['penyaluran'];
    $tampil = ($q['jenis'] ?? null) === 'mal' ? 'maal' : 'fitrah';
    $bisaTurun = $s['tingkat'] !== 'hari';
    $kunciTurun = ['tahun' => 'tahun', 'kuartal' => 'kuartal', 'bulan' => 'bulan'][$s['tingkat']] ?? null;
    $nilai = ['fitrah' => fn ($v) => AnalitikDw::beras($v), 'maal' => fn ($v) => AnalitikDw::rupiah($v)];
    $puncak = fn (string $kolom) => collect($s['periode'])->sortByDesc($kolom)->first();
    $maks = ['fitrah' => max(array_merge([1], array_column($s['periode'], 'kg'))), 'maal' => max(array_merge([1], array_column($s['periode'], 'rp')))];
    $namaTingkat = ['tahun' => 'tahun', 'kuartal' => 'kuartal', 'bulan' => 'bulan', 'hari' => 'hari'][$s['tingkat']];
    $statusNama = ['selesai' => 'sudah diserahkan', 'menunggu_bukti' => 'menunggu bukti serah terima', 'menunggu_alokasi' => 'menunggu dialokasikan', 'dalam_perjalanan' => 'dalam perjalanan'];
    $p = $s['pivot'];
@endphp

<section class="ringkas dua">
    @if (($q['jenis'] ?? null) !== 'mal')
        <div class="angka">
            <small>Beras fitrah sampai di panti</small>
            <strong>{{ $persen($s['fitrah']['kg_tersalur'], $s['fitrah']['kg']) }}%</strong>
            <span>{{ AnalitikDw::beras($s['fitrah']['kg_tersalur']) }} dari {{ AnalitikDw::beras($s['fitrah']['kg']) }} · {{ $angka($s['fitrah']['panti']) }} panti{{ $s['fitrah']['lama'] !== null ? ' · rata-rata '.$angka($s['fitrah']['lama'], 1).' hari setelah dibayar' : '' }}</span>
        </div>
    @endif
    @if (($q['jenis'] ?? null) !== 'fitrah')
        <div class="angka maal">
            <small>Zakat maal sampai di panti</small>
            <strong>{{ $persen($s['maal']['rp_tersalur'], $s['maal']['rp']) }}%</strong>
            <span>{{ AnalitikDw::rupiah($s['maal']['rp_tersalur']) }} dari {{ AnalitikDw::rupiah($s['maal']['rp']) }} · {{ $angka($s['maal']['panti']) }} panti{{ $s['maal']['lama'] !== null ? ' · rata-rata '.$angka($s['maal']['lama'], 1).' hari setelah dibayar' : '' }}</span>
        </div>
    @endif
    <p class="status-salur">
        @foreach ($s['status'] as $kode => $jumlah)
            <span><b>{{ $angka($jumlah) }}</b> {{ $statusNama[$kode] ?? str_replace('_', ' ', $kode) }}</span>
        @endforeach
    </p>
</section>

{{-- Drill-down waktu: setiap label bisa diklik untuk turun satu tingkat. --}}
<section class="bagian" data-tampil="{{ $tampil }}">
    <div class="bagian-kepala">
        <div>
            @php($pf = $puncak('kg'))
            @php($pm = $puncak('rp'))
            <h2>
                <span class="hanya-fitrah">@if ($pf && $pf['kg'] > 0) Beras fitrah paling banyak pada {{ $pf['label'] }}: {{ AnalitikDw::beras($pf['kg']) }} @else Belum ada beras fitrah pada periode ini @endif</span>
                <span class="hanya-maal">@if ($pm && $pm['rp'] > 0) Zakat maal paling banyak pada {{ $pm['label'] }}: {{ AnalitikDw::rupiah($pm['rp']) }} @else Belum ada zakat maal pada periode ini @endif</span>
            </h2>
            <p class="sub">Zakat yang dibayar per {{ $namaTingkat }}, {{ $periodeTeks }}.@if ($bisaTurun) Klik nama {{ $namaTingkat }} untuk drill-down. @endif</p>
        </div>
        @include('analitik._saklar', ['tampil' => $tampil])
    </div>
    <div class="batang">
        @forelse ($s['periode'] as $r)
            <span class="nama">@if ($bisaTurun)<a href="{{ $ke([$kunciTurun => $r['nilai']]) }}">{{ $r['label'] }}</a>@else{{ $r['label'] }}@endif</span>
            <span class="jalur hanya-fitrah">@if ($r['kg'] > 0)<i class="batang-isi" style="width:{{ round($r['kg'] / $maks['fitrah'] * 100, 1) }}%"></i><span class="nilai">{{ AnalitikDw::beras($r['kg']) }}</span>@else<span class="kosong">tidak ada fitrah</span>@endif</span>
            <span class="jalur hanya-maal">@if ($r['rp'] > 0)<i class="batang-isi maal" style="width:{{ round($r['rp'] / $maks['maal'] * 100, 1) }}%"></i><span class="nilai">{{ AnalitikDw::rupiah($r['rp']) }}</span>@else<span class="kosong">tidak ada maal</span>@endif</span>
        @empty
            <p class="redup">Belum ada zakat yang dibayar pada periode ini.</p>
        @endforelse
    </div>
</section>

<section class="bagian" data-tampil="{{ $tampil }}">
    <div class="bagian-kepala">
        <div>
            @php($tf = $s['teratas']['fitrah'][0] ?? null)
            @php($tm = $s['teratas']['maal'][0] ?? null)
            <h2>
                <span class="hanya-fitrah">@if ($tf) {{ $tf['nama'] }} menerima beras fitrah paling banyak @else Belum ada panti penerima beras @endif</span>
                <span class="hanya-maal">@if ($tm) {{ $tm['nama'] }} menerima zakat maal paling banyak @else Belum ada panti penerima maal @endif</span>
            </h2>
            <p class="sub">Delapan panti penerima terbesar pada periode ini.</p>
        </div>
        @include('analitik._saklar', ['tampil' => $tampil])
    </div>
    @foreach (['fitrah' => 'nilai', 'maal' => 'nilai'] as $jenis => $kolomNilai)
        <table class="tahunan hanya-{{ $jenis }}">
            <thead><tr><th>Panti</th><th>Kabupaten/kota</th><th class="ang">{{ $jenis === 'fitrah' ? 'Beras fitrah' : 'Zakat maal' }}</th></tr></thead>
            <tbody>
                @forelse ($s['teratas'][$jenis] as $r)
                    <tr><td><b>{{ $r['nama'] }}</b></td><td>{{ $r['kab_kota'] }}, {{ $r['provinsi'] }}</td><td class="ang">{{ $nilai[$jenis]((float) $r['nilai']) }}</td></tr>
                @empty
                    <tr><td colspan="3" class="redup">Belum ada.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endforeach
</section>

{{-- Pivot: wilayah × waktu, bisa ditukar. --}}
<section class="bagian" data-tampil="{{ $tampil }}">
    <div class="bagian-kepala">
        <div>
            <h2>Tabel pivot: {{ strtolower($p['sumbu_baris']) }} × {{ strtolower($p['sumbu_kolom']) }}</h2>
            <p class="sub">Baris dan kolom bisa ditukar (pivot). Waktu mengikuti posisi drill-down di atas.</p>
            <p class="pil kecil">
                <span class="kontrol-judul">Wilayah</span>
                @php($wil = $baris === 'waktu' ? $kolom : $baris)
                <a href="{{ $ke($baris === 'waktu' ? ['kolom' => 'kelompok'] : ['baris' => 'kelompok']) }}" @if ($wil === 'kelompok') aria-current="true" @endif>Kelompok wilayah</a>
                <a href="{{ $ke($baris === 'waktu' ? ['kolom' => 'provinsi'] : ['baris' => 'provinsi']) }}" @if ($wil === 'provinsi') aria-current="true" @endif>Provinsi</a>
                <a class="tukar" href="{{ $ke(['baris' => $kolom, 'kolom' => $baris]) }}">Tukar baris ↔ kolom</a>
            </p>
        </div>
        @include('analitik._saklar', ['tampil' => $tampil])
    </div>
    <div class="gulir">
        <table class="tahunan pivot">
            <thead>
                <tr><th>{{ $p['sumbu_baris'] }}</th>@foreach ($p['kolom'] as $k)<th class="ang">{{ $k }}</th>@endforeach<th class="ang">Total</th></tr>
            </thead>
            <tbody>
                @foreach ($p['baris'] as $b)
                    @php($sel = $p['sel'][$b] ?? [])
                    <tr>
                        <td>{{ $b }}</td>
                        @foreach ($p['kolom'] as $k)
                            <td class="ang">
                                <span class="hanya-fitrah">{{ ($sel[$k]['kg'] ?? 0) > 0 ? AnalitikDw::beras($sel[$k]['kg']) : '–' }}</span>
                                <span class="hanya-maal">{{ ($sel[$k]['rp'] ?? 0) > 0 ? AnalitikDw::rupiah($sel[$k]['rp']) : '–' }}</span>
                            </td>
                        @endforeach
                        <td class="ang"><b>
                            <span class="hanya-fitrah">{{ AnalitikDw::beras(array_sum(array_column($sel, 'kg'))) }}</span>
                            <span class="hanya-maal">{{ AnalitikDw::rupiah(array_sum(array_column($sel, 'rp'))) }}</span>
                        </b></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
