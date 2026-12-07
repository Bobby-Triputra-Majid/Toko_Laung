<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\MutasiStok;
use App\Services\FifoService;
use App\Services\StokService;
use App\Support\Akses;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** FR-12 s.d. FR-16 + FR-27/28: catat stok keluar. */
class StokKeluarController extends Controller
{
    public function create(Request $request, Barang $barang, FifoService $fifo)
    {
        $toko = Akses::tokoAksi($request->integer('toko') ?: null);
        abort_unless($barang->aktif && $barang->tersediaDi($toko->id_toko), 404, 'Barang tidak terdaftar di toko ini.');

        return view('stok.keluar', [
            'barang' => $barang->load('kategori'),
            'toko' => $toko,
            'stokSaatIni' => $barang->stokDi($toko->id_toko),
            'lot' => $fifo->lotTersisa($toko->id_toko, [$barang->id_barang])[$barang->id_barang] ?? [],
            'prioritas' => $fifo->daftarPrioritas($toko->id_toko)->reject(fn ($r) => $r['barang']->id_barang === $barang->id_barang)->take(5),
            'jumlahAwal' => max(1, $request->integer('jumlah', 1)),
        ]);
    }

    public function store(Request $request, Barang $barang, StokService $stok)
    {
        $data = $request->validate([
            'toko' => ['nullable', 'integer'],
            'jenis_keluar' => ['required', Rule::in(MutasiStok::JENIS_KELUAR)],
            'jumlah' => ['required', 'integer', 'min:1', 'max:100000'],
            'catatan' => [Rule::requiredIf(in_array($request->input('jenis_keluar'), MutasiStok::JENIS_WAJIB_CATATAN, true)), 'nullable', 'string', 'max:255'],
        ], [
            'catatan.required' => 'Catatan wajib diisi untuk stok keluar jenis Rusak, Retur, atau Kedaluwarsa.',
        ]);
        $toko = Akses::tokoAksi($data['toko'] ?? null);

        $stok->keluar($request->user(), $barang, $toko, $data['jenis_keluar'], (int) $data['jumlah'], $data['catatan'] ?? null);

        // Sesuai prototipe: setelah simpan kembali ke beranda
        return redirect()->route($request->user()->isOwner() ? 'dashboard' : 'beranda')
            ->with('sukses', "Stok keluar tercatat (-{$data['jumlah']} {$barang->labelSatuan()})");
    }
}
