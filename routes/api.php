<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PesananController;
use App\Http\Controllers\Api\PembayaranController;
use App\Http\Controllers\Api\PublikController;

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

    // Modul Admin & Owner (Pesanan & Pembayaran)
    Route::middleware('role:owner,admin')->group(function () {
        Route::get('/pesanan', [PesananController::class, 'index']);
        Route::post('/pesanan', [PesananController::class, 'store']);
        Route::post('/pesanan/{id}/pembayaran', [PembayaranController::class, 'store']);
    });
});