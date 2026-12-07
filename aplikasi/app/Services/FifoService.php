<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\MutasiStok;
use App\Models\StokToko;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * FR-27: urutan keluar yang disarankan secara FIFO dan barang mendekati kedaluwarsa.
 *
 * Prinsip: dengan FIFO, unit yang masih ada di gudang adalah unit yang paling akhir masuk.
 * Jadi "lot tersisa" didapat dengan menelusuri mutasi penambah stok dari yang terbaru
 * sampai jumlahnya menutupi saldo stok saat ini.
 */
class FifoService
{
    public const HARI_MENDEKATI_EXP = 30;

    /**
     * @return array<int, array<int, array{tanggal_masuk: Carbon, exp: ?Carbon, sisa: int}>> id_barang => lot (terlama dulu)
     */
    public function lotTersisa(int $idToko, ?array $idBarang = null): array
    {
        $butuh = StokToko::where('id_toko', $idToko)
            ->where('jumlah', '>', 0)
            ->when($idBarang, fn ($q) => $q->whereIn('id_barang', $idBarang))
            ->pluck('jumlah', 'id_barang')
            ->all();

        if (! $butuh) {
            return [];
        }

        $hasil = [];
        $belumTertutup = count($butuh);

        MutasiStok::query()
            ->select(['id_mutasi', 'id_barang', 'jumlah', 'tanggal_kedaluwarsa', 'waktu_mutasi'])
            ->where('id_toko', $idToko)
            ->where('jumlah', '>', 0)
            ->whereIn('id_barang', array_keys($butuh))
            ->orderByDesc('waktu_mutasi')
            ->orderByDesc('id_mutasi')
            ->lazy(500)
            ->each(function (MutasiStok $m) use (&$butuh, &$hasil, &$belumTertutup) {
                $sisa = $butuh[$m->id_barang] ?? 0;
                if ($sisa <= 0) {
                    return true;
                }
                $ambil = min($m->jumlah, $sisa);
                $butuh[$m->id_barang] = $sisa - $ambil;
                $hasil[$m->id_barang][] = [
                    'tanggal_masuk' => $m->waktu_mutasi,
                    'exp' => $m->tanggal_kedaluwarsa,
                    'sisa' => $ambil,
                ];
                if ($butuh[$m->id_barang] <= 0) {
                    $belumTertutup--;
                }

                return $belumTertutup > 0;
            });

        return array_map('array_reverse', $hasil);
    }

    /**
     * Tanggal kedaluwarsa terdekat dari lot yang akan terpakai bila mengeluarkan $jumlah unit (FIFO).
     */
    public function expLotTerpakai(int $idToko, int $idBarang, int $jumlah): ?Carbon
    {
        $lots = $this->lotTersisa($idToko, [$idBarang])[$idBarang] ?? [];
        $exp = null;
        foreach ($lots as $lot) {
            if ($jumlah <= 0) {
                break;
            }
            if ($lot['exp'] && (! $exp || $lot['exp']->lt($exp))) {
                $exp = $lot['exp'];
            }
            $jumlah -= $lot['sisa'];
        }

        return $exp;
    }

    /**
     * Ringkasan per barang di satu toko: lot tertua, exp terdekat, status mendekati exp.
     *
     * @return Collection<int, array> diurutkan sesuai saran urutan keluar
     */
    public function ringkasan(int $idToko): Collection
    {
        $lots = $this->lotTersisa($idToko);
        $barang = Barang::aktif()->whereIn('id_barang', array_keys($lots))->with('stokToko')->get()->keyBy('id_barang');
        $batas = now()->startOfDay()->addDays(self::HARI_MENDEKATI_EXP);

        return collect($lots)
            ->filter(fn ($l, $id) => $barang->has($id))
            ->map(function ($l, $id) use ($barang, $idToko, $batas) {
                $exp = collect($l)->pluck('exp')->filter()->sort()->first();

                return [
                    'barang' => $barang[$id],
                    'stok' => $barang[$id]->stokDi($idToko),
                    'masuk_tertua' => $l[0]['tanggal_masuk'],
                    'exp_terdekat' => $exp,
                    'mendekati_exp' => $exp && $exp->lte($batas),
                    'lot' => $l,
                ];
            })
            ->sortBy(fn ($r) => [$r['exp_terdekat']?->timestamp ?? PHP_INT_MAX, $r['masuk_tertua']->timestamp])
            ->values();
    }

    /**
     * FR-28 + FR-27: daftar yang sebaiknya dikeluarkan lebih dulu (prioritas owner atau mendekati exp).
     */
    public function daftarPrioritas(int $idToko): Collection
    {
        return $this->ringkasan($idToko)
            ->filter(fn ($r) => $r['barang']->prioritas_keluar || $r['mendekati_exp'])
            ->sortBy(fn ($r) => [$r['mendekati_exp'] ? 0 : 1, $r['exp_terdekat']?->timestamp ?? PHP_INT_MAX])
            ->values();
    }
}
