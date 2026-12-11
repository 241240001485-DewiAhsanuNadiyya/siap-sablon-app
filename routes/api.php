<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;

// Endpoint Publik Autentikasi
Route::prefix('auth')->group(function () {
    Route::get('/staf-produksi', [AuthController::class, 'daftarStafProduksi']);
    Route::post('/login-pin', [AuthController::class, 'loginPin']);
    Route::post('/login-google', [AuthController::class, 'loginGoogle']);
});

// Endpoint Terproteksi Sanctum
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
});