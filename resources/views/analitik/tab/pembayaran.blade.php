@php
    use App\Support\AnalitikDw;

    $b = $data['pembayaran'];
    $warna = ['qris' => '#325c1c', 'va_bank' => '#8fae6e', 'ewallet' => '#d9a520', 'belum' => '#d8d3c3'];
    $namaKanal = ['qris' => 'QRIS', 'va_bank' => 'Virtual Account', 'ewallet' => 'E-wallet', 'belum' => 'Belum memilih'];
    $bisaTurun = $b['tingkat'] !== 'hari';
    $kunciTurun = $b['tingkat'];
    $teratas = collect($b['kanal'])->firstWhere('kanal', '!=', 'belum');
    $awal = $b['periode'][0] ?? null;
    $akhir = count($b['periode']) > 1 ? end($b['periode']) : null;
    $pangsa = fn (?array $p, string $kanal) => $p && $p['total'] > 0 ? (int) round(($p['kanal'][$kanal] ?? 0) / $p['total'] * 100) : 0;
    $jamRamai = array_search(max($b['jam']), $b['jam'], true);
    $maksJam = max(1, max($b['jam']));
    $maksPenyedia = max(array_merge([1], array_column($b['penyedia'], 'jumlah')));
    $kanalTerpakai = array_values(array_filter(array_keys($warna), fn ($k) => $k !== 'belum'));
@endphp

<section class="ringkas dua">
    <div class="angka">
        <small>Pesanan berhasil dibayar</small>
        <strong>{{ $persen($b['berhasil'], $b['pesanan']) }}%</strong>
        <span>{{ $angka($b['berhasil']) }} dari {{ $angka($b['pesanan']) }} pesanan, {{ $periodeTeks }}</span>
    </div>
    @if ($teratas)
        <div class="angka maal">
            <small>Kanal paling banyak dipakai</small>
            <strong>{{ $teratas['nama'] }}</strong>
            <span>{{ $persen($teratas['berhasil'], $b['berhasil']) }}% pembayaran berhasil · {{ AnalitikDw::rupiah($teratas['rp']) }}</span>
        </div>
    @endif
    <p class="status-salur">
        @foreach ($b['status'] as $s)
            <span><b>{{ $angka($s['jumlah']) }}</b> {{ strtolower($s['nama']) }}</span>
        @endforeach
    </p>
</section>

<section class="bagian">
    <div class="bagian-kepala">
        <div>
            <h2>
                @if ($awal && $akhir)
                    E-wallet {{ $pangsa($akhir, 'ewallet') >= $pangsa($awal, 'ewallet') ? 'naik' : 'turun' }} dari {{ $pangsa($awal, 'ewallet') }}% ({{ $awal['label'] }}) ke {{ $pangsa($akhir, 'ewallet') }}% ({{ $akhir['label'] }})
                @else
                    Pembagian kanal pembayaran {{ $periodeTeks }}
                @endif
            </h2>
            <p class="sub">Bagian setiap kanal dari pembayaran yang berhasil, per {{ $b['tingkat'] }}.@if ($bisaTurun) Klik nama {{ $b['tingkat'] }} untuk drill-down. @endif</p>
        </div>
        <p class="kunci-warna">@foreach ($kanalTerpakai as $k)<span><i style="background:{{ $warna[$k] }}"></i>{{ $namaKanal[$k] }}</span>@endforeach</p>
    </div>
    <div class="tumpuk">
        @forelse ($b['periode'] as $p)
            <span class="nama">@if ($bisaTurun)<a href="{{ $ke([$kunciTurun => $p['nilai']]) }}">{{ $p['label'] }}</a>@else{{ $p['label'] }}@endif</span>
            <span class="tumpuk-isi" title="{{ $angka($p['total']) }} pembayaran">
                @foreach ($kanalTerpakai as $k)
                    @if ($pangsa($p, $k) > 0)<i style="width:{{ $p['kanal'][$k] / $p['total'] * 100 }}%;background:{{ $warna[$k] }}">{{ $pangsa($p, $k) >= 8 ? $pangsa($p, $k).'%' : '' }}</i>@endif
                @endforeach
            </span>
            <span class="nilai">{{ $angka($p['total']) }}</span>
        @empty
            <p class="redup">Belum ada pembayaran pada periode ini.</p>
        @endforelse
    </div>
