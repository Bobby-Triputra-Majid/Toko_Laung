@extends('layouts.app')
@section('judul', 'Scan Barcode')

@section('konten')
@php($isMasuk = $mode === 'masuk')
<div class="p-4 space-y-3.5">
    @if (auth()->user()->isOwner())
        @include('partials.judul', ['judul' => 'Catat Stok (Owner)', 'sub' => 'Pilih gudang tempat pencatatan', 'kembali' => route('menu')])
        <div class="grid grid-cols-2 gap-1.5">
            @foreach ($semuaToko as $t)
                <a href="{{ route('scan', ['toko' => $t->id_toko, 'mode' => $mode]) }}"
                   class="py-2 rounded-xl text-xs font-bold text-center border {{ $t->id_toko === $toko->id_toko ? 'bg-navy text-white border-navy' : 'bg-white text-slate-600 border-slate-200' }}">
                    {{ $t->nama_toko }}
                </a>
            @endforeach
        </div>
    @endif

    {{-- Mode Masuk / Keluar --}}
    <div class="grid {{ $bolehMasuk ? 'grid-cols-2' : 'grid-cols-1' }} gap-1.5 bg-slate-200/80 p-1 rounded-xl">
        @if ($bolehMasuk)
            <a href="{{ route('scan', ['mode' => 'masuk', 'toko' => $toko->id_toko]) }}" class="py-2 rounded-lg text-xs font-bold text-center transition {{ $isMasuk ? 'bg-hijau text-white shadow-sm' : 'text-slate-600' }}">Scan Stok Masuk</a>
        @endif
        <a href="{{ route('scan', ['mode' => 'keluar', 'toko' => $toko->id_toko]) }}" class="py-2 rounded-lg text-xs font-bold text-center transition {{ ! $isMasuk ? 'bg-oranye text-white shadow-sm' : 'text-slate-600' }}">Scan Stok Keluar</a>
    </div>
    @unless ($bolehMasuk)
        <p class="text-[10px] text-slate-500 -mt-2">Gudang {{ $toko->nama_toko }} menerima barang melalui menu <a href="{{ route('transfer') }}" class="font-bold text-navy underline">Transfer</a>.</p>
    @endunless

    {{-- Kamera HP --}}
    <div class="bg-slate-900 rounded-2xl p-4 text-white relative overflow-hidden shadow-md">
        <div class="flex items-center justify-between text-[10px] text-slate-300 mb-2">
            <span id="status-kamera">Kamera Barcode Aktif (HTTPS)</span>
            <span class="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300 font-semibold">Auto-Focus</span>
        </div>
        <div class="h-48 rounded-xl border-2 border-dashed border-emerald-400/70 bg-slate-800/80 relative overflow-hidden">
            <div id="pemindai" class="pemindai absolute inset-0"></div>
            <div id="placeholder-kamera" class="absolute inset-0 flex flex-col items-center justify-center">
                <div class="absolute left-3 right-3 h-0.5 bg-red-500 shadow-[0_0_8px_#ef4444] animate-scan"></div>
                <svg class="w-16 h-12 text-slate-400 opacity-80" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7V5a2 2 0 012-2h2m10 0h2a2 2 0 012 2v2m0 10v2a2 2 0 01-2 2h-2M7 21H5a2 2 0 01-2-2v-2M7 8v8m3-8v8m4-8v8m3-8v8"/></svg>
                <p class="text-[11px] text-slate-300 mt-2">Arahkan kamera ke barcode kemasan</p>
                <button type="button" id="tombol-kamera" class="mt-3 px-4 py-2 rounded-xl bg-hijau text-white text-xs font-bold">Nyalakan Kamera</button>
            </div>
        </div>

        <p id="petunjuk-kamera" class="hidden mt-2 text-[10px] text-slate-400 leading-snug">
            Tips: jarak 10–20 cm, cahaya terang, barcode lurus & tidak goyang. Jika tidak terbaca, gunakan tombol foto di bawah.
        </p>

        <label class="mt-3 w-full py-2 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 text-[11px] font-bold flex items-center justify-center gap-1.5 cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            <span>Foto / Unggah Gambar Barcode</span>
            <input id="foto-barcode" type="file" accept="image/*" capture="environment" class="hidden">
        </label>

        <form id="form-kode" class="mt-2 flex gap-1.5">
            <input id="input-kode" type="text" inputmode="numeric" autocomplete="off" placeholder="Atau ketik kode barcode..."
                   class="flex-1 min-w-0 px-3 py-2 rounded-xl bg-white/10 border border-white/20 text-white placeholder:text-slate-400 text-xs focus:outline-none focus:border-emerald-400">
            <button type="submit" class="px-3 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-xs font-bold">Cari</button>
        </form>
    </div>

    {{-- Cadangan: pilih berdasarkan nama (FR-16) --}}
    <div class="bg-white rounded-2xl p-3.5 border border-slate-200 shadow-sm">
        <h3 class="text-xs font-bold text-slate-900">Barang Tanpa Barcode / Input Manual (FR-16)</h3>
        <p class="text-[11px] text-slate-500 mt-0.5 mb-2.5">Pilih barang berdasarkan nama jika kemasan tidak memiliki barcode:</p>
        <input id="cari-manual" type="search" data-saring="#daftar-manual" placeholder="Cari nama barang..."
               class="w-full mb-2 px-3 py-2 rounded-xl border border-slate-300 text-xs focus:outline-none focus:border-navy">
        <div id="daftar-manual" class="space-y-1.5 max-h-72 overflow-y-auto mobile-scroll">
            @forelse ($barang as $b)
                <a href="{{ route($isMasuk ? 'stok-masuk.create' : 'stok-keluar.create', ['barang' => $b->id_barang, 'toko' => $toko->id_toko]) }}"
                   data-kata="{{ $b->nama_barang }} {{ $b->kode_barcode }}"
                   class="w-full p-2.5 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-slate-900 truncate">{{ $b->nama_barang }}</div>
                        <div class="text-[10px] text-slate-500">{{ $b->labelSatuan() }} • Stok: {{ $b->stokDi($toko->id_toko) }}</div>
                    </div>
                    <span class="text-[11px] font-bold text-navy flex-none">Pilih</span>
                </a>
            @empty
                <p class="text-xs text-slate-500">Belum ada barang di gudang ini.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('dialog')
