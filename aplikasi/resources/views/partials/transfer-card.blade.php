{{-- Kartu ringkas transfer. Param: $tr (Transfer), $ownerView (bool) --}}
@php
    $gaya = match ($tr->status) {
        'Diterima dengan selisih' => 'bg-red-100 text-merah',
        'Dikirim' => 'bg-amber-100 text-oranye',
        default => 'bg-emerald-100 text-hijau',
    };
@endphp
<div class="bg-white rounded-2xl p-3 border {{ $tr->status === 'Diterima dengan selisih' ? 'border-red-200' : 'border-slate-200' }} shadow-sm space-y-1.5">
    <div class="flex items-center justify-between gap-2">
        <span class="text-xs font-extrabold text-navy">{{ $tr->kode_transfer }}</span>
        <span class="text-[9px] font-bold px-2 py-0.5 rounded-full {{ $gaya }}">{{ $tr->status }}</span>
    </div>
    <div class="text-[10px] text-slate-500">
        Pengirim: <strong>{{ $tr->pengirim->nama }}</strong> ({{ tgl($tr->waktu_kirim) }})
        @if ($tr->penerima)
            <br>Penerima: <strong>{{ $tr->penerima->nama }}</strong> ({{ tgl($tr->waktu_terima) }})
        @endif
    </div>
    <div class="space-y-1 pt-1 border-t border-slate-100">
        @foreach ($tr->details as $d)
            <div class="flex items-center justify-between gap-2 text-[11px]">
                <span class="text-slate-700 truncate">{{ $d->barang->nama_barang }}</span>
                <span class="font-bold text-slate-900 flex-none tabular-nums">
                    {{ $d->jumlah_diterima !== null ? $d->jumlah_diterima . '/' . $d->jumlah_dikirim : $d->jumlah_dikirim }} {{ $d->barang->labelSatuan() }}
                </span>
            </div>
        @endforeach
    </div>
    @if (($ownerView ?? false) && $tr->catatan_selisih)
        <div class="text-[10px] text-merah bg-red-50 px-2 py-1 rounded-lg font-medium">Catatan Selisih: {{ $tr->catatan_selisih }}</div>
    @endif
    @if (($ownerView ?? false) && $tr->status === 'Diterima dengan selisih')
        @if ($tr->selisih_dikonfirmasi_pada)
            <div class="text-[10px] text-hijau bg-emerald-50 px-2 py-1 rounded-lg font-medium">
                ✓ Selisih dikonfirmasi oleh {{ $tr->pengonfirmasiSelisih?->nama }} ({{ tgl($tr->selisih_dikonfirmasi_pada) }})
                @if ($tr->tindakan_selisih === 'kembalikan')
                    — dikembalikan ke {{ $tr->tokoAsal->nama_toko }}
                @elseif ($tr->tindakan_selisih === 'keluarkan' && $tr->details->contains(fn ($d) => $d->jumlah_dikirim > (int) $d->jumlah_diterima))
                    — dikeluarkan
                @endif
            </div>
        @else
            @php
                $kurang = $tr->details
                    ->map(fn ($d) => ['d' => $d, 'n' => $d->jumlah_dikirim - (int) $d->jumlah_diterima])
                    ->filter(fn ($x) => $x['n'] > 0);
                $ringkasKurang = $kurang->map(fn ($x) => $x['n'] . ' ' . $x['d']->barang->labelSatuan() . ' ' . $x['d']->barang->nama_barang)->implode(', ');
            @endphp
            @if ($kurang->isNotEmpty())
                <div class="text-[10px] text-slate-600 bg-slate-50 px-2 py-1 rounded-lg">
                    Kekurangan: <strong>{{ $ringkasKurang }}</strong>
                </div>
                <div class="grid grid-cols-2 gap-1.5">
                    <form method="POST" action="{{ route('transfer.konfirmasi-selisih', $tr) }}"
                          data-konfirmasi="Kembalikan selisih {{ $tr->kode_transfer }} ke {{ $tr->tokoAsal->nama_toko }}? Stok {{ $tr->tokoAsal->nama_toko }} akan bertambah: {{ $ringkasKurang }}.">
                        @csrf
                        <input type="hidden" name="tindakan" value="kembalikan">
                        <button type="submit" class="w-full py-2 rounded-xl bg-navy hover:bg-slate-800 text-white text-[11px] font-bold">Kembalikan ke Utama</button>
                    </form>
                    <form method="POST" action="{{ route('transfer.konfirmasi-selisih', $tr) }}"
                          data-konfirmasi="Keluarkan selisih {{ $tr->kode_transfer }}? Kekurangan ({{ $ringkasKurang }}) dianggap hilang/rusak dan tidak kembali ke stok.">
                        @csrf
                        <input type="hidden" name="tindakan" value="keluarkan">
                        <button type="submit" class="w-full py-2 rounded-xl bg-merah hover:bg-red-700 text-white text-[11px] font-bold">Keluarkan</button>
                    </form>
                </div>
            @else
                {{-- Barang diterima lebih banyak dari yang dikirim: tidak ada yang dikembalikan --}}
                <form method="POST" action="{{ route('transfer.konfirmasi-selisih', $tr) }}"
                      data-konfirmasi="Tandai selisih {{ $tr->kode_transfer }} sudah ditinjau? Tidak ada kekurangan barang, stok tidak berubah.">
                    @csrf
                    <input type="hidden" name="tindakan" value="keluarkan">
                    <button type="submit" class="w-full py-2 rounded-xl bg-merah hover:bg-red-700 text-white text-[11px] font-bold">Konfirmasi Selisih</button>
                </form>
            @endif
        @endif
    @endif
</div>
