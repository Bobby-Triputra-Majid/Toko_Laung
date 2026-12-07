<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StokToko extends Model
{
    protected $table = 'stok_toko';
    protected $primaryKey = 'id_stok';
    public $timestamps = false;
    protected $fillable = ['id_toko', 'id_barang', 'jumlah'];
    protected $casts = ['jumlah' => 'integer'];

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'id_barang', 'id_barang');
    }

    public function toko()
    {
        return $this->belongsTo(Toko::class, 'id_toko', 'id_toko');
    }
}
