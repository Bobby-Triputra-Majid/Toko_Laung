<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Services\LogService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** FR-07: kelola kategori barang (Owner). */
class KategoriController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate(['nama_kategori' => ['required', 'string', 'max:100', 'unique:kategori,nama_kategori']]);
        Kategori::create($data);
        LogService::catat('master', 'Tambah Kategori', "Menambahkan kategori \"{$data['nama_kategori']}\"");

        return back()->with('sukses', "Kategori \"{$data['nama_kategori']}\" ditambahkan")->with('buka_modal', 'modal-kategori');
    }

    public function update(Request $request, Kategori $kategori)
    {
        $data = $request->validate(['nama_kategori' => ['required', 'string', 'max:100', Rule::unique('kategori', 'nama_kategori')->ignore($kategori->id_kategori, 'id_kategori')]]);
        $lama = $kategori->nama_kategori;
        $kategori->update($data);
        LogService::catat('master', 'Ubah Kategori', "Kategori \"{$lama}\" diubah menjadi \"{$kategori->nama_kategori}\"");

        return back()->with('sukses', 'Kategori diperbarui')->with('buka_modal', 'modal-kategori');
    }

    public function destroy(Kategori $kategori)
    {
        if ($kategori->barang()->exists()) {
            return back()->with('error', "Kategori \"{$kategori->nama_kategori}\" masih dipakai oleh barang sehingga tidak dapat dihapus.")->with('buka_modal', 'modal-kategori');
        }
        $nama = $kategori->nama_kategori;
        $kategori->delete();
        LogService::catat('master', 'Hapus Kategori', "Menghapus kategori \"{$nama}\"");

        return back()->with('sukses', "Kategori \"{$nama}\" dihapus")->with('buka_modal', 'modal-kategori');
    }
}
