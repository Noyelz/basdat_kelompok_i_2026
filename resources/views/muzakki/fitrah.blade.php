@extends('muzakki.layout')

<style>
    .fitrah-title {
        margin-bottom: 20px;
        color: #325c1c;
        font-family: Georgia, 'Times New Roman', serif !important;
        font-size: 40px;
        font-weight: 700;
        line-height: 1.12;
        letter-spacing: -0.04em;
    }
    .form-label {
        margin-bottom: 20px;
        color: #325c1c;
        font-family: Georgia, 'Times New Roman', serif !important;
        font-size: 20px;
        font-weight: 700;
        line-height: 1.12;
        letter-spacing: -0.04em;
    }
    .h5-title {
        color: #325c1c;
        font-family: Georgia, 'Times New Roman', serif !important;
        font-size: 20px;
        font-weight: 700;
        line-height: 1.12;
        letter-spacing: -0.04em;
    }
</style>

@section('content')
<div class="row justify-content-center"><div class="col-lg-9">
    <h1 class="fitrah-title">Pesan zakat fitrah</h1>
    <p class="text-muted">Berat acuan saat ini {{ $bobot ?? '—' }} kg per jiwa. Harga akhir dihitung ulang oleh server dari lot beras yang tersedia dan dikunci setelah pesanan dibuat.</p>

    @if ($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    @if ($beras->isEmpty() || $panti->isEmpty() || ! $bobot)
        <div class="alert alert-warning">Pesanan fitrah belum dibuka. Panitia perlu menyiapkan stok beras, memverifikasi panti, dan admin perlu mengaktifkan wilayah sebelum batas checkout.</div>
    @else
        <div class="card border-0 shadow-sm"><div class="card-body p-4">
            <form method="POST" action="{{ route('muzakki.fitrah.store') }}" class="row g-3">
                @csrf
                <div class="col-12"><label class="form-label" for="jumlah-jiwa">Jumlah jiwa</label><input id="jumlah-jiwa" type="number" name="jumlah_jiwa" class="form-control" min="1" max="50" value="{{ old('jumlah_jiwa', 1) }}" required><small class="text-muted">Kebutuhan: <span id="kebutuhan-beras">{{ number_format((float) old('jumlah_jiwa', 1) * (float) $bobot, 2, ',', '.') }}</span> kg.</small></div>
                <fieldset class="col-12">
                    <legend class="h5-title">Pilih panti tujuan</legend>
                    <p class="small text-muted">Hanya panti terverifikasi dengan wilayah, jarak rute, dan kapasitas penerimaan yang siap ditampilkan.</p>
                    <p class="small">Urutan panti dari yang paling sedikit menerima beras per penerima. <button type="button" id="pilih-otomatis" class="btn btn-sm btn-outline-success">Pilih otomatis</button></p>
                    <div class="choice-grid">
                        @foreach ($panti as $item)
                            @php($persen = (float) $item->fitrah_masuk > 0 ? (float) $item->fitrah_selesai / (float) $item->fitrah_masuk * 100 : null)
                            <label class="choice-card panti-choice" data-kapasitas="{{ $item->kapasitas_penerimaan_kg }}" data-gudang="{{ $item->gudang_id }}" data-nama-gudang="{{ $item->nama_gudang }}">
                                <input type="radio" name="yayasan_id" value="{{ $item->id }}" @checked(old('yayasan_id', $otomatisId) == $item->id) required>
                                <span>
                                    <strong>{{ $item->nama }}</strong><small class="d-block">Terverifikasi · {{ $item->kota_kabupaten }}, {{ $item->provinsi }} · {{ $item->jumlah_mustahik_layak }} penerima layak</small>
                                    <small class="d-block">Dikirim dari {{ $item->nama_gudang }}</small>
                                    <small class="panti-otomatis d-block fw-bold text-success" hidden>Dipilih otomatis: paling sedikit menerima beras</small>
                                    @if ($permintaan->has($item->id))@include('partials.permintaan-panti', ['minta' => $permintaan[$item->id]])@endif
                                    <small class="d-block">Kapasitas per kunjungan: {{ number_format($item->kapasitas_penerimaan_kg, 2, ',', '.') }} kg · maksimal {{ min(50, (int) bcdiv($item->kapasitas_penerimaan_kg, $bobot, 0)) }} jiwa per pesanan</small>
                                    <small class="panti-status d-block"></small>
                                    @if ($item->kebutuhan_saat_ini)<small class="d-block">Kebutuhan: {{ $item->kebutuhan_saat_ini }}</small>@endif
                                    <small class="d-block">Fitrah terkumpul {{ number_format($item->fitrah_masuk, 2, ',', '.') }} kg · selesai {{ number_format($item->fitrah_selesai, 2, ',', '.') }} kg · {{ $persen === null ? 'persentase belum ada data' : number_format($persen, 1, ',', '.') . '% selesai' }}</small>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <p id="kapasitas-tidak-cukup" class="text-danger small mt-2" role="status" hidden></p>
                </fieldset>
                <fieldset class="col-12">
                    <legend class="h5-title">Pilih jenis beras</legend>
                    <p class="small text-muted">Beras dikirim dari gudang provinsi panti yang dipilih, jadi stok mengikuti gudang tersebut. Harga mengikuti gudang tersebut; beras termurah yang stoknya cukup dipilih otomatis. Harga akhir bisa berubah bila pesanan memakai beberapa lot.</p>
                    <div class="choice-grid" id="pilihan-beras">
                        @foreach ($beras as $item)
                            <label class="choice-card rice-choice" data-katalog="{{ $item->id }}">
                                <input type="radio" name="katalog_beras_id" value="{{ $item->id }}" @checked(old('katalog_beras_id', $beras->first()->id) == $item->id) required>
                                <span><strong>{{ $item->nama_beras }}</strong><small class="rice-price d-block">Harga tampil setelah memilih panti</small><small class="rice-status d-block">Pilih panti terlebih dahulu</small></span>
                            </label>
                        @endforeach
                    </div>
                    <p id="stok-tidak-cukup" class="text-danger small mt-2" hidden>Tidak ada jenis beras dengan stok cukup di gudang panti ini untuk jumlah jiwa tersebut. Kurangi jumlah jiwa atau pilih panti lain.</p>
                </fieldset>
                <div class="col-12"><label class="form-label">Titip doa (opsional)</label><textarea name="catatan_doa" class="form-control" rows="2" maxlength="1000">{{ old('catatan_doa') }}</textarea></div>
                <div class="col-12"><div class="alert alert-info mb-0">Rincian final memisahkan harga pokok beras, margin penyedia beras, biaya admin, dan ongkos kirim. Pesanan berlaku 30 menit untuk konfirmasi pembayaran.</div></div>
                <div class="col-12"><button id="buat-pesanan-fitrah" type="submit" class="btn btn-success w-100">Buat pesanan & lihat rincian harga</button></div>
            </form>
        </div></div>
    @endif
</div></div>
@endsection

@push('scripts')
<script>
const jumlahJiwaFitrah = document.getElementById('jumlah-jiwa');
const pilihanBeras = [...document.querySelectorAll('.rice-choice')];
const pilihanPanti = [...document.querySelectorAll('.panti-choice')];
const tombolPesananFitrah = document.getElementById('buat-pesanan-fitrah');
const bobotFitrah = @json((float) $bobot);
const stokPerGudang = @json($stokPerGudang);
const hargaPerGudang = @json($hargaPerGudang);
// Pilihan beras yang dibuat pengguna (atau dipulihkan setelah validasi gagal) tidak ditimpa pilihan otomatis.
let berasDipilihManual = @json(old('katalog_beras_id') !== null);
const formatKg = (n) => new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(n);

let pantiDipilihManual = @json(old('yayasan_id') !== null);

// Panti pertama (paling kekurangan) yang kapasitas dan stok gudangnya cukup.
function pilihPantiOtomatis(kebutuhan) {
    const cocok = pilihanPanti.find((kartu) => Number(kartu.dataset.kapasitas) * 100 >= Math.round(kebutuhan * 100)
        && Object.values(stokPerGudang[kartu.dataset.gudang] || {}).some((stok) => Math.round(Number(stok) * 100) >= Math.round(kebutuhan * 100)));
    for (const kartu of pilihanPanti) kartu.querySelector('.panti-otomatis').hidden = pantiDipilihManual || kartu !== cocok;
    if (!pantiDipilihManual && cocok) cocok.querySelector('input').checked = true;
}

function perbaruiPilihanFitrah() {
    const jiwa = Number(jumlahJiwaFitrah.value);
    const kebutuhan = Number.isInteger(jiwa) && jiwa >= 1 && jiwa <= 50 ? jiwa * bobotFitrah : Infinity;
    document.getElementById('kebutuhan-beras').textContent = Number.isFinite(kebutuhan) ? formatKg(kebutuhan) : '—';

    pilihPantiOtomatis(kebutuhan);
    // Stok beras mengikuti gudang provinsi panti yang dipilih.
    const pantiTerpilih = pilihanPanti.find((kartu) => kartu.querySelector('input').checked);
    const gudang = pantiTerpilih ? pantiTerpilih.dataset.gudang : null;
    const namaGudang = pantiTerpilih ? pantiTerpilih.dataset.namaGudang : '';
    let pertamaCukup = null;
    let hargaTermurah = Infinity;
    for (const kartu of pilihanBeras) {
        const radio = kartu.querySelector('input');
        const status = kartu.querySelector('.rice-status');
        const harga = gudang ? Number((hargaPerGudang[gudang] || {})[kartu.dataset.katalog] || 0) : 0;
        kartu.querySelector('.rice-price').textContent = harga
            ? `Mulai Rp${formatKg(harga)}/kg`
            : (gudang ? 'Tidak tersedia di gudang ini' : 'Harga tampil setelah memilih panti');
        if (!gudang) {
            radio.disabled = true;
            kartu.classList.add('choice-unavailable');
            status.textContent = 'Pilih panti terlebih dahulu';
            continue;
        }
        const tersedia = Number((stokPerGudang[gudang] || {})[kartu.dataset.katalog] || 0);
        const cukup = Math.round(tersedia * 100) >= Math.round(kebutuhan * 100);
        radio.disabled = !cukup;
        kartu.classList.toggle('choice-unavailable', !cukup);
        status.textContent = cukup
            ? `Tersedia ${formatKg(tersedia)} kg di ${namaGudang}`
            : `Stok belum cukup di ${namaGudang} (tersedia ${formatKg(tersedia)} kg)`;
        if (cukup && harga < hargaTermurah) {
            hargaTermurah = harga;
            pertamaCukup = radio;
        }
    }
    const adaPilihanSah = pilihanBeras.some((kartu) => kartu.querySelector('input:checked:not(:disabled)'));
    if ((!berasDipilihManual || !adaPilihanSah) && pertamaCukup) {
        pertamaCukup.checked = true;
    }
    let adaPantiCukup = false;
    let pantiTerpilihTidakCukup = false;
    for (const kartu of pilihanPanti) {
        const radio = kartu.querySelector('input');
        const cukup = Math.round(Number(kartu.dataset.kapasitas) * 100) >= Math.round(kebutuhan * 100);
        radio.disabled = !cukup;
        kartu.classList.toggle('choice-unavailable', !cukup);
        kartu.querySelector('.panti-status').textContent = cukup ? 'Kapasitas cukup' : 'Kapasitas tidak cukup untuk jumlah jiwa ini';
        adaPantiCukup ||= cukup;
        pantiTerpilihTidakCukup ||= radio.checked && !cukup;
    }
    const pesanKapasitas = document.getElementById('kapasitas-tidak-cukup');
    pesanKapasitas.hidden = adaPantiCukup && !pantiTerpilihTidakCukup;
    pesanKapasitas.textContent = adaPantiCukup
        ? 'Kapasitas panti yang dipilih tidak cukup. Kurangi jumlah jiwa atau pilih panti lain.'
        : 'Tidak ada panti dengan kapasitas cukup untuk jumlah jiwa ini. Kurangi jumlah jiwa atau hubungi panitia.';
    tombolPesananFitrah.disabled = !gudang || !pertamaCukup || !adaPantiCukup || pantiTerpilihTidakCukup;
    document.getElementById('stok-tidak-cukup').hidden = !gudang || !!pertamaCukup;
}

if (jumlahJiwaFitrah) {
    jumlahJiwaFitrah.addEventListener('input', perbaruiPilihanFitrah);
    jumlahJiwaFitrah.addEventListener('change', perbaruiPilihanFitrah);
    for (const kartu of pilihanPanti) {
        kartu.querySelector('input').addEventListener('change', perbaruiPilihanFitrah);
    }
    for (const kartu of pilihanBeras) {
        kartu.querySelector('input').addEventListener('change', () => { berasDipilihManual = true; });
    }
    for (const kartu of pilihanPanti) {
        // 'click' mendahului 'change', sehingga pilihan pengguna tidak ditimpa.
        kartu.querySelector('input').addEventListener('click', () => { pantiDipilihManual = true; perbaruiPilihanFitrah(); });
    }
    document.getElementById('pilih-otomatis').addEventListener('click', () => {
        pantiDipilihManual = false;
        berasDipilihManual = false;
        perbaruiPilihanFitrah();
    });
    window.addEventListener('pageshow', perbaruiPilihanFitrah);
    perbaruiPilihanFitrah();
}
</script>
@endpush
