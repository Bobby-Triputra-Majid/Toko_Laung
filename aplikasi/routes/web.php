<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LogController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\ScanController;
use App\Http\Controllers\StokController;
use App\Http\Controllers\StokKeluarController;
use App\Http\Controllers\StokMasukController;
use App\Http\Controllers\TransferController;
use Illuminate\Support\Facades\Route;

// FR-01: login & logout
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'form'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.proses');
});

// Seluruh halaman hanya dapat diakses setelah login (FR-01)
Route::middleware(['auth', 'aktif'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', [BerandaController::class, 'index'])->name('beranda');

    // Profil & ubah password sendiri (FR-05)
    Route::get('/profil', [ProfilController::class, 'show'])->name('profil');
    Route::put('/profil/password', [ProfilController::class, 'updatePassword'])->name('profil.password');

    // Scan barcode & pencatatan stok (FR-08, FR-09, FR-11 s.d. FR-16)
    Route::get('/scan', [ScanController::class, 'index'])->name('scan');
    Route::get('/scan/cari', [ScanController::class, 'cari'])->name('scan.cari');
    Route::get('/stok-masuk/{barang}', [StokMasukController::class, 'create'])->name('stok-masuk.create');
    Route::post('/stok-masuk/{barang}', [StokMasukController::class, 'store'])->name('stok-masuk.store');
    Route::get('/stok-keluar/{barang}', [StokKeluarController::class, 'create'])->name('stok-keluar.create');
    Route::post('/stok-keluar/{barang}', [StokKeluarController::class, 'store'])->name('stok-keluar.store');

    // Stok & riwayat (FR-21, FR-22)
    Route::get('/stok', [StokController::class, 'index'])->name('stok');

    // Transfer antar toko (FR-17 s.d. FR-20)
    Route::get('/transfer', [TransferController::class, 'index'])->name('transfer');
    Route::post('/transfer', [TransferController::class, 'store'])->name('transfer.store');
    Route::post('/transfer/{transfer}/terima', [TransferController::class, 'terima'])->name('transfer.terima');

    // ===================== KHUSUS OWNER =====================
    Route::middleware('peran:owner')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::post('/filter-toko', [DashboardController::class, 'filterToko'])->name('filter-toko');
        Route::get('/menu', [DashboardController::class, 'menu'])->name('menu');
        Route::post('/transfer/{transfer}/konfirmasi-selisih', [TransferController::class, 'konfirmasiSelisih'])->name('transfer.konfirmasi-selisih');

        // Koreksi stok beralasan (FR-24)
        Route::post('/stok/{barang}/koreksi', [StokController::class, 'koreksi'])->name('stok.koreksi');

        // Data barang & kategori (FR-06, FR-07, FR-10, FR-28)
        Route::get('/barang', [BarangController::class, 'index'])->name('barang');
        Route::post('/barang', [BarangController::class, 'store'])->name('barang.store');
        Route::put('/barang/{barang}', [BarangController::class, 'update'])->name('barang.update');
        Route::post('/barang/{barang}/prioritas', [BarangController::class, 'togglePrioritas'])->name('barang.prioritas');
        Route::post('/barang/{barang}/aktif', [BarangController::class, 'toggleAktif'])->name('barang.aktif');
        Route::delete('/barang/{barang}', [BarangController::class, 'destroy'])->name('barang.destroy');
        Route::get('/barang/{barang}/label', [BarangController::class, 'label'])->name('barang.label');
        Route::post('/barang/{barang}/kode-internal', [BarangController::class, 'kodeInternal'])->name('barang.kode-internal');

        Route::post('/kategori', [KategoriController::class, 'store'])->name('kategori.store');
        Route::put('/kategori/{kategori}', [KategoriController::class, 'update'])->name('kategori.update');
        Route::delete('/kategori/{kategori}', [KategoriController::class, 'destroy'])->name('kategori.destroy');

        // Akun karyawan (FR-02, FR-03)
        Route::get('/pengguna', [PenggunaController::class, 'index'])->name('pengguna');
        Route::post('/pengguna', [PenggunaController::class, 'store'])->name('pengguna.store');
        Route::put('/pengguna/{pengguna}', [PenggunaController::class, 'update'])->name('pengguna.update');
        Route::post('/pengguna/{pengguna}/reset-password', [PenggunaController::class, 'resetPassword'])->name('pengguna.reset');
        Route::post('/pengguna/{pengguna}/aktif', [PenggunaController::class, 'toggleAktif'])->name('pengguna.aktif');

        // Log aktivitas (FR-25)
        Route::get('/log', [LogController::class, 'index'])->name('log');

        // Laporan (FR-29 s.d. FR-33)
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan');
        Route::get('/laporan/pdf', [LaporanController::class, 'pdf'])->name('laporan.pdf');
        Route::get('/laporan/excel', [LaporanController::class, 'excel'])->name('laporan.excel');
    });
});
