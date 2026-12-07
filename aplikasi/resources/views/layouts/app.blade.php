<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#1B365D">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul', 'Beranda') — Toko Laung</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
@php
    $flash = collect(['sukses', 'peringatan', 'error', 'info'])
        ->filter(fn ($k) => session()->has($k))
        ->map(fn ($k) => ['jenis' => $k, 'pesan' => session($k)])
        ->values();
    if ($errors->any()) {
        $flash->push(['jenis' => 'error', 'pesan' => $errors->first()]);
    }
@endphp
<body class="bg-slate-200 text-slate-800 antialiased select-none sm:select-auto"
      data-flash='@json($flash)'
      @if(session('buka_modal') || ($errors->any() && old('_modal'))) data-buka-modal="{{ session('buka_modal') ?? old('_modal') }}" data-buka-aksi="{{ old('_aksi') }}" @endif>

<div class="mx-auto w-full max-w-md md:max-w-2xl h-dvh bg-latar flex flex-col relative overflow-hidden md:shadow-xl">

    @auth
        @include('partials.header')
    @endauth

    <main id="app-content" class="flex-1 overflow-y-auto overflow-x-hidden mobile-scroll relative">
        @yield('konten')
    </main>

    @auth
        @include('partials.bottom-nav')
    @endauth

    <div id="toast-container" class="pointer-events-none absolute top-16 left-3 right-3 z-50 flex flex-col gap-2" aria-live="polite"></div>
</div>

{{-- Dialog konfirmasi umum (pengganti confirm() browser) --}}
<dialog id="dialog-konfirmasi" class="modal">
    <div class="p-4">
        <div class="w-10 h-10 rounded-full bg-amber-100 text-oranye flex items-center justify-center mb-3 font-extrabold">!</div>
        <h3 class="text-sm font-bold text-slate-900">Konfirmasi</h3>
        <p class="text-xs text-slate-600 mt-1" data-teks="pesan"></p>
        <div class="flex gap-2 mt-4">
            <button type="button" data-tutup class="flex-1 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
            <button type="button" data-ok class="flex-1 py-2 rounded-xl bg-navy text-xs font-bold text-white hover:bg-slate-800">Ya, Lanjutkan</button>
        </div>
    </div>
</dialog>

@auth
{{-- Popup logout sesuai prototipe --}}
<dialog id="dialog-logout" class="modal">
    <form method="POST" action="{{ route('logout') }}" class="p-4">
        @csrf
        <div class="w-10 h-10 rounded-full bg-red-100 text-merah flex items-center justify-center mb-3">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
        </div>
        <h3 class="text-sm font-bold text-slate-900">Keluar dari Sistem?</h3>
        <p class="text-xs text-slate-600 mt-1">Waktu logout Anda akan dicatat otomatis pada log aktivitas sistem (FR-01).</p>
        <div class="flex gap-2 mt-4">
            <button type="button" data-tutup class="flex-1 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
            <button type="submit" class="flex-1 py-2 rounded-xl bg-merah text-xs font-semibold text-white hover:bg-red-700">Ya, Logout</button>
        </div>
    </form>
</dialog>
@endauth

@stack('dialog')

<script type="module">
    const flash = JSON.parse(document.body.dataset.flash || '[]');
    flash.forEach((f, i) => setTimeout(() => window.toast(f.pesan, f.jenis), i * 150));
</script>
@stack('script')
</body>
</html>
