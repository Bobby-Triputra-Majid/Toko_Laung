<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use App\Models\Toko;
use App\Services\LogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/** FR-02, FR-03, FR-04: owner mengelola akun karyawan & toko penugasannya. */
class PenggunaController extends Controller
{
    public function index()
    {
        return view('pengguna.index', [
            'karyawan' => Pengguna::with('toko')->where('peran', 'karyawan')->orderByDesc('aktif')->orderBy('nama')->get(),
            'toko' => Toko::orderBy('id_toko')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'alpha_dash', 'unique:pengguna,username'],
            'id_toko' => ['required', 'integer', 'exists:toko,id_toko'],
            'password' => ['required', 'string', 'min:6', 'max:100'],
        ]);

        $u = Pengguna::create([
            'nama' => $data['nama'],
            'username' => strtolower($data['username']),
            'id_toko' => $data['id_toko'],
            'password_hash' => Hash::make($data['password']),
            'peran' => 'karyawan',
            'aktif' => true,
        ]);
        LogService::catat('akun', 'Tambah Akun Karyawan', "Membuat akun {$u->nama} (@{$u->username}) untuk {$u->toko->nama_toko}");

        return back()->with('sukses', 'Data akun karyawan disimpan!');
    }

    public function update(Request $request, Pengguna $pengguna)
    {
        abort_if($pengguna->isOwner(), 403);
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'alpha_dash', Rule::unique('pengguna', 'username')->ignore($pengguna->id_pengguna, 'id_pengguna')],
            'id_toko' => ['required', 'integer', 'exists:toko,id_toko'],
        ]);
        $pengguna->update(['nama' => $data['nama'], 'username' => strtolower($data['username']), 'id_toko' => $data['id_toko']]);
        LogService::catat('akun', 'Ubah Akun Karyawan', "Memperbarui akun {$pengguna->nama} ({$pengguna->toko->nama_toko})");

        return back()->with('sukses', 'Data akun karyawan disimpan!');
    }

    /** FR-03: reset password karyawan oleh owner. */
    public function resetPassword(Request $request, Pengguna $pengguna)
    {
        abort_if($pengguna->isOwner(), 403);
        $data = $request->validate(['password' => ['required', 'string', 'min:6', 'max:100']]);

        $pengguna->forceFill(['password_hash' => Hash::make($data['password']), 'remember_token' => null])->save();
        $this->akhiriSesi($pengguna);
        LogService::catat('akun', 'Reset Password Karyawan', "Mereset password {$pengguna->nama}");

        return back()->with('info', "Password {$pengguna->nama} berhasil direset (FR-03)");
    }

    public function toggleAktif(Pengguna $pengguna)
    {
        abort_if($pengguna->isOwner(), 403);
        $pengguna->update(['aktif' => ! $pengguna->aktif]);
        if (! $pengguna->aktif) {
            $this->akhiriSesi($pengguna);
        }
        LogService::catat('akun', $pengguna->aktif ? 'Aktifkan Akun' : 'Nonaktifkan Akun', "Status akun {$pengguna->nama} menjadi " . ($pengguna->aktif ? 'Aktif' : 'Nonaktif'));

        return back()->with('info', "Akun {$pengguna->nama} " . ($pengguna->aktif ? 'diaktifkan' : 'dinonaktifkan'));
    }

    private function akhiriSesi(Pengguna $pengguna): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $pengguna->id_pengguna)->delete();
        }
    }
}
