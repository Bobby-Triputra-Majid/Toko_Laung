@php
    $u = auth()->user();
    $ikon = [
        'rumah' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
        'kotak' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
        'papan' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
        'grafik' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z',
        'menu' => 'M4 6h16M4 12h16M4 18h16',
        'scan' => 'M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z',
        'panah' => 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4',
        'orang' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
    ];

    if ($u->isOwner()) {
        $warnaAktif = 'text-navy';
        $tab = [
            ['dashboard', 'Dashboard', 'rumah', ['dashboard']],
            ['barang', 'Barang', 'kotak', ['barang', 'barang.*']],
            ['stok', 'Stok', 'papan', ['stok', 'stok.*']],
            ['laporan', 'Laporan', 'grafik', ['laporan', 'laporan.*']],
            ['menu', 'Menu', 'menu', ['menu', 'pengguna', 'transfer', 'log', 'profil', 'scan', 'stok-masuk.*', 'stok-keluar.*']],
        ];
    } else {
        $warnaAktif = 'text-hijau';
        $tab = [
            ['beranda', 'Beranda', 'rumah', ['beranda']],
            ['scan', 'Scan HP', 'scan', ['scan', 'stok-masuk.*', 'stok-keluar.*']],
            ['transfer', 'Transfer', 'panah', ['transfer']],
            ['stok', 'Stok', 'papan', ['stok']],
            ['profil', 'Profil', 'orang', ['profil']],
        ];
    }
    $badgeTransfer = $u->isKaryawanCabang()
        ? \App\Models\Transfer::where('id_toko_tujuan', $u->id_toko)->where('status', 'Dikirim')->count()
        : 0;
@endphp
<nav class="flex-none z-20 bg-white border-t border-slate-200 px-1 pt-1.5 grid grid-cols-5" style="padding-bottom: max(.375rem, env(safe-area-inset-bottom))">
    @foreach ($tab as [$route, $label, $i, $pola])
        @php($aktif = request()->routeIs(...$pola))
        <a href="{{ route($route) }}" class="relative flex flex-col items-center justify-center py-1 rounded-xl transition {{ $aktif ? $warnaAktif . ' font-bold' : 'text-slate-400 hover:text-slate-600 font-medium' }}" @if($aktif) aria-current="page" @endif>
            @if ($route === 'transfer' && $badgeTransfer > 0)
                <span class="absolute top-0.5 right-3 w-4 h-4 rounded-full bg-merah text-white text-[9px] font-bold flex items-center justify-center">{{ $badgeTransfer }}</span>
            @endif
            <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="{{ $aktif ? '2.3' : '1.8' }}" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $ikon[$i] }}"/></svg>
            <span class="text-[10px]">{{ $label }}</span>
        </a>
    @endforeach
</nav>
