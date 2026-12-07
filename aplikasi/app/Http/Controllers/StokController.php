<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\MutasiStok;
use App\Models\Pengguna;
use App\Models\Toko;
use App\Services\StokService;
use App\Support\Akses;
use Illuminate\Http\Request;

/** FR-21, FR-22 (stok & riwayat sesuai hak akses) dan FR-24 (koreksi owner). */
class StokController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $tokoIds = Akses::tokoDilihat();
        $tab = $request->query('tab') === 'riwayat' ? 'riwayat' : 'saldo';
        $q = trim((string) $request->query('q'));

        $data = [
            'tab' => $tab,
            'q' => $q,
            'tokoIds' => $tokoIds,
            'semuaToko' => Toko::orderBy('id_toko')->get()->keyBy('id_toko'),
        ];

        if ($tab === 'saldo') {
            $data['barang'] = Barang::aktif()->cari($q)
                ->with(['stokToko', 'kategori'])
                ->orderBy('nama_barang')
                ->get();
        } else {
            $filter = $request->validate([
                'jenis' => ['nullable', 'in:masuk,keluar,transfer,koreksi'],
                'dari' => ['nullable', 'date'],
                'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
                'pengguna' => ['nullable', 'integer'],
            ]);
            $data['filter'] = $filter;
            $data['mutasi'] = MutasiStok::with(['barang', 'pengguna', 'toko', 'transfer'])
                ->whereIn('id_toko', $tokoIds)
                ->when($q, fn ($m) => $m->whereHas('barang', fn ($b) => $b->cari($q)))
                ->when($filter['jenis'] ?? null, fn ($m, $v) => $m->where('jenis_mutasi', $v))
                ->when($filter['dari'] ?? null, fn ($m, $v) => $m->where('waktu_mutasi', '>=', $v . ' 00:00:00'))
                ->when($filter['sampai'] ?? null, fn ($m, $v) => $m->where('waktu_mutasi', '<=', $v . ' 23:59:59'))
                ->when($filter['pengguna'] ?? null, fn ($m, $v) => $m->where('id_pengguna', $v))
                ->orderByDesc('waktu_mutasi')->orderByDesc('id_mutasi')
                ->paginate(20)->withQueryString();
            $data['daftarPengguna'] = Pengguna::when(! $user->isOwner(), fn ($p) => $p->where(fn ($w) => $w->where('id_toko', $user->id_toko)->orWhere('peran', 'owner')))
                ->orderBy('nama')->get(['id_pengguna', 'nama']);
        }

        return view('stok.index', $data);
    }

    public function koreksi(Request $request, Barang $barang, StokService $stok)
    {
        $data = $request->validate([
            'id_toko' => ['required', 'integer', 'exists:toko,id_toko'],
            'selisih' => ['required', 'integer', 'not_in:0', 'between:-100000,100000'],
            'alasan' => ['required', 'string', 'min:5', 'max:255'],
            'tanggal_kedaluwarsa' => ['nullable', 'date'],
        ], ['selisih.not_in' => 'Nilai koreksi tidak boleh 0.']);

        $stok->koreksi($request->user(), $barang, Toko::findOrFail($data['id_toko']), (int) $data['selisih'], $data['alasan'], $data['tanggal_kedaluwarsa'] ?? null);

        return back()->with('sukses', 'Catatan koreksi berhasil disimpan!');
    }
}
