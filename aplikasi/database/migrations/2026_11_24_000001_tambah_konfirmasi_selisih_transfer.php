<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Owner dapat mengonfirmasi (menandai sudah ditinjau) transfer yang diterima dengan selisih,
 * sehingga tidak terus muncul sebagai peringatan di dashboard. Status transfer tetap
 * "Diterima dengan selisih" sesuai SRS 2.3.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transfer', function (Blueprint $table) {
            $table->unsignedInteger('id_pengonfirmasi_selisih')->nullable()->after('catatan_selisih');
            $table->dateTime('selisih_dikonfirmasi_pada')->nullable()->after('id_pengonfirmasi_selisih');
            $table->foreign('id_pengonfirmasi_selisih')->references('id_pengguna')->on('pengguna');
        });
    }

    public function down(): void
    {
        Schema::table('transfer', function (Blueprint $table) {
            $table->dropForeign(['id_pengonfirmasi_selisih']);
            $table->dropColumn(['id_pengonfirmasi_selisih', 'selisih_dikonfirmasi_pada']);
        });
    }
};
