<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PesananController;
use App\Http\Controllers\Api\PembayaranController;
use App\Http\Controllers\Api\PublikController;
use App\Http\Controllers\Api\SpkController;
use App\Http\Controllers\Api\LaporanController;
use App\Http\Controllers\Api\KatalogController;
use App\Http\Controllers\Api\PelangganController;
use App\Http\Controllers\Api\PenggunaController;
use App\Http\Controllers\Api\MasterDataController;
use App\Http\Controllers\Api\KalkulatorHppController;
use App\Http\Controllers\Api\InstruksiHarianController;
use App\Http\Controllers\Api\KlaimBelanjaController;
use App\Http\Controllers\Api\TransaksiKasController;
use App\Http\Controllers\GoogleOAuthController;

// Endpoint Publik
Route::prefix('auth')->group(function () {
    Route::get('/config', [AuthController::class, 'config']);
    Route::get('/staf-produksi', [AuthController::class, 'daftarStafProduksi']);
    Route::post('/login-pin', [AuthController::class, 'loginPin']);
    Route::post('/login', [AuthController::class, 'loginOffice']);
    Route::post('/google/exchange', [GoogleOAuthController::class, 'exchange']);
});
Route::get('/lacak/{token}', [PublikController::class, 'lacakPesanan']);
Route::get('/p/{token}', [PublikController::class, 'lacakPesanan']);

// Endpoint Terproteksi Sanctum
Route::middleware(['auth:sanctum', 'role:owner,admin,kepala_produksi,operator'])->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    // Modul Admin & Owner (Pesanan, Pelanggan, Pembayaran, Prioritas SPK & Laporan Keuangan)
    Route::middleware('role:owner,admin')->group(function () {
        Route::get('/users', [PenggunaController::class, 'index']);
        Route::post('/users', [PenggunaController::class, 'store']);
        Route::patch('/users/{user}', [PenggunaController::class, 'update']);
        Route::post('/users/{user}/reset-pin', [PenggunaController::class, 'resetPin']);
        Route::get('/master-data', [MasterDataController::class, 'index']);
        Route::patch('/master-data/katalog-harga/bulk-hpp', [MasterDataController::class, 'bulkHpp']);
        Route::post('/master-data/katalog-harga/matrix', [MasterDataController::class, 'matrix']);
        Route::put('/master-data/tahapan-produksi', [MasterDataController::class, 'replaceStages']);
        Route::post('/master-data/{resource}', [MasterDataController::class, 'store'])
            ->whereIn('resource', ['kategori-produk', 'katalog-harga', 'tarif-tambahan', 'komponen-hpp', 'aturan-loyalty']);
        Route::patch('/master-data/{resource}/{id}', [MasterDataController::class, 'update'])
            ->whereIn('resource', ['kategori-produk', 'katalog-harga', 'tarif-tambahan', 'komponen-hpp'])
            ->whereNumber('id');
        Route::delete('/master-data/{resource}/{id}', [MasterDataController::class, 'deactivate'])
            ->whereIn('resource', ['kategori-produk', 'katalog-harga', 'tarif-tambahan', 'komponen-hpp'])
            ->whereNumber('id');
        Route::post('/kalkulator-hpp/simulasi', [KalkulatorHppController::class, 'simulate']);
        Route::post('/instruksi-harian', [InstruksiHarianController::class, 'store']);
        Route::patch('/instruksi-harian/{id}', [InstruksiHarianController::class, 'update']);
        Route::delete('/instruksi-harian/{id}', [InstruksiHarianController::class, 'deactivate']);
        Route::get('/katalog', [KatalogController::class, 'index']);
        Route::get('/pelanggan', [PelangganController::class, 'index']);
        Route::post('/pelanggan', [PelangganController::class, 'store']);
        Route::get('/pesanan', [PesananController::class, 'index']);
        Route::post('/pesanan', [PesananController::class, 'store']);
        Route::post('/pesanan/{id}/pembayaran', [PembayaranController::class, 'store']);
        Route::post('/pesanan/{id}/selesai', [PesananController::class, 'markCompleted']);
        Route::post('/pesanan/{id}/hpp-realisasi', [SpkController::class, 'catatHppRealisasi']);
        Route::get('/dashboard', [LaporanController::class, 'dashboard']);
        Route::get('/laporan/keuangan', [LaporanController::class, 'ringkasanKeuangan']);
        Route::get('/laporan/tahunan', [LaporanController::class, 'annualReport']);
        Route::post('/laporan/pengeluaran', [TransaksiKasController::class, 'storeExpense']);
        Route::get('/klaim-belanja', [KlaimBelanjaController::class, 'index']);
        Route::post('/klaim-belanja/{id}/verifikasi', [KlaimBelanjaController::class, 'verify']);
    });

    // Modul Workshop Produksi (Semua Staf Terautentikasi)
    Route::get('/spk', [SpkController::class, 'index']);
    Route::get('/instruksi-harian', [InstruksiHarianController::class, 'index']);
    Route::post('/spk/{id}/dibaca', [SpkController::class, 'markRead'])
        ->middleware('role:kepala_produksi,operator');
    Route::patch('/spk/{id}/revisi', [SpkController::class, 'revise'])
        ->middleware('role:owner,admin');
    Route::post('/spk/{id}/tahapan', [SpkController::class, 'updateTahapan'])
        ->middleware('role:kepala_produksi');
    Route::post('/klaim-belanja', [KlaimBelanjaController::class, 'store'])
        ->middleware('role:kepala_produksi');
});