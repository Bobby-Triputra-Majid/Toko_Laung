@extends('layouts.app')
@section('judul', 'Profil')

@section('konten')
<div class="p-4 space-y-4">
    <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm flex items-center gap-3">
        <div class="w-12 h-12 flex-none rounded-2xl bg-navy text-white font-extrabold text-base flex items-center justify-center">{{ mb_substr($user->nama, 0, 1) }}</div>
        <div class="min-w-0">
            <h2 class="text-sm font-bold text-slate-900 truncate">{{ $user->nama }}</h2>
            <p class="text-xs text-slate-500">{{ '@' . $user->username }} • {{ $user->labelPeran() }}</p>
            <span class="inline-block mt-1 text-[10px] font-semibold px-2 py-0.5 rounded-full bg-emerald-100 text-hijau">
                Akses: {{ $user->isOwner() ? 'Semua Toko (Toko Utama & Cabang)' : $user->toko->nama_toko }}
            </span>
        </div>
    </div>

    <form method="POST" action="{{ route('profil.password') }}" class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm space-y-3">
        @csrf @method('PUT')
        <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Ubah Password Sendiri (FR-05)</h3>
        <div>
            <label for="password_lama" class="block text-[11px] font-semibold text-slate-700 mb-1">Password Lama</label>
            <input id="password_lama" name="password_lama" type="password" required autocomplete="current-password" placeholder="Masukkan password saat ini"
                   class="w-full px-3 py-2 rounded-xl border {{ $errors->has('password_lama') ? 'border-merah' : 'border-slate-300' }} text-xs focus:outline-none focus:border-navy">
            @error('password_lama') <p class="text-[10px] text-merah mt-1">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password_baru" class="block text-[11px] font-semibold text-slate-700 mb-1">Password Baru</label>
            <input id="password_baru" name="password_baru" type="password" required minlength="6" autocomplete="new-password" placeholder="Minimal 6 karakter"
                   class="w-full px-3 py-2 rounded-xl border {{ $errors->has('password_baru') ? 'border-merah' : 'border-slate-300' }} text-xs focus:outline-none focus:border-navy">
            @error('password_baru') <p class="text-[10px] text-merah mt-1">{{ $message }}</p> @enderror
        </div>
        <button type="submit" class="w-full py-2.5 rounded-xl bg-navy hover:bg-slate-800 text-white text-xs font-bold transition">Simpan Password Baru</button>
    </form>

    <button type="button" data-buka="dialog-logout" class="w-full py-3 rounded-2xl bg-red-50 hover:bg-red-100 border border-red-200 text-merah text-xs font-bold flex items-center justify-center gap-2 transition">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
        <span>Logout dari Aplikasi</span>
    </button>
</div>
@endsection
