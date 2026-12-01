<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peta Persebaran Zakat · Portal Zakat</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <style>
        body { background:#f9f8f0; color:#263b20; margin:0; }
        .atas { background:#325c1c; color:#fff; padding:12px 20px; display:flex; justify-content:space-between; align-items:center; gap:12px; }
        .atas a { color:#ffc933; font-weight:700; text-decoration:none; }
        .isi { max-width:1500px; margin:0 auto; padding:16px; }
        h1 { font-family:Georgia,serif; color:#325c1c; margin:0 0 10px; font-size:28px; }
        .saring { display:flex; flex-wrap:wrap; gap:10px; margin-bottom:10px; }
        .saring label { font-size:12px; font-weight:700; display:grid; gap:3px; }
        .saring select { padding:6px 10px; border:1px solid #c9dcbc; border-radius:10px; background:#fff; min-width:120px; }
        .susun { display:block; }
        .kartu { background:#fff; border:1px solid #c9dcbc; border-radius:18px; padding:12px; }
        #remah { font-size:14px; margin-bottom:6px; }
        #remah button { border:0; background:#eef4e9; color:#325c1c; border-radius:999px; padding:5px 12px; font-weight:700; cursor:pointer; }
        #panggung { height:min(68vh,640px); min-height:380px; border-radius:14px; background:linear-gradient(#dfeef5,#eef6f0); overflow:hidden; }
        #panggung canvas { width:100%; height:100%; display:block; touch-action:none; }
        #legenda { display:flex; flex-wrap:wrap; gap:6px 14px; font-size:12px; margin-top:10px; align-items:center; }
        #legenda span { display:flex; align-items:center; gap:5px; }
        #legenda i { width:14px; height:14px; border-radius:4px; display:inline-block; }
        #legenda i.arsir { background-image:repeating-linear-gradient(45deg,transparent 0 3px,#8f8a78 3px 5px); }
        #panel { max-height:calc(min(68vh,640px) + 90px); overflow:auto; }
        #panel h2 { font-family:Georgia,serif; color:#325c1c; margin:0 0 6px; }
        #panel h3 { font-size:14px; margin:14px 0 4px; }
        #panel ol { margin:0; padding-left:20px; font-size:13px; line-height:1.7; }
        #panel ol span { float:right; font-weight:700; }
        .artinya { background:#fff7dc; border-left:4px solid #ffc933; border-radius:8px; padding:8px 10px; font-size:13px; }
        .cakupan { font-size:42px; font-weight:800; color:#325c1c; line-height:1; }
        .redup { color:#5b6b52; font-size:12px; }
        .ukur { background:#eef4e9; border-radius:12px; padding:10px; margin-top:8px; }
        .ukur .besar { font-size:20px; font-weight:800; color:#325c1c; }
        .bar { height:8px; background:#fff; border-radius:99px; overflow:hidden; margin-top:6px; }
        .bar i { display:block; height:100%; background:#325c1c; }
        #tip { position:fixed; z-index:20; pointer-events:none; background:#263b20; color:#fff; border-radius:10px; padding:8px 10px; font-size:12px; max-width:250px; line-height:1.5; }
        .ringkas { display:grid; grid-template-columns:auto 1fr 1fr; gap:28px; align-items:center; padding:18px 4px 22px; border-bottom:1px solid #d9e4cf; margin-bottom:16px; }
        .ringkas h1 { margin:0; }
        .ringkas .sub { color:#5b6b52; font-size:13px; margin:2px 0 14px; }
        .lingkaran { display:flex; align-items:center; gap:18px; }
        .lingkaran-angka { font:800 9px 'Plus Jakarta Sans',sans-serif; fill:#263b20; }
        .lingkaran-label { font:600 3.2px 'Plus Jakarta Sans',sans-serif; fill:#5b6b52; }
        .lingkaran-ket { list-style:none; margin:0; padding:0; font-size:14px; line-height:1.9; }
        .lingkaran-ket i { display:inline-block; width:11px; height:11px; border-radius:2px; margin-right:8px; vertical-align:-1px; }
        .lingkaran-ket .redup { font-size:12px; }
        .angka { border-left:3px solid #325c1c; padding-left:16px; }
        .angka.maal { border-color:#ffc933; }
        .angka small { display:block; color:#5b6b52; font-size:12px; text-transform:uppercase; letter-spacing:.06em; font-weight:700; }
        .angka strong { display:block; font-family:Georgia,serif; font-size:34px; color:#263b20; line-height:1.15; margin:4px 0; }
        .angka span { font-size:13px; color:#5b6b52; }
        @media (max-width:1000px) { .ringkas { grid-template-columns:1fr; } }
    </style>
    @vite('resources/js/peta/main.js')
</head>
<body>
    <header class="atas">
        <strong>Portal Zakat · Analitik</strong>
        <a href="{{ route('home') }}">← Kembali ke dashboard</a>
    </header>
    <div class="isi" id="peta-zakat" data-url="{{ route('analitik.peta.data') }}" data-geo="{{ asset('geo') }}">
        @if ($ringkasan)
            <section class="ringkas">
                <div>
                    <h1>Indonesia</h1>
                    <p class="sub">Sejak Januari 2024 · {{ $ringkasan['provinsi_menerima'] }} provinsi, {{ number_format($ringkasan['panti_menerima'], 0, ',', '.') }} panti menerima @if ($ringkasan['etl']) · data per {{ \Carbon\CarbonImmutable::parse($ringkasan['etl'], 'UTC')->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H.i') }} WIB @endif</p>
                    @include('analitik._lingkaran', ['cakupan' => $ringkasan['wilayah'], 'ukuran' => 150])
                </div>
                <div class="angka">
                    <small>Zakat fitrah tersalur</small>
                    <strong>{{ \App\Support\AnalitikDw::beras($ringkasan['fitrah']['kg_tersalur']) }} beras</strong>
                    <span>dari {{ \App\Support\AnalitikDw::beras($ringkasan['fitrah']['kg']) }} yang dibayarkan · {{ number_format($ringkasan['fitrah']['transaksi'], 0, ',', '.') }} transaksi</span>
                </div>
                <div class="angka maal">
                    <small>Zakat maal tersalur</small>
                    <strong>{{ \App\Support\AnalitikDw::rupiah($ringkasan['maal']['rp_tersalur']) }}</strong>
                    <span>dari {{ \App\Support\AnalitikDw::rupiah($ringkasan['maal']['rp']) }} yang dibayarkan · {{ number_format($ringkasan['maal']['transaksi'], 0, ',', '.') }} transaksi</span>
                </div>
            </section>
        @else
            <h1>Peta persebaran zakat</h1>
            <p class="redup">Ringkasan belum tersedia. Jalankan <code>php artisan app:etl-dw</code>.</p>
        @endif
        <div class="saring">
            <label>Tahun<select id="f-tahun"><option value="">Semua</option>@foreach ($tahun as $t)<option value="{{ $t }}">{{ $t }}</option>@endforeach</select></label>
            <label>Kuartal<select id="f-kuartal"><option value="">Semua</option>@for ($i = 1; $i <= 4; $i++)<option value="{{ $i }}">Kuartal {{ $i }}</option>@endfor</select></label>
            <label>Bulan<select id="f-bulan"><option value="">Semua</option>@foreach (['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'] as $i => $bulan)<option value="{{ $i + 1 }}">{{ $bulan }}</option>@endforeach</select></label>
            <label>Hari<select id="f-hari"><option value="">Semua</option>@for ($i = 1; $i <= 31; $i++)<option value="{{ $i }}">{{ $i }}</option>@endfor</select></label>
            <label>Jenis zakat<select id="f-jenis"><option value="">Fitrah + Maal</option><option value="fitrah">Fitrah</option><option value="mal">Maal</option></select></label>
            <label>Warnai berdasarkan<select id="f-warna"><option value="uang">Uang</option><option value="beras">Beras</option></select></label>
        </div>
        <div class="susun">
            <div class="kartu">
                <div id="remah"></div>
                <div id="panggung" role="img" aria-label="Peta Indonesia persebaran zakat"></div>
                <div id="legenda"></div>
            </div>
        </div>
        <p class="redup">Angka diambil dari transaksi di website (zakat yang sudah dibayar; nilai fitrah = nilai berasnya). Batas wilayah © Badan Informasi Geospasial, dipakai untuk pendidikan non-komersial, diolah dari github.com/dmxsan/indonesia-admin-boundaries. Ilustrasi pakaian adat disederhanakan.</p>
    </div>
    <div id="tip" hidden></div>
</body>
</html>
