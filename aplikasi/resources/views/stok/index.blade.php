@extends('layouts.app')
@section('judul', 'Stok & Riwayat')

@section('konten')
@php
    $u = auth()->user();
    $owner = $u->isOwner();
    $labelSaldo = $owner ? 'Saldo Stok Toko' : 'Saldo Stok (' . $u->toko->nama_toko . ')';
@endphp
<div class="p-4 space-y-3">
    <div class="grid grid-cols-2 gap-1.5 bg-slate-200/80 p-1 rounded-xl">
        <a href="{{ route('stok', ['tab' => 'saldo', 'q' => $q]) }}" class="py-2 rounded-lg text-xs font-bold text-center {{ $tab === 'saldo' ? 'bg-white text-navy shadow-sm' : 'text-slate-600' }}">{{ $labelSaldo }}</a>
        <a href="{{ route('stok', ['tab' => 'riwayat', 'q' => $q]) }}" class="py-2 rounded-lg text-xs font-bold text-center {{ $tab === 'riwayat' ? 'bg-white text-navy shadow-sm' : 'text-slate-600' }}">Riwayat Mutasi</a>
    </div>

    <form method="GET" action="{{ route('stok') }}" class="space-y-2">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <div class="flex gap-1.5">
            <input type="search" name="q" value="{{ $q }}" placeholder="{{ $owner ? 'Cari barang...' : 'Cari nama barang atau barcode...' }}"
                   class="flex-1 min-w-0 px-3 py-2.5 rounded-xl bg-white border border-slate-300 text-xs focus:outline-none focus:border-navy">
            <button type="submit" class="px-3 rounded-xl bg-navy text-white text-xs font-bold">Cari</button>
        </div>

        @if ($tab === 'riwayat')
            @php
                $adaFilter = array_filter($filter);
            @endphp
            <details class="bg-white rounded-2xl border border-slate-200 shadow-sm" @if($adaFilter) open @endif>
                <summary class="px-3 py-2.5 text-xs font-bold text-slate-700 cursor-pointer flex items-center justify-between">
                    <span>Filter Riwayat @if($adaFilter)<span class="ml-1 text-[10px] px-1.5 py-0.5 rounded-full bg-navy text-white">{{ count($adaFilter) }}</span>@endif</span>
                    <span class="text-slate-400">▾</span>
                </summary>
                <div class="px-3 pb-3 grid grid-cols-2 gap-2">
                    <div class="col-span-2">
                        <label class="block text-[10px] font-semibold text-slate-500 mb-1">Jenis</label>
                        <select name="jenis" class="w-full px-2.5 py-2 rounded-xl border border-slate-300 text-xs">
                            <option value="">Semua jenis</option>
                            @foreach (['masuk' => 'Stok Masuk', 'keluar' => 'Stok Keluar', 'transfer' => 'Transfer', 'koreksi' => 'Koreksi'] as $k => $v)
                                <option value="{{ $k }}" @selected(($filter['jenis'] ?? '') === $k)>{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-semibold text-slate-500 mb-1">Dari Tanggal</label>
                        <input type="date" name="dari" value="{{ $filter['dari'] ?? '' }}" class="w-full px-2.5 py-2 rounded-xl border border-slate-300 text-xs">
                    </div>
                    <div>
                        <label class="block text-[10px] font-semibold text-slate-500 mb-1">Sampai Tanggal</label>
                        <input type="date" name="sampai" value="{{ $filter['sampai'] ?? '' }}" class="w-full px-2.5 py-2 rounded-xl border border-slate-300 text-xs">
                    </div>
                    <div class="col-span-2">
                        <label class="block text-[10px] font-semibold text-slate-500 mb-1">Dicatat oleh</label>
                        <select name="pengguna" class="w-full px-2.5 py-2 rounded-xl border border-slate-300 text-xs">
                            <option value="">Semua pengguna</option>
                            @foreach ($daftarPengguna as $p)
                                <option value="{{ $p->id_pengguna }}" @selected((int) ($filter['pengguna'] ?? 0) === $p->id_pengguna)>{{ $p->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-2 flex gap-2">
                        <a href="{{ route('stok', ['tab' => 'riwayat']) }}" class="flex-1 py-2 text-center rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Reset</a>
                        <button type="submit" class="flex-1 py-2 rounded-xl bg-navy text-white text-xs font-bold">Terapkan</button>
                    </div>
                </div>
            </details>
        @endif
    </form>

    @if ($tab === 'saldo')
        <div class="space-y-2.5">
            @forelse ($barang as $b)
                @if ($owner)
                    <div class="bg-white rounded-2xl p-3.5 border border-slate-200 shadow-sm space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-slate-900">{{ $b->nama_barang }}</div>
                                <div class="text-[10px] text-slate-500">{{ $b->labelSatuan() }} • Min: {{ $b->stok_minimum }}</div>
                            </div>
                            @php
                                $isiKoreksi = ['nama' => $b->nama_barang, 'satuan' => $b->labelSatuan(), 'selisih' => -1, 'alasan' => ''];
                                // Hanya toko yang menyediakan barang ini (sesuai prototipe)
                                $opsiToko = $semuaToko->filter(fn ($t) => $b->tersediaDi($t->id_toko))
                                    ->map(fn ($t) => ['id' => $t->id_toko, 'label' => $t->nama_toko . ' (Stok saat ini: ' . $b->stokDi($t->id_toko) . ')'])->values();
                            @endphp
                            <button type="button" data-buka="modal-koreksi" data-aksi="{{ route('stok.koreksi', $b) }}"
                                    data-isi="{{ json_encode($isiKoreksi) }}" data-opsi-toko="{{ json_encode($opsiToko) }}"
                                    class="flex-none px-2.5 py-1 rounded-xl bg-amber-50 hover:bg-amber-100 border border-amber-200 text-oranye text-[10px] font-bold">Koreksi Stok</button>
                        </div>
                        <div class="grid {{ count($tokoIds) > 1 ? 'grid-cols-2' : 'grid-cols-1' }} gap-2 pt-1">
                            @foreach ($tokoIds as $idT)
                                @php
                                    $qty = $b->stokDi($idT);
                                @endphp
                                <div class="p-2 rounded-xl bg-slate-50 border border-slate-200">
                                    <div class="text-[10px] text-slate-500">{{ $semuaToko[$idT]->nama_toko }}</div>
                                    @if ($qty === null)
                                        <div class="text-[10px] font-semibold text-slate-400 mt-0.5">{{ $semuaToko[$idT]->isUtama() ? 'Tidak dijual' : 'Tidak dijual di ' . $semuaToko[$idT]->nama_toko }}</div>
                                    @else
                                        <div class="text-sm font-extrabold {{ $qty <= $b->stok_minimum ? 'text-merah' : 'text-slate-900' }} tabular-nums">{{ $qty }} <span class="text-[10px] font-normal">{{ $b->labelSatuan() }}</span></div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @else
                    @php
                        $qty = $b->stokDi($u->id_toko);
                        $tersedia = $qty !== null;
                        $tipis = $tersedia && $qty <= $b->stok_minimum;
                    @endphp
                    <div class="bg-white rounded-2xl p-3 border {{ $tipis ? 'border-amber-300' : 'border-slate-200' }} shadow-sm flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-slate-900 truncate">{{ $b->nama_barang }}</div>
                            <div class="text-[10px] text-slate-500">{{ $b->kategori->nama_kategori }} • {{ $b->labelSatuan() }}</div>
                            @unless ($tersedia) <span class="inline-block mt-1 text-[9px] font-semibold px-2 py-0.5 rounded bg-slate-100 text-slate-500">Tidak dijual di toko ini</span> @endunless
                            @if ($tipis) <span class="inline-block mt-1 text-[9px] font-bold px-2 py-0.5 rounded bg-amber-100 text-oranye">Stok Menipis (Min: {{ $b->stok_minimum }})</span> @endif
                        </div>
                        <div class="text-right flex-none">
                            @if ($tersedia)
                                <div class="text-base font-extrabold {{ $tipis ? 'text-oranye' : 'text-slate-900' }} tabular-nums">{{ $qty }}</div>
                                <div class="text-[10px] text-slate-400">{{ $b->labelSatuan() }}</div>
                            @else
                                <div class="text-xs font-bold text-slate-400">—</div>
                            @endif
                        </div>
                    </div>
                @endif
            @empty
                <div class="bg-white rounded-2xl p-5 border border-slate-200 text-center text-xs text-slate-500">Barang tidak ditemukan.</div>
            @endforelse
        </div>
    @else
        <div class="space-y-2">
            @forelse ($mutasi as $m)
                @include('partials.mutasi-card', ['m' => $m, 'tampilToko' => count($tokoIds) > 1])
            @empty
                <div class="bg-white rounded-2xl p-5 border border-slate-200 text-center text-xs text-slate-500">Belum ada riwayat mutasi yang sesuai filter.</div>
            @endforelse
        </div>
        <div class="text-xs">{{ $mutasi->onEachSide(1)->links() }}</div>
    @endif
</div>
@endsection

@if ($owner && $tab === 'saldo')
    @push('dialog')
    <dialog id="modal-koreksi" class="modal">
        <form method="POST" action="" class="p-4 space-y-3">
            @csrf
            <input type="hidden" name="_modal" value="modal-koreksi">
            <div>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-100 text-oranye">Koreksi Stok Beralasan (FR-24)</span>
                <h3 class="text-sm font-bold text-slate-900 mt-1" data-teks="nama"></h3>
                <p class="text-[11px] text-slate-500">Catatan lama tidak dihapus; sistem menambah mutasi koreksi baru.</p>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Pilih Lokasi Toko</label>
                <select id="koreksi-toko" name="id_toko" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold">
                    @foreach ($semuaToko as $t)
                        <option value="{{ $t->id_toko }}">{{ $t->nama_toko }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Selisih Koreksi (+ atau - <span data-teks="satuan"></span>)</label>
                <input name="selisih" type="number" required value="{{ old('selisih', -1) }}" placeholder="Contoh: -2 atau 3"
                       class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-bold">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Alasan Koreksi (Wajib) *</label>
                <textarea name="alasan" rows="2" required minlength="5" maxlength="255" placeholder="Contoh: Salah hitung fisik saat bongkar muat..."
                          class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">{{ old('alasan') }}</textarea>
            </div>
            <div class="flex gap-2">
                <button type="button" data-tutup class="flex-1 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Batal</button>
                <button type="submit" class="flex-1 py-2 rounded-xl bg-oranye text-white text-xs font-bold">Simpan Koreksi</button>
            </div>
        </form>
    </dialog>
    @endpush

    @push('script')
    <script type="module">
        // Pilihan toko di popup koreksi = toko yang menyediakan barang + stok saat ini
        document.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-opsi-toko]');
            if (!btn) return;
            const sel = document.getElementById('koreksi-toko');
            sel.replaceChildren(...JSON.parse(btn.dataset.opsiToko).map((o) => new Option(o.label, o.id)));
        }, true);
    </script>
    @endpush
@endif
