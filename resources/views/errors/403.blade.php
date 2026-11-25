<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 - Akses Ditolak</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; box-sizing: border-box; background: #f4f6fb; color: #1f2937; font-family: "Segoe UI", sans-serif; }
        main { max-width: 520px; padding: 36px; border-radius: 18px; background: #fff; box-shadow: 0 12px 40px rgba(15, 23, 42, .1); text-align: center; }
        h1 { margin: 0; color: #ef4444; font-size: 3rem; }
        p { line-height: 1.6; }
        a { display: inline-block; margin-top: 12px; padding: 10px 16px; border-radius: 10px; background: #3b5bdb; color: #fff; text-decoration: none; font-weight: 700; }
    </style>
</head>
<body>
    <main>
        <h1>403</h1>
        <h2>Akses Ditolak</h2>
        <p>{{ $exception->getMessage() ?: 'Maaf, Anda tidak memiliki izin untuk mengakses halaman ini.' }}</p>
        <a href="{{ auth()->user()?->isPelanggan() ? route('pos.index') : route('dashboard') }}">Kembali</a>
    </main>
</body>
</html>
