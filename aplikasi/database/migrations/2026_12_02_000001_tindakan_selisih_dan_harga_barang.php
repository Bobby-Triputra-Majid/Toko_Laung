<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 1. Owner memilih tindakan saat mengonfirmasi selisih transfer:
 *    - kembalikan: kekurangan barang dikembalikan ke stok Toko Utama
 *    - keluarkan : kekurangan dianggap hilang/rusak dan dikeluarkan dari pembukuan
 * 2. Harga barang: harga beli per satuan kemasan, harga jual per kemasan, dan harga jual eceran (per isi).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transfer', function (Blueprint $table) {
            $table->enum('tindakan_selisih', ['kembalikan', 'keluarkan'])->nullable()->after('selisih_dikonfirmasi_pada');
        });

        Schema::table('barang', function (Blueprint $table) {
            $table->unsignedInteger('harga_beli')->nullable()->after('isi_per_satuan');
            $table->unsignedInteger('harga_jual')->nullable()->after('harga_beli');
            $table->unsignedInteger('harga_jual_eceran')->nullable()->after('harga_jual');
        });
    }

    public function down(): void
    {
        Schema::table('transfer', fn (Blueprint $table) => $table->dropColumn('tindakan_selisih'));
        Schema::table('barang', fn (Blueprint $table) => $table->dropColumn(['harga_beli', 'harga_jual', 'harga_jual_eceran']));
    }
};
