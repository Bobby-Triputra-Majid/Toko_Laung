<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Toko extends Model
{
    protected $table = 'toko';
    protected $primaryKey = 'id_toko';
    public $timestamps = false;
    protected $fillable = ['nama_toko', 'jenis_toko', 'alamat'];

    public function isUtama(): bool
    {
        return $this->jenis_toko === 'utama';
    }

    public static function utama(): self
    {
        return static::where('jenis_toko', 'utama')->firstOrFail();
    }

    public static function cabang(): self
    {
        return static::where('jenis_toko', 'cabang')->firstOrFail();
    }
}