<dialog id="dialog-ganda" class="modal">
    <div class="p-4">
        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-100 text-oranye">Barcode Ganda (FR-09)</span>
        <h3 class="text-sm font-bold text-slate-900 mt-1.5">Pilih Satuan Kemasan</h3>
        <p class="text-xs text-slate-600 mt-0.5">Barcode <strong data-teks="kode"></strong> terhubung ke <span data-teks="jumlah"></span> kemasan:</p>
        <div id="pilihan-ganda" class="mt-3 space-y-2"></div>
        <button type="button" data-tutup class="mt-3 w-full py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Batal</button>
    </div>
</dialog>
@endpush

@push('script')
<script type="module">
    const urlCari = @json(route('scan.cari'));
    const urlForm = @json(route($isMasuk ? 'stok-masuk.create' : 'stok-keluar.create', ['barang' => '__ID__', 'toko' => $toko->id_toko]));
    const idToko = @json($toko->id_toko);
    const keForm = (id) => (window.location.href = urlForm.replace('__ID__', id));
    let sibuk = false;
    let pernahTerbaca = false;

    function arahkanKeManual() {
        const cari = document.getElementById('cari-manual');
        const panel = cari.closest('.bg-white');
        panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
        cari.focus({ preventScroll: true });
        // Sorot sebentar agar pengguna melihat ke mana harus memilih
        panel.classList.add('ring-2', 'ring-merah');
        setTimeout(() => panel.classList.remove('ring-2', 'ring-merah'), 2000);
    }

    async function prosesKode(kode) {
        if (!kode || sibuk) return;
        pernahTerbaca = true;
        sibuk = true;
        try {
            const res = await fetch(`${urlCari}?kode=${encodeURIComponent(kode)}&toko=${idToko}`, { headers: { Accept: 'application/json' } });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const { hasil } = await res.json();
            if (hasil.length === 0) {
                window.toast(`Barcode ${kode} tidak terdaftar di gudang ini. Pilih lewat nama barang atau laporkan ke Owner.`, 'error');
                // Activity Diagram Stok Masuk/Keluar: barcode tidak ditemukan -> bercabang ke pencarian nama (form manual)
                arahkanKeManual();
            } else if (hasil.length === 1) {
                await pemindai.berhenti();
                keForm(hasil[0].id);
            } else {
                // FR-09: satu barcode cocok dengan lebih dari satu barang/satuan
                const wadah = document.getElementById('pilihan-ganda');
                wadah.replaceChildren(...hasil.map((b) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'w-full p-3 rounded-xl bg-slate-50 hover:bg-emerald-50 border border-slate-200 text-left';
                    btn.innerHTML = '<div class="text-xs font-bold text-slate-900"></div><div class="text-[11px] text-slate-600 mt-0.5">Satuan: <strong></strong> <span></span></div>';
                    btn.children[0].textContent = b.nama;
                    btn.querySelector('strong').textContent = b.satuan;
                    btn.querySelector('span').textContent = `(Isi ${b.isi}) • Sisa: ${b.stok}`;
                    btn.onclick = () => keForm(b.id);
                    return btn;
                }));
                const dlg = document.getElementById('dialog-ganda');
                dlg.querySelector('[data-teks="kode"]').textContent = kode;
                dlg.querySelector('[data-teks="jumlah"]').textContent = hasil.length;
                dlg.showModal();
            }
        } catch (e) {
            window.toast('Gagal mencari barcode. Periksa koneksi wifi.', 'error');
        } finally {
            setTimeout(() => (sibuk = false), 800);
        }
    }

    const pemindai = new window.Pemindai('pemindai', prosesKode);
    const status = document.getElementById('status-kamera');
    async function nyalakan() {
        status.textContent = 'Membuka kamera...';
        if (await pemindai.mulai()) {
            document.getElementById('placeholder-kamera').classList.add('hidden');
            document.getElementById('petunjuk-kamera').classList.remove('hidden');
            status.textContent = 'Kamera Barcode Aktif (HTTPS)';
            // Beri tahu pengguna bila kamera belum membaca apa pun (mis. webcam resolusi rendah)
            setTimeout(() => {
                if (!pernahTerbaca && pemindai.aktif) {
                    window.toast('Barcode belum terbaca oleh kamera. Coba dekatkan/jauhkan, tambah cahaya, atau gunakan tombol "Foto / Unggah Gambar Barcode".', 'info');
                }
            }, 8000);
        } else {
            status.textContent = 'Kamera tidak tersedia — gunakan input manual';
        }
    }
    document.getElementById('tombol-kamera').addEventListener('click', nyalakan);
    if (window.isSecureContext) nyalakan();

    document.getElementById('form-kode').addEventListener('submit', (e) => {
        e.preventDefault();
        e.stopImmediatePropagation();
        prosesKode(document.getElementById('input-kode').value.trim());
    });
    document.getElementById('foto-barcode').addEventListener('change', async (e) => {
        const file = e.target.files[0];
        if (!file) return;
        status.textContent = 'Membaca barcode dari foto...';
        const kameraAktif = pemindai.aktif;
        await pemindai.pindaiFile(file);
        e.target.value = '';
        status.textContent = kameraAktif ? 'Kamera Barcode Aktif (HTTPS)' : 'Kamera tidak aktif — gunakan foto atau input manual';
    });
    window.addEventListener('pagehide', () => pemindai.berhenti());
</script>
@endpush
