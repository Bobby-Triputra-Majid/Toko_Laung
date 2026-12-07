@extends('layouts.app')
@section('judul', 'Data Barang')

@section('konten')
@php
    $isiTambah = [
        'judul' => 'Tambah Barang Baru (FR-06)', '_method' => 'POST', 'nama_barang' => '',
        'id_kategori' => (string) ($kategori->first()->id_kategori ?? ''), 'kode_barcode' => '',
        'satuan' => 'dus', 'isi_per_satuan' => 1, 'stok_minimum' => 5,
        'harga_beli' => '', 'harga_jual' => '', 'harga_jual_eceran' => '',
        'tersedia_di' => $toko->pluck('id_toko')->map(fn ($i) => (string) $i)->values(),
    ];
@endphp
<div class="p-4 space-y-3">
    <div class="flex items-center justify-between gap-2">
        @include('partials.judul', ['judul' => 'Kelola Data Barang (FR-06)', 'sub' => 'Tambah, ubah, hapus, QR label & prioritas keluar'])
        <div class="flex gap-1.5 flex-none">
            <button type="button" data-buka="modal-kategori" class="px-2.5 py-2 rounded-xl bg-white border border-slate-300 text-[11px] font-bold text-slate-700">Kategori</button>
            <button type="button" data-buka="modal-barang" data-aksi="{{ route('barang.store') }}" data-isi="{{ json_encode($isiTambah) }}"
                    class="px-3 py-2 rounded-xl bg-navy text-white text-[11px] font-bold shadow-sm">+ Barang</button>
        </div>
    </div>

    {{-- Search & Filter Kategori --}}
    <form method="GET" class="flex gap-2">
        <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama / barcode..." data-saring="#daftar-barang"
               class="flex-1 min-w-0 px-3 py-2 rounded-xl bg-white border border-slate-300 text-xs focus:outline-none">
        <select name="kategori" onchange="this.form.submit()" class="px-2.5 py-2 rounded-xl bg-white border border-slate-300 text-xs font-semibold">
            <option value="all">Semua</option>
            @foreach ($kategori as $k)
                <option value="{{ $k->id_kategori }}" @selected((string) $kat === (string) $k->id_kategori)>{{ $k->nama_kategori }}</option>
            @endforeach
        </select>
    </form>

    {{-- Daftar Master Barang --}}
    <div id="daftar-barang" class="space-y-2.5">
        @forelse ($barang as $b)
            @php
                $tersedia = $b->stokToko->pluck('id_toko');
                $badgeToko = $tersedia->count() >= $toko->count()
                    ? ['Kedua Toko', 'bg-emerald-50 text-hijau border-emerald-200']
                    : ($tersedia->contains($toko->firstWhere('jenis_toko', 'utama')->id_toko)
                        ? ['Khusus Toko Utama', 'bg-blue-50 text-navy border-blue-200']
                        : ['Khusus Toko Cabang', 'bg-purple-50 text-purple-700 border-purple-200']);
                $isiEdit = [
                    'judul' => 'Ubah Data Barang', '_method' => 'PUT',
                    'nama_barang' => $b->nama_barang, 'id_kategori' => (string) $b->id_kategori, 'kode_barcode' => $b->kode_barcode,
                    'satuan' => $b->satuan, 'isi_per_satuan' => $b->isi_per_satuan, 'stok_minimum' => $b->stok_minimum,
                    'harga_beli' => $b->harga_beli, 'harga_jual' => $b->harga_jual, 'harga_jual_eceran' => $b->harga_jual_eceran,
                    'tersedia_di' => $tersedia->map(fn ($i) => (string) $i)->values(),
                ];
                $totalStok = (int) $b->stokToko->sum('jumlah');
                $modeHapus = $totalStok > 0 ? 'stok' : ($b->ada_riwayat ? 'riwayat' : 'aman');
                $isiHapus = [
                    'nama' => $b->nama_barang,
                    'sisa' => $totalStok . ' ' . $b->labelSatuan(),
                    'status' => $b->aktif ? 'Nonaktifkan Barang (Sembunyikan dari Transaksi)' : 'Aktifkan Kembali Barang',
                ];
            @endphp
            <div data-kata="{{ $b->nama_barang }} {{ $b->kode_barcode }}" class="bg-white rounded-2xl p-3.5 border {{ $b->aktif ? 'border-slate-200' : 'border-red-200 bg-red-50/30' }} shadow-sm space-y-2">
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <span class="text-[9px] font-semibold px-1.5 py-0.5 rounded bg-slate-100 text-slate-600">{{ $b->kategori->nama_kategori }}</span>
                        <span class="text-[9px] font-semibold px-1.5 py-0.5 rounded border {{ $badgeToko[1] }}">{{ $badgeToko[0] }}</span>
                        @unless ($b->aktif) <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-red-100 text-merah">NONAKTIF</span> @endunless
                    </div>
                    <h3 class="text-xs font-bold text-slate-900 mt-1">{{ $b->nama_barang }}</h3>
                    <p class="text-[10px] text-slate-500 mt-0.5">
                        Satuan: <strong>{{ $b->labelSatuan() }}</strong> (Isi {{ $b->isi_per_satuan }}) • Min: {{ $b->stok_minimum }} • Barcode: {!! $b->kode_barcode ? e($b->kode_barcode) : '<em>Belum ada</em>' !!}
                    </p>
                    @if ($b->harga_beli !== null || $b->harga_jual !== null || $b->harga_jual_eceran !== null)
                        <p class="text-[10px] text-slate-500 mt-0.5">
                            Beli: <strong class="text-slate-700">{{ rupiah($b->harga_beli) }}</strong>/{{ $b->labelSatuan() }}
                            • Jual: <strong class="text-hijau">{{ rupiah($b->harga_jual) }}</strong>/{{ $b->labelSatuan() }}
                            @if ($b->harga_jual_eceran !== null)
                                • Eceran: <strong class="text-hijau">{{ rupiah($b->harga_jual_eceran) }}</strong>/pcs
                            @endif
                        </p>
                    @endif
                </div>

                {{-- Sakelar Prioritas Keluar (FR-28) --}}
                <form method="POST" action="{{ route('barang.prioritas', $b) }}" class="flex items-center justify-between pt-1.5 border-t border-slate-100">
                    @csrf
                    <span class="text-[11px] font-medium text-slate-600">Prioritas Keluar (FR-28)</span>
                    <button type="submit" class="px-2.5 py-1 rounded-full text-[10px] font-bold transition {{ $b->prioritas_keluar ? 'bg-amber-100 text-oranye' : 'bg-slate-100 text-slate-500' }}">
                        {{ $b->prioritas_keluar ? '★ Prioritas Aktif' : '☆ Normal' }}
                    </button>
                </form>

                {{-- Tombol Aksi: Edit, QR Label, Hapus --}}
                <div class="grid grid-cols-3 gap-1.5 pt-1">
                    <button type="button" data-buka="modal-barang" data-aksi="{{ route('barang.update', $b) }}" data-isi="{{ json_encode($isiEdit) }}"
                            class="py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-[11px] font-bold">Edit</button>
                    @if ($b->kode_barcode)
                        <button type="button" data-buka="modal-qr" data-qr-barang="{{ $b->id_barang }}"
                                data-isi="{{ json_encode(['nama' => $b->nama_barang, 'kode_satuan' => $b->kode_barcode . ' • ' . $b->labelSatuan()]) }}"
                                data-kode="{{ $b->kode_barcode }}" data-cetak="{{ route('barang.label', $b) }}"
                                class="py-1.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-navy text-[11px] font-bold">QR Label</button>
                    @else
                        {{-- Barang tanpa barcode: kode internal dibuat otomatis lalu popup QR terbuka --}}
                        <form method="POST" action="{{ route('barang.kode-internal', $b) }}">
                            @csrf
                            <button type="submit" class="w-full py-1.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-navy text-[11px] font-bold">QR Label</button>
                        </form>
                    @endif
                    <button type="button" data-buka="modal-hapus" data-isi="{{ json_encode($isiHapus) }}" data-mode-hapus="{{ $modeHapus }}"
                            data-aksi="{{ route('barang.aktif', $b) }}" data-hapus-url="{{ route('barang.destroy', $b) }}"
                            class="py-1.5 rounded-xl bg-red-50 hover:bg-red-100 text-merah text-[11px] font-bold">Hapus</button>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl p-5 border border-slate-200 text-center text-xs text-slate-500">Barang tidak ditemukan.</div>
        @endforelse
    </div>
