{{-- Grafik kolom per periode. $item: list [label, turun, nilai]; $format: fn(float): string; $emas: warna maal. Klik kolom = drill-down.
     Bila item punya 'sudah', batang dibagi dua: sudah tersalurkan (berwarna) dan belum (abu-abu). --}}
@php
    $maks = max(array_merge([0], array_column($item, 'nilai')));
    $langkah = (int) max(1, ceil(count($item) / 14)); // label sumbu tidak boleh berdesakan
@endphp
@if ($maks <= 0)
    <p class="kosong">Tidak ada data untuk filter ini.</p>
@else
    <div class="kolom">
        <div class="kolom-garis"><span><b>{{ $format($maks) }}</b></span><span><b>{{ $format($maks / 2) }}</b></span><span><b>0</b></span></div>
        @foreach ($item as $i => $r)
            @php
                $h = round($r['nilai'] / $maks * 100, 2).'%';
                $dua = isset($r['sudah']);
                $kelas = ['kol', 'emas' => $emas ?? false, 'tumpuk' => $dua, 'tanpa-label' => $i % $langkah !== 0];
                $tip = $r['label'].': '.$format($r['nilai']).($dua ? ' masuk, '.$format($r['sudah']).' tersalurkan' : '');
                $bagian = $dua && $r['nilai'] > 0 ? round($r['sudah'] / $r['nilai'] * 100, 2) : 0;
                $isi = ! $dua || $r['nilai'] <= 0 ? '' : '<b style="height:'.$bagian.'%;background:var('.(($emas ?? false) ? '--emas' : '--hijau').')"></b>'
                    .($bagian < 100 ? '<b style="height:'.round(100 - $bagian, 2).'%;background:#cfc9b6"></b>' : '');
            @endphp
            @if ($r['turun'])
                <a href="{{ $ke($r['turun']) }}{{ isset($r['turun']['rinci']) ? '#rinci' : '' }}" @class($kelas) style="--h:{{ $h }};--i:{{ $i }}" data-tip="{{ $tip }} · klik untuk rincian" aria-label="{{ $tip }}, buka rincian"><i>{!! $isi !!}</i><em>{{ preg_replace('/ (\d{4})$/', "\n$1", $r['label']) }}</em></a>
            @else
                <span @class($kelas) style="--h:{{ $h }};--i:{{ $i }}" data-tip="{{ $tip }}"><i>{!! $isi !!}</i><em>{{ preg_replace('/ (\d{4})$/', "\n$1", $r['label']) }}</em></span>
            @endif
        @endforeach
    </div>
@endif
