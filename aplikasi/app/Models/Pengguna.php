<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Pengguna extends Authenticatable
{
    protected $table = 'pengguna';
    protected $primaryKey = 'id_pengguna';
    protected $fillable = ['id_toko', 'nama', 'username', 'password_hash', 'peran', 'aktif', 'terakhir_login'];
    protected $hidden = ['password_hash', 'remember_token'];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'id_toko' => 'integer',
            'terakhir_login' => 'datetime',
        ];
    }

    /** Laravel Auth memakai kolom password_hash (NFR-01). */
    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function toko()
    {
        return $this->belongsTo(Toko::class, 'id_toko', 'id_toko');
    }

    public function isOwner(): bool
    {
        return $this->peran === 'owner';
    }

    public function isKaryawanUtama(): bool
    {
        return $this->peran === 'karyawan' && $this->toko?->jenis_toko === 'utama';
    }

    public function isKaryawanCabang(): bool
    {
        return $this->peran === 'karyawan' && $this->toko?->jenis_toko === 'cabang';
    }

    public function labelPeran(): string
    {
        return $this->isOwner() ? 'Owner' : 'Karyawan';
    }
}
