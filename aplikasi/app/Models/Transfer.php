<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transfer extends Model
{
    public const DIKIRIM = 'Dikirim';
    public const DITERIMA = 'Diterima';
    public const SELISIH = 'Diterima dengan selisih';

    public const TINDAKAN_SELISIH = ['kembalikan', 'keluarkan'];

    protected $table = 'transfer';
    protected $primaryKey = 'id_transfer';
    public $timestamps = false;
    protected $fillable = ['kode_transfer', 'id_toko_asal', 'id_toko_tujuan', 'id_pengirim', 'id_penerima', 'status', 'catatan_selisih', 'id_pengonfirmasi_selisih', 'selisih_dikonfirmasi_pada', 'tindakan_selisih', 'waktu_kirim', 'waktu_terima'];
    protected $casts = ['waktu_kirim' => 'datetime', 'waktu_terima' => 'datetime', 'selisih_dikonfirmasi_pada' => 'datetime'];

    /** Transfer berselisih yang belum ditinjau/dikonfirmasi owner. */
    public function scopeSelisihBelumDikonfirmasi($q)
    {
        return $q->where('status', self::SELISIH)->whereNull('selisih_dikonfirmasi_pada');
    }

    public function pengonfirmasiSelisih()
    {
        return $this->belongsTo(Pengguna::class, 'id_pengonfirmasi_selisih', 'id_pengguna');
    }

    public function details()
    {
        return $this->hasMany(DetailTransfer::class, 'id_transfer', 'id_transfer');
    }

    public function tokoAsal()
    {
        return $this->belongsTo(Toko::class, 'id_toko_asal', 'id_toko');
    }

    public function tokoTujuan()
    {
        return $this->belongsTo(Toko::class, 'id_toko_tujuan', 'id_toko');
    }

    public function pengirim()
    {
        return $this->belongsTo(Pengguna::class, 'id_pengirim', 'id_pengguna');
    }

    public function penerima()
    {
        return $this->belongsTo(Pengguna::class, 'id_penerima', 'id_pengguna');
    }
}
