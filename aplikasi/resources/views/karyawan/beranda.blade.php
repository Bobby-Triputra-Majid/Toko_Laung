@extends('layouts.app')
@section('judul', 'Beranda')

@section('konten')
@php($isUtama = $toko->isUtama())
<div class="p-4 space-y-4">
    @if ($transferMasuk->isNotEmpty())
        <a href="{{ route('transfer') }}" class="block bg-amber-50 border border-amber-300 rounded-2xl p-3 shadow-sm">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-oranye text-white flex items-center justify-center flex-none">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>
                    </div>
                    <div>
                        <div class="text-xs font-bold text-slate-900">{{ $transferMasuk->count() }} Pengiriman Transfer Tiba</div>
                        <div class="text-[11px] text-amber-800">Ketuk untuk konfirmasi penerimaan barang (FR-18)</div>
                    </div>
                </div>
                <span class="text-xs font-bold text-oranye">&rarr;</span>
            </div>
        </a>
    @endif

    <div>
        <h2 class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Aksi Cepat Gudang ({{ $toko->nama_toko }})</h2>
        <div class="grid grid-cols-2 gap-2.5">
            @if ($isUtama)
                <a href="{{ route('scan', ['mode' => 'masuk']) }}" class="bg-white hover:bg-emerald-50/50 border border-slate-200 rounded-2xl p-3.5 shadow-sm transition">
                    <div class="w-9 h-9 rounded-xl bg-emerald-100 text-hijau flex items-center justify-center mb-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    </div>
                    <div class="text-xs font-bold text-slate-900">Stok Masuk</div>
                    <div class="text-[10px] text-slate-500 mt-0.5">Scan supplier / form</div>
                </a>
            @endif

            <a href="{{ route('scan', ['mode' => 'keluar']) }}" class="bg-white hover:bg-amber-50/50 border border-slate-200 rounded-2xl p-3.5 shadow-sm transition">
                <div class="w-9 h-9 rounded-xl bg-amber-100 text-oranye flex items-center justify-center mb-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 12H4"/></svg>
                </div>
                <div class="text-xs font-bold text-slate-900">Stok Keluar</div>
                <div class="text-[10px] text-slate-500 mt-0.5">Etalase, grosir, rusak</div>
            </a>

            <a href="{{ route('transfer') }}" class="bg-white hover:bg-slate-50 border border-slate-200 rounded-2xl p-3.5 shadow-sm transition">
                <div class="w-9 h-9 rounded-xl bg-blue-100 text-navy flex items-center justify-center mb-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                </div>
                <div class="text-xs font-bold text-slate-900">{{ $isUtama ? 'Kirim Transfer' : 'Terima Transfer' }}</div>
                <div class="text-[10px] text-slate-500 mt-0.5">{{ $isUtama ? 'Kirim ke Toko Cabang' : 'Konfirmasi kiriman' }}</div>
            </a>

            <a href="{{ route('stok') }}" class="bg-white hover:bg-slate-50 border border-slate-200 rounded-2xl p-3.5 shadow-sm transition">
                <div class="w-9 h-9 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center mb-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                </div>
                <div class="text-xs font-bold text-slate-900">Stok & Riwayat</div>
                <div class="text-[10px] text-slate-500 mt-0.5">{{ $jumlahBarang }} barang terdaftar</div>
            </a>

            @unless ($isUtama)
                <a href="{{ route('profil') }}" class="bg-white hover:bg-slate-50 border border-slate-200 rounded-2xl p-3.5 shadow-sm transition">
                    <div class="w-9 h-9 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center mb-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    </div>
                    <div class="text-xs font-bold text-slate-900">Profil</div>
                    <div class="text-[10px] text-slate-500 mt-0.5">Password & logout</div>
                </a>
            @endunless
        </div>
    </div>

    @include('partials.daftar-prioritas', ['prioritas' => $prioritas, 'idToko' => $toko->id_toko])
</div>
@endsection
