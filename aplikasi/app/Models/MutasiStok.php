<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Buku besar mutasi stok (append-only). Tidak ada update/delete (NFR-03).
 * Kolom jumlah bertanda: positif menambah stok, negatif mengurangi stok.
 */
class MutasiStok extends Model
{
    public const JENIS_KELUAR = ['Ke etalase', 'Penjualan grosir dari gudang', 'Rusak', 'Retur', 'Kedaluwarsa'];
    public const JENIS_WAJIB_CATATAN = ['Rusak', 'Retur', 'Kedaluwarsa'];

    protected $table = 'mutasi_stok';
    protected $primaryKey = 'id_mutasi';
    public $timestamps = false;
    protected $fillable = ['id_toko', 'id_barang', 'id_pengguna', 'id_transfer', 'jenis_mutasi', 'jenis_keluar', 'jumlah', 'tanggal_kedaluwarsa', 'catatan', 'waktu_mutasi'];
    protected $casts = ['waktu_mutasi' => 'datetime', 'tanggal_kedaluwarsa' => 'date', 'jumlah' => 'integer'];

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'id_barang', 'id_barang');
    }

    public function toko()
    {
        return $this->belongsTo(Toko::class, 'id_toko', 'id_toko');
    }

    public function pengguna()
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }

    public function transfer()
    {
        return $this->belongsTo(Transfer::class, 'id_transfer', 'id_transfer');
    }
}
