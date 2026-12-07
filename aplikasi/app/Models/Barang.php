<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Barang extends Model
{
    public const SATUAN = ['dus', 'pack', 'lusin', 'karung', 'pcs'];

    protected $table = 'barang';
    protected $primaryKey = 'id_barang';
    protected $fillable = ['id_kategori', 'kode_barcode', 'nama_barang', 'satuan', 'isi_per_satuan', 'harga_beli', 'harga_jual', 'harga_jual_eceran', 'stok_minimum', 'prioritas_keluar', 'aktif'];

    protected function casts(): array
    {
        return [
            'prioritas_keluar' => 'boolean',
            'aktif' => 'boolean',
            'isi_per_satuan' => 'integer',
            'stok_minimum' => 'integer',
            'harga_beli' => 'integer',
            'harga_jual' => 'integer',
            'harga_jual_eceran' => 'integer',
        ];
    }

    public function kategori()
    {
        return $this->belongsTo(Kategori::class, 'id_kategori', 'id_kategori');
    }

    public function stokToko()
    {
        return $this->hasMany(StokToko::class, 'id_barang', 'id_barang');
    }

    public function mutasi()
    {
        return $this->hasMany(MutasiStok::class, 'id_barang', 'id_barang');
    }

    public function scopeAktif($q)
    {
        return $q->where('aktif', true);
    }

    /** Barang yang tersedia (memiliki baris stok_toko) di toko tertentu. */
    public function scopeTersediaDi($q, int $idToko)
    {
        return $q->whereHas('stokToko', fn ($s) => $s->where('id_toko', $idToko));
    }

    public function scopeCari($q, ?string $kata)
    {
        if (! $kata) {
            return $q;
        }

        return $q->where(fn ($w) => $w->where('nama_barang', 'like', "%{$kata}%")->orWhere('kode_barcode', 'like', "%{$kata}%"));
    }

    public function stokDi(int $idToko): ?int
    {
        $row = $this->relationLoaded('stokToko')
            ? $this->stokToko->firstWhere('id_toko', $idToko)
            : $this->stokToko()->where('id_toko', $idToko)->first();

        return $row?->jumlah;
    }

    public function tersediaDi(int $idToko): bool
    {
        return $this->stokDi($idToko) !== null;
    }

    public function labelSatuan(): string
    {
        return ucfirst($this->satuan);
    }
}
