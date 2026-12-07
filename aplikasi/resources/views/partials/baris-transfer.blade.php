<div data-baris class="p-2.5 rounded-xl border border-slate-200 bg-slate-50/70 space-y-2">
    <div class="flex items-center justify-between gap-2">
        <select name="barang[]" required class="flex-1 min-w-0 px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold">
            @foreach ($barangKirim as $b)
                @php($stokU = $b->stokDi($tokoAsal->id_toko))
                <option value="{{ $b->id_barang }}" data-stok="{{ $stokU }}" data-satuan="{{ $b->labelSatuan() }}" data-cabang="{{ $b->tersediaDi($tokoTujuan->id_toko) ? 1 : 0 }}"
                        @selected((string) $pilih === (string) $b->id_barang) @disabled($stokU < 1)>
                    {{ $b->nama_barang }} (Stok: {{ $stokU }}){{ $b->tersediaDi($tokoTujuan->id_toko) ? '' : ' [Belum aktif di Cabang]' }}
                </option>
            @endforeach
        </select>
        <button type="button" data-hapus class="text-xs text-merah font-bold px-1.5">Hapus</button>
    </div>
    <div data-info-cabang class="hidden text-[10px] text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-2 py-1">
        Info: Barang ini khusus Toko Utama. Jika dikirim, cabang akan mengaktifkan stoknya saat diterima.
    </div>
    <div class="flex items-center justify-between">
        <span class="text-[11px] text-slate-600">Jumlah (<span data-satuan></span>):</span>
        <input type="number" name="jumlah[]" min="1" value="{{ $jumlah }}" required
               class="w-20 px-2.5 py-1 rounded-lg border border-slate-300 text-xs font-bold text-center tabular-nums">
    </div>
</div>
