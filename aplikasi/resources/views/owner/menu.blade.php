@extends('layouts.app')
@section('judul', 'Menu')

@section('konten')
<div class="p-4 space-y-2.5">
    <h2 class="text-sm font-bold text-slate-900 mb-1">Menu Manajemen Owner</h2>
    @foreach ([
        ['pengguna', 'Kelola Akun Karyawan (FR-02, FR-03)', 'Tambah akun, atur toko penugasan, reset password'],
        ['transfer', 'Monitoring Transfer Antar Toko (FR-20)', 'Pantau status pengiriman & selisih barang'],
        ['log', 'Log Aktivitas Sistem (FR-23, FR-25)', 'Audit login, logout & seluruh perubahan stok'],
        ['profil', 'Profil & Ubah Password (FR-05)', 'Pengaturan akun Owner & Logout'],
        ['scan', 'Catat Stok Masuk / Keluar (FR-11, FR-12)', 'Scan barcode atau form untuk gudang pilihan'],
    ] as [$r, $j, $s])
        <a href="{{ route($r) }}" class="w-full bg-white p-3.5 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between gap-2">
            <div>
                <div class="text-xs font-bold text-slate-900">{{ $j }}</div>
                <div class="text-[11px] text-slate-500">{{ $s }}</div>
            </div>
            <span class="text-xs font-bold text-navy">&rarr;</span>
        </a>
    @endforeach
</div>
@endsection
