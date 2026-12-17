{{-- Daftar di balik angka kartu atau batang harian. $rinci: kunci RincianDw::JENIS; $daftar: paginator. --}}
<section class="kartu" id="rinci">
    <div class="kartu-kepala">
        <div>
            <h2>{{ \App\Support\RincianDw::JENIS[$rinci] }}@if (! empty($q['tgl'])) · {{ \Carbon\CarbonImmutable::parse($q['tgl'])->locale('id')->translatedFormat('j F Y') }}@endif</h2>
            <p>{{ $angka($daftar->total()) }} {{ $rinci === 'daerah' ? 'kab/kota' : 'transaksi' }}, mengikuti filter di atas</p>
        </div>
        <a class="ulang" href="{{ $ke() }}">Tutup</a>
    </div>

    @if ($daftar->isEmpty())
        <p class="kosong">Tidak ada data untuk filter ini.</p>
    @elseif ($rinci === 'daerah')
        <div class="tabel-wadah"><table class="tabel">
            <thead><tr><th>Kab/kota</th><th>Provinsi</th><th class="ang">Panti</th><th class="ang">Transaksi</th><th class="ang">Beras fitrah</th><th class="ang">Zakat maal</th></tr></thead>
            <tbody>
                @foreach ($daftar as $r)
                    <tr><td>{{ $r->kab_kota }}</td><td>{{ $r->provinsi }}</td><td class="ang">{{ $angka($r->panti) }}</td><td class="ang">{{ $angka($r->transaksi) }}</td><td class="ang">{{ $beras((float) $r->kg) }}</td><td class="ang">{{ $rupiah((float) $r->rp) }}</td></tr>
                @endforeach
            </tbody>
        </table></div>
    @else
        <div class="tabel-wadah"><table class="tabel">
            <thead><tr>
                <th>Tanggal</th><th>Muzakki</th><th>Asal</th><th class="ang">Jumlah</th>
                <th>{{ $rinci === 'pesanan' ? 'Bayar lewat' : 'Panti penerima' }}</th><th>Status</th>
            </tr></thead>
            <tbody>
                @foreach ($daftar as $r)
                    <tr>
                        <td class="nw">{{ $r->tanggal }}</td>
                        <td>{{ $r->nama }}</td>
                        <td>{{ $r->asal }}</td>
                        <td class="ang">{{ $rinci === 'fitrah' ? $beras((float) $r->kg) : 'Rp'.$angka($r->rp) }}</td>
                        @if ($rinci === 'pesanan')
                            <td>{{ $r->penyedia }}</td><td>{{ $r->status }}</td>
                        @else
                            <td>{{ $r->panti }}</td><td>{{ $r->is_tersalur ? 'Tersalurkan' : 'Belum tersalurkan' }}</td>
                        @endif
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
