<?php

namespace App\Http\Controllers;

use App\Services\LogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/** FR-05: pengguna dapat mengubah password sendiri. */
class ProfilController extends Controller
{
    public function show(Request $request)
    {
        return view('profil', ['user' => $request->user()]);
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'password_lama' => ['required', 'string'],
            'password_baru' => ['required', 'string', 'min:6', 'max:100', 'different:password_lama'],
        ]);

        $user = $request->user();
        if (! Hash::check($data['password_lama'], $user->password_hash)) {
            throw ValidationException::withMessages(['password_lama' => 'Password lama tidak sesuai.']);
        }

        $user->forceFill(['password_hash' => Hash::make($data['password_baru'])])->save();
        LogService::catat('akun', 'Ubah Password', "{$user->nama} memperbarui password akun");

        return back()->with('sukses', 'Password berhasil diperbarui!');
    }
}
