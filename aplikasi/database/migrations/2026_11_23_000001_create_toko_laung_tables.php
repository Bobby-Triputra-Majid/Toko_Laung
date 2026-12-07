<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Skema basis data Sistem Informasi Manajemen Stok Gudang Toko Laung.
 * Mengacu pada ERD (SRS Bab 6.1): 9 entitas utama.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('toko', function (Blueprint $table) {
            $table->increments('id_toko');
            $table->string('nama_toko', 100);
            $table->enum('jenis_toko', ['utama', 'cabang']);
            $table->string('alamat')->nullable();
        });

        Schema::create('pengguna', function (Blueprint $table) {
            $table->increments('id_pengguna');
            $table->unsignedInteger('id_toko')->nullable(); // NULL untuk owner (akses kedua toko)
            $table->string('nama', 100);
            $table->string('username', 50)->unique();
            $table->string('password_hash'); // NFR-01: hanya hash, tidak pernah teks biasa
            $table->enum('peran', ['owner', 'karyawan']);
            $table->boolean('aktif')->default(true);
            $table->dateTime('terakhir_login')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->foreign('id_toko')->references('id_toko')->on('toko');
        });

        Schema::create('log_aktivitas', function (Blueprint $table) {
            $table->increments('id_log');
            $table->unsignedInteger('id_pengguna');
            $table->string('kategori', 20)->default('lainnya'); // akun, stok, transfer, master, laporan
            $table->string('aksi', 100);
            $table->string('keterangan', 500)->nullable();
            $table->dateTime('waktu');
            $table->foreign('id_pengguna')->references('id_pengguna')->on('pengguna');
            $table->index(['kategori', 'waktu']);
        });

        Schema::create('kategori', function (Blueprint $table) {
            $table->increments('id_kategori');
            $table->string('nama_kategori', 100)->unique();
        });

        Schema::create('barang', function (Blueprint $table) {
            $table->increments('id_barang');
            $table->unsignedInteger('id_kategori');
            $table->string('kode_barcode', 64)->nullable()->index(); // boleh kosong & boleh ganda (FR-09)
            $table->string('nama_barang', 150);
            $table->enum('satuan', ['dus', 'pack', 'lusin', 'karung', 'pcs']);
            $table->unsignedInteger('isi_per_satuan')->default(1);
            $table->unsignedInteger('stok_minimum')->default(0);
            $table->boolean('prioritas_keluar')->default(false);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
            $table->foreign('id_kategori')->references('id_kategori')->on('kategori');
            $table->index('nama_barang');
        });

        Schema::create('transfer', function (Blueprint $table) {
            $table->increments('id_transfer');
            $table->string('kode_transfer', 30)->unique(); // contoh: TRF-20261116-01
            $table->unsignedInteger('id_toko_asal');
            $table->unsignedInteger('id_toko_tujuan');
            $table->unsignedInteger('id_pengirim');
            $table->unsignedInteger('id_penerima')->nullable();
            $table->enum('status', ['Dikirim', 'Diterima', 'Diterima dengan selisih'])->default('Dikirim');
            $table->string('catatan_selisih', 500)->nullable();
            $table->dateTime('waktu_kirim');
            $table->dateTime('waktu_terima')->nullable();
            $table->foreign('id_toko_asal')->references('id_toko')->on('toko');
            $table->foreign('id_toko_tujuan')->references('id_toko')->on('toko');
            $table->foreign('id_pengirim')->references('id_pengguna')->on('pengguna');
            $table->foreign('id_penerima')->references('id_pengguna')->on('pengguna');
            $table->index(['status', 'waktu_kirim']);
        });

        Schema::create('detail_transfer', function (Blueprint $table) {
            $table->increments('id_detail');
            $table->unsignedInteger('id_transfer');
            $table->unsignedInteger('id_barang');
            $table->unsignedInteger('jumlah_dikirim');
            $table->unsignedInteger('jumlah_diterima')->nullable();
            $table->foreign('id_transfer')->references('id_transfer')->on('transfer');
            $table->foreign('id_barang')->references('id_barang')->on('barang');
        });

        // Saldo stok terkini per toko. Baris hanya ada untuk toko yang menyediakan barang tsb.
        Schema::create('stok_toko', function (Blueprint $table) {
            $table->increments('id_stok');
            $table->unsignedInteger('id_toko');
            $table->unsignedInteger('id_barang');
            $table->unsignedInteger('jumlah')->default(0); // NFR-05: tidak boleh negatif
            $table->unique(['id_toko', 'id_barang']);
            $table->foreign('id_toko')->references('id_toko')->on('toko');
            $table->foreign('id_barang')->references('id_barang')->on('barang');
        });

        // Buku besar mutasi permanen (append-only). jumlah bertanda: + menambah, - mengurangi stok.
        Schema::create('mutasi_stok', function (Blueprint $table) {
            $table->increments('id_mutasi');
            $table->unsignedInteger('id_toko');
            $table->unsignedInteger('id_barang');
            $table->unsignedInteger('id_pengguna');
            $table->unsignedInteger('id_transfer')->nullable();
            $table->enum('jenis_mutasi', ['masuk', 'keluar', 'transfer', 'koreksi']);
            $table->string('jenis_keluar', 50)->nullable();
            $table->integer('jumlah');
            $table->date('tanggal_kedaluwarsa')->nullable();
            $table->string('catatan', 500)->nullable();
            $table->dateTime('waktu_mutasi');
            $table->foreign('id_toko')->references('id_toko')->on('toko');
            $table->foreign('id_barang')->references('id_barang')->on('barang');
            $table->foreign('id_pengguna')->references('id_pengguna')->on('pengguna');
            $table->foreign('id_transfer')->references('id_transfer')->on('transfer');
            $table->index(['id_toko', 'waktu_mutasi']);
            $table->index(['id_barang', 'id_toko', 'waktu_mutasi']);
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->unsignedInteger('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        // NFR-03 / FR-23: catatan mutasi & log tidak dapat diubah atau dihapus oleh siapa pun.
        if (DB::getDriverName() === 'mysql' || DB::getDriverName() === 'mariadb') {
            foreach (['mutasi_stok', 'log_aktivitas'] as $tabel) {
                foreach (['UPDATE', 'DELETE'] as $op) {
                    $nama = "trg_{$tabel}_tolak_" . strtolower($op);
                    DB::unprepared("CREATE TRIGGER {$nama} BEFORE {$op} ON {$tabel} FOR EACH ROW
                        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Catatan {$tabel} bersifat permanen dan tidak dapat diubah/dihapus.'");
                }
            }
        }
    }

    public function down(): void
    {
        foreach (['sessions', 'mutasi_stok', 'stok_toko', 'detail_transfer', 'transfer', 'barang', 'kategori', 'log_aktivitas', 'pengguna', 'toko'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
