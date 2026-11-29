<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="referrer" content="no-referrer">
    <title>Kotak Surat Demo · Portal Zakat</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body style="background: #f7f8f2; min-height: 100vh; padding: 1.5rem 1rem;">
    <main style="width: min(100%, 720px); margin: 0 auto;">
        <h1 style="font-size: 1.5rem;">Kotak Surat Demo</h1>
        <div class="app-alert app-alert-error">Khusus demo: halaman ini menggantikan email. Siapa pun yang membuka halaman ini bisa memakai link reset di dalamnya.</div>

        @forelse ($surat as $item)
            <article class="app-card" style="padding: 1.25rem; margin-top: 1rem;">
                <small>{{ \Carbon\Carbon::parse($item->created_at)->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB · Kepada: {{ $item->penerima }}</small>
                <h2 style="font-size: 1.1rem; margin: 0.35rem 0;">{{ $item->subjek }}</h2>
                <p style="white-space: pre-line;">{{ $item->isi }}</p>
                <a class="btn-app btn-app-primary" href="{{ $item->tautan }}" rel="noreferrer">Buka link reset</a>
            </article>
        @empty
            <p style="margin-top: 1rem;">Belum ada surat. Minta link dari halaman <a href="{{ route('login') }}">login</a> lalu muat ulang halaman ini.</p>
        @endforelse

        <p style="margin-top: 1.5rem;"><a href="{{ route('login') }}">Kembali ke login</a></p>
    </main>
</body>
</html>
