{{-- Daftar di balik kartu Muzakki. $rinci: kunci RincianMuzakki::JENIS; $daftar: paginator. --}}
@php($perOrang = in_array($rinci, ['muzakki', 'berulang'], true))
<section class="kartu" id="rinci" style="margin-bottom:20px">
    <div class="kartu-kepala">
        <div>
            <h2>{{ \App\Support\RincianMuzakki::JENIS[$rinci] }}</h2>
            <p>{{ $angka($daftar->total()) }} {{ $perOrang ? 'muzakki' : 'transaksi' }}, mengikuti filter di atas</p>
        </div>
        <a class="ulang" href="{{ $ke() }}">Tutup</a>
    </div>

    @if ($daftar->isEmpty())
        <p class="kosong">Tidak ada data untuk filter ini.</p>
    @elseif ($perOrang)
        <div class="tabel-wadah"><table class="tabel">
            <thead><tr><th>Muzakki</th><th class="ang">Berzakat</th><th class="ang">Beras fitrah</th><th class="ang">Zakat maal</th><th>Terakhir</th></tr></thead>
            <tbody>
                @foreach ($daftar as $r)
                    <tr>
                        <td><b>{{ $r->nama }}</b><small class="sub">{{ $r->asal }}</small></td>
                        <td class="ang">{{ $angka($r->kali) }} kali</td>
                        <td class="ang">{{ $r->kg > 0 ? $beras((float) $r->kg) : '–' }}</td>
                        <td class="ang">{{ $r->rp > 0 ? 'Rp'.$angka($r->rp) : '–' }}</td>
                        <td class="nw">{{ $r->tanggal }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
    @else
        <div class="tabel-wadah"><table class="tabel">
            <thead><tr><th>Tanggal</th><th>Muzakki</th><th>Panti tujuan</th><th class="ang">Jumlah</th></tr></thead>
            <tbody>
                @foreach ($daftar as $r)
                    <tr>
                        <td class="nw">{{ $r->tanggal }}</td>
                        <td><b>{{ $r->nama }}</b><small class="sub">{{ $r->dari ?? $r->asal }}</small></td>
                        <td>{{ $r->panti }}<small class="sub">{{ $r->tujuan }}</small></td>
                        <td class="ang">{{ $r->fitrah ? $beras((float) $r->kg) : 'Rp'.$angka($r->rp) }}</td>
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
