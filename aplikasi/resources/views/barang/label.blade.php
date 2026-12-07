<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Label QR — {{ $barang->nama_barang }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>@page { size: auto; margin: 10mm; }</style>
</head>
<body class="bg-slate-100 print:bg-white text-slate-900 min-h-dvh flex flex-col items-center justify-center gap-4 p-4">
    {{-- Satu label sesuai desain prototipe (FR-10) --}}
    <div class="bg-white border-2 border-dashed border-slate-300 rounded-2xl p-4 flex flex-col items-center text-center w-56">
        <canvas data-qr="{{ $barang->kode_barcode }}" data-ukuran="140"></canvas>
        <div class="text-xs font-extrabold mt-2">{{ $barang->nama_barang }}</div>
        <div class="text-[11px] font-mono text-slate-600">{{ $barang->kode_barcode }} • {{ $barang->labelSatuan() }}</div>
    </div>

    <div class="no-print flex gap-2">
        <button type="button" onclick="window.close()" class="px-4 py-2 rounded-xl border border-slate-300 bg-white text-xs font-semibold text-slate-600">Tutup</button>
        <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl bg-navy text-white text-xs font-bold">Cetak Label</button>
    </div>

    <script type="module">
        // Dipanggil dari popup QR (iframe tersembunyi): buka dialog cetak setelah QR digambar
        if (new URLSearchParams(location.search).has('cetak')) setTimeout(() => window.print(), 300);
    </script>
</body>
</html>
