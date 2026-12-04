<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title ?? 'Terjadi Kesalahan' }} — RePake</title>
    <style>
        :root {
            color-scheme: light;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
            background: #f5f5f4;
            color: #171717;
            font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif;
        }

        .card {
            width: 100%;
            max-width: 440px;
            border: 1px solid #e5e5e5;
            border-radius: 20px;
            background: #ffffff;
            padding: 32px 28px;
            text-align: center;
            box-shadow: 0 12px 40px rgba(15, 23, 42, 0.08);
        }

        .logo {
            width: 56px;
            height: 56px;
            object-fit: contain;
            margin-bottom: 16px;
        }

        .status {
            margin: 0 0 4px;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #737373;
        }

        h1 {
            margin: 0 0 8px;
            font-size: 22px;
            line-height: 1.3;
        }

        p {
            margin: 0 0 24px;
            font-size: 14px;
            line-height: 1.6;
            color: #525252;
        }

        a {
            display: inline-block;
            border-radius: 999px;
            background: #171717;
            padding: 11px 22px;
            color: #ffffff;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
        }

        a:hover {
            background: #404040;
        }
    </style>
</head>

<body>
    <main class="card">
        <img src="{{ asset('images/repake-logo.png') }}" alt="RePake" class="logo">
        <p class="status">{{ $status ?? 500 }}</p>
        <h1>{{ $title ?? 'Terjadi Kesalahan' }}</h1>
        <p>{{ $message ?? 'Terjadi kesalahan pada server. Silakan coba lagi.' }}</p>
        <a href="{{ Route::has('home') ? route('home') : url('/') }}">Kembali ke Beranda</a>
    </main>
</body>

</html>
