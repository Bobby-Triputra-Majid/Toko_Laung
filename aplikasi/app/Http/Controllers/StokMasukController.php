<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Services\StokService;
use App\Support\Akses;
use Illuminate\Http\Request;

/** FR-11, FR-15, FR-16: catat stok masuk dari supplier. */
class StokMasukController extends Controller
{
    public function create(Request $request, Barang $barang)
    {
        $toko = Akses::tokoAksi($request->integer('toko') ?: null);
        abort_unless($toko->isUtama(), 403, 'Stok masuk dari supplier hanya untuk gudang Toko Utama.');
        abort_unless($barang->aktif && $barang->tersediaDi($toko->id_toko), 404, 'Barang tidak terdaftar di toko ini.');

        return view('stok.masuk', [
            'barang' => $barang->load('kategori'),
            'toko' => $toko,
            'stokSaatIni' => $barang->stokDi($toko->id_toko),
            'jumlahAwal' => max(1, $request->integer('jumlah', 1)),
        ]);
    }

    public function store(Request $request, Barang $barang, StokService $stok)
    {
        $data = $request->validate([
            'toko' => ['nullable', 'integer'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:100000'],
            'tanggal_kedaluwarsa' => ['nullable', 'date', 'after_or_equal:today'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);
        $toko = Akses::tokoAksi($data['toko'] ?? null);

        $stok->masuk($request->user(), $barang, $toko, (int) $data['jumlah'], $data['tanggal_kedaluwarsa'] ?? null, $data['catatan'] ?? null);

        // Sesuai prototipe: setelah simpan kembali ke beranda
        return redirect()->route($request->user()->isOwner() ? 'dashboard' : 'beranda')
            ->with('sukses', "Berhasil menambah +{$data['jumlah']} {$barang->labelSatuan()} {$barang->nama_barang}");
    }
}
