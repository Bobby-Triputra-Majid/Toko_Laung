@extends('layouts.app')
@section('judul', 'Masuk')

@section('konten')
<div class="min-h-full flex flex-col bg-latar">
    <div class="bg-navy text-white px-5 pt-6 pb-10 rounded-b-[28px] shadow-md">
        <div class="w-12 h-12 rounded-2xl bg-white/15 border border-white/25 flex items-center justify-center mb-3 shadow-inner">
            <svg class="w-7 h-7 text-amber-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
        </div>
        <h1 class="text-lg font-extrabold tracking-tight">Toko Laung</h1>
        <p class="text-xs text-slate-300 mt-0.5">Sistem Informasi Manajemen Stok Gudang</p>
        <div class="mt-3 inline-flex items-center gap-1.5 text-[10px] font-semibold px-2.5 py-1 rounded-full bg-white/10 text-emerald-300 border border-white/15">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
            <span>Toko Utama • Toko Cabang</span>
        </div>
    </div>

    <div class="px-4 -mt-5 flex-1 pb-6">
        <form method="POST" action="{{ route('login.proses') }}" class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200/80">
            @csrf
            <h2 class="text-sm font-bold text-slate-900">Masuk ke Akun Anda</h2>
            <p class="text-[11px] text-slate-500 mt-0.5">Waktu login & logout tercatat otomatis (FR-01).</p>

            @error('username')
                <div class="mt-2.5 p-2.5 rounded-xl bg-red-50 border border-red-200 text-[11px] text-merah font-medium">{{ $message }}</div>
            @enderror

            <div class="mt-3">
                <label for="username" class="block text-[11px] font-semibold text-slate-700 mb-1">Username</label>
                <input id="username" name="username" type="text" value="{{ old('username') }}" required autofocus autocomplete="username" autocapitalize="none"
                       placeholder="Masukkan username"
                       class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs focus:outline-none focus:border-navy">
            </div>
            <div class="mt-3">
                <label for="password" class="block text-[11px] font-semibold text-slate-700 mb-1">Password</label>
                <input id="password" name="password" type="password" required autocomplete="current-password"
                       placeholder="Masukkan password"
                       class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs focus:outline-none focus:border-navy">
            </div>
            <button type="submit" class="mt-4 w-full py-2.5 rounded-xl bg-navy hover:bg-slate-800 text-white text-xs font-bold shadow-sm transition">Masuk</button>
        </form>
    </div>
</div>
@endsection
