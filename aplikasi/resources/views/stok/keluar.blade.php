@extends('layouts.app')
@section('judul', 'Stok Keluar')

@section('konten')
@php($wajib = \App\Models\MutasiStok::JENIS_WAJIB_CATATAN)
<div class="p-4 space-y-3.5">
    @include('partials.judul', [
        'judul' => 'Catat Stok Keluar (FR-12)',
        'sub' => 'Pengeluaran barang dari ' . $toko->nama_toko,
        'kembali' => route('scan', ['mode' => 'keluar', 'toko' => $toko->id_toko]),
    ])

    <div class="bg-white rounded-2xl p-3.5 border border-slate-200 shadow-sm">
        <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
                @if ($barang->prioritas_keluar)
                    <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-amber-100 text-oranye">PRIORITAS KELUAR</span>
                @endif
                <h3 class="text-sm font-bold text-slate-900 mt-1">{{ $barang->nama_barang }}</h3>
                <p class="text-[11px] text-slate-500">Satuan: <strong>{{ $barang->labelSatuan() }}</strong></p>
            </div>
            <div class="text-right flex-none">
                <div class="text-[10px] text-slate-500">Tersedia</div>
                <div class="text-base font-extrabold {{ $stokSaatIni <= $barang->stok_minimum ? 'text-oranye' : 'text-slate-900' }} tabular-nums">{{ $stokSaatIni }}</div>
            </div>
        </div>
        @if (count($lot) > 0)
            <div class="mt-2.5 pt-2 border-t border-slate-100">
                <div class="text-[10px] font-bold text-slate-700 mb-1">Urutan keluar FIFO (keluarkan dari atas):</div>
                @foreach ($lot as $i => $l)
                    <div class="flex items-center justify-between text-[10px] {{ $i === 0 ? 'text-slate-900 font-bold' : 'text-slate-500' }}">
                        <span>{{ $i + 1 }}. Masuk {{ tgl($l['tanggal_masuk'], false) }} @if($l['exp']) • <span class="text-merah">EXP {{ tgl($l['exp'], false) }}</span>@endif</span>
                        <span class="tabular-nums">{{ $l['sisa'] }} {{ $barang->labelSatuan() }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    @include('partials.scan-berturut', ['barang' => $barang, 'target' => 'out-qty', 'warna' => 'bg-oranye'])

    <form method="POST" action="{{ route('stok-keluar.store', $barang) }}" class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm space-y-3">
        @csrf
        <input type="hidden" name="toko" value="{{ $toko->id_toko }}">
        <div>
            <label for="out-type" class="block text-[11px] font-semibold text-slate-700 mb-1">Jenis Stok Keluar (FR-12)</label>
            <select id="out-type" name="jenis_keluar" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800 focus:outline-none focus:border-oranye">
                @foreach ([
                    'Ke etalase' => 'Ke etalase toko',
                    'Penjualan grosir dari gudang' => 'Penjualan grosir dari gudang',
                    'Rusak' => 'Rusak (Wajib isi catatan)',
                    'Retur' => 'Retur ke supplier (Wajib isi catatan)',
                    'Kedaluwarsa' => 'Kedaluwarsa (Wajib isi catatan)',
                ] as $nilai => $label)
                    <option value="{{ $nilai }}" @selected(old('jenis_keluar') === $nilai)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="out-qty" class="block text-[11px] font-semibold text-slate-700 mb-1">Jumlah Keluar ({{ $barang->labelSatuan() }})</label>
            <div class="flex items-center gap-2">
                <button type="button" data-qty-target="out-qty" data-qty-delta="-1" class="w-10 h-10 rounded-xl bg-slate-100 hover:bg-slate-200 font-extrabold text-base text-slate-700">-</button>
                <input id="out-qty" name="jumlah" type="number" min="1" max="{{ max(1, $stokSaatIni) }}" value="{{ old('jumlah', min($jumlahAwal, max(1, $stokSaatIni))) }}" required
                       class="flex-1 min-w-0 h-10 text-center rounded-xl border border-slate-300 !text-sm font-extrabold text-slate-900 tabular-nums">
                <button type="button" data-qty-target="out-qty" data-qty-delta="1" class="w-10 h-10 rounded-xl bg-amber-100 hover:bg-amber-200 font-extrabold text-base text-oranye">+1</button>
            </div>
            <p id="info-stok" class="text-[10px] mt-1 text-slate-400">Maksimal {{ $stokSaatIni }} {{ $barang->labelSatuan() }} sesuai stok gudang.</p>
            @error('jumlah') <p class="text-[10px] text-merah mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label id="out-note-label" for="out-note" class="block text-[11px] font-semibold text-slate-700 mb-1">Catatan (Opsional untuk etalase/grosir)</label>
            <textarea id="out-note" name="catatan" rows="2" maxlength="255" placeholder="Tulis keterangan pengeluaran..."
                      class="w-full px-3 py-2 rounded-xl border {{ $errors->has('catatan') ? 'border-merah' : 'border-slate-300' }} text-xs focus:outline-none focus:border-oranye">{{ old('catatan') }}</textarea>
            @error('catatan') <p class="text-[10px] text-merah mt-1">{{ $message }}</p> @enderror
        </div>

        <button type="submit" @disabled($stokSaatIni < 1) class="w-full py-3 rounded-xl bg-oranye hover:bg-amber-700 disabled:opacity-50 text-white text-xs font-bold shadow-sm transition">
            {{ $stokSaatIni < 1 ? 'Stok Kosong' : 'Simpan Stok Keluar' }}
        </button>
    </form>

    @if ($prioritas->isNotEmpty())
        @include('partials.daftar-prioritas', ['prioritas' => $prioritas, 'idToko' => $toko->id_toko, 'judul' => 'Barang Prioritas Lainnya'])
    @endif
</div>
@endsection

@push('script')
<script type="module">
    const wajib = @json($wajib);
    const pilih = document.getElementById('out-type');
    const label = document.getElementById('out-note-label');
    const catatan = document.getElementById('out-note');
    const qty = document.getElementById('out-qty');
    const info = document.getElementById('info-stok');
    const stok = @json($stokSaatIni);

    function perbarui() {
        const harus = wajib.includes(pilih.value);
        label.innerHTML = harus ? 'Catatan <span class="text-merah font-bold">*Wajib diisi (FR-13)</span>' : 'Catatan (Opsional untuk etalase/grosir)';
        catatan.required = harus;
    }
    pilih.addEventListener('change', perbarui);
    perbarui();

    // FR-14: tampilkan peringatan langsung bila jumlah melebihi stok
    qty.addEventListener('input', () => {
        const lebih = Number(qty.value) > stok;
        info.className = 'text-[10px] mt-1 ' + (lebih ? 'text-merah font-bold' : 'text-slate-400');
        info.textContent = lebih ? `Stok tidak mencukupi! Sisa stok hanya ${stok}.` : `Maksimal ${stok} sesuai stok gudang.`;
    });
</script>
@endpush