</section>

<section class="bagian">
    <div class="bagian-kepala">
        <div>
            @php($gagalTerbanyak = collect($b['kanal'])->filter(fn ($k) => $k['pesanan'] >= 10 && $k['kanal'] !== 'belum')->sortBy(fn ($k) => $k['berhasil'] / $k['pesanan'])->first())
            <h2>@if ($gagalTerbanyak) {{ $gagalTerbanyak['nama'] }} paling sering tidak diselesaikan: {{ 100 - $persen($gagalTerbanyak['berhasil'], $gagalTerbanyak['pesanan']) }}% pesanan gagal @else Kinerja setiap kanal @endif</h2>
            <p class="sub">"Belum memilih" = pesanan yang ditinggalkan sebelum memilih cara bayar.</p>
        </div>
    </div>
    <table class="tahunan">
        <thead><tr><th>Kanal</th><th class="ang">Pesanan</th><th class="ang">Berhasil</th><th class="ang">% berhasil</th><th class="ang">Nilai berhasil</th><th class="ang">Rata-rata waktu bayar</th></tr></thead>
        <tbody>
            @foreach ($b['kanal'] as $k)
                <tr>
                    <td><i class="titik" style="background:{{ $warna[$k['kanal']] ?? '#999' }}"></i>{{ $k['nama'] }}</td>
                    <td class="ang">{{ $angka($k['pesanan']) }}</td>
                    <td class="ang">{{ $angka($k['berhasil']) }}</td>
                    <td class="ang">{{ $persen($k['berhasil'], $k['pesanan']) }}%</td>
                    <td class="ang">{{ $k['rp'] > 0 ? AnalitikDw::rupiah($k['rp']) : '–' }}</td>
                    <td class="ang">{{ $k['menit'] !== null ? $angka($k['menit']).' menit' : '–' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</section>

<section class="bagian dua-kolom">
    <div>
        <h2>@if ($b['penyedia']) {{ $b['penyedia'][0]['nama'] }} paling sering dipakai @else Penyedia pembayaran @endif</h2>
        <p class="sub">Jumlah pembayaran berhasil per penyedia.</p>
        <div class="batang">
            @foreach ($b['penyedia'] as $p)
                <span class="nama">{{ $p['nama'] }}</span>
                <span class="jalur"><i class="batang-isi" style="width:{{ round($p['jumlah'] / $maksPenyedia * 100, 1) }}%;background:{{ $warna[$p['kanal']] ?? '#325c1c' }}"></i><span class="nilai">{{ $angka($p['jumlah']) }}</span></span>
            @endforeach
        </div>
    </div>
    <div>
        <h2>@if (max($b['jam']) > 0) Paling banyak membayar pukul {{ sprintf('%02d.00', $jamRamai) }}–{{ sprintf('%02d.59', $jamRamai) }} WIB @else Jam pembayaran @endif</h2>
        <p class="sub">Pembayaran berhasil menurut jam pesanan dibuat (WIB).</p>
        <div class="jam">
            @foreach ($b['jam'] as $j => $jumlah)
                <span title="{{ sprintf('%02d.00', $j) }}: {{ $angka($jumlah) }} pembayaran"><i style="height:{{ round($jumlah / $maksJam * 100, 1) }}%" @class(['puncak' => $j === $jamRamai && $jumlah > 0])></i></span>
            @endforeach
        </div>
        <div class="jam-sumbu"><span>00</span><span>06</span><span>12</span><span>18</span><span>23</span></div>
    </div>
</section>