</div>
@endsection

@push('dialog')
{{-- Label QR / Barcode Internal (FR-10) --}}
<dialog id="modal-qr" class="modal">
    <div class="p-4 text-center space-y-3">
        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-blue-100 text-navy">Label QR / Barcode Internal (FR-10)</span>
        <div class="p-4 rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50 flex flex-col items-center">
            <div class="w-28 h-28 bg-white p-1 rounded-xl border border-slate-200 flex items-center justify-center">
                <canvas id="kanvas-qr"></canvas>
            </div>
            <div class="text-xs font-extrabold text-slate-900 mt-2" data-teks="nama"></div>
            <div class="text-[11px] font-mono text-slate-600" data-teks="kode_satuan"></div>
        </div>
        <div class="flex gap-2">
            <button type="button" data-tutup class="flex-1 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Tutup</button>
            <button type="button" id="tombol-cetak-qr" data-url="" class="flex-1 py-2 rounded-xl bg-navy text-white text-xs font-bold">Cetak Label</button>
        </div>
    </div>
</dialog>

{{-- Tambah / ubah barang --}}
<dialog id="modal-barang" class="modal">
    <form method="POST" action="{{ old('_aksi', route('barang.store')) }}" class="p-4 space-y-2.5">
        @csrf
        <input type="hidden" name="_method" value="{{ old('_method', 'POST') }}">
        <input type="hidden" name="_modal" value="modal-barang">
        <h3 class="text-sm font-bold text-slate-900" data-teks="judul">{{ old('_method') === 'PUT' ? 'Ubah Data Barang' : 'Tambah Barang Baru (FR-06)' }}</h3>

        <div>
            <label class="block text-[10px] font-bold text-slate-700 mb-1">Nama Barang *</label>
            <input name="nama_barang" type="text" required maxlength="150" value="{{ old('nama_barang') }}" placeholder="Contoh: Kopi Kapal Api 165g" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
        </div>
        <div class="grid grid-cols-2 gap-2">
            <div>
                <label class="block text-[10px] font-bold text-slate-700 mb-1">Kategori</label>
                <select name="id_kategori" class="w-full px-2.5 py-2 rounded-xl border border-slate-300 text-xs">
                    @foreach ($kategori as $k)
                        <option value="{{ $k->id_kategori }}" @selected(old('id_kategori') == $k->id_kategori)>{{ $k->nama_kategori }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold text-slate-700 mb-1">Satuan Kemasan</label>
                <select name="satuan" class="w-full px-2.5 py-2 rounded-xl border border-slate-300 text-xs">
                    @foreach (\App\Models\Barang::SATUAN as $s)
                        <option value="{{ $s }}" @selected(old('satuan') === $s)>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="grid grid-cols-2 gap-2">
            <div>
                <label class="block text-[10px] font-bold text-slate-700 mb-1">Isi per Satuan</label>
                <input name="isi_per_satuan" type="number" min="1" required value="{{ old('isi_per_satuan', 1) }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
            </div>
            <div>
                <label class="block text-[10px] font-bold text-slate-700 mb-1">Stok Minimum</label>
                <input name="stok_minimum" type="number" min="0" required value="{{ old('stok_minimum', 5) }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
            </div>
        </div>
        {{-- Harga: beli per kemasan, jual per kemasan, dan jual eceran per isi --}}
        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2" data-form-harga>
            <div class="text-[10px] font-bold text-slate-800">Harga (Rp, boleh kosong)</div>
            <div>
                <label class="block text-[10px] font-bold text-slate-700 mb-1">Harga Beli per <span data-label-satuan>Satuan</span></label>
                <input name="harga_beli" type="number" min="0" step="1" value="{{ old('harga_beli') }}" placeholder="Contoh: 40000" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-[10px] font-bold text-slate-700 mb-1">Jual per <span data-label-satuan>Satuan</span></label>
                    <input name="harga_jual" type="number" min="0" step="1" value="{{ old('harga_jual') }}" placeholder="Contoh: 42000" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-700 mb-1">Jual Eceran per Pcs</label>
                    <input name="harga_jual_eceran" type="number" min="0" step="1" value="{{ old('harga_jual_eceran') }}" placeholder="Contoh: 4000" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
                </div>
            </div>
            <p class="text-[9px] text-slate-500 leading-tight" data-info-harga></p>
        </div>
        <div>
            <label class="block text-[10px] font-bold text-slate-700 mb-1">Kode Barcode (Boleh kosong)</label>
            <input name="kode_barcode" type="text" maxlength="64" value="{{ old('kode_barcode') }}" placeholder="Kosongkan jika tanpa barcode" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
        </div>

        {{-- Pengaturan Ketersediaan Toko --}}
        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
            <div class="text-[10px] font-bold text-slate-800">Tersedia & Dipantau Stoknya di:</div>
            @foreach ($toko as $t)
                <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                    <input type="checkbox" name="tersedia_di[]" value="{{ $t->id_toko }}" @checked(in_array($t->id_toko, old('tersedia_di', $toko->pluck('id_toko')->all()))) class="rounded">
                    <span>{{ $t->isUtama() ? $t->nama_toko . ' (Gudang Pusat)' : $t->nama_toko }}</span>
                </label>
            @endforeach
            <p class="text-[9px] text-slate-500 leading-tight">
                Baris tabel <code>stok_toko</code> hanya dibuat untuk toko yang dicentang sehingga toko lain tidak memicu peringatan stok menipis (FR-26).
            </p>
        </div>

        <div class="flex gap-2 pt-1">
            <button type="button" data-tutup class="flex-1 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Batal</button>
            <button type="submit" class="flex-1 py-2 rounded-xl bg-navy text-white text-xs font-bold">Simpan</button>
        </div>
    </form>
</dialog>

{{-- Kategori (FR-07) --}}
<dialog id="modal-kategori" class="modal">
    <div class="p-4 space-y-3">
        <h3 class="text-sm font-bold text-slate-900">Kelola Kategori Barang (FR-07)</h3>
        <form method="POST" action="{{ route('kategori.store') }}" class="flex gap-1.5">
            @csrf
            <input name="nama_kategori" type="text" required maxlength="100" placeholder="Nama kategori baru..." class="flex-1 min-w-0 px-3 py-2 rounded-xl border border-slate-300 text-xs">
            <button type="submit" class="px-3 py-2 rounded-xl bg-navy text-white text-xs font-bold">Tambah</button>
        </form>
        <div class="space-y-1.5 max-h-48 overflow-y-auto mobile-scroll">
            @foreach ($kategori as $k)
                <div class="flex items-center justify-between px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                    <span class="font-semibold text-slate-800">{{ $k->nama_kategori }}</span>
                    @if ($kategori->count() > 1)
                        <form method="POST" action="{{ route('kategori.destroy', $k) }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-[11px] font-bold text-merah">Hapus</button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
        <button type="button" data-tutup class="w-full py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Tutup</button>
    </div>
</dialog>

{{-- Hapus / Nonaktifkan barang --}}
<dialog id="modal-hapus" class="modal">
    <div class="p-4 space-y-3">
        <div class="w-10 h-10 rounded-full bg-red-100 text-merah flex items-center justify-center">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
        </div>
        <div>
            <h3 class="text-sm font-bold text-slate-900">Hapus / Nonaktifkan Barang</h3>
            <p class="text-xs text-slate-600 mt-1">Barang: <strong data-teks="nama"></strong></p>
        </div>

        <div data-info="stok" class="hidden p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-900">
            Barang ini masih memiliki sisa stok <strong data-teks="sisa"></strong> di gudang sehingga tidak dapat dihapus permanen. Anda dapat menonaktifkannya sementara.
        </div>
        <div data-info="riwayat" class="hidden p-2.5 rounded-xl bg-blue-50 border border-blue-200 text-[11px] text-slate-700">
            Barang ini memiliki riwayat mutasi/transfer. Barang hanya dapat <strong>dinonaktifkan</strong> agar laporan historis tetap utuh.
        </div>
        <p data-info="aman" class="hidden text-[11px] text-slate-500">Saldo stok 0 dan belum ada riwayat transaksi. Barang aman dihapus permanen.</p>

        <div class="space-y-2 pt-1">
            <form method="POST" action="">
                @csrf
                <button type="submit" class="w-full py-2.5 rounded-xl bg-amber-100 hover:bg-amber-200 text-oranye text-xs font-bold" data-teks="status"></button>
            </form>
            <form method="POST" id="form-hapus-permanen" action="" class="hidden">
                @csrf @method('DELETE')
                <button type="submit" class="w-full py-2.5 rounded-xl bg-merah hover:bg-red-700 text-white text-xs font-bold">Hapus Permanen dari Daftar</button>
            </form>
            <button type="button" data-tutup class="w-full py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Batal</button>
        </div>
    </div>
</dialog>
@endpush

@push('script')
<script type="module">
    document.addEventListener('click', (e) => {
        // Popup hapus: tampilkan keterangan sesuai kondisi barang
        const btn = e.target.closest('[data-hapus-url]');
        if (btn) {
            const dlg = document.getElementById('modal-hapus');
            const mode = btn.dataset.modeHapus;
            dlg.querySelectorAll('[data-info]').forEach((el) => el.classList.toggle('hidden', el.dataset.info !== mode));
            const formHapus = document.getElementById('form-hapus-permanen');
            formHapus.action = btn.dataset.hapusUrl;
            formHapus.classList.toggle('hidden', mode !== 'aman');
        }

        // Popup QR: gambar QR sesuai kode barang & siapkan tautan cetak
        const qr = e.target.closest('[data-qr-barang]');
        if (qr) {
            window.gambarQR(document.getElementById('kanvas-qr'), qr.dataset.kode, 104);
            document.getElementById('tombol-cetak-qr').dataset.url = qr.dataset.cetak;
        }
    }, true);

    // Seperti prototipe: popup ditutup, muncul notifikasi, lalu dialog cetak dibuka
    // dari iframe tersembunyi tanpa berpindah halaman.
    document.getElementById('tombol-cetak-qr').addEventListener('click', (e) => {
        const url = e.currentTarget.dataset.url;
        document.getElementById('modal-qr').close();
        window.toast('Label QR siap dicetak!', 'sukses');
        document.getElementById('iframe-cetak')?.remove();
        const frame = Object.assign(document.createElement('iframe'), { id: 'iframe-cetak', src: url + '?cetak=1' });
        frame.style.cssText = 'position:fixed;width:0;height:0;border:0;visibility:hidden';
        document.body.appendChild(frame);
    });

    // Form harga: label mengikuti satuan kemasan & ringkasan modal per pcs serta untung
    const formBarang = document.querySelector('#modal-barang form');
    const rp = (n) => 'Rp' + Math.round(n).toLocaleString('id-ID');
    function hitungHarga() {
        const f = formBarang.elements;
        const satuan = f.satuan.value.charAt(0).toUpperCase() + f.satuan.value.slice(1);
        formBarang.querySelectorAll('[data-label-satuan]').forEach((el) => (el.textContent = satuan));
        const isi = Math.max(1, parseInt(f.isi_per_satuan.value, 10) || 1);
        const beli = parseInt(f.harga_beli.value, 10);
        const jual = parseInt(f.harga_jual.value, 10);
        const ecer = parseInt(f.harga_jual_eceran.value, 10);
        const info = [];
        if (beli >= 0) {
            info.push(`Modal per pcs: ${rp(beli / isi)} (${rp(beli)} ÷ ${isi})`);
            if (jual >= 0) info.push(`Untung per ${satuan}: ${rp(jual - beli)}`);
            if (ecer >= 0) info.push(`Untung eceran 1 ${satuan} (${isi} pcs): ${rp(ecer * isi - beli)}`);
        }
        formBarang.querySelector('[data-info-harga]').textContent = info.join(' • ');
    }
    ['input', 'change'].forEach((ev) => formBarang.addEventListener(ev, hitungHarga));
    hitungHarga();

    // Setelah kode internal dibuat, langsung tampilkan popup QR barang tersebut
    const qrBaru = @json(session('buka_qr'));
    if (qrBaru) document.querySelector(`[data-qr-barang="${qrBaru}"]`)?.click();
</script>
@endpush
