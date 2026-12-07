@extends('layouts.app')
@section('judul', 'Stok Masuk')

@section('konten')
<div class="p-4 space-y-3.5">
    @include('partials.judul', [
        'judul' => 'Catat Stok Masuk (FR-11)',
        'sub' => 'Penerimaan barang dari supplier ke ' . $toko->nama_toko,
        'kembali' => route('scan', ['mode' => 'masuk', 'toko' => $toko->id_toko]),
    ])

    <div class="bg-white rounded-2xl p-3.5 border border-slate-200 shadow-sm">
        <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[10px] font-semibold px-2 py-0.5 rounded bg-slate-100 text-slate-600">{{ $barang->kategori->nama_kategori }}</span>
                <h3 class="text-sm font-bold text-slate-900 mt-1">{{ $barang->nama_barang }}</h3>
                <p class="text-[11px] text-slate-500">Satuan: <strong>{{ $barang->labelSatuan() }}</strong> (Isi {{ $barang->isi_per_satuan }})</p>
            </div>
            <div class="text-right flex-none">
                <div class="text-[10px] text-slate-500">Stok Saat Ini</div>
                <div class="text-base font-extrabold text-hijau tabular-nums">{{ $stokSaatIni }}</div>
            </div>
        </div>
    </div>

    @include('partials.scan-berturut', ['barang' => $barang, 'target' => 'in-qty', 'warna' => 'bg-hijau'])

    <form method="POST" action="{{ route('stok-masuk.store', $barang) }}" class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm space-y-3">
        @csrf
        <input type="hidden" name="toko" value="{{ $toko->id_toko }}">
        <div>
            <label for="in-qty" class="block text-[11px] font-semibold text-slate-700 mb-1">Jumlah Masuk ({{ $barang->labelSatuan() }}) — FR-15</label>
            <div class="flex items-center gap-2">
                <button type="button" data-qty-target="in-qty" data-qty-delta="-1" class="w-10 h-10 rounded-xl bg-slate-100 hover:bg-slate-200 font-extrabold text-base text-slate-700">-</button>
                <input id="in-qty" name="jumlah" type="number" min="1" max="100000" value="{{ old('jumlah', $jumlahAwal) }}" required
                       class="flex-1 min-w-0 h-10 text-center rounded-xl border border-slate-300 !text-sm font-extrabold text-slate-900 tabular-nums">
                <button type="button" data-qty-target="in-qty" data-qty-delta="1" class="w-10 h-10 rounded-xl bg-emerald-100 hover:bg-emerald-200 font-extrabold text-base text-hijau">+1</button>
            </div>
            <p class="text-[10px] text-slate-400 mt-1">Tekan +1 atau scan berturut-turut, setiap scan menambah satu satuan (FR-15)</p>
            @error('jumlah') <p class="text-[10px] text-merah mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="in-exp" class="block text-[11px] font-semibold text-slate-700 mb-1">Tanggal Kedaluwarsa (Opsional)</label>
            <input id="in-exp" name="tanggal_kedaluwarsa" type="date" value="{{ old('tanggal_kedaluwarsa') }}" min="{{ now()->toDateString() }}"
                   class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs focus:outline-none focus:border-hijau">            @error('tanggal_kedaluwarsa') <p class="text-[10px] text-merah mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="in-note" class="block text-[11px] font-semibold text-slate-700 mb-1">Catatan Supplier / Keterangan</label>
            <input id="in-note" name="catatan" type="text" maxlength="255" value="{{ old('catatan') }}" placeholder="Contoh: Kiriman PT Sumber Makmur"
                   class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs focus:outline-none focus:border-hijau">
        </div>

        <button type="submit" class="w-full py-3 rounded-xl bg-hijau hover:bg-emerald-800 text-white text-xs font-bold shadow-sm transition">Simpan Stok Masuk</button>
    </form>
</div>
@endsection
