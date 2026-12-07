<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Transfer;
use App\Services\FifoService;
use Illuminate\Http\Request;

/** Beranda karyawan: aksi cepat, transfer masuk, prioritas keluar & FIFO (FR-27, FR-28). */
class BerandaController extends Controller
{
    public function index(Request $request, FifoService $fifo)
    {
        $user = $request->user();
        if ($user->isOwner()) {
            return redirect()->route('dashboard');
        }

        $toko = $user->toko;

        return view('karyawan.beranda', [
            'toko' => $toko,
            'jumlahBarang' => Barang::aktif()->tersediaDi($toko->id_toko)->count(),
            'transferMasuk' => $toko->isUtama() ? collect() : Transfer::where('id_toko_tujuan', $toko->id_toko)->where('status', Transfer::DIKIRIM)->get(),
            'prioritas' => $fifo->daftarPrioritas($toko->id_toko),
        ]);
    }
}
