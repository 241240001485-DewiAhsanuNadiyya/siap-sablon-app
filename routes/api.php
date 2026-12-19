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

// Endpoint Publik
Route::prefix('auth')->group(function () {
    Route::get('/staf-produksi', [AuthController::class, 'daftarStafProduksi']);
    Route::post('/login-pin', [AuthController::class, 'loginPin']);
    Route::post('/login-google', [AuthController::class, 'loginGoogle']);
});
Route::get('/lacak/{token}', [PublikController::class, 'lacakPesanan']);

// Endpoint Terproteksi Sanctum
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    // Modul Admin & Owner (Pesanan, Pelanggan, Pembayaran, Prioritas SPK & Laporan Keuangan)
    Route::middleware('role:owner,admin')->group(function () {
        Route::get('/katalog', [KatalogController::class, 'index']);
        Route::get('/pelanggan', [PelangganController::class, 'index']);
        Route::post('/pelanggan', [PelangganController::class, 'store']);
        Route::get('/pesanan', [PesananController::class, 'index']);
        Route::post('/pesanan', [PesananController::class, 'store']);
        Route::post('/pesanan/{id}/pembayaran', [PembayaranController::class, 'store']);
        Route::post('/pesanan/{id}/hpp-realisasi', [SpkController::class, 'catatHppRealisasi']);
        Route::get('/dashboard', [LaporanController::class, 'dashboard']);
        Route::get('/laporan/keuangan', [LaporanController::class, 'ringkasanKeuangan']);
        Route::post('/laporan/pengeluaran', [LaporanController::class, 'catatPengeluaran']);
    });

    // Modul Workshop Produksi (Semua Staf Terautentikasi)
    Route::get('/spk', [SpkController::class, 'index']);
    Route::post('/spk/{id}/tahapan', [SpkController::class, 'updateTahapan'])
        ->middleware('role:kepala_produksi,operator');
});