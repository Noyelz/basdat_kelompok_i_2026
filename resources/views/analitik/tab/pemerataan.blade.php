@php
    $n = $data['nasional'];
    $a = $data['aliran'];
    $filterPeta = array_filter(['dari' => $f['dari'], 'sampai' => $f['sampai'], 'jenis' => $f['jenis'] ?? null, 'ramadan' => ! empty($f['ramadan']) ? 1 : null]);
@endphp

<div class="baris kpi">
    <div class="kartu">
        <small>Kabupaten/kota menerima</small>
        <strong>{{ $angka($n['wilayah']['menerima']) }} <span>/ {{ $angka($n['wilayah']['total']) }}</span></strong>
        <span>{{ $persen($n['wilayah']['menerima'], $n['wilayah']['total']) }}% wilayah sudah terjangkau</span>
        <div class="meter"><i style="width:{{ $persen($n['wilayah']['menerima'], $n['wilayah']['total']) }}%"></i></div>
    </div>
    <div class="kartu">
        <small>Punya panti, belum menerima</small>
        <strong>{{ $angka($n['wilayah']['belum']) }}</strong>
        <span>kabupaten/kota perlu diprioritaskan</span>
    </div>
    <div class="kartu">
        <small>Belum punya panti mitra</small>
        <strong>{{ $angka($n['wilayah']['tanpa_panti']) }}</strong>
        <span>kabupaten/kota</span>
    </div>
    <div class="kartu">
        <small>Zakat lintas provinsi</small>
        <strong>{{ $persen($a['lintas'], $a['transaksi']) }}%</strong>
        <span>{{ $angka($a['lintas']) }} dari {{ $angka($a['transaksi']) }} transaksi</span>
        <div class="meter emas"><i style="width:{{ $persen($a['lintas'], $a['transaksi']) }}%"></i></div>
    </div>
</div>

<section class="kartu">
    <div class="kartu-kepala">
        <div><h2>Peta persebaran zakat</h2><p>Klik provinsi untuk melihat kabupaten/kota dan panti di dalamnya</p></div>
        <div class="kartu-kendali">
            <select id="f-warna" class="kecil" aria-label="Warnai peta berdasarkan" style="appearance:auto;height:34px;border:1px solid #e6e1d3;border-radius:9px;padding:0 8px;font:600 13px 'Plus Jakarta Sans',sans-serif">
                <option value="uang">Warnai menurut uang</option><option value="beras">Warnai menurut beras</option>
            </select>
        </div>
    </div>
    <div id="peta-zakat" data-url="{{ route('analitik.peta.data') }}" data-geo="{{ asset('geo') }}" data-halaman="{{ url('/analitik/provinsi') }}" data-filter='@json($filterPeta)'>
        <div id="remah"></div>
        <div id="panggung" role="img" aria-label="Peta Indonesia persebaran zakat"></div>
        <div id="legenda"></div>
    </div>
</section>

<section class="kartu">
    <div class="kartu-kepala"><div><h2>Arus zakat antarprovinsi</h2><p>Dari provinsi tempat muzakki ke provinsi tempat panti</p></div></div>
    <div class="tabel-wadah">
        <table class="tabel">
            <thead><tr><th>Muzakki dari</th><th>Panti di</th><th class="ang">Transaksi</th><th class="ang">Beras fitrah</th><th class="ang">Zakat maal</th></tr></thead>
            <tbody>
                @forelse ($a['arus'] as $r)
                    <tr>
                        <td>{{ $r['asal'] }}</td><td><b>{{ $r['tujuan'] }}</b></td>
                        <td class="ang">{{ $angka($r['transaksi']) }}</td>
                        <td class="ang">{{ $r['kg'] > 0 ? $beras($r['kg']) : '–' }}</td>
                        <td class="ang">{{ $r['rp'] > 0 ? $rupiah($r['rp']) : '–' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="kosong">Belum ada zakat lintas provinsi pada filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
<p class="dash-kaki">Batas wilayah © Badan Informasi Geospasial, dipakai untuk pendidikan non-komersial, diolah dari github.com/dmxsan/indonesia-admin-boundaries.</p>
