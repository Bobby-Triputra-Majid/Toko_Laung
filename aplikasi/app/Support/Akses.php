<?php

namespace App\Support;

use App\Models\Pengguna;
use App\Models\Toko;
use Illuminate\Support\Facades\Auth;

/**
 * FR-04 / NFR-02: pembatasan data per toko.
 * Karyawan selalu terkunci pada tokonya; owner memilih filter toko di header.
 */
class Akses
{
    public static function user(): Pengguna
    {
        return Auth::user();
    }

    /** Nilai filter header owner: 'all' atau id_toko (string). */
    public static function filterOwner(): string
    {
        return (string) session('filter_toko', 'all');
    }

    /** @return int[] daftar id_toko yang boleh/sedang dilihat. */
    public static function tokoDilihat(): array
    {
        $u = self::user();
        if (! $u->isOwner()) {
            return [(int) $u->id_toko];
        }
        $f = self::filterOwner();

        return $f === 'all' ? Toko::orderBy('id_toko')->pluck('id_toko')->all() : [(int) $f];
    }

    /**
     * Toko tempat aksi pencatatan dilakukan. Owner memilih lewat parameter ?toko=,
     * jika kosong memakai filter header (jika satu toko) atau Toko Utama.
     */
    public static function tokoAksi(?int $pilihan = null): Toko
    {
        $u = self::user();
        if (! $u->isOwner()) {
            return $u->toko;
        }
        if ($pilihan) {
            return Toko::findOrFail($pilihan);
        }
        $f = self::filterOwner();

        return $f !== 'all' ? Toko::findOrFail((int) $f) : Toko::utama();
    }

    public static function bolehLihatToko(int $idToko): bool
    {
        return in_array($idToko, self::user()->isOwner() ? Toko::pluck('id_toko')->all() : [(int) self::user()->id_toko], true);
    }
}
