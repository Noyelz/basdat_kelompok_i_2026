<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="referrer" content="no-referrer">
    <title>Kata Sandi Baru · Portal Zakat</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body style="background: #f7f8f2; min-height: 100vh; display: grid; place-items: center; padding: 1rem;">
    <main class="app-card" style="width: min(100%, 460px); padding: 1.5rem;">
        <h1 style="font-size: 1.5rem;">Buat kata sandi baru</h1>

        @if ($errors->any())
            <div class="app-alert app-alert-error"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        <form method="POST" action="{{ route('password.update', $token) }}">
            @csrf
            <div class="app-form-group">
                <label for="password" class="app-form-label">Kata sandi baru</label>
                <input id="password" type="password" name="password" class="app-form-control" autocomplete="new-password" minlength="10" required autofocus>
                <small>Minimal 10 karakter, termasuk huruf dan angka.</small>
            </div>
            <div class="app-form-group">
                <label for="password_confirmation" class="app-form-label">Ulangi kata sandi baru</label>
                <input id="password_confirmation" type="password" name="password_confirmation" class="app-form-control" autocomplete="new-password" minlength="10" required>
            </div>
            <button type="submit" class="btn-app btn-app-primary">Simpan kata sandi</button>
        </form>

        <p style="margin-top: 1rem;"><a href="{{ route('login') }}">Kembali ke login</a></p>
    </main>
</body>
</html>
