<?php

namespace App\Services;

use App\Models\MutasiStok;
use App\Models\Toko;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/** FR-29, FR-31: data laporan stok masuk/keluar dan peringkat pergerakan barang. */
class LaporanService
{
    /**
     * @param  int[]  $tokoIds
     */
    public function susun(Carbon $dari, Carbon $sampai, array $tokoIds): array
    {
        $rentang = [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay()];
        $mutasi = MutasiStok::with(['barang', 'toko', 'pengguna'])
            ->whereIn('id_toko', $tokoIds)
            ->whereBetween('waktu_mutasi', $rentang)
            ->orderBy('waktu_mutasi')->orderBy('id_mutasi')
            ->get();

        $toko = Toko::whereIn('id_toko', $tokoIds)->orderBy('id_toko')->get();

        // Rekap per toko per jenis
        $rekap = $toko->mapWithKeys(function ($t) use ($mutasi) {
            $m = $mutasi->where('id_toko', $t->id_toko);

            return [$t->id_toko => [
                'toko' => $t,
                'masuk' => $m->where('jenis_mutasi', 'masuk')->sum('jumlah'),
                'keluar' => -$m->where('jenis_mutasi', 'keluar')->sum('jumlah'),
                'transfer_masuk' => $m->where('jenis_mutasi', 'transfer')->where('jumlah', '>', 0)->sum('jumlah'),
                'transfer_keluar' => -$m->where('jenis_mutasi', 'transfer')->where('jumlah', '<', 0)->sum('jumlah'),
                'koreksi' => $m->where('jenis_mutasi', 'koreksi')->sum('jumlah'),
                'per_jenis_keluar' => $m->where('jenis_mutasi', 'keluar')->groupBy('jenis_keluar')->map(fn ($g) => -$g->sum('jumlah')),
            ]];
        });

        return [
            'dari' => $dari,
            'sampai' => $sampai,
            'toko' => $toko,
            'mutasi' => $mutasi,
            'rekap' => $rekap,
            'peringkat' => $this->peringkat($mutasi),
        ];
    }

    /** FR-31: peringkat barang yang paling banyak keluar (stok keluar, tidak termasuk transfer). */
    public function peringkat(Collection $mutasi): Collection
    {
        return $mutasi->where('jenis_mutasi', 'keluar')
            ->groupBy('id_barang')
            ->map(fn ($g) => [
                'barang' => $g->first()->barang,
                'total' => -$g->sum('jumlah'),
                'transaksi' => $g->count(),
                'per_toko' => $g->groupBy('id_toko')->map(fn ($x) => -$x->sum('jumlah')),
            ])
            ->sortByDesc('total')
            ->values();
    }
}
