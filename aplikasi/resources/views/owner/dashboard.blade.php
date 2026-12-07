@extends('layouts.app')
@section('judul', 'Dashboard')

@section('konten')
@php
    $totalMasuk = $ringkas->sum('masuk');
    $totalKeluar = $ringkas->sum('keluar');
@endphp
<div class="p-4 space-y-4">
    {{-- Ringkasan Hari Ini (FR-32) --}}
    <div class="grid grid-cols-2 gap-2.5">
        <div class="bg-white rounded-2xl p-3.5 border border-slate-200 shadow-sm">
            <div class="text-[10px] font-semibold text-slate-500">Stok Masuk Hari Ini</div>
            <div class="text-xl font-extrabold text-hijau mt-1 tabular-nums">+{{ angka($totalMasuk) }}</div>
            <div class="text-[10px] text-slate-400 mt-0.5">Kemasan diterima</div>
        </div>
        <div class="bg-white rounded-2xl p-3.5 border border-slate-200 shadow-sm">
            <div class="text-[10px] font-semibold text-slate-500">Stok Keluar Hari Ini</div>
            <div class="text-xl font-extrabold text-oranye mt-1 tabular-nums">-{{ angka($totalKeluar) }}</div>
            <div class="text-[10px] text-slate-400 mt-0.5">Kemasan keluar</div>
        </div>
    </div>

    {{-- Banner Selisih Transfer (FR-19) --}}
    @if ($selisih > 0)
        <a href="{{ route('transfer', ['status' => 'Diterima dengan selisih']) }}" class="block bg-red-50 border border-red-200 rounded-2xl p-3">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-merah text-white flex items-center justify-center font-extrabold text-xs flex-none">!</div>
                    <div>
                        <div class="text-xs font-bold text-merah">{{ $selisih }} Transfer Diterima dengan Selisih</div>
                        <div class="text-[10px] text-red-700">Ketuk untuk memeriksa detail selisih (FR-19)</div>
                    </div>
                </div>
                <span class="text-xs font-bold text-merah">&rarr;</span>
            </div>
        </a>
    @endif

    {{-- Peringatan Stok Menipis (FR-26) --}}
    <div class="bg-white rounded-2xl p-3.5 border border-slate-200 shadow-sm">
        <div class="flex items-center justify-between mb-2">
            <h3 class="text-xs font-bold text-slate-900">Peringatan Stok Menipis (FR-26)</h3>
            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-100 text-oranye">{{ $menipis->count() }} Peringatan</span>
        </div>
        @if ($menipis->isEmpty())
            <p class="text-xs text-slate-500 py-2">Semua stok aktif berada di atas batas minimum.</p>
        @else
            <div class="space-y-2">
                @foreach ($menipis as $s)
                    <div class="p-2.5 rounded-xl bg-amber-50/70 border border-amber-200 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-navy text-white">{{ $s->toko->nama_toko }}</span>
                            <div class="text-xs font-bold text-slate-900 truncate mt-1">{{ $s->barang->nama_barang }}</div>
                            <div class="text-[10px] text-slate-600">Sisa: <strong class="text-merah">{{ $s->jumlah }}</strong> / Min: {{ $s->barang->stok_minimum }} {{ $s->barang->labelSatuan() }}</div>
                        </div>
                        <a href="{{ route('stok', ['q' => $s->barang->nama_barang]) }}" class="flex-none px-2.5 py-1.5 rounded-xl bg-white border border-amber-300 text-[10px] font-bold text-oranye">Cek Stok</a>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Mendekati kedaluwarsa (FR-27) --}}
    @if ($mendekatiExp->isNotEmpty())
        <div class="bg-white rounded-2xl p-3.5 border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-xs font-bold text-slate-900">Mendekati Kedaluwarsa (FR-27)</h3>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-red-100 text-merah">{{ $mendekatiExp->count() }} Item</span>
            </div>
            @foreach ($mendekatiExp as $r)
                <div class="flex items-center justify-between gap-2 py-1.5 border-b border-slate-100 last:border-0 text-[11px]">
                    <div class="min-w-0">
                        <div class="font-bold text-slate-900 truncate">{{ $r['barang']->nama_barang }}</div>
                        <div class="text-[10px] text-slate-500">{{ $r['toko']->nama_toko }} • Sisa: {{ $r['stok'] }} {{ $r['barang']->labelSatuan() }}</div>
                    </div>
                    <span class="flex-none text-[9px] font-bold px-1.5 py-0.5 rounded bg-red-100 text-merah">EXP: {{ tgl($r['exp_terdekat'], false) }}</span>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Pintasan Modul Owner --}}
    <div>
        <h3 class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Modul Pengelolaan Owner</h3>
        <div class="grid grid-cols-3 gap-2">
            @foreach ([
                ['barang', 'Data Barang', 'CRUD & QR'],
                ['pengguna', 'Akun Staf', 'FR-02/03'],
                ['transfer', 'Transfer', 'FR-20'],
                ['log', 'Log Audit', 'FR-23/25'],
                ['laporan', 'Laporan', 'PDF / Excel'],
                ['profil', 'Profil', 'Password'],
            ] as [$r, $j, $s])
                <a href="{{ route($r) }}" class="bg-white p-3 rounded-2xl border border-slate-200 shadow-sm text-center hover:bg-slate-50">
                    <div class="text-xs font-bold text-navy">{{ $j }}</div>
                    <div class="text-[9px] text-slate-500 mt-0.5">{{ $s }}</div>
                </a>
            @endforeach
        </div>
    </div>

    {{-- Aktivitas Terbaru (FR-32) --}}
    <div class="bg-white rounded-2xl p-3.5 border border-slate-200 shadow-sm">
        <div class="flex items-center justify-between mb-2">
            <h3 class="text-xs font-bold text-slate-900">Aktivitas Terbaru</h3>
            <a href="{{ route('log') }}" class="text-[11px] font-bold text-navy">Semua Log &rarr;</a>
        </div>
        <div class="space-y-2">
            @foreach ($aktivitas as $lg)
                <div class="text-[11px] border-b border-slate-100 pb-2 last:border-0 last:pb-0">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-slate-800">{{ $lg->aksi }}</span>
                        <span class="text-[9px] text-slate-400 flex-none">{{ tgl($lg->waktu) }}</span>
                    </div>
                    <p class="text-slate-600 mt-0.5">{{ $lg->keterangan }}</p>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
