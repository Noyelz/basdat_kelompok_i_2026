{{-- Riwayat penyaluran di balik angka kartu atau batang harian. $rinci: kunci RiwayatDw::JENIS; $daftar: paginator. --}}
@php
    $namaStatus = ['selesai' => 'Sudah diserahkan', 'menunggu_bukti' => 'Menunggu bukti', 'menunggu_alokasi' => 'Belum dialokasikan', 'dalam_perjalanan' => 'Masih di jalan'];
@endphp
<section class="kartu" id="rinci" style="margin-bottom:20px">
    <div class="kartu-kepala">
        <div>
            <h2>{{ \App\Support\RiwayatDw::JENIS[$rinci] }}@if (! empty($q['tgl'])) · dibayar {{ \Carbon\CarbonImmutable::parse($q['tgl'])->locale('id')->translatedFormat('j F Y') }}@endif</h2>
            <p>{{ $angka($daftar->total()) }} {{ $rinci === 'kirim_fitrah' ? 'perjalanan' : 'transaksi' }}, mengikuti filter di atas</p>
        </div>
        <a class="ulang" href="{{ $ke() }}">Tutup</a>
    </div>

    @if ($daftar->isEmpty())
        <p class="kosong">Belum ada riwayat untuk filter ini.</p>
    @elseif ($rinci === 'kirim_fitrah')
        <div class="tabel-wadah"><table class="tabel">
            <thead><tr><th>Berangkat (WIB)</th><th>Kendaraan</th><th>Dari gudang</th><th class="ang">Muatan</th><th>Panti tujuan dan waktu terima</th></tr></thead>
            <tbody>
                @foreach ($daftar as $p)
                    <tr>
                        <td class="nw">{{ $p->berangkat }}<small class="sub">{{ $p->kode_perjalanan }}</small></td>
                        <td>{{ $p->kendaraan }}</td>
                        <td>{{ $p->gudang }}</td>
                        <td class="ang"><b>{{ $beras($p->muatan) }}</b></td>
                        <td>
                            @foreach ($p->titik as $t)
                                <div>{{ $t['panti'] }}, {{ $t['kab'] }} · <b>{{ $beras($t['kg']) }}</b>
                                    <small class="sub">{{ $t['diterima'] ? 'diterima '.$t['diterima'] : 'belum diterima' }}</small></div>
                            @endforeach
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
    @else
        <div class="tabel-wadah"><table class="tabel">
            <thead><tr><th>Dibayar</th><th>Jenis</th><th class="ang">Jumlah</th><th>Panti tujuan</th><th>Diserahkan</th><th class="ang">Lama</th><th>Status</th></tr></thead>
            <tbody>
                @foreach ($daftar as $r)
                    <tr>
                        <td class="nw">{{ $r->dibayar }}</td>
                        <td>{{ $r->fitrah ? 'Fitrah' : 'Maal' }}</td>
                        <td class="ang">{{ $r->fitrah ? $beras((float) $r->kg) : 'Rp'.$angka($r->rp) }}</td>
                        <td>{{ $r->panti }}</td>
                        <td class="nw">{{ $r->sampai ?? '–' }}</td>
                        <td class="ang">{{ $r->lama !== null ? $angka($r->lama).' hari' : '–' }}</td>
                        <td>{{ $namaStatus[$r->status] ?? $r->status }}</td>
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
