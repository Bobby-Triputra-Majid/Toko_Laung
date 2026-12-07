<?php

namespace App\Services;

use App\Models\LogAktivitas;
use App\Models\Pengguna;
use Illuminate\Support\Facades\Auth;

/**
 * FR-23: pencatatan log aktivitas otomatis (siapa, kapan, apa).
 */
class LogService
{
    public static function catat(string $kategori, string $aksi, ?string $keterangan = null, ?Pengguna $pengguna = null): void
    {
        $pengguna ??= Auth::user();
        if (! $pengguna) {
            return;
        }

        LogAktivitas::create([
            'id_pengguna' => $pengguna->id_pengguna,
            'kategori' => $kategori,
            'aksi' => $aksi,
            'keterangan' => mb_substr((string) $keterangan, 0, 500),
            'waktu' => now(),
        ]);
    }
}
