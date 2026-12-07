{{-- Kartu riwayat mutasi stok. Param: $m (MutasiStok), $tampilToko (bool) --}}
@php
    $badge = [
        'masuk' => 'bg-emerald-100 text-hijau',
        'keluar' => 'bg-amber-100 text-oranye',
        'transfer' => 'bg-blue-100 text-navy',
        'koreksi' => 'bg-purple-100 text-purple-700',
    ][$m->jenis_mutasi] ?? 'bg-slate-100';
@endphp
<div class="bg-white rounded-2xl p-3 border border-slate-200 shadow-sm">
    <div class="flex items-center justify-between gap-2">
        <div class="flex items-center gap-1.5 flex-wrap">
            <span class="text-[9px] font-bold uppercase px-2 py-0.5 rounded {{ $badge }}">{{ $m->jenis_mutasi }}</span>
            @if ($m->jenis_keluar)
                <span class="text-[9px] font-semibold px-1.5 py-0.5 rounded bg-slate-100 text-slate-600">{{ $m->jenis_keluar }}</span>
            @endif
            @if ($tampilToko ?? false)
                <span class="text-[9px] font-semibold px-1.5 py-0.5 rounded bg-slate-100 text-slate-600">{{ $m->toko->nama_toko }}</span>
            @endif
        </div>
        <span class="text-xs font-extrabold tabular-nums flex-none {{ $m->jumlah < 0 ? 'text-merah' : 'text-hijau' }}">
            {{ bertanda($m->jumlah) }} {{ $m->barang->labelSatuan() }}
        </span>
    </div>
    <div class="text-xs font-bold text-slate-900 mt-1">{{ $m->barang->nama_barang }}</div>
    @if ($m->catatan)
        <p class="text-[10px] text-slate-600 mt-0.5 break-words">{{ $m->catatan }}</p>
    @endif
    @if ($m->tanggal_kedaluwarsa && $m->jumlah > 0)
        <p class="text-[10px] text-merah mt-0.5">EXP: {{ tgl($m->tanggal_kedaluwarsa, false) }}</p>
    @endif
    <div class="text-[9px] text-slate-400 mt-1 flex justify-between gap-2">
        <span>Oleh: {{ $m->pengguna->nama }}</span>
        <span>{{ tgl($m->waktu_mutasi) }}</span>
    </div>
</div>
