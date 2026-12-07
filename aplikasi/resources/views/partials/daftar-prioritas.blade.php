{{-- FR-27/FR-28: daftar prioritas keluar & FIFO. Param: $prioritas (Collection dari FifoService), $idToko, $judul (opsional) --}}
<div class="bg-white rounded-2xl p-3.5 border border-slate-200 shadow-sm">
    <div class="flex items-center justify-between mb-2.5">
        <div>
            <h3 class="text-xs font-bold text-slate-900">{{ $judul ?? 'Prioritas Keluar & FIFO (FR-27/28)' }}</h3>
            <p class="text-[10px] text-slate-500">Keluarkan barang di bawah ini lebih dulu</p>
        </div>
        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-100 text-oranye">{{ $prioritas->count() }} Item</span>
    </div>
    @if ($prioritas->isEmpty())
        <p class="text-xs text-slate-500 py-2">Tidak ada barang prioritas atau mendekati kedaluwarsa.</p>
    @else
        <div class="space-y-2">
            @foreach ($prioritas as $p)
                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            @if ($p['barang']->prioritas_keluar)
                                <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-amber-100 text-oranye">PRIORITAS OWNER</span>
                            @endif
                            @if ($p['exp_terdekat'])
                                <span class="text-[9px] font-bold px-1.5 py-0.5 rounded {{ $p['mendekati_exp'] ? 'bg-red-100 text-merah' : 'bg-slate-100 text-slate-600' }}">EXP: {{ tgl($p['exp_terdekat'], false) }}</span>
                            @endif
                        </div>
                        <div class="text-xs font-bold text-slate-900 truncate mt-1">{{ $p['barang']->nama_barang }}</div>
                        <div class="text-[10px] text-slate-500">Sisa gudang: <strong class="text-slate-800">{{ $p['stok'] }} {{ $p['barang']->labelSatuan() }}</strong></div>
                    </div>
                    <a href="{{ route('stok-keluar.create', ['barang' => $p['barang']->id_barang, 'toko' => $idToko]) }}"
                       class="flex-none px-2.5 py-1.5 rounded-xl bg-navy text-white text-[10px] font-bold">Keluarkan</a>
                </div>
            @endforeach
        </div>
    @endif
</div>
