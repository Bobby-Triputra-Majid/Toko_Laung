<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailTransfer extends Model
{
    protected $table = 'detail_transfer';
    protected $primaryKey = 'id_detail';
    public $timestamps = false;
    protected $fillable = ['id_transfer', 'id_barang', 'jumlah_dikirim', 'jumlah_diterima'];
    protected $casts = ['jumlah_dikirim' => 'integer', 'jumlah_diterima' => 'integer'];

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'id_barang', 'id_barang');
    }

    public function transfer()
    {
        return $this->belongsTo(Transfer::class, 'id_transfer', 'id_transfer');
    }
}
