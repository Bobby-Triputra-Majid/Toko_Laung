@extends('layouts.app')
@section('judul', 'Laporan')

@section('konten')
@php
    $param = ['dari' => $dari->toDateString(), 'sampai' => $sampai->toDateString()];
@endphp
<div class="p-4 space-y-3.5">
    @include('partials.judul', ['judul' => 'Laporan & Pergerakan Barang', 'sub' => 'Rekap keluar-masuk & peringkat barang (FR-29 s.d. FR-33)'])

    {{-- Filter Tanggal (toko mengikuti filter di header) --}}
    <form method="GET" class="bg-white rounded-2xl p-3 border border-slate-200 shadow-sm grid grid-cols-2 gap-2">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <div>
            <label class="block text-[10px] font-semibold text-slate-500 mb-1">Dari Tanggal</label>
            <input type="date" name="dari" value="{{ $param['dari'] }}" required onchange="this.form.submit()" class="w-full px-2.5 py-1.5 rounded-xl border border-slate-300 text-xs">
        </div>
        <div>
            <label class="block text-[10px] font-semibold text-slate-500 mb-1">Sampai Tanggal</label>
            <input type="date" name="sampai" value="{{ $param['sampai'] }}" required onchange="this.form.submit()" class="w-full px-2.5 py-1.5 rounded-xl border border-slate-300 text-xs">
        </div>
    </form>

    {{-- Tab Laporan vs Peringkat --}}
    <div class="grid grid-cols-2 gap-1.5 bg-slate-200/80 p-1 rounded-xl">
        <a href="{{ route('laporan', $param + ['tab' => 'mutasi']) }}" class="py-2 rounded-lg text-xs font-bold text-center {{ $tab === 'mutasi' ? 'bg-white text-navy shadow-sm' : 'text-slate-600' }}">Keluar & Masuk (FR-29)</a>
        <a href="{{ route('laporan', $param + ['tab' => 'peringkat']) }}" class="py-2 rounded-lg text-xs font-bold text-center {{ $tab === 'peringkat' ? 'bg-white text-navy shadow-sm' : 'text-slate-600' }}">Peringkat Keluar (FR-31)</a>
    </div>

    @if ($tab === 'mutasi')
        <div class="space-y-2">
            @forelse ($mutasi->sortByDesc('waktu_mutasi')->take(100) as $m)
                @include('partials.mutasi-card', ['m' => $m, 'tampilToko' => true])
            @empty
                <div class="bg-white rounded-2xl p-5 border border-slate-200 text-center text-xs text-slate-500">Tidak ada mutasi pada periode ini.</div>
            @endforelse
            @if ($mutasi->count() > 100)
                <p class="text-[10px] text-slate-500 text-center">Menampilkan 100 mutasi terbaru dari {{ $mutasi->count() }}. Unduh PDF/Excel untuk data lengkap.</p>
            @endif
        </div>
    @else
        <div class="bg-white rounded-2xl p-3.5 border border-slate-200 shadow-sm space-y-2.5">
            <h3 class="text-xs font-bold text-slate-900">Peringkat Barang Paling Banyak Keluar</h3>
            @forelse ($peringkat as $i => $p)
                <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="w-6 h-6 rounded-full {{ $i === 0 ? 'bg-amber-100 text-oranye' : 'bg-slate-200 text-slate-700' }} text-xs font-extrabold flex items-center justify-center flex-none">{{ $i + 1 }}</span>
                        <span class="text-xs font-bold text-slate-900 truncate">{{ $p['barang']->nama_barang }}</span>
                    </div>
                    <span class="text-xs font-extrabold text-navy flex-none tabular-nums">{{ angka($p['total']) }} {{ $p['barang']->labelSatuan() }}</span>
                </div>
            @empty
                <p class="text-xs text-slate-500">Belum ada data barang keluar.</p>
            @endforelse
        </div>
    @endif

    {{-- Tombol Unduh PDF & Excel (FR-30, FR-33) --}}
    <div class="grid grid-cols-2 gap-2 pt-1">
        <a href="{{ route('laporan.pdf', $param) }}" data-unduh="PDF" class="py-2.5 rounded-xl bg-merah hover:bg-red-700 text-white text-xs font-bold shadow-sm text-center">Unduh PDF (FR-30)</a>
        <a href="{{ route('laporan.excel', $param) }}" data-unduh="Excel" class="py-2.5 rounded-xl bg-hijau hover:bg-emerald-800 text-white text-xs font-bold shadow-sm text-center">Unduh Excel (FR-33)</a>
    </div>
</div>
@endsection

@push('script')
<script type="module">
    document.querySelectorAll('[data-unduh]').forEach((a) => a.addEventListener('click', () => {
        window.toast(`Berkas Laporan_${a.dataset.unduh}_TokoLaung berhasil diunduh!`, 'sukses');
    }));
</script>
@endpush
