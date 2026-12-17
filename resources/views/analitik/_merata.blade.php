{{-- Daftar kab/kota di balik kartu Pemerataan. $rinci: kunci RincianMerata::JENIS; $daftar: paginator. --}}
@php($jenisRinci = \Illuminate\Support\Str::after($rinci, '_'))
<section class="kartu" id="rinci" style="margin-bottom:20px">
    <div class="kartu-kepala">
        <div>
            <h2>{{ \App\Support\RincianMerata::JENIS[$rinci] }}</h2>
            <p>{{ $angka($daftar->total()) }} kab/kota, mengikuti filter di atas · klik nama untuk melihat pantinya</p>
            <p>Indeks membandingkan jumlah diterima dengan jumlah mustahik, terhadap rata-rata provinsinya</p>
        </div>
        <a class="ulang" href="{{ $ke() }}">Tutup</a>
    </div>

    @if ($daftar->isEmpty())
        <p class="kosong">Tidak ada kab/kota untuk filter ini.</p>
    @else
        <div class="tabel-wadah"><table class="tabel">
            <thead><tr><th>Kab/kota</th><th class="ang">Panti</th><th class="ang">Mustahik</th><th class="ang">Diterima</th><th class="ang">Indeks</th></tr></thead>
            <tbody>
                @foreach ($daftar as $r)
                    @php([$namaKat, , $latar, $teks] = $kategori[$r['kategori']])
                    <tr class="tautan">
                        <td><a href="{{ route('analitik.kabkota', [\Illuminate\Support\Str::slug($r['provinsi']), \Illuminate\Support\Str::slug($r['kab_kota'])]) }}"><b>{{ $r['kab_kota'] }}</b></a><small class="sub">{{ $r['provinsi'] }}</small></td>
                        <td class="ang">{{ $angka($r['panti']) }}</td>
                        <td class="ang">{{ $angka($r['mustahik']) }}</td>
                        <td class="ang">{{ $r['diterima'] > 0 ? $diterima[$jenisRinci]($r['diterima']) : '–' }}</td>
                        <td class="ang"><span class="indeks" style="--bg:{{ $latar }};--fg:{{ $teks }}" aria-label="Indeks {{ $r['indeks'] }}, {{ strtolower($namaKat) }}">{{ $r['indeks'] }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
    @endif

    @if ($daftar->hasPages())
        <p class="halaman">
            @if ($daftar->previousPageUrl())<a href="{{ $daftar->previousPageUrl() }}#rinci">‹ Sebelumnya</a>@endif
            <span>Halaman {{ $daftar->currentPage() }} dari {{ $daftar->lastPage() }}</span>
            @if ($daftar->nextPageUrl())<a href="{{ $daftar->nextPageUrl() }}#rinci">Berikutnya ›</a>@endif
        </p>
    @endif
</section>
