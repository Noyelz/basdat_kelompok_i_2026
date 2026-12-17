{{-- Riwayat di balik kartu dan batang Pembayaran. $rinci: kunci RincianPembayaran::JENIS; $daftar: paginator. --}}
<section class="kartu" id="rinci" style="margin-bottom:20px">
    <div class="kartu-kepala">
        <div>
            <h2>{{ \App\Support\RincianPembayaran::JENIS[$rinci] }}</h2>
            <p>{{ $angka($daftar->total()) }} transaksi, mengikuti filter di atas{{ ! empty($q['tgl']) ? ' · '.\Carbon\CarbonImmutable::parse($q['tgl'])->locale('id')->translatedFormat('j F Y') : '' }}{{ isset($q['jam']) ? ' · transaksi pukul '.sprintf('%02d.00–%02d.59', $q['jam'], $q['jam']) : '' }}</p>
        </div>
        <a class="ulang" href="{{ $ke() }}">Tutup</a>
    </div>

    @if ($daftar->isEmpty())
        <p class="kosong">Tidak ada pembayaran untuk filter ini.</p>
    @else
        <div class="tabel-wadah"><table class="tabel">
            <thead><tr><th>Tanggal</th><th>Muzakki</th><th>Metode</th>
                @if ($rinci === 'bayar_semua')<th>Status</th>@endif
                @if ($rinci === 'bayar_terbesar')<th class="ang">Nilai zakat</th><th class="ang">Admin + ongkir</th>@endif
                @if ($rinci === 'bayar_waktu')<th class="ang">Lama bayar</th>@endif
                <th class="ang">Total</th></tr></thead>
            <tbody>
                @foreach ($daftar as $r)
                    <tr>
                        <td class="nw">{{ $r->tanggal }}<small class="sub">pukul {{ sprintf('%02d', $r->jam) }}.00</small></td>
                        <td><b>{{ $r->nama }}</b><small class="sub">{{ $r->asal }}</small></td>
                        <td>{{ $r->penyedia }}</td>
                        @if ($rinci === 'bayar_semua')<td>{{ $r->status }}</td>@endif
                        @if ($rinci === 'bayar_terbesar')<td class="ang">Rp{{ $angka($r->zakat) }}</td><td class="ang">{{ $r->total > $r->zakat ? 'Rp'.$angka($r->total - $r->zakat) : '–' }}</td>@endif
                        @if ($rinci === 'bayar_waktu')<td class="ang">{{ $r->menit !== null ? $angka($r->menit).' menit' : '–' }}</td>@endif
                        <td class="ang">Rp{{ $angka($r->total) }}</td>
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
