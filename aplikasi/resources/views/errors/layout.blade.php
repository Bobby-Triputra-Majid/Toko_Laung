<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $judul }} — Toko Laung</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-latar min-h-dvh flex items-center justify-center p-6 text-slate-800">
    <div class="max-w-sm w-full bg-white rounded-2xl border border-slate-200 shadow-sm p-6 text-center">
        <div class="text-4xl font-extrabold text-navy">{{ $kode }}</div>
        <h1 class="text-sm font-bold mt-2">{{ $judul }}</h1>
        <p class="text-xs text-slate-500 mt-1">{{ $pesan }}</p>
        <a href="{{ url('/') }}" class="inline-block mt-4 px-4 py-2 rounded-xl bg-navy text-white text-xs font-bold">Kembali ke Beranda</a>
    </div>
</body>
</html>
