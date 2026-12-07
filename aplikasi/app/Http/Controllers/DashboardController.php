<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use App\Models\MutasiStok;
use App\Models\StokToko;
use App\Models\Toko;
use App\Models\Transfer;
use App\Services\FifoService;
use App\Support\Akses;
use Illuminate\Http\Request;

/** FR-26, FR-27, FR-32: dashboard ringkasan hari ini per toko untuk Owner. */
class DashboardController extends Controller
{
    public function index(FifoService $fifo)
    {
        $tokoIds = Akses::tokoDilihat();
        $toko = Toko::whereIn('id_toko', $tokoIds)->orderBy('id_toko')->get();
        $hariIni = [now()->startOfDay(), now()->endOfDay()];

        // Ringkasan hari ini per toko
        $mutasi = MutasiStok::whereIn('id_toko', $tokoIds)->whereBetween('waktu_mutasi', $hariIni)
            ->selectRaw('id_toko, jenis_mutasi, SUM(CASE WHEN jumlah > 0 THEN jumlah ELSE 0 END) AS tambah, SUM(CASE WHEN jumlah < 0 THEN -jumlah ELSE 0 END) AS kurang')
            ->groupBy('id_toko', 'jenis_mutasi')->get();
        $ringkas = $toko->mapWithKeys(fn ($t) => [$t->id_toko => [
            'masuk' => (int) $mutasi->where('id_toko', $t->id_toko)->where('jenis_mutasi', 'masuk')->sum('tambah'),
            'keluar' => (int) $mutasi->where('id_toko', $t->id_toko)->where('jenis_mutasi', 'keluar')->sum('kurang'),
        ]]);
        $transferHariIni = Transfer::whereBetween('waktu_kirim', $hariIni)
            ->where(fn ($q) => $q->whereIn('id_toko_asal', $tokoIds)->orWhereIn('id_toko_tujuan', $tokoIds))->count();

        // FR-26: stok <= minimum, hanya untuk toko yang menyediakan barang tsb
        $menipis = StokToko::with(['barang', 'toko'])
            ->join('barang', 'barang.id_barang', '=', 'stok_toko.id_barang')
            ->whereIn('stok_toko.id_toko', $tokoIds)
            ->where('barang.aktif', true)
            ->whereColumn('stok_toko.jumlah', '<=', 'barang.stok_minimum')
            ->orderByRaw('CAST(stok_toko.jumlah AS SIGNED) - CAST(barang.stok_minimum AS SIGNED)')
            ->select('stok_toko.*')->get();

        // FR-27: mendekati kedaluwarsa
        $mendekatiExp = collect($tokoIds)->flatMap(fn ($id) => $fifo->ringkasan($id)
            ->where('mendekati_exp', true)->map(fn ($r) => $r + ['toko' => $toko->firstWhere('id_toko', $id)]))
            ->sortBy(fn ($r) => $r['exp_terdekat']->timestamp)->values();

        return view('owner.dashboard', [
            'toko' => $toko,
            'ringkas' => $ringkas,
            'transferHariIni' => $transferHariIni,
            'menipis' => $menipis,
            'mendekatiExp' => $mendekatiExp,
            // Hanya selisih yang belum dikonfirmasi owner yang tampil sebagai peringatan
            'selisih' => Transfer::selisihBelumDikonfirmasi()->count(),
            'menungguKonfirmasi' => Transfer::where('status', Transfer::DIKIRIM)->count(),
            'aktivitas' => LogAktivitas::with('pengguna')->orderByDesc('waktu')->orderByDesc('id_log')->limit(3)->get(),
        ]);
    }

    public function filterToko(Request $request)
    {
        $data = $request->validate(['toko' => ['required', 'string']]);
        $nilai = $data['toko'] === 'all' || Toko::whereKey((int) $data['toko'])->exists() ? $data['toko'] : 'all';
        session(['filter_toko' => $nilai]);

        return back();
    }

    public function menu()
    {
        return view('owner.menu');
    }
}
