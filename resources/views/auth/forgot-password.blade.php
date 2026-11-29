<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Kata Sandi · Portal Zakat</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body style="background: #f7f8f2; min-height: 100vh; display: grid; place-items: center; padding: 1rem;">
    <main class="app-card" style="width: min(100%, 460px); padding: 1.5rem;">
        <h1 style="font-size: 1.5rem;">Lupa kata sandi</h1>
        <p>Masukkan email akun Anda. Kami kirim link untuk membuat kata sandi baru.</p>

        @if (session('success'))
            <div class="app-alert app-alert-success">
                {{ session('success') }}
                <br><a href="{{ url('/kotak-surat-demo') }}">Buka Kotak Surat Demo</a>
            </div>
        @endif
        @if ($errors->any())
            <div class="app-alert app-alert-error"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        <form method="POST" action="{{ route('password.email') }}">
            @csrf
            <div class="app-form-group">
                <label for="email" class="app-form-label">Alamat email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" class="app-form-control" autocomplete="email" required autofocus>
            </div>
            <button type="submit" class="btn-app btn-app-primary">Kirim link reset</button>
        </form>

        <p style="margin-top: 1rem;"><a href="{{ route('login') }}">Kembali ke login</a></p>
    </main>
</body>
</html>
