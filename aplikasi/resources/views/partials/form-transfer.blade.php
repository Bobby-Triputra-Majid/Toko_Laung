{{-- FR-17: form buat transfer. Param: $barangKirim, $tokoAsal, $tokoTujuan --}}
<form method="POST" action="{{ route('transfer.store') }}" class="bg-white rounded-2xl p-3.5 border border-slate-200 shadow-sm space-y-3" id="form-transfer">
    @csrf
    <div class="flex items-center justify-between text-xs bg-slate-50 p-2.5 rounded-xl border border-slate-200">
        <span class="text-slate-500">Tujuan Pengiriman:</span>
        <strong class="text-navy">Gudang {{ $tokoTujuan->nama_toko }}</strong>
    </div>

    <div id="baris-transfer" class="space-y-2.5">
        @php($lama = old('barang', [$barangKirim->first()?->id_barang]))
        @foreach ($lama as $i => $idLama)
            @include('partials.baris-transfer', ['pilih' => $idLama, 'jumlah' => old('jumlah.' . $i, 1)])
        @endforeach
    </div>

    <template id="template-baris">
        @include('partials.baris-transfer', ['pilih' => null, 'jumlah' => 1])
    </template>

    <button type="button" id="tambah-baris" class="w-full py-2 rounded-xl border border-dashed border-slate-300 text-xs font-semibold text-slate-600 hover:bg-slate-50">+ Tambah Barang Lain</button>
    <button type="submit" class="w-full py-3 rounded-xl bg-navy hover:bg-slate-800 text-white text-xs font-bold shadow-sm">Kirim Transfer Sekarang</button>
</form>

@push('script')
<script type="module">
    const wadah = document.getElementById('baris-transfer');
    const tpl = document.getElementById('template-baris');

    function perbaruiBaris(baris) {
        const sel = baris.querySelector('select');
        const opt = sel.selectedOptions[0];
        const qty = baris.querySelector('input[type="number"]');
        baris.querySelector('[data-satuan]').textContent = opt?.dataset.satuan ?? '';
        qty.max = opt?.dataset.stok ?? 1;
        baris.querySelector('[data-info-cabang]').classList.toggle('hidden', opt?.dataset.cabang === '1');
        // Tombol Hapus hanya muncul jika baris lebih dari satu (sesuai prototipe)
        const hapus = wadah.querySelectorAll('[data-baris]').length > 1;
        wadah.querySelectorAll('[data-hapus]').forEach((b) => b.classList.toggle('hidden', !hapus));
    }

    wadah.querySelectorAll('[data-baris]').forEach(perbaruiBaris);
    wadah.addEventListener('change', (e) => e.target.matches('select') && perbaruiBaris(e.target.closest('[data-baris]')));
    wadah.addEventListener('click', (e) => {
        if (!e.target.closest('[data-hapus]')) return;
        e.target.closest('[data-baris]').remove();
        wadah.querySelectorAll('[data-baris]').forEach(perbaruiBaris);
    });
    document.getElementById('tambah-baris').addEventListener('click', () => {
        const dipakai = [...wadah.querySelectorAll('select')].map((s) => s.value);
        const baru = tpl.content.firstElementChild.cloneNode(true);
        const sel = baru.querySelector('select');
        const bebas = [...sel.options].find((o) => !dipakai.includes(o.value));
        if (bebas) sel.value = bebas.value;
        wadah.appendChild(baru);
        perbaruiBaris(baru);
    });
</script>
@endpush
