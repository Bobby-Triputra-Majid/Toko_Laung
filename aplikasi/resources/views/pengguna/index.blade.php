@extends('layouts.app')
@section('judul', 'Akun Karyawan')

@section('konten')
<div class="p-4 space-y-3">
    <div class="flex items-center justify-between gap-2">
        @include('partials.judul', ['judul' => 'Akun Karyawan (FR-02)', 'sub' => 'Batasi akses karyawan per lokasi toko'])
        <button type="button" data-buka="modal-tambah" class="flex-none px-3 py-2 rounded-xl bg-navy text-white text-xs font-bold">+ Karyawan</button>
    </div>

    <div class="space-y-2.5">
        @forelse ($karyawan as $k)
            <div class="bg-white rounded-2xl p-3.5 border {{ $k->aktif ? 'border-slate-200' : 'border-red-200 bg-red-50/30' }} shadow-sm space-y-2">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-slate-900">{{ $k->nama }}</div>
                        <div class="text-[11px] text-slate-500">{{ '@' . $k->username }} • <strong>{{ $k->toko->nama_toko }}</strong></div>
                    </div>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full flex-none {{ $k->aktif ? 'bg-emerald-100 text-hijau' : 'bg-red-100 text-merah' }}">{{ $k->aktif ? 'Aktif' : 'Nonaktif' }}</span>
                </div>
                <div class="grid grid-cols-3 gap-1.5 pt-1">
                    <button type="button" data-buka="modal-ubah" data-aksi="{{ route('pengguna.update', $k) }}"
                            data-isi="{{ json_encode(['nama' => $k->nama, 'username' => $k->username, 'id_toko' => (string) $k->id_toko]) }}"
                            class="py-1.5 rounded-xl bg-slate-100 text-[11px] font-bold text-slate-700">Ubah</button>
                    <button type="button" data-buka="modal-reset" data-aksi="{{ route('pengguna.reset', $k) }}" data-isi="{{ json_encode(['nama' => $k->nama]) }}"
                            class="py-1.5 rounded-xl bg-amber-50 text-[11px] font-bold text-oranye">Reset Pass</button>
                    <form method="POST" action="{{ route('pengguna.aktif', $k) }}">
                        @csrf
                        <button type="submit" class="w-full py-1.5 rounded-xl {{ $k->aktif ? 'bg-red-50 text-merah' : 'bg-emerald-50 text-hijau' }} text-[11px] font-bold">{{ $k->aktif ? 'Nonaktif' : 'Aktifkan' }}</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl p-5 border border-slate-200 text-center text-xs text-slate-500">Belum ada akun karyawan.</div>
        @endforelse
    </div>
</div>
@endsection

@push('dialog')
<dialog id="modal-tambah" class="modal">
    <form method="POST" action="{{ route('pengguna.store') }}" class="p-4 space-y-3">
        @csrf
        <input type="hidden" name="_modal" value="modal-tambah">
        <h3 class="text-sm font-bold text-slate-900">Tambah Karyawan Baru</h3>
        @include('pengguna.field', ['nilai' => ['nama' => old('nama'), 'username' => old('username'), 'id_toko' => old('id_toko')]])
        <div>
            <label class="block text-[11px] font-bold text-slate-700 mb-1">Password Awal *</label>
            <input name="password" type="text" required minlength="6" maxlength="100" autocomplete="off" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
            <p class="text-[10px] text-slate-500 mt-0.5">Minimal 6 karakter. Sampaikan ke karyawan, lalu minta mereka menggantinya di menu Profil.</p>
        </div>
        <div class="flex gap-2">
            <button type="button" data-tutup class="flex-1 py-2 rounded-xl border border-slate-200 text-xs font-semibold">Batal</button>
            <button type="submit" class="flex-1 py-2 rounded-xl bg-navy text-white text-xs font-bold">Simpan</button>
        </div>
    </form>
</dialog>

<dialog id="modal-ubah" class="modal">
    <form method="POST" action="{{ old('_aksi') }}" class="p-4 space-y-3">
        @csrf @method('PUT')
        <input type="hidden" name="_modal" value="modal-ubah">
        <h3 class="text-sm font-bold text-slate-900">Ubah Akun Karyawan</h3>
        @include('pengguna.field', ['nilai' => ['nama' => old('nama'), 'username' => old('username'), 'id_toko' => old('id_toko')]])
        <div class="flex gap-2">
            <button type="button" data-tutup class="flex-1 py-2 rounded-xl border border-slate-200 text-xs font-semibold">Batal</button>
            <button type="submit" class="flex-1 py-2 rounded-xl bg-navy text-white text-xs font-bold">Simpan</button>
        </div>
    </form>
</dialog>

<dialog id="modal-reset" class="modal">
    <form method="POST" action="{{ old('_aksi') }}" class="p-4 space-y-3">
        @csrf
        <input type="hidden" name="_modal" value="modal-reset">
        <h3 class="text-sm font-bold text-slate-900">Reset Password</h3>
        <p class="text-xs text-slate-600">Atur password baru untuk <strong data-teks="nama"></strong>. Sesi login karyawan tersebut akan diakhiri.</p>
        <input name="password" type="text" required minlength="6" maxlength="100" autocomplete="off" placeholder="Password baru (min. 6 karakter)" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
        <div class="flex gap-2">
            <button type="button" data-tutup class="flex-1 py-2 rounded-xl border border-slate-200 text-xs font-semibold">Batal</button>
            <button type="submit" class="flex-1 py-2 rounded-xl bg-oranye text-white text-xs font-bold">Reset Password</button>
        </div>
    </form>
</dialog>
@endpush
