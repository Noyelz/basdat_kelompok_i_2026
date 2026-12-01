@php
    use App\Support\AnalitikDw;

    $n = $data['nasional'];
    $a = $data['aliran'];
    $teratas = $a['arus'][0] ?? null;
    $filterPeta = array_intersect_key($q, array_flip(['tahun', 'kuartal', 'bulan', 'jenis']));
@endphp

<section class="bagian peta-dw">
    <div class="bagian-kepala">
        <div>
            <h2>{{ $angka($n['wilayah']['menerima']) }} dari {{ $angka($n['wilayah']['total']) }} kabupaten/kota sudah menerima zakat</h2>
            <p class="sub">Warna hijau makin tua berarti zakat yang diterima makin besar. Klik provinsi untuk melihat kabupaten/kota di dalamnya.</p>
        </div>
        <label class="pilih-warna">Warnai berdasarkan
            <select id="f-warna"><option value="uang">Uang (maal dan nilai fitrah)</option><option value="beras">Beras fitrah</option></select>
        </label>
    </div>
    <div id="peta-zakat" data-url="{{ route('analitik.peta.data') }}" data-geo="{{ asset('geo') }}" data-halaman="{{ url('/analitik/provinsi') }}"
         data-filter='@json($filterPeta)'>
        <div id="remah"></div>
        <div id="panggung" role="img" aria-label="Peta Indonesia persebaran zakat"></div>
        <div id="legenda"></div>
    </div>
</section>

<section class="bagian">
    <div class="bagian-kepala">
        <div>
            <h2>{{ $persen($a['lintas'], $a['transaksi']) }}% zakat dibayar muzakki untuk panti di provinsi lain</h2>
            <p class="sub">
                {{ $angka($a['lintas']) }} dari {{ $angka($a['transaksi']) }} transaksi berpindah provinsi.
                @if ($teratas) Arus terbesar dari {{ $teratas['asal'] }} ke {{ $teratas['tujuan'] }}. @endif
            </p>
        </div>
    </div>
    @if ($a['arus'])
        <table class="tahunan">
            <thead><tr><th>Muzakki dari</th><th>Panti di</th><th class="ang">Transaksi</th><th class="ang">Beras fitrah</th><th class="ang">Zakat maal</th></tr></thead>
            <tbody>
                @foreach ($a['arus'] as $r)
                    <tr>
                        <td>{{ $r['asal'] }}</td><td>{{ $r['tujuan'] }}</td>
                        <td class="ang">{{ $angka($r['transaksi']) }}</td>
                        <td class="ang">{{ $r['kg'] > 0 ? AnalitikDw::beras($r['kg']) : '–' }}</td>
                        <td class="ang">{{ $r['rp'] > 0 ? AnalitikDw::rupiah($r['rp']) : '–' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p class="redup">Belum ada zakat lintas provinsi pada periode ini.</p>
    @endif
</section>
<p class="redup">Batas wilayah © Badan Informasi Geospasial, dipakai untuk pendidikan non-komersial, diolah dari github.com/dmxsan/indonesia-admin-boundaries. Ilustrasi pakaian adat disederhanakan.</p>
