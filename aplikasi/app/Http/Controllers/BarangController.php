<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\DetailTransfer;
use App\Models\Kategori;
use App\Models\MutasiStok;
use App\Models\StokToko;
use App\Models\Toko;
use App\Services\LogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** FR-06, FR-08, FR-10, FR-28: kelola data barang (Owner). */
class BarangController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $kat = $request->query('kategori', 'all');

        return view('barang.index', [
            'q' => $q,
            'kat' => $kat,
            'kategori' => Kategori::withCount('barang')->orderBy('nama_kategori')->get(),
            'toko' => Toko::orderBy('id_toko')->get(),
            'barang' => Barang::with(['kategori', 'stokToko'])->withExists('mutasi as ada_riwayat')->cari($q)
                ->when($kat !== 'all', fn ($b) => $b->where('id_kategori', (int) $kat))
                ->orderByDesc('aktif')->orderBy('nama_barang')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);

        $barang = DB::transaction(function () use ($data) {
            $barang = Barang::create($this->atribut($data) + ['aktif' => true, 'prioritas_keluar' => false]);
            foreach ($data['tersedia_di'] as $idToko) {
                StokToko::create(['id_toko' => $idToko, 'id_barang' => $barang->id_barang, 'jumlah' => 0]);
            }

            return $barang;
        });

        LogService::catat('master', 'Tambah Barang Baru', "Menambahkan {$barang->nama_barang} ({$barang->labelSatuan()})");

        return back()->with('sukses', 'Barang baru berhasil ditambahkan!');
    }

    public function update(Request $request, Barang $barang)
    {
        $data = $this->validasi($request);

        DB::transaction(function () use ($data, $barang) {
            $barang->update($this->atribut($data));
            $stoks = StokToko::where('id_barang', $barang->id_barang)->lockForUpdate()->get()->keyBy('id_toko');
            foreach (Toko::pluck('id_toko') as $idToko) {
                $dipilih = in_array($idToko, $data['tersedia_di']);
                if ($dipilih && ! $stoks->has($idToko)) {
                    StokToko::create(['id_toko' => $idToko, 'id_barang' => $barang->id_barang, 'jumlah' => 0]);
                }
                if (! $dipilih && $stoks->has($idToko)) {
                    if ($stoks[$idToko]->jumlah > 0) {
                        throw ValidationException::withMessages(['tersedia_di' => Toko::find($idToko)->nama_toko . " masih memiliki stok {$stoks[$idToko]->jumlah}. Kosongkan stok terlebih dahulu."]);
                    }
                    $stoks[$idToko]->delete();
                }
            }
        });

        LogService::catat('master', 'Ubah Data Barang', "Memperbarui data barang {$barang->nama_barang}");

        return back()->with('sukses', 'Perubahan data barang disimpan!');
    }

    public function togglePrioritas(Barang $barang)
    {
        $barang->update(['prioritas_keluar' => ! $barang->prioritas_keluar]);
        LogService::catat('master', 'Ubah Prioritas Keluar', "{$barang->nama_barang} ditandai " . ($barang->prioritas_keluar ? 'Prioritas Keluar' : 'Normal'));

        return back()->with('info', "Prioritas \"{$barang->nama_barang}\" diperbarui");
    }

    public function toggleAktif(Barang $barang)
    {
        $barang->update(['aktif' => ! $barang->aktif]);
        LogService::catat('master', $barang->aktif ? 'Aktifkan Barang' : 'Nonaktifkan Barang', "{$barang->nama_barang} diubah menjadi " . ($barang->aktif ? 'Aktif' : 'Nonaktif'));

        return back()->with('info', 'Barang berhasil di-' . ($barang->aktif ? 'aktifkan' : 'nonaktifkan'));
    }

    /** Hapus permanen hanya jika stok 0 dan belum pernah ada transaksi (riwayat tidak boleh hilang). */
    public function destroy(Barang $barang)
    {
        $adaRiwayat = MutasiStok::where('id_barang', $barang->id_barang)->exists()
            || DetailTransfer::where('id_barang', $barang->id_barang)->exists();
        if ($adaRiwayat || StokToko::where('id_barang', $barang->id_barang)->sum('jumlah') > 0) {
            return back()->with('error', 'Barang yang sudah memiliki stok atau riwayat transaksi tidak dapat dihapus. Silakan nonaktifkan.');
        }

        $nama = $barang->nama_barang;
        DB::transaction(function () use ($barang) {
            StokToko::where('id_barang', $barang->id_barang)->delete();
            $barang->delete();
        });
        LogService::catat('master', 'Hapus Data Barang', "Menghapus permanen {$nama}");

        return back()->with('sukses', "\"{$nama}\" berhasil dihapus!");
    }

    /** FR-10: buat kode barcode/QR internal untuk barang tanpa barcode. */
    public function kodeInternal(Barang $barang)
    {
        if (blank($barang->kode_barcode)) {
            $barang->update(['kode_barcode' => 'TL' . str_pad((string) $barang->id_barang, 8, '0', STR_PAD_LEFT)]);
            LogService::catat('master', 'Buat Kode Internal', "Kode {$barang->kode_barcode} dibuat untuk {$barang->nama_barang}");
        }

        return back()->with('sukses', "Kode QR {$barang->kode_barcode} dibuat untuk {$barang->nama_barang}")->with('buka_qr', $barang->id_barang);
    }

    public function label(Barang $barang)
    {
        abort_if(blank($barang->kode_barcode), 404, 'Barang ini belum memiliki kode. Buat kode QR terlebih dahulu.');

        return view('barang.label', ['barang' => $barang]);
    }

    // ---------------------------------------------------------------------

    private function validasi(Request $request): array
    {
        return $request->validate([
            'nama_barang' => ['required', 'string', 'max:150'],
            'id_kategori' => ['required', 'integer', 'exists:kategori,id_kategori'],
            'kode_barcode' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9\-\.]+$/'],
            'satuan' => ['required', Rule::in(Barang::SATUAN)],
            'isi_per_satuan' => ['required', 'integer', 'min:1', 'max:100000'],
            'harga_beli' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'harga_jual' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'harga_jual_eceran' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'stok_minimum' => ['required', 'integer', 'min:0', 'max:100000'],
            'tersedia_di' => ['required', 'array', 'min:1'],
            'tersedia_di.*' => ['integer', 'exists:toko,id_toko'],
        ], [
            'tersedia_di.required' => 'Pilih minimal satu lokasi toko (Utama atau Cabang).',
            'kode_barcode.regex' => 'Kode barcode hanya boleh berisi huruf, angka, titik, atau tanda minus.',
        ]);
    }

    private function atribut(array $data): array
    {
        return [
            'nama_barang' => $data['nama_barang'],
            'id_kategori' => $data['id_kategori'],
            'kode_barcode' => $data['kode_barcode'] ?: null,
            'satuan' => $data['satuan'],
            'isi_per_satuan' => $data['isi_per_satuan'],
            'harga_beli' => $data['harga_beli'] ?? null,
            'harga_jual' => $data['harga_jual'] ?? null,
            'harga_jual_eceran' => $data['harga_jual_eceran'] ?? null,
            'stok_minimum' => $data['stok_minimum'],
        ];
    }
}
