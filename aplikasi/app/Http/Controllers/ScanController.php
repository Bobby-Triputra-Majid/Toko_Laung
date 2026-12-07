<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Toko;
use App\Support\Akses;
use Illuminate\Http\Request;

/** Layar scan barcode kamera HP + cadangan input manual (FR-08, FR-09, FR-15, FR-16). */
class ScanController extends Controller
{
    public function index(Request $request)
    {
        $toko = Akses::tokoAksi($request->integer('toko') ?: null);
        $bolehMasuk = $toko->isUtama();
        $mode = $request->query('mode') === 'keluar' || ! $bolehMasuk ? 'keluar' : 'masuk';

        $barang = Barang::aktif()->tersediaDi($toko->id_toko)
            ->with(['stokToko' => fn ($q) => $q->where('id_toko', $toko->id_toko)])
            ->orderBy('nama_barang')->get();

        return view('scan.index', [
            'toko' => $toko,
            'mode' => $mode,
            'bolehMasuk' => $bolehMasuk,
            'barang' => $barang,
            'semuaToko' => $request->user()->isOwner() ? Toko::orderBy('id_toko')->get() : collect(),
        ]);
    }

    /** JSON: cari barang berdasarkan barcode di toko tertentu. */
    public function cari(Request $request)
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:64'],
            'toko' => ['nullable', 'integer'],
        ]);
        $toko = Akses::tokoAksi($data['toko'] ?? null);

        $hasil = Barang::aktif()->where('kode_barcode', trim($data['kode']))
            ->tersediaDi($toko->id_toko)
            ->with(['stokToko' => fn ($q) => $q->where('id_toko', $toko->id_toko)])
            ->get()
            ->map(fn (Barang $b) => [
                'id' => $b->id_barang,
                'nama' => $b->nama_barang,
                'satuan' => $b->labelSatuan(),
                'isi' => $b->isi_per_satuan,
                'stok' => $b->stokDi($toko->id_toko) ?? 0,
            ]);

        return response()->json(['kode' => $data['kode'], 'hasil' => $hasil]);
    }
}
