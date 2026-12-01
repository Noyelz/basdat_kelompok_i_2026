{{-- Diagram lingkaran cakupan kab/kota. $cakupan = ['total','menerima','belum','tanpa_panti'], $ukuran px. --}}
@php
    $total = max(1, $cakupan['total']);
    $potong = [
        ['menerima', '#325c1c', 'sudah menerima zakat'],
        ['belum', '#e3a82b', 'punya panti, belum menerima'],
        ['tanpa_panti', '#d8d3c3', 'belum ada panti mitra'],
    ];
    $mulai = 25; // mulai dari jam 12
    $persen = (int) round($cakupan['menerima'] / $total * 100);
@endphp
<div class="lingkaran">
    <svg viewBox="0 0 42 42" width="{{ $ukuran ?? 150 }}" height="{{ $ukuran ?? 150 }}" role="img" aria-label="{{ $persen }}% kabupaten/kota sudah menerima zakat">
        <circle cx="21" cy="21" r="15.915" fill="none" stroke="#f1efe6" stroke-width="6"/>
        @foreach ($potong as [$kunci, $warna])
            @php $bagian = $cakupan[$kunci] / $total * 100; @endphp
            @if ($bagian > 0)
                <circle cx="21" cy="21" r="15.915" fill="none" stroke="{{ $warna }}" stroke-width="6"
                        stroke-dasharray="{{ round($bagian, 3) }} {{ round(100 - $bagian, 3) }}" stroke-dashoffset="{{ round($mulai, 3) }}"/>
                @php $mulai -= $bagian; @endphp
            @endif
        @endforeach
        <text x="21" y="21.5" text-anchor="middle" class="lingkaran-angka">{{ $persen }}%</text>
        <text x="21" y="26.5" text-anchor="middle" class="lingkaran-label">terjamah</text>
    </svg>
    <ul class="lingkaran-ket">
        @foreach ($potong as [$kunci, $warna, $teks])
            <li><i style="background:{{ $warna }}"></i><b>{{ number_format($cakupan[$kunci], 0, ',', '.') }}</b> {{ $teks }}</li>
        @endforeach
        <li class="redup">dari {{ number_format($cakupan['total'], 0, ',', '.') }} kabupaten/kota</li>
    </ul>
</div>
