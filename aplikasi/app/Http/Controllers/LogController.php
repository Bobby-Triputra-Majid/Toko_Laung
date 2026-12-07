<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use App\Models\Pengguna;
use Illuminate\Http\Request;

/** FR-23, FR-25: owner melihat log aktivitas termasuk login & logout karyawan. */
class LogController extends Controller
{
    public const KATEGORI = [
        'all' => 'Semua',
        'akun' => 'Login/Akun',
        'stok' => 'Stok',
        'transfer' => 'Transfer',
        'master' => 'Master/Koreksi',
    ];

    public function index(Request $request)
    {
        $filter = $request->validate([
            'kategori' => ['nullable', 'in:' . implode(',', array_keys(self::KATEGORI)) . ',laporan'],
            'pengguna' => ['nullable', 'integer'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ]);
        $kat = $filter['kategori'] ?? 'all';

        return view('log.index', [
            'kat' => $kat,
            'filter' => $filter,
            'daftarKategori' => self::KATEGORI,
            'daftarPengguna' => Pengguna::orderBy('nama')->get(['id_pengguna', 'nama']),
            'log' => LogAktivitas::with('pengguna.toko')
                ->when($kat !== 'all', fn ($q) => $q->where('kategori', $kat))
                ->when($filter['pengguna'] ?? null, fn ($q, $v) => $q->where('id_pengguna', $v))
                ->when($filter['dari'] ?? null, fn ($q, $v) => $q->where('waktu', '>=', $v . ' 00:00:00'))
                ->when($filter['sampai'] ?? null, fn ($q, $v) => $q->where('waktu', '<=', $v . ' 23:59:59'))
                ->orderByDesc('waktu')->orderByDesc('id_log')
                ->paginate(25)->withQueryString(),
        ]);
    }
}
