<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barang', function (Blueprint $table) {
            $table->enum('satuan', ['dus', 'pack', 'lusin', 'karung', 'pcs'])->change();
        });
    }

    public function down(): void
    {
        Schema::table('barang', function (Blueprint $table) {
            $table->enum('satuan', ['dus', 'pack', 'lusin', 'karung', 'kotak', 'pcs'])->change();
        });
    }
};
