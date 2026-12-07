{{-- FR-15: scan berturut-turut, setiap scan barcode yang sama menambah 1 satuan. Param: $barang, $target (id input jumlah), $warna --}}
@if ($barang->kode_barcode)
    <div class="bg-slate-900 rounded-2xl p-3 text-white">
        <div class="flex items-center justify-between gap-2">
            <div>
                <div class="text-[11px] font-bold">Scan Berturut-turut</div>
                <div class="text-[10px] text-slate-400" id="status-berturut">Setiap scan menambah 1 {{ $barang->labelSatuan() }}</div>
            </div>
            <button type="button" id="toggle-berturut" class="px-3 py-1.5 rounded-xl {{ $warna }} text-white text-[11px] font-bold flex-none">Mulai Scan</button>
        </div>
        <div id="wadah-berturut" class="hidden mt-2 h-36 rounded-xl overflow-hidden bg-slate-800 relative">
            <div id="pemindai-berturut" class="pemindai absolute inset-0"></div>
        </div>
    </div>

    @push('script')
    <script type="module">
        const kodeBarang = @json($barang->kode_barcode);
        const input = document.getElementById(@json($target));
        const status = document.getElementById('status-berturut');
        const tombol = document.getElementById('toggle-berturut');
        const wadah = document.getElementById('wadah-berturut');
        let hitung = 0;

        const pemindai = new window.Pemindai('pemindai-berturut', (kode) => {
            if (kode !== kodeBarang) {
                window.toast(`Barcode ${kode} bukan untuk barang ini. Simpan dulu, lalu scan barang berikutnya.`, 'peringatan');
                return;
            }
            hitung++;
            input.value = (parseInt(input.value, 10) || 0) + 1;
            status.textContent = `+${hitung} scan — jumlah sekarang ${input.value}`;
        }, { jeda: 1500 });

        tombol.addEventListener('click', async () => {
            if (pemindai.aktif) {
                await pemindai.berhenti();
                wadah.classList.add('hidden');
                tombol.textContent = 'Mulai Scan';
                return;
            }
            wadah.classList.remove('hidden');
            if (await pemindai.mulai()) tombol.textContent = 'Berhenti';
            else wadah.classList.add('hidden');
        });
        window.addEventListener('pagehide', () => pemindai.berhenti());
    </script>
    @endpush
@endif
