@extends('panitia.layout')

@section('content')
@php($kg = fn ($n) => number_format((float) $n, 2, ',', '.').' kg')
<h1 style="color:#325c1c; font-family: Georgia, 'Times New Roman', serif; font-weight:700;">Stok beras di 38 gudang</h1>
<p class="text-muted">Satu gudang di ibu kota tiap provinsi. <strong>Tersedia</strong> = stok di gudang dikurangi beras yang ditahan pesanan.</p>

<div class="row g-3 mb-4">
    @foreach (['Stok di semua gudang' => $kg($total['sisa_kg']), 'Ditahan pesanan' => $kg($total['reservasi_kg']), 'Tersedia' => $kg($total['tersedia_kg']), 'Gudang berisi' => $total['terisi'].' dari '.$daftar->count()] as $judul => $nilai)
        <div class="col-sm-6 col-lg-3"><div class="card border-0 shadow-sm h-100"><div class="card-body"><small class="text-muted">{{ $judul }}</small><div class="h4 mb-0">{{ $nilai }}</div></div></div></div>
    @endforeach
</div>

<section class="card border-0 shadow-sm"><div class="card-body">
    <div class="d-flex flex-wrap gap-3 align-items-center mb-3">
        <input type="search" id="cari-gudang" class="form-control" style="max-width:320px" placeholder="Cari provinsi atau kota" aria-label="Cari provinsi atau kota">
        <label class="small"><input type="checkbox" id="hanya-kosong"> Tampilkan hanya gudang kosong</label>
        <a href="{{ route('panitia.gudang.index') }}" class="btn btn-sm btn-outline-success ms-auto">Catat beras masuk</a>
    </div>
    <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Provinsi & gudang</th><th>Jenis beras (tersedia)</th><th class="text-end">Stok</th><th class="text-end">Ditahan</th><th class="text-end">Tersedia</th></tr></thead><tbody>
        @foreach ($daftar as $gudang)
            <tr class="baris-gudang" data-cari="{{ strtolower($gudang->provinsi.' '.$gudang->kota_kabupaten.' '.$gudang->nama) }}" data-kosong="{{ (float) $gudang->sisa_kg > 0 ? '0' : '1' }}">
                <td><strong>{{ $gudang->provinsi }}</strong><small class="d-block text-muted">{{ $gudang->nama }} · {{ $gudang->kota_kabupaten }}</small></td>
                <td>
                    @forelse ($gudang->rincian as $beras)
                        <small class="d-block">{{ $beras->nama_beras }}: {{ $kg($beras->tersedia_kg) }}</small>
                    @empty
                        <span class="badge text-bg-warning">Kosong</span>
                    @endforelse
                </td>
                <td class="text-end">{{ $kg($gudang->sisa_kg) }}</td>
                <td class="text-end">{{ $kg($gudang->reservasi_kg) }}</td>
                <td class="text-end"><strong>{{ $kg($gudang->tersedia_kg) }}</strong></td>
            </tr>
        @endforeach
    </tbody></table></div>
</div></section>
@endsection

@push('scripts')
<script>
const cariGudang = document.getElementById('cari-gudang');
const hanyaKosong = document.getElementById('hanya-kosong');
function saringGudang() {
    const kata = cariGudang.value.trim().toLowerCase();
    for (const baris of document.querySelectorAll('.baris-gudang')) {
        baris.hidden = !baris.dataset.cari.includes(kata) || (hanyaKosong.checked && baris.dataset.kosong !== '1');
    }
}
cariGudang.addEventListener('input', saringGudang);
hanyaKosong.addEventListener('change', saringGudang);
</script>
@endpush
