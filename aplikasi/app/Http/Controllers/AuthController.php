<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use App\Services\LogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/** FR-01: login & logout, waktu login/logout tercatat di log aktivitas. */
class AuthController extends Controller
{
    public function form()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string', 'max:100'],
        ]);

        $user = Pengguna::where('username', $data['username'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password_hash)) {
            throw ValidationException::withMessages(['username' => 'Username atau password salah.']);
        }
        if (! $user->aktif) {
            throw ValidationException::withMessages(['username' => 'Akun ini sedang dinonaktifkan oleh Owner.']);
        }

        Auth::login($user);
        $request->session()->regenerate();
        $user->forceFill(['terakhir_login' => now()])->save();

        $lokasi = $user->isOwner() ? 'Owner' : 'Karyawan ' . $user->toko->nama_toko;
        LogService::catat('akun', 'Login Sistem', "Masuk ke aplikasi sebagai {$lokasi} dari " . $this->perangkat($request), $user);

        return redirect()->intended(route('beranda'))->with('sukses', "Selamat datang, {$user->nama}!");
    }

    public function logout(Request $request)
    {
        $user = $request->user();
        LogService::catat('akun', 'Logout Sistem', "{$user->nama} keluar dari aplikasi", $user);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('info', 'Berhasil logout. Riwayat tercatat.');
    }

    private function perangkat(Request $request): string
    {
        $ua = (string) $request->userAgent();

        return match (true) {
            str_contains($ua, 'Android') => 'HP Android',
            str_contains($ua, 'iPhone') => 'iPhone',
            str_contains($ua, 'Windows') => 'PC/Laptop Windows',
            str_contains($ua, 'Mac') => 'Mac',
            default => 'perangkat lain',
        } . ' (' . $request->ip() . ')';
    }
}
