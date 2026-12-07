@extends('layouts.app')
@section('judul', 'Terima Transfer')

@section('konten')
<div class="p-4 space-y-3.5">
    @include('partials.judul', ['judul' => 'Penerimaan Transfer (FR-18)', 'sub' => 'Periksa fisik barang & isi jumlah diterima'])

    @forelse ($masuk as $tr)
        <form method="POST" action="{{ route('transfer.terima', $tr) }}" data-transfer class="bg-white rounded-2xl p-3.5 border-2 border-amber-300 shadow-sm space-y-3">
            @csrf
            <div class="flex items-center justify-between">
                <span class="text-xs font-extrabold text-navy">{{ $tr->kode_transfer }}</span>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-100 text-oranye">Dikirim</span>
            </div>
            <p class="text-[11px] text-slate-500">Dikirim oleh {{ $tr->pengirim->nama }} • {{ tgl($tr->waktu_kirim) }}</p>

            <div class="space-y-2">
                @foreach ($tr->details as $d)
                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200" data-detail data-kode="{{ $d->barang->kode_barcode }}" data-kirim="{{ $d->jumlah_dikirim }}">
                        <div class="text-xs font-bold text-slate-900">{{ $d->barang->nama_barang }}</div>
                        <div class="flex items-center justify-between mt-1.5 gap-2">
                            <span class="text-[11px] text-slate-600">Dikirim: <strong>{{ $d->jumlah_dikirim }} {{ $d->barang->labelSatuan() }}</strong></span>
                            <div class="flex items-center gap-1.5">
                                <label class="text-[11px] font-semibold text-slate-700" for="recv-{{ $d->id_detail }}">Diterima:</label>
                                <input id="recv-{{ $d->id_detail }}" name="diterima[{{ $d->id_detail }}]" type="number" min="0" value="{{ old('diterima.' . $d->id_detail, $d->jumlah_dikirim) }}" required
                                       class="w-16 px-2 py-1 rounded-lg border border-slate-300 text-xs font-bold text-center tabular-nums">
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div data-catatan-selisih class="hidden">
                <label class="block text-[11px] font-semibold text-merah mb-1">Ada selisih — tulis keterangan untuk Owner</label>
                <textarea name="catatan_selisih" rows="2" maxlength="255" placeholder="Contoh: 1 dus penyok/bocor saat bongkar muat"
                          class="w-full px-3 py-2 rounded-xl border border-red-200 text-xs">{{ old('catatan_selisih') }}</textarea>
            </div>

            <button type="button" data-hitung-scan class="w-full py-2 rounded-xl border border-dashed border-slate-300 text-[11px] font-semibold text-slate-600 hover:bg-slate-50">Hitung dengan Scan Barcode (opsional)</button>
            <div data-wadah-scan class="hidden">
                <p class="text-[10px] text-slate-500 mb-1">Jumlah diterima direset ke 0. Scan setiap kemasan yang tiba (1 scan = 1 satuan).</p>
                <div class="h-36 rounded-xl overflow-hidden bg-slate-800 relative"><div id="scan-{{ $tr->id_transfer }}" class="pemindai absolute inset-0"></div></div>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-hijau hover:bg-emerald-800 text-white text-xs font-bold shadow-sm">Konfirmasi Penerimaan Barang</button>
        </form>
    @empty
        <div class="bg-white rounded-2xl p-5 border border-slate-200 text-center">
            <p class="text-xs font-semibold text-slate-600">Tidak ada pengiriman menunggu konfirmasi.</p>
        </div>
    @endforelse

    <div class="bg-white rounded-2xl p-3.5 border border-slate-200 shadow-sm">
        <h3 class="text-xs font-bold text-slate-900 mb-2">Riwayat Transfer Cabang</h3>
        <div class="space-y-2">
            @forelse ($riwayat as $tr)
                @include('partials.transfer-card', ['tr' => $tr])
            @empty
                <p class="text-xs text-slate-500">Belum ada riwayat.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('script')
<script type="module">
    document.querySelectorAll('form[data-transfer]').forEach((form) => {
        const details = [...form.querySelectorAll('[data-detail]')];
        const catatan = form.querySelector('[data-catatan-selisih]');
        const cek = () => {
            const beda = details.some((d) => Number(d.querySelector('input').value) !== Number(d.dataset.kirim));
            catatan.classList.toggle('hidden', !beda);
        };
        form.addEventListener('input', cek);
        cek();

        // FR-18: konfirmasi penerimaan dengan scan
        const tombol = form.querySelector('[data-hitung-scan]');
        const wadah = form.querySelector('[data-wadah-scan]');
        const pemindai = new window.Pemindai(wadah.querySelector('.pemindai').id, (kode) => {
            const d = details.find((x) => x.dataset.kode && x.dataset.kode === kode);
            if (!d) return window.toast(`Barcode ${kode} tidak ada dalam transfer ini.`, 'peringatan');
            const input = d.querySelector('input');
            input.value = Number(input.value) + 1;
            cek();
            window.toast(`${d.querySelector('.text-xs').textContent}: ${input.value}/${d.dataset.kirim}`, 'info');
        }, { jeda: 1500 });

        tombol.addEventListener('click', async () => {
            if (pemindai.aktif) {
                await pemindai.berhenti();
                wadah.classList.add('hidden');
                tombol.textContent = 'Hitung dengan Scan Barcode (opsional)';
                return;
            }
            details.forEach((d) => (d.querySelector('input').value = 0));
            cek();
            wadah.classList.remove('hidden');
            if (await pemindai.mulai()) tombol.textContent = 'Selesai Scan';
            else wadah.classList.add('hidden');
        });
    });
</script>
@endpush
